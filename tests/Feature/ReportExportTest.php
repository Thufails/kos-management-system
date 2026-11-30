<?php

namespace Tests\Feature;

use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;
use PhpOffice\PhpSpreadsheet\IOFactory;
use Tests\TestCase;

class ReportExportTest extends TestCase
{
    use RefreshDatabase;

    public function test_monthly_workbooks_reopen_and_reconcile_with_ledger(): void
    {
        $user = new User();
        $user
            ->forceFill([
                'name' => 'Pengelola uji',
                'email' => 'uji@example.test',
                'password' => bcrypt('uji'),
                'role' => 'Super Admin',
                'active' => true,
            ])
            ->save();
        $this->actingAs($user);
        $room = DB::table('rooms')->where('number', '03')->first();
        $tenant = DB::table('tenants')->insertGetId([
            'name' => '=Nama Uji',
            'phone' => '0812345',
            'start_date' => '2026-11-01',
        ]);
        DB::table('room_occupancies')->insert([
            'tenant_id' => $tenant,
            'room_id' => $room->id,
            'start_date' => '2026-11-01',
        ]);
        $invoice = DB::table('invoices')->insertGetId([
            'tenant_id' => $tenant,
            'room_id' => $room->id,
            'room_number' => '03',
            'room_type' => 'Non-AC',
            'period' => '2026-11',
            'amount' => 650000,
            'due_date' => '2026-11-10',
        ]);
        foreach (
            [
                ['2026-11-01', 300000],
                ['2026-11-15', 200000],
                ['2026-12-01', 150000],
            ]
            as [$day, $amount]
        ) {
            DB::table('payments')->insert([
                'request_id' => (string) Str::uuid(),
                'invoice_id' => $invoice,
                'amount' => $amount,
                'paid_at' => $day,
                'method' => 'Tunai',
                'user_id' => $user->id,
            ]);
        }
        foreach (
            [
                'penghuni' => 'Data_Penghuni',
                'pembayaran' => 'Pembayaran_Bulanan',
                'keuangan' => 'Laporan_Keuangan',
                'transaksi' => 'Riwayat_Transaksi',
            ]
            as $kind => $filename
        ) {
            $response = $this->get(
                '/laporan/export?' .
                    http_build_query([
                        'laporan' => $kind,
                        'bulan' => '2026-11',
                        'tipe' => 'Non-AC',
                        'nama' => 'Nama Uji',
                    ]),
            );
            $response->assertOk()->assertDownload($filename . '_202611.xlsx');
            $path = $response->baseResponse->getFile()->getPathname();
            try {
                $book = IOFactory::load($path);
                $sheet = $book->getActiveSheet();
                $this->assertSame('C5', $sheet->getFreezePane());
                if ($kind === 'penghuni') {
                    $this->assertSame(
                        's',
                        $sheet->getCell('B5')->getDataType(),
                    );
                    $this->assertSame(
                        '0812345',
                        $sheet->getCell('C5')->getValue(),
                    );
                    $this->assertSame('03', $sheet->getCell('D5')->getValue());
                } elseif ($kind === 'pembayaran') {
                    $this->assertSame(
                        650000,
                        $sheet->getCell('F5')->getValue(),
                    );
                    $this->assertSame(
                        500000,
                        $sheet->getCell('G5')->getValue(),
                    );
                    $this->assertSame(
                        150000,
                        $sheet->getCell('H5')->getValue(),
                    );
                    $this->assertSame(
                        'Pembayaran Sebagian',
                        $sheet->getCell('K5')->getValue(),
                    );
                    $this->assertSame(2, $book->getSheetCount());
                    $this->assertEquals(
                        500000,
                        $book->getSheet(1)->getCell('F7')->getCalculatedValue(),
                    );
                } else {
                    $this->assertEquals(
                        500000,
                        $sheet->getCell('F7')->getCalculatedValue(),
                    );
                    if ($kind === 'keuangan') {
                        $this->assertSame(
                            150000,
                            $book->getSheet(1)->getCell('B8')->getValue(),
                        );
                    }
                }
                $book->disconnectWorksheets();
            } finally {
                @unlink($path);
            }
        }
        $this->assertSame(
            4,
            DB::table('activity_logs')
                ->where('description', 'like', 'Ekspor %')
                ->count(),
        );
    }
}
