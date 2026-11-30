<?php

namespace App\Http\Controllers;

use Carbon\CarbonImmutable;
use Illuminate\Http\Request;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\Rule;
use PhpOffice\PhpSpreadsheet\Cell\Coordinate;
use PhpOffice\PhpSpreadsheet\Cell\DataType;
use PhpOffice\PhpSpreadsheet\Shared\Date;
use PhpOffice\PhpSpreadsheet\Spreadsheet;
use PhpOffice\PhpSpreadsheet\Style\Fill;
use PhpOffice\PhpSpreadsheet\Worksheet\Worksheet;
use PhpOffice\PhpSpreadsheet\Writer\Xlsx;

class ReportController extends Controller
{
    private const REPORTS = [
        'penghuni' => ['Data Penghuni', 'Data_Penghuni'],
        'pembayaran' => ['Pembayaran Bulanan', 'Pembayaran_Bulanan'],
        'keuangan' => ['Laporan Keuangan', 'Laporan_Keuangan'],
        'transaksi' => ['Riwayat Transaksi', 'Riwayat_Transaksi'],
    ];

    public function index()
    {
        return view('reports', ['reports' => self::REPORTS]);
    }

    public function export(Request $request)
    {
        $f = $request->validate([
            'laporan' => ['required', Rule::in(array_keys(self::REPORTS))],
            'bulan' => ['required', 'date_format:Y-m'],
            'dari' => ['nullable', 'date_format:Y-m-d'],
            'sampai' => ['nullable', 'date_format:Y-m-d'],
            'nama' => ['nullable', 'string', 'max:120'],
            'tipe' => ['nullable', Rule::in(['AC', 'Non-AC'])],
            'status' => [
                'nullable',
                Rule::in([
                    'Lunas',
                    'Pembayaran Sebagian',
                    'Belum Bayar',
                    'Terlambat',
                ]),
            ],
        ]);
        $period = CarbonImmutable::createFromFormat(
            '!Y-m',
            $f['bulan'],
            'Asia/Jakarta',
        );
        $from = $f['dari'] ?? $period->toDateString();
        $through = $f['sampai'] ?? $period->endOfMonth()->toDateString();
        if ($through < $from) {
            throw \Illuminate\Validation\ValidationException::withMessages([
                'sampai' =>
                    'Akhir rentang harus sama atau sesudah awal rentang.',
            ]);
        }
        $kind = $f['laporan'];
        $book = new Spreadsheet();
        $book
            ->getProperties()
            ->setCreator('Kos Griya Adem')
            ->setTitle(self::REPORTS[$kind][0]);
        $build = function () use ($book, $kind, $from, $through, $f) {
            $periodLabel =
                CarbonImmutable::parse($from)->format('d/m/Y') .
                ' – ' .
                CarbonImmutable::parse($through)->format('d/m/Y');
            if ($kind === 'penghuni') {
                $this->residents(
                    $book->getActiveSheet(),
                    $from,
                    $through,
                    $periodLabel,
                    $f,
                );
                return;
            }

            // Capture each balance as it stood at the end of the report, including reversals.
            $ledger = DB::table('payments')
                ->select('invoice_id')
                ->selectRaw('SUM(amount) AS paid, MAX(paid_at) AS last_payment')
                ->whereDate('paid_at', '<=', $through)
                ->groupBy('invoice_id');
            $base = DB::table('invoices as i')
                ->join('tenants as t', 't.id', '=', 'i.tenant_id')
                ->leftJoinSub(
                    $ledger,
                    'ledger',
                    'ledger.invoice_id',
                    '=',
                    'i.id',
                )
                ->when(
                    $f['tipe'] ?? null,
                    fn($q, $value) => $q->where('i.room_type', $value),
                )
                ->when(
                    $f['nama'] ?? null,
                    fn($q, $value) => $q->where(
                        't.name',
                        'like',
                        '%' . $value . '%',
                    ),
                );
            match ($f['status'] ?? '') {
                'Lunas' => $base->whereRaw(
                    'COALESCE(ledger.paid,0) >= i.amount',
                ),
                'Pembayaran Sebagian' => $base->whereRaw(
                    'COALESCE(ledger.paid,0) > 0 AND ledger.paid < i.amount',
                ),
                'Belum Bayar' => $base->whereRaw('COALESCE(ledger.paid,0) = 0'),
                'Terlambat' => $base
                    ->whereRaw('COALESCE(ledger.paid,0) < i.amount')
                    ->where('i.due_date', '<', $through),
                default => null,
            };
            $bills = (clone $base)
                ->whereBetween('i.period', [
                    substr($from, 0, 7),
                    substr($through, 0, 7),
                ])
                ->select('i.*', 't.name', 'ledger.last_payment')
                ->selectRaw('COALESCE(ledger.paid,0) AS paid')
                ->orderBy('i.period')
                ->orderBy('i.room_number')
                ->get();
            $allPayments = (clone $base)
                ->join('payments as p', 'p.invoice_id', '=', 'i.id')
                ->leftJoin('users as u', 'u.id', '=', 'p.user_id')
                ->select(
                    'p.*',
                    'i.room_number',
                    'i.period',
                    't.name',
                    'u.name as recorder',
                )
                ->whereDate('p.paid_at', '<=', $through)
                ->orderBy('p.paid_at')
                ->orderBy('p.id');
            if ($kind === 'pembayaran') {
                $detail = $allPayments
                    ->whereBetween('i.period', [
                        substr($from, 0, 7),
                        substr($through, 0, 7),
                    ])
                    ->get();
                $byBill = $detail->groupBy('invoice_id');
                $rows = $bills
                    ->values()
                    ->map(
                        fn($b, $n) => [
                            $n + 1,
                            $b->name,
                            (string) $b->room_number,
                            $b->room_type,
                            $b->period,
                            (int) $b->amount,
                            (int) $b->paid,
                            $b->amount - $b->paid,
                            $this->dateValue($b->last_payment),
                            $byBill
                                ->get($b->id, collect())
                                ->pluck('method')
                                ->unique()
                                ->implode(', '),
                            $this->status($b),
                        ],
                    );
                $this->sheet(
                    $book->getActiveSheet(),
                    'Pembayaran',
                    $periodLabel,
                    [
                        'No.',
                        'Nama penghuni',
                        'Nomor kamar',
                        'Tipe kamar',
                        'Periode',
                        'Total tagihan',
                        'Total dibayar',
                        'Sisa tagihan',
                        'Pembayaran terakhir',
                        'Metode pembayaran',
                        'Status pembayaran',
                    ],
                    $rows,
                    [6, 7, 8],
                    [9],
                    [6, 7, 8],
                    11,
                );
                $this->transactions(
                    $book->createSheet(),
                    'Rincian Cicilan',
                    $periodLabel,
                    $detail,
                );
                return;
            }
            $payments = $allPayments
                ->whereDate('p.paid_at', '>=', $from)
                ->get();
            $this->transactions(
                $book->getActiveSheet(),
                $kind === 'keuangan' ? 'Pemasukan' : 'Riwayat Transaksi',
                $periodLabel,
                $payments,
            );
            if ($kind === 'keuangan') {
                $counts = $bills
                    ->groupBy('tenant_id')
                    ->map(function ($rows) {
                        $paid = $rows->sum('paid');
                        return $paid >= $rows->sum('amount')
                            ? 'Lunas'
                            : ($paid > 0
                                ? 'Pembayaran Sebagian'
                                : 'Belum Bayar');
                    })
                    ->countBy();
                $summary = collect([
                    ['Total tagihan periode', $bills->sum('amount'), null],
                    [
                        'Pembayaran diterima dalam rentang',
                        $payments->sum('amount'),
                        null,
                    ],
                    [
                        'Sisa tagihan periode',
                        $bills->sum('amount') - $bills->sum('paid'),
                        null,
                    ],
                    [
                        'Tunggakan melewati jatuh tempo',
                        $bills
                            ->where('due_date', '<', $through)
                            ->sum(fn($b) => $b->amount - $b->paid),
                        null,
                    ],
                    ['Penghuni lunas', null, $counts->get('Lunas', 0)],
                    [
                        'Penghuni belum membayar',
                        null,
                        $counts->get('Belum Bayar', 0),
                    ],
                    [
                        'Penghuni membayar sebagian',
                        null,
                        $counts->get('Pembayaran Sebagian', 0),
                    ],
                ]);
                $this->sheet(
                    $book->createSheet(),
                    'Rekapitulasi',
                    $periodLabel,
                    ['Keterangan', 'Nominal', 'Jumlah penghuni'],
                    $summary,
                    [2],
                );
            }
        };
        DB::transaction($build);
        $book->setActiveSheetIndex(0);
        $filename =
            self::REPORTS[$kind][1] . '_' . $period->format('Ym') . '.xlsx';
        $tmp = tempnam(sys_get_temp_dir(), 'kos-report-');
        try {
            (new Xlsx($book))->save($tmp);
            DB::table('activity_logs')->insert([
                'user_id' => $request->user()->id,
                'description' =>
                    'Ekspor ' .
                    $filename .
                    ' (' .
                    $from .
                    ' s.d. ' .
                    $through .
                    ')',
                'created_at' => now(),
            ]);
            return response()
                ->download($tmp, $filename, [
                    'Content-Type' =>
                        'application/vnd.openxmlformats-officedocument.spreadsheetml.sheet',
                    'Cache-Control' => 'private, no-store',
                ])
                ->deleteFileAfterSend(true);
        } catch (\Throwable $error) {
            @unlink($tmp);
            throw $error;
        } finally {
            $book->disconnectWorksheets();
        }
    }

    private function residents(
        Worksheet $sheet,
        string $from,
        string $through,
        string $label,
        array $f,
    ): void {
        $list = DB::table('room_occupancies as o')
            ->join('rooms as r', 'r.id', '=', 'o.room_id')
            ->join('tenants as t', 't.id', '=', 'o.tenant_id')
            ->whereDate('o.start_date', '<=', $through)
            ->where(
                fn($q) => $q
                    ->whereNull('o.end_date')
                    ->orWhereDate('o.end_date', '>=', $from),
            )
            ->when($f['tipe'] ?? null, fn($q, $v) => $q->where('r.type', $v))
            ->when(
                $f['nama'] ?? null,
                fn($q, $v) => $q->where('t.name', 'like', '%' . $v . '%'),
            )
            ->select(
                't.name',
                't.phone',
                'r.number',
                'r.type',
                'r.rate',
                'o.start_date',
                'o.end_date',
                't.end_date as left_on',
            )
            ->orderBy('r.number')
            ->orderBy('o.start_date')
            ->get();
        $rows = $list
            ->values()
            ->map(
                fn($r, $n) => [
                    $n + 1,
                    $r->name,
                    (string) $r->phone,
                    (string) $r->number,
                    $r->type,
                    (int) $r->rate,
                    $this->dateValue($r->start_date),
                    $this->dateValue($r->end_date),
                    $r->left_on && $r->left_on <= $through
                        ? 'Tidak Aktif'
                        : 'Aktif',
                ],
            );
        $this->sheet(
            $sheet,
            'Data Penghuni',
            $label,
            [
                'No.',
                'Nama penghuni',
                'Nomor HP',
                'Nomor kamar',
                'Tipe kamar',
                'Tarif kamar saat ekspor',
                'Tanggal masuk kamar',
                'Tanggal keluar kamar',
                'Status penghuni',
            ],
            $rows,
            [6],
            [7, 8],
            [],
            9,
            true,
        );
    }

    private function transactions(
        Worksheet $sheet,
        string $title,
        string $period,
        Collection $payments,
    ): void {
        $rows = $payments
            ->values()
            ->map(
                fn($p, $n) => [
                    $n + 1,
                    $this->dateValue($p->paid_at),
                    $p->name,
                    (string) $p->room_number,
                    $p->note ?:
                    ($p->amount < 0
                        ? 'Pembatalan pembayaran'
                        : 'Pembayaran sewa'),
                    (int) $p->amount,
                    $p->method,
                    $p->recorder,
                    (string) $p->id,
                    (string) $p->invoice_id,
                    $p->period,
                ],
            );
        $this->sheet(
            $sheet,
            $title,
            $period,
            [
                'No.',
                'Tanggal transaksi',
                'Nama penghuni',
                'Nomor kamar',
                'Keterangan',
                'Pemasukan',
                'Metode pembayaran',
                'Dicatat oleh',
                'ID transaksi',
                'ID tagihan',
                'Periode tagihan',
            ],
            $rows,
            [6],
            [2],
            [6],
        );
    }

    private function status($bill): string
    {
        return $bill->paid >= $bill->amount
            ? 'Lunas'
            : ($bill->paid > 0
                ? 'Pembayaran Sebagian'
                : 'Belum Bayar');
    }

    private function dateValue($value): ?float
    {
        return $value
            ? Date::dateTimeToExcel(
                CarbonImmutable::parse($value, 'Asia/Jakarta'),
            )
            : null;
    }

    private function sheet(
        Worksheet $s,
        string $title,
        string $period,
        array $headers,
        Collection $rows,
        array $money = [],
        array $dates = [],
        array $totals = [],
        ?int $status = null,
        bool $rowCount = false,
    ): void {
        $s->setTitle($title);
        $last = Coordinate::stringFromColumnIndex(count($headers));
        $s->mergeCells("A1:{$last}1")->setCellValue('A1', $title);
        $s->mergeCells("A2:{$last}2")->setCellValue(
            'A2',
            'Kos Griya Adem  |  ' . $period,
        );
        $s->getRowDimension(1)->setRowHeight(32);
        $s->getRowDimension(4)->setRowHeight(25);
        $s->getStyle("A1:{$last}1")
            ->getFont()
            ->setBold(true)
            ->setSize(19)
            ->getColor()
            ->setARGB('FF124D40');
        $s->fromArray($headers, null, 'A4');
        $s->getStyle("A4:{$last}4")
            ->getFont()
            ->setBold(true)
            ->getColor()
            ->setARGB('FFFFFFFF');
        $s->getStyle("A4:{$last}4")
            ->getFill()
            ->setFillType(Fill::FILL_SOLID)
            ->getStartColor()
            ->setARGB('FF155B49');
        $n = 5;
        foreach ($rows as $row) {
            foreach ($row as $i => $value) {
                if ($value === null) {
                    continue;
                }
                $s->setCellValueExplicit(
                    Coordinate::stringFromColumnIndex($i + 1) . $n,
                    $value,
                    is_int($value) || is_float($value)
                        ? DataType::TYPE_NUMERIC
                        : DataType::TYPE_STRING,
                );
            }
            if ($status) {
                $color = match ($row[$status - 1]) {
                    'Lunas', 'Aktif' => 'FFCCF1DF',
                    'Belum Bayar' => 'FFFFDCDC',
                    'Pembayaran Sebagian' => 'FFFFE8B2',
                    default => 'FFE4E8EA',
                };
                $s->getStyle(Coordinate::stringFromColumnIndex($status) . $n)
                    ->getFill()
                    ->setFillType(Fill::FILL_SOLID)
                    ->getStartColor()
                    ->setARGB($color);
            }
            $n++;
        }
        $bottom = $n - 1;
        $s->setAutoFilter("A4:{$last}{$bottom}")->freezePane('C5');
        $s->setShowGridlines(false);
        if ($totals || $rowCount) {
            $s->setCellValue('A' . $n, $rowCount ? 'Total baris' : 'Total');
            if ($rowCount) {
                $s->setCellValue('B' . $n, $rows->count());
            }
            foreach ($totals as $column) {
                $letter = Coordinate::stringFromColumnIndex($column);
                $s->setCellValue(
                    $letter . $n,
                    $bottom < 5
                        ? 0
                        : "=SUBTOTAL(9,{$letter}5:{$letter}{$bottom})",
                );
            }
            $s->getStyle("A{$n}:{$last}{$n}")
                ->getFont()
                ->setBold(true);
        }
        foreach ($money as $column) {
            $letter = Coordinate::stringFromColumnIndex($column);
            $s->getStyle("{$letter}5:{$letter}{$n}")
                ->getNumberFormat()
                ->setFormatCode('"Rp" #,##0;[Red]("Rp" #,##0);"Rp" 0');
        }
        foreach ($dates as $column) {
            $letter = Coordinate::stringFromColumnIndex($column);
            $s->getStyle("{$letter}5:{$letter}{$n}")
                ->getNumberFormat()
                ->setFormatCode('[$-421]dd mmmm yyyy');
        }
        for ($i = 1; $i <= count($headers); $i++) {
            $s->getColumnDimension(
                Coordinate::stringFromColumnIndex($i),
            )->setAutoSize(true);
        }
    }
}
