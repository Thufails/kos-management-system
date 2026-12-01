<?php

namespace App\Http\Controllers;

use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\Rule;
use Illuminate\Validation\ValidationException;

class TenantController extends Controller
{
    public function index(Request $request)
    {
        $latestOccupancy = DB::table('room_occupancies')
            ->selectRaw('tenant_id, MAX(id) as occupancy_id')
            ->groupBy('tenant_id');

        $query = DB::table('tenants as t')
            ->leftJoinSub(
                $latestOccupancy,
                'latest_o',
                fn($join) => $join->on('latest_o.tenant_id', '=', 't.id'),
            )
            ->leftJoin(
                'room_occupancies as o',
                'o.id',
                '=',
                'latest_o.occupancy_id',
            )
            ->leftJoin('rooms as r', 'r.id', '=', 'o.room_id')
            ->select('t.*', 'r.number', 'r.type', 'r.rate');
        if ($request->filled('q')) {
            $q = '%' . $request->string('q') . '%';
            $query->where(
                fn($b) => $b
                    ->where('t.name', 'like', $q)
                    ->orWhere('r.number', 'like', $q)
                    ->orWhere('t.phone', 'like', $q),
            );
        }
        if ($request->filled('type')) {
            $query->where('r.type', $request->input('type'));
        }
        if ($request->input('status') === 'Aktif') {
            $query->whereNull('t.end_date');
        } elseif ($request->input('status') === 'Tidak Aktif') {
            $query->whereNotNull('t.end_date');
        }
        foreach (['from' => '>=', 'to' => '<='] as $field => $operator) {
            if ($request->filled($field)) {
                $query->where(
                    't.start_date',
                    $operator,
                    $request->input($field),
                );
            }
        }
        $sort =
            [
                'name' => 't.name',
                'start_date' => 't.start_date',
                'number' => 'r.number',
            ][$request->input('sort', 'name')] ?? 't.name';
        $rows = $query
            ->orderBy($sort, $request->input('dir') === 'desc' ? 'desc' : 'asc')
            ->orderBy('t.id')
            ->simplePaginate(15)
            ->withQueryString();
        return view('occupancy.tenants', compact('rows'));
    }

    public function show(int $id)
    {
        $tenant = DB::table('tenants')->find($id) ?? abort(404);
        $history = DB::table('room_occupancies as o')
            ->join('rooms as r', 'r.id', '=', 'o.room_id')
            ->where('o.tenant_id', $id)
            ->orderByDesc('o.id')
            ->get(['o.*', 'r.number', 'r.type', 'r.rate']);
        $invoices = DB::table('invoices as i')
            ->where('i.tenant_id', $id)
            ->select('i.*')
            ->selectSub(
                DB::table('payments')
                    ->selectRaw('COALESCE(SUM(amount),0)')
                    ->whereColumn('invoice_id', 'i.id'),
                'paid',
            )
            ->orderByDesc('i.period')
            ->get();
        $payments = DB::table('payments as p')
            ->join('invoices as i', 'i.id', '=', 'p.invoice_id')
            ->where('i.tenant_id', $id)
            ->orderByDesc('p.paid_at')
            ->orderByDesc('p.id')
            ->get(['p.*', 'i.period']);
        $rooms = $this->availableRooms();
        return view(
            'occupancy.tenant-detail',
            compact('tenant', 'history', 'invoices', 'payments', 'rooms'),
        );
    }

    public function form(?int $id = null)
    {
        $tenant = $id ? DB::table('tenants')->find($id) ?? abort(404) : null;
        return view('occupancy.tenant-form', [
            'tenant' => $tenant,
            'rooms' => $this->availableRooms(),
        ]);
    }

    public function store(Request $request)
    {
        $data = $this->personalData($request);
        $stay = $request->validate([
            'room_id' => 'required|integer|exists:rooms,id',
            'start_date' =>
                'required|date_format:Y-m-d|after_or_equal:1970-01-01|before_or_equal:today',
        ]);
        $id = DB::transaction(function () use ($data, $stay) {
            $this->claimRoom((int) $stay['room_id'], $stay['start_date']);
            $id = DB::table('tenants')->insertGetId(
                $data + ['start_date' => $stay['start_date']],
            );
            DB::table('room_occupancies')->insert($stay + ['tenant_id' => $id]);
            $this->audit(
                'Menambahkan penghuni ' .
                    $data['name'] .
                    ' (ID ' .
                    $id .
                    ') ke kamar ID ' .
                    $stay['room_id'],
            );
            return $id;
        }, 3);
        return redirect("/penghuni/$id")->with(
            'success',
            'Penghuni berhasil ditambahkan.',
        );
    }

    public function update(Request $request, int $id)
    {
        $data = $this->personalData($request);
        DB::transaction(function () use ($id, $data) {
            $tenant = DB::table('tenants')
                ->where('id', $id)
                ->lockForUpdate()
                ->firstOrFail();
            DB::table('tenants')->where('id', $id)->update($data);
            $diff = array_keys(
                array_filter(
                    $data,
                    fn($v, $k) => (string) $tenant->$k !== (string) $v,
                    ARRAY_FILTER_USE_BOTH,
                ),
            );
            $message =
                'Memperbarui penghuni ' .
                $tenant->name .
                ' (ID ' .
                $id .
                '): ' .
                implode(', ', $diff);
            if (in_array('due_day', $diff, true)) {
                $message .=
                    ' (jatuh tempo ' .
                    ($tenant->due_day ?? 'default') .
                    ' menjadi ' .
                    ($data['due_day'] ?? 'default') .
                    ')';
            }
            $this->audit($message);
        });
        return redirect("/penghuni/$id")->with(
            'success',
            'Informasi penghuni diperbarui.',
        );
    }

    public function move(Request $request, int $id)
    {
        return $this->finishStay($request, $id, true);
    }

    public function leave(Request $request, int $id)
    {
        return $this->finishStay($request, $id, false);
    }

    private function finishStay(Request $request, int $id, bool $moving)
    {
        $rules = ['date' => 'required|date_format:Y-m-d|before_or_equal:today'];
        if ($moving) {
            $rules['room_id'] = 'required|integer|exists:rooms,id';
        }
        $data = $request->validate($rules);
        DB::transaction(function () use ($data, $moving, $id) {
            $tenant = DB::table('tenants')
                ->where('id', $id)
                ->lockForUpdate()
                ->firstOrFail();
            $occupancy = DB::table('room_occupancies')
                ->where('tenant_id', $id)
                ->whereNull('end_date')
                ->first();
            if (!$occupancy || $data['date'] < $occupancy->start_date) {
                throw ValidationException::withMessages([
                    'date' => 'Pilih tanggal dalam masa huni yang masih aktif.',
                ]);
            }
            if ($moving) {
                $this->claimRoom((int) $data['room_id'], $data['date']);
            }
            DB::table('room_occupancies')
                ->where('id', $occupancy->id)
                ->update(['end_date' => $data['date']]);
            DB::table('rooms')
                ->where('id', $occupancy->room_id)
                ->update(['status' => 'Kosong']);
            if ($moving) {
                DB::table('room_occupancies')->insert([
                    'room_id' => $data['room_id'],
                    'tenant_id' => $id,
                    'start_date' => $data['date'],
                ]);
                $description =
                    'Memindahkan ' .
                    $tenant->name .
                    ' dari kamar ID ' .
                    $occupancy->room_id .
                    ' ke ID ' .
                    $data['room_id'];
            } else {
                DB::table('tenants')
                    ->where('id', $id)
                    ->update(['end_date' => $data['date']]);
                $description =
                    'Mengakhiri masa huni ' .
                    $tenant->name .
                    ' di kamar ID ' .
                    $occupancy->room_id;
            }
            $this->audit($description . ' pada ' . $data['date']);
        }, 3);
        return redirect("/penghuni/$id")->with(
            'success',
            $moving
                ? 'Perpindahan kamar tercatat.'
                : 'Tanggal keluar penghuni tersimpan.',
        );
    }

    private function personalData(Request $request): array
    {
        $rules = [
            'name' => 'required|string|max:180',
            'phone' => [
                'required',
                'string',
                'max:30',
                'regex:/^[+()0-9 .-]{5,30}$/',
            ],
            'gender' => ['nullable', Rule::in(['Laki-laki', 'Perempuan'])],
            'origin' => 'nullable|string|max:180',
            'notes' => 'nullable|string|max:4000',
            'due_day' => [
                $request->user()->role === 'Super Admin'
                    ? 'nullable'
                    : 'prohibited',
                'integer',
                'between:1,31',
            ],
        ];
        return $request->validate($rules);
    }

    private function availableRooms()
    {
        return DB::table('rooms')
            ->where('status', 'Kosong')
            ->orderBy('number')
            ->get();
    }

    private function claimRoom(int $roomId, string $date): void
    {
        // Locking the parent row serializes claims for the same room under MySQL.
        $room = DB::table('rooms')
            ->where('id', $roomId)
            ->lockForUpdate()
            ->first();
        if (!$room || $room->status !== 'Kosong') {
            throw ValidationException::withMessages([
                'room_id' => 'Kamar tidak tersedia pada tanggal yang dipilih.',
            ]);
        }
        $overlap = DB::table('room_occupancies')
            ->where('room_id', $roomId)
            ->where(
                fn($q) => $q
                    ->whereNull('end_date')
                    ->orWhere('end_date', '>', $date),
            )
            ->exists();
        if (
            $overlap ||
            DB::table('rooms')
                ->where('id', $roomId)
                ->where('status', 'Kosong')
                ->update(['status' => 'Terisi']) !== 1
        ) {
            throw ValidationException::withMessages([
                'room_id' => 'Kamar tidak tersedia pada tanggal yang dipilih.',
            ]);
        }
    }

    private function audit(string $description): void
    {
        DB::table('activity_logs')->insert([
            'user_id' => auth()->id(),
            'description' => $description,
            'created_at' => now(),
        ]);
    }
}
