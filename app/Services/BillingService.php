<?php
namespace App\Services;

use Carbon\CarbonImmutable;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;
use Illuminate\Validation\ValidationException;

class BillingService
{
    public function today(): CarbonImmutable
    {
        return CarbonImmutable::today('Asia/Jakarta');
    }

    public function setting(string $key, mixed $default): mixed
    {
        return DB::table('settings')->where('key', $key)->value('value') ??
            $default;
    }

    public function methods(): array
    {
        $configured = json_decode(
            (string) $this->setting('payment_methods', '[]'),
            true,
        );
        return is_array($configured) && count($configured)
            ? array_values($configured)
            : ['Tunai', 'Transfer', 'Lainnya'];
    }

    public function generate(
        string $period,
        bool $manual = true,
        ?int $actor = null,
    ): int {
        $month = CarbonImmutable::createFromFormat(
            '!Y-m',
            $period,
            'Asia/Jakarta',
        );
        $now = $this->today();
        if ($period > $now->format('Y-m')) {
            $this->reject(
                'period',
                'Pilih periode berjalan atau periode sebelumnya.',
            );
        }
        $day = max(
            1,
            min((int) $this->setting('billing_day', 1), $month->daysInMonth),
        );
        $issue = $month->day($day);
        if (!$manual && $issue->greaterThan($now)) {
            return 0;
        }
        $end = min($month->endOfMonth()->toDateString(), $now->toDateString());
        $defaultDue = (int) $this->setting('due_day', 10);
        $rows = DB::table('room_occupancies as o')
            ->join('rooms as r', 'r.id', '=', 'o.room_id')
            ->join('tenants as t', 't.id', '=', 'o.tenant_id')
            ->where('o.start_date', '<=', $end)
            ->where(
                fn($q) => $q
                    ->whereNull('o.end_date')
                    ->orWhere('o.end_date', '>', $month->toDateString()),
            )
            ->where(
                fn($q) => $q
                    ->whereNull('o.end_date')
                    ->orWhereColumn('o.end_date', '>', 'o.start_date'),
            )
            ->whereNotExists(
                fn($q) => $q
                    ->selectRaw('1')
                    ->from('invoices as i')
                    ->whereColumn('i.tenant_id', 'o.tenant_id')
                    ->where('i.period', $period),
            )
            ->orderBy('o.start_date')
            ->orderBy('o.id')
            ->get([
                'o.tenant_id',
                'o.room_id',
                'o.start_date',
                'o.end_date',
                'r.number',
                'r.type',
                'r.rate',
                't.due_day',
            ]);
        $count = 0;
        foreach ($rows->groupBy('tenant_id') as $stays) {
            $ref = min($issue->toDateString(), $end);
            $stay =
                $stays->first(
                    fn($s) => $s->start_date <= $ref &&
                        (!$s->end_date || $s->end_date > $ref),
                ) ??
                ($stays->first(fn($s) => $s->start_date >= $ref) ??
                    $stays->last());
            $effective = max($month->toDateString(), $stay->start_date, $ref);
            if ($stay->end_date) {
                $effective = min(
                    $effective,
                    CarbonImmutable::parse($stay->end_date)
                        ->subDay()
                        ->toDateString(),
                );
            }
            $due = $month
                ->day(
                    max(
                        1,
                        min(
                            (int) ($stay->due_day ?: $defaultDue),
                            $month->daysInMonth,
                        ),
                    ),
                )
                ->toDateString();
            $rate =
                DB::table('room_rate_history')
                    ->where('room_id', $stay->room_id)
                    ->where('effective_date', '<=', $effective)
                    ->orderByDesc('effective_date')
                    ->orderByDesc('id')
                    ->value('rate') ?? $stay->rate;
            $count += DB::transaction(function () use (
                $stay,
                $period,
                $rate,
                $due,
                $effective,
                $actor,
            ) {
                $created = DB::table('invoices')->insertOrIgnore([
                    'tenant_id' => $stay->tenant_id,
                    'room_id' => $stay->room_id,
                    'room_number' => $stay->number,
                    'room_type' => $stay->type,
                    'amount' => $rate,
                    'period' => $period,
                    'due_date' => max($effective, $due),
                    'created_at' => now(),
                    'updated_at' => now(),
                ]);
                if ($created) {
                    $this->audit(
                        $actor,
                        "Terbitkan tagihan {$period} untuk penghuni #{$stay->tenant_id}, kamar {$stay->number}, Rp{$rate}.",
                    );
                }
                return $created;
            }, 3);
        }
        return $count;
    }

    public function bills()
    {
        $invoiceIds = DB::table('invoices')->select('id');
        $totals = DB::table('payments')
            ->whereIn('invoice_id', $invoiceIds)
            ->groupBy('invoice_id')
            ->selectRaw(
                'invoice_id, SUM(amount) as paid, MAX(paid_at) as last_payment',
            );
        return DB::table('invoices as i')
            ->join('tenants as t', 't.id', '=', 'i.tenant_id')
            ->leftJoinSub(
                $totals,
                'p',
                fn($j) => $j->on('p.invoice_id', '=', 'i.id'),
            )
            ->select('i.*', 't.name', 'p.last_payment')
            ->selectRaw(
                'COALESCE(p.paid,0) as paid, i.amount - COALESCE(p.paid,0) as balance',
            );
    }

    public function record(
        int $invoiceId,
        array $input,
        int $actor,
        ?int $originalId = null,
        bool $cancel = false,
    ): int {
        return DB::transaction(function () use (
            $invoiceId,
            $input,
            $actor,
            $originalId,
            $cancel,
        ) {
            // Acquire a write lock before reading the balance.
            DB::table('invoices')
                ->where('id', $invoiceId)
                ->update(['updated_at' => DB::raw('updated_at')]);
            $bill = DB::table('invoices')
                ->where('id', $invoiceId)
                ->lockForUpdate()
                ->first();
            abort_unless($bill, 404);
            $existing = DB::table('payments')
                ->where('request_id', $input['request_id'])
                ->first();
            if ($existing) {
                if (
                    $existing->invoice_id != $invoiceId ||
                    $existing->user_id != $actor
                ) {
                    $this->reject(
                        'request_id',
                        'Identitas transaksi sudah digunakan.',
                    );
                }
                return $existing->id;
            }
            $paid = (int) DB::table('payments')
                ->where('invoice_id', $invoiceId)
                ->sum('amount');
            $original = $originalId
                ? DB::table('payments')
                    ->where('id', $originalId)
                    ->where('invoice_id', $invoiceId)
                    ->first()
                : null;
            if (
                $originalId &&
                (!$original ||
                    $original->amount <= 0 ||
                    DB::table('payments')
                        ->where('reversed_payment_id', $originalId)
                        ->exists())
            ) {
                $this->reject(
                    'amount',
                    'Transaksi ini sudah dikoreksi atau dibatalkan.',
                );
            }
            $available =
                (int) $bill->amount - $paid + (int) ($original->amount ?? 0);
            if (
                !$cancel &&
                ((int) $input['amount'] < 1 ||
                    (int) $input['amount'] > $available)
            ) {
                $this->reject(
                    'amount',
                    'Nominal harus positif dan tidak boleh melebihi saldo tagihan.',
                );
            }
            if (
                !$cancel &&
                !$originalId &&
                $this->setting('partial_payments', '1') == '0' &&
                (int) $input['amount'] !== $available
            ) {
                $this->reject(
                    'amount',
                    'Pembayaran harus sebesar sisa tagihan sesuai pengaturan kos.',
                );
            }
            if ($original) {
                $id = DB::table('payments')->insertGetId([
                    'invoice_id' => $invoiceId,
                    'request_id' => $cancel
                        ? $input['request_id']
                        : (string) Str::uuid(),
                    'amount' => -$original->amount,
                    'paid_at' => $cancel
                        ? $this->today()->toDateString()
                        : $original->paid_at,
                    'method' => $original->method,
                    'note' =>
                        ($cancel ? 'Pembatalan' : 'Koreksi') .
                        ' #' .
                        $originalId .
                        ': ' .
                        mb_substr($input['reason'], 0, 400),
                    'reversed_payment_id' => $originalId,
                    'user_id' => $actor,
                    'created_at' => now(),
                    'updated_at' => now(),
                ]);
                $this->audit(
                    $actor,
                    "Balikkan transaksi #{$originalId}, tagihan #{$invoiceId}, nominal Rp{$original->amount}. Alasan: " .
                        $input['reason'],
                );
                if ($cancel) {
                    return $id;
                }
            }
            $id = DB::table('payments')->insertGetId([
                'invoice_id' => $invoiceId,
                'request_id' => $input['request_id'],
                'amount' => (int) $input['amount'],
                'paid_at' => $input['paid_at'],
                'method' => $input['method'],
                'note' => $input['note'] ?? null,
                'user_id' => $actor,
                'created_at' => now(),
                'updated_at' => now(),
            ]);
            $this->audit(
                $actor,
                ($original
                    ? "Pengganti transaksi #{$originalId}."
                    : 'Pembayaran baru.') .
                    " Transaksi #{$id} untuk tagihan #{$invoiceId}, Rp{$input['amount']} ({$input['method']}, {$input['paid_at']}).",
            );
            return $id;
        }, 5);
    }

    public function audit(?int $actor, string $description): void
    {
        DB::table('activity_logs')->insert([
            'user_id' => $actor,
            'description' => $description,
            'created_at' => now(),
        ]);
    }
    private function reject(string $field, string $message): never
    {
        throw ValidationException::withMessages([$field => $message]);
    }
}
