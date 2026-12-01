<?php

namespace App\Http\Controllers;

use App\Services\RoomRates;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\Rule;
use Illuminate\Validation\ValidationException;

class RoomController extends Controller
{
    public function index(Request $request)
    {
        $query = DB::table('rooms as r')
            ->leftJoin(
                'room_occupancies as o',
                fn($j) => $j
                    ->on('o.room_id', '=', 'r.id')
                    ->whereNull('o.end_date'),
            )
            ->leftJoin('tenants as t', 't.id', '=', 'o.tenant_id')
            ->select('r.*', 't.name', 'o.start_date');
        if ($request->filled('q')) {
            $q = '%' . $request->string('q') . '%';
            $query->where(
                fn($w) => $w
                    ->where('r.number', 'like', $q)
                    ->orWhere('t.name', 'like', $q),
            );
        }
        foreach (['type', 'status', 'rate'] as $key) {
            if ($request->filled($key)) {
                $query->where('r.' . $key, $request->input($key));
            }
        }
        $sort = in_array(
            $request->input('sort'),
            ['number', 'type', 'status', 'rate'],
            true,
        )
            ? $request->input('sort')
            : 'number';
        $rows = $query
            ->orderBy(
                'r.' . $sort,
                $request->input('dir') === 'desc' ? 'desc' : 'asc',
            )
            ->orderBy('r.id')
            ->simplePaginate(15)
            ->withQueryString();
        return view('occupancy.rooms', compact('rows'));
    }

    public function show(int $id)
    {
        $room = DB::table('rooms')->find($id) ?? abort(404);
        $history = DB::table('room_occupancies as o')
            ->join('tenants as t', 't.id', '=', 'o.tenant_id')
            ->where('o.room_id', $id)
            ->orderByDesc('o.id')
            ->get(['o.*', 't.name']);
        $rates = DB::table('room_rate_history')
            ->where('room_id', $id)
            ->orderByDesc('id')
            ->get();
        return view(
            'occupancy.room-detail',
            compact('room', 'history', 'rates'),
        );
    }

    public function form(?int $id = null)
    {
        $room = $id ? DB::table('rooms')->find($id) ?? abort(404) : null;
        return view('occupancy.room-form', compact('room'));
    }

    public function store(Request $request)
    {
        return $this->save($request);
    }

    public function update(Request $request, int $id)
    {
        return $this->save($request, $id);
    }

    private function save(Request $request, ?int $id = null)
    {
        $admin = $request->user()->role === 'Super Admin';
        $attributes = $request->validate([
            'number' => [
                'required',
                'string',
                'max:20',
                Rule::unique('rooms', 'number')->ignore($id),
            ],
            'type' => ['required', Rule::in(['AC', 'Non-AC'])],
            'rate' => [
                $admin ? 'nullable' : 'prohibited',
                'integer',
                'min:1',
                'max:2000000000',
            ],
            'status' => [
                'required',
                Rule::in(['Kosong', 'Terisi', 'Dalam Perbaikan']),
            ],
            'notes' => ['nullable', 'string', 'max:4000'],
        ]);
        $roomId = DB::transaction(function () use (
            $attributes,
            $admin,
            $id,
            $request,
        ) {
            $room = $id
                ? DB::table('rooms')
                    ->where('id', $id)
                    ->lockForUpdate()
                    ->firstOrFail()
                : null;
            $occupied =
                $room &&
                DB::table('room_occupancies')
                    ->where('room_id', $id)
                    ->whereNull('end_date')
                    ->exists();
            if (($attributes['status'] === 'Terisi') !== (bool) $occupied) {
                throw ValidationException::withMessages([
                    'status' =>
                        'Status Terisi mengikuti masa huni. Pindahkan atau keluarkan penghuni terlebih dahulu.',
                ]);
            }
            if ($room && !$admin && $room->type !== $attributes['type']) {
                abort(403);
            }
            $default = DB::table('settings')
                ->where(
                    'key',
                    $attributes['type'] === 'AC'
                        ? 'default_ac'
                        : 'default_nonac',
                )
                ->value('value');
            $rate =
                (int) ($attributes['rate'] ??
                    ($room?->rate ??
                        ($default ??
                            ($attributes['type'] === 'AC'
                                ? 1200000
                                : 650000))));
            $data = [
                'number' => $attributes['number'],
                'type' => $attributes['type'],
                'status' => $attributes['status'],
                'notes' => $attributes['notes'] ?? null,
            ];
            if ($room) {
                DB::table('rooms')->where('id', $id)->update($data);
                RoomRates::change($id, $rate);
                $action =
                    'Memperbarui kamar ' .
                    $room->number .
                    ' menjadi ' .
                    $data['number'] .
                    ', tarif Rp' .
                    $room->rate .
                    ' menjadi Rp' .
                    $rate .
                    ', status ' .
                    $data['status'];
            } else {
                $id = DB::table('rooms')->insertGetId(
                    $data + ['rate' => $rate],
                );
                DB::table('room_rate_history')->insert([
                    'room_id' => $id,
                    'effective_date' => '1970-01-01',
                    'rate' => $rate,
                ]);
                $action =
                    'Menambahkan kamar ' .
                    $data['number'] .
                    ' dengan tarif Rp' .
                    $rate;
            }
            DB::table('activity_logs')->insert([
                'user_id' => $request->user()->id,
                'description' => $action,
                'created_at' => now(),
            ]);
            return $id;
        }, 3);
        return redirect("/kamar/$roomId")->with(
            'success',
            'Data kamar tersimpan.',
        );
    }
}
