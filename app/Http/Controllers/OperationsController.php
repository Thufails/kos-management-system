<?php

namespace App\Http\Controllers;

use App\Services\RoomRates;
use Carbon\CarbonImmutable;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;

class OperationsController extends Controller
{
    public function dashboard(Request $request)
    {
        $request->validate(['period' => 'nullable|date_format:Y-m']);
        $period = $request->input('period') ?: today()->format('Y-m');
        $month = CarbonImmutable::createFromFormat('!Y-m', $period);
        $rooms = DB::table('rooms')->orderBy('number')->get();
        $activeCount = DB::table('tenants')->whereNull('end_date')->count();
        $periodInvoices = DB::table('invoices')
            ->where('period', $period)
            ->select('id');
        $totals = DB::table('payments')
            ->whereIn('invoice_id', $periodInvoices)
            ->selectRaw('invoice_id, SUM(amount) as paid')
            ->groupBy('invoice_id');
        $bills = DB::table('invoices as i')
            ->join('tenants as t', 't.id', '=', 'i.tenant_id')
            ->leftJoinSub($totals, 'p', 'p.invoice_id', '=', 'i.id')
            ->where('i.period', $period)
            ->selectRaw('i.*, t.name, COALESCE(p.paid,0) as paid')
            ->orderBy('i.due_date')
            ->get();
        $ledger = DB::table('payments as p')
            ->join('invoices as i', 'i.id', '=', 'p.invoice_id')
            ->join('tenants as t', 't.id', '=', 'i.tenant_id');
        $payments = (clone $ledger)
            ->where('p.paid_at', '>=', $month->toDateString())
            ->where('p.paid_at', '<', $month->addMonth()->toDateString())
            ->select('p.amount', 'p.paid_at', 'i.room_type', 't.name')
            ->orderByDesc('p.id')
            ->get();
        $incomeTypes = $payments
            ->groupBy('room_type')
            ->map(fn($rows) => $rows->sum('amount'));
        $trend = [];
        $monthly = (clone $ledger)
            ->where('p.paid_at', '>=', $month->subMonths(5)->toDateString())
            ->where('p.paid_at', '<', $month->addMonth()->toDateString())
            ->selectRaw(
                'substr(p.paid_at,1,7) as month, sum(p.amount) as total',
            )
            ->groupBy('month')
            ->pluck('total', 'month');
        for ($i = 5; $i >= 0; $i--) {
            $key = $month->subMonths($i)->format('Y-m');
            $trend[$key] = $monthly[$key] ?? 0;
        }
        $logs = DB::table('activity_logs')->latest('id')->limit(5)->get();
        return view(
            'dashboard',
            compact(
                'period',
                'rooms',
                'activeCount',
                'bills',
                'payments',
                'incomeTypes',
                'trend',
                'logs',
            ),
        );
    }

    public function activity(Request $request)
    {
        $request->validate([
            'q' => 'nullable|string|max:150',
            'from' => 'nullable|date',
            'to' => 'nullable|date',
            'sort' => 'nullable|in:asc,desc',
        ]);
        $query = DB::table('activity_logs as a')
            ->leftJoin('users as u', 'u.id', '=', 'a.user_id')
            ->select('a.*', 'u.name');
        if ($q = $request->input('q')) {
            $query->where(
                fn($s) => $s
                    ->where('a.description', 'like', "%$q%")
                    ->orWhere('u.name', 'like', "%$q%"),
            );
        }
        if ($request->filled('from')) {
            $query->whereDate('a.created_at', '>=', $request->from);
        }
        if ($request->filled('to')) {
            $query->whereDate('a.created_at', '<=', $request->to);
        }
        $logs = $query
            ->orderBy('a.id', $request->input('sort', 'desc'))
            ->simplePaginate(15)
            ->withQueryString();
        return view('activity', compact('logs'));
    }

    public function settings()
    {
        $settings = DB::table('settings')->pluck('value', 'key');
        $rates = DB::table('room_rate_history as h')
            ->join('rooms as r', 'r.id', '=', 'h.room_id')
            ->select('h.*', 'r.number')
            ->orderBy('r.number')
            ->orderBy('h.effective_date')
            ->orderBy('h.id')
            ->simplePaginate(15);
        return view('settings', compact('settings', 'rates'));
    }

    public function update(Request $request)
    {
        $values = $request->validate([
            'kos_name' => 'required|string|max:120',
            'address' => 'nullable|string|max:500',
            'contact' => 'nullable|string|max:40',
            'owner' => 'nullable|string|max:100',
            'due_day' => 'required|integer|between:1,31',
            'billing_day' => 'required|integer|between:1,31',
            'default_ac' => 'required|integer|between:1,100000000',
            'default_nonac' => 'required|integer|between:1,100000000',
            'methods' => 'required|array|min:1',
            'methods.*' => 'in:Tunai,Transfer,Lainnya',
            'partial_payments' => 'required|boolean',
        ]);
        $values['payment_methods'] = json_encode(
            array_values(array_unique($values['methods'])),
        );
        unset($values['methods']);
        DB::transaction(function () use ($values, $request) {
            $before = DB::table('settings')->pluck('value', 'key');
            foreach ($values as $key => $value) {
                $next = (string) $value;
                if (($before[$key] ?? '') === $next) {
                    continue;
                }
                DB::table('settings')->updateOrInsert(
                    ['key' => $key],
                    ['value' => $next],
                );
                if (in_array($key, ['default_ac', 'default_nonac'], true)) {
                    $type = $key === 'default_ac' ? 'AC' : 'Non-AC';
                    foreach (
                        DB::table('rooms')->where('type', $type)->pluck('id')
                        as $id
                    ) {
                        RoomRates::change($id, (int) $value);
                    }
                }
                DB::table('activity_logs')->insert([
                    'user_id' => $request->user()->id,
                    'description' =>
                        "Mengubah pengaturan $key dari " .
                        ($before[$key] ?? '—') .
                        " menjadi $next",
                    'created_at' => now(),
                ]);
            }
        });
        return redirect('/pengaturan')->with(
            'success',
            'Pengaturan tersimpan.',
        );
    }
}
