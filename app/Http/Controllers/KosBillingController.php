<?php
namespace App\Http\Controllers;

use App\Services\BillingService;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\Rule;

class KosBillingController
{
    public function __construct(private BillingService $billing) {}

    public function index(Request $r)
    {
        $today = $this->billing->today()->toDateString();
        $paymentsMode = $r->is('pembayaran');
        $period = $r->input('period', substr($today, 0, 7));
        $query = $this->billing->bills();
        if ($period) {
            $query->where('i.period', $period);
        }
        if ($r->filled('q')) {
            $term = '%' . $r->string('q')->trim() . '%';
            $query->where(
                fn($q) => $q
                    ->where('t.name', 'like', $term)
                    ->orWhere('i.room_number', 'like', $term),
            );
        }
        if ($r->filled('type')) {
            $query->where('i.room_type', $r->input('type'));
        }
        if ($r->filled('method')) {
            $query->whereExists(
                fn($q) => $q
                    ->selectRaw('1')
                    ->from('payments as m')
                    ->whereColumn('m.invoice_id', 'i.id')
                    ->where('m.method', $r->input('method')),
            );
        }
        if ($r->filled('from')) {
            $query->where('i.due_date', '>=', $r->input('from'));
        }
        if ($r->filled('until')) {
            $query->where('i.due_date', '<=', $r->input('until'));
        }
        $paid = 'COALESCE(p.paid,0)';
        switch ($r->input('status')) {
            case 'Lunas':
                $query->whereRaw("$paid >= i.amount");
                break;
            case 'Belum Bayar':
                $query->whereRaw("$paid = 0");
                break;
            case 'Pembayaran Sebagian':
                $query->whereRaw("$paid > 0 AND $paid < i.amount");
                break;
            case 'Terlambat':
                $query
                    ->whereRaw("$paid < i.amount")
                    ->where('i.due_date', '<', $today);
                break;
            case 'Jatuh Tempo':
                $query
                    ->whereRaw("$paid < i.amount")
                    ->where('i.due_date', $today);
                break;
            case 'Belum Jatuh Tempo':
                $query
                    ->whereRaw("$paid < i.amount")
                    ->where('i.due_date', '>', $today);
                break;
        }
        $sum = DB::query()
            ->fromSub(clone $query, 'b')
            ->selectRaw(
                'COALESCE(SUM(amount),0) as amount, COALESCE(SUM(paid),0) as paid, COALESCE(SUM(balance),0) as balance, COALESCE(SUM(CASE WHEN due_date < ? THEN balance ELSE 0 END),0) as overdue',
                [$today],
            )
            ->first();
        $sort = [
            'due' => 'i.due_date',
            'name' => 't.name',
            'room' => 'i.room_number',
            'amount' => 'i.amount',
            'balance' => 'balance',
            'period' => 'i.period',
        ];
        $bills = $query
            ->orderBy(
                $sort[$r->input('sort')] ?? 'i.due_date',
                $r->input('dir') === 'desc' ? 'desc' : 'asc',
            )
            ->orderBy('i.id')
            ->simplePaginate(15)
            ->withQueryString();
        return view(
            'billing.index',
            compact('period', 'bills', 'paymentsMode', 'sum', 'today') + [
                'methods' => $this->billing->methods(),
            ],
        );
    }

    public function generate(Request $r)
    {
        $input = $r->validate([
            'period' => 'required|date_format:Y-m|after_or_equal:2000-01',
        ]);
        $n = $this->billing->generate($input['period'], true, $r->user()->id);
        return redirect('/tagihan?period=' . $input['period'])->with(
            'success',
            "$n tagihan baru diterbitkan.",
        );
    }
    public function show(int $invoice)
    {
        $bill = $this->billing->bills()->where('i.id', $invoice)->first();
        abort_unless($bill, 404);
        $transactions = DB::table('payments as p')
            ->join('users as u', 'u.id', '=', 'p.user_id')
            ->leftJoin(
                'payments as rev',
                'rev.reversed_payment_id',
                '=',
                'p.id',
            )
            ->where('p.invoice_id', $invoice)
            ->select('p.*', 'u.name as actor', 'rev.id as reversal')
            ->orderByDesc('p.id')
            ->get();
        return view(
            'billing.show',
            compact('bill', 'transactions') + [
                'methods' => $this->billing->methods(),
                'today' => $this->billing->today()->toDateString(),
            ],
        );
    }
    private function input(Request $r): array
    {
        return $r->validate([
            'request_id' => 'required|uuid',
            'amount' => 'required|integer|min:1|max:999999999999',
            'method' => ['required', Rule::in($this->billing->methods())],
            'paid_at' =>
                'required|date_format:Y-m-d|before_or_equal:' .
                $this->billing->today()->toDateString(),
            'note' => 'nullable|string|max:500',
            'reason' => 'sometimes|required|string|max:400',
        ]);
    }
    public function pay(Request $r, int $invoice)
    {
        $this->billing->record($invoice, $this->input($r), $r->user()->id);
        return redirect("/tagihan/$invoice")->with(
            'success',
            'Pembayaran berhasil dicatat.',
        );
    }
    public function revise(Request $r, int $invoice, int $payment)
    {
        $r->validate(['reason' => 'required|string|max:400']);
        $this->billing->record(
            $invoice,
            $this->input($r),
            $r->user()->id,
            $payment,
        );
        return redirect("/tagihan/$invoice")->with(
            'success',
            'Koreksi tersimpan beserta riwayat transaksi asli.',
        );
    }
    public function reverse(Request $r, int $invoice, int $payment)
    {
        $input = $r->validate([
            'request_id' => 'required|uuid',
            'reason' => 'required|string|max:400',
        ]);
        $this->billing->record(
            $invoice,
            $input,
            $r->user()->id,
            $payment,
            true,
        );
        return redirect("/tagihan/$invoice")->with(
            'success',
            'Pembatalan dicatat sebagai transaksi pembalik.',
        );
    }
    public function due(Request $r, int $invoice)
    {
        $input = $r->validate(['due_date' => 'required|date_format:Y-m-d']);
        DB::transaction(function () use ($r, $invoice, $input) {
            $bill = DB::table('invoices')
                ->where('id', $invoice)
                ->lockForUpdate()
                ->first();
            abort_unless($bill, 404);
            DB::table('invoices')
                ->where('id', $invoice)
                ->update([
                    'due_date' => $input['due_date'],
                    'updated_at' => now(),
                ]);
            $this->billing->audit(
                $r->user()->id,
                "Tagihan #$invoice: ubah jatuh tempo {$bill->due_date} menjadi {$input['due_date']}.",
            );
        }, 3);
        return back()->with('success', 'Tanggal jatuh tempo diperbarui.');
    }
    public function receipt(int $payment)
    {
        $receipt = DB::table('payments as p')
            ->join('invoices as i', 'i.id', '=', 'p.invoice_id')
            ->join('tenants as t', 't.id', '=', 'i.tenant_id')
            ->join('users as u', 'u.id', '=', 'p.user_id')
            ->leftJoin(
                'payments as rev',
                'rev.reversed_payment_id',
                '=',
                'p.id',
            )
            ->where('p.id', $payment)
            ->select(
                'p.*',
                'i.room_number',
                'i.period',
                't.name',
                'u.name as actor',
                'rev.id as reversal',
            )
            ->first();
        abort_unless($receipt, 404);
        return view(
            'billing.receipt',
            compact('receipt') + [
                'kos' => $this->billing->setting(
                    'kos_name',
                    'Kos Griya Adem',
                ),
            ],
        );
    }
}
