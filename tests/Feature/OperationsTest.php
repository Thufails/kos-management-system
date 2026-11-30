<?php

namespace Tests\Feature;

use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;
use Tests\TestCase;

class OperationsTest extends TestCase
{
    use RefreshDatabase;

    private function admin(): User
    {
        $user = (new User())->forceFill([
            'name' => 'Ibu Uji',
            'email' => 'ibu@example.test',
            'password' => 'passphrase-kos-test',
            'role' => 'Super Admin',
            'active' => true,
            'email_verified_at' => now(),
        ]);
        $user->save();
        return $user;
    }

    public function test_operational_workflow_and_historical_balances(): void
    {
        $this->withoutExceptionHandling();
        $this->actingAs($this->admin());
        $this->assertDatabaseCount('rooms', 22);
        $this->assertSame(
            2,
            DB::table('rooms')
                ->where(['type' => 'AC', 'rate' => 1200000])
                ->count(),
        );
        $this->assertSame(
            20,
            DB::table('rooms')
                ->where([
                    'type' => 'Non-AC',
                    'rate' => 650000,
                    'status' => 'Kosong',
                ])
                ->count(),
        );
        $room = DB::table('rooms')->where('number', '03')->first();
        $today = today()->toDateString();
        $start = today()->startOfMonth()->toDateString();
        foreach (
            [
                '/',
                '/kamar',
                '/penghuni',
                '/tagihan',
                '/pembayaran',
                '/laporan',
                '/profil',
                '/pengguna',
                '/aktivitas',
                '/pengaturan',
                '/backup',
                '/kamar/tambah',
                '/penghuni/tambah',
            ]
            as $url
        ) {
            $this->get($url)->assertOk();
        }
        $this->post('/penghuni', [
            'name' => 'Ayu Uji',
            'phone' => '08123456',
            'room_id' => $room->id,
            'start_date' => $start,
        ])->assertRedirect('/penghuni/1');
        $this->post('/tagihan/terbitkan', [
            'period' => today()->format('Y-m'),
        ])->assertRedirect();
        $this->assertDatabaseCount('invoices', 1);
        $this->assertDatabaseHas('invoices', ['id' => 1, 'amount' => 650000]);
        $this->put('/kamar/' . $room->id, [
            'number' => '03',
            'type' => 'Non-AC',
            'rate' => 690000,
            'status' => 'Terisi',
        ])->assertRedirect();
        $this->assertDatabaseHas('invoices', ['amount' => 650000]);
        $this->put('/penghuni/1', [
            'name' => 'Ayu Uji',
            'phone' => '081234567',
            'due_day' => 25,
        ])->assertRedirect();
        $this->withExceptionHandling();
        $this->post('/penghuni', [
            'name' => 'Lain',
            'phone' => '08123456',
            'room_id' => $room->id,
            'start_date' => $start,
        ])->assertSessionHasErrors('room_id');
        $input = [
            'method' => 'Transfer',
            'paid_at' => $today,
            'request_id' => (string) Str::uuid(),
            'amount' => 300000,
        ];
        $this->post('/tagihan/1/bayar', $input)->assertSessionHasNoErrors();
        $this->post('/tagihan/1/bayar', $input)->assertSessionHasNoErrors();
        $this->assertDatabaseCount('payments', 1);
        $input['request_id'] = (string) Str::uuid();
        $input['amount'] = 400000;
        $this->post('/tagihan/1/bayar', $input)->assertSessionHasErrors(
            'amount',
        );
        $input['amount'] = 200000;
        $this->post('/tagihan/1/bayar', $input)->assertSessionHasNoErrors();
        $input['request_id'] = (string) Str::uuid();
        $input['amount'] = 150000;
        $this->post('/tagihan/1/bayar', $input)->assertSessionHasNoErrors();
        $this->assertEquals(650000, DB::table('payments')->sum('amount'));
        $this->withoutExceptionHandling();
        foreach (
            [
                '/',
                '/kamar/3',
                '/kamar/3/edit',
                '/penghuni/1',
                '/penghuni/1/edit',
                '/tagihan/1',
                '/bukti/1',
                '/pembayaran',
                '/tagihan',
            ]
            as $url
        ) {
            $this->get($url)->assertOk();
        }
        $this->get('/tagihan/1')->assertSee('Lunas');
        $this->post('/tagihan/1/pembayaran/3/batalkan', [
            'request_id' => (string) Str::uuid(),
            'reason' => 'Pembatalan uji',
        ])->assertRedirect();
        $this->assertEquals(500000, DB::table('payments')->sum('amount'));
        $this->post('/tagihan/1/pembayaran/2/koreksi', [
            'request_id' => (string) Str::uuid(),
            'amount' => 100000,
            'method' => 'Tunai',
            'paid_at' => $today,
            'reason' => 'Salah nominal',
        ])->assertRedirect();
        $this->assertEquals(400000, DB::table('payments')->sum('amount'));
        $this->post('/penghuni/1/pindah', [
            'room_id' => 4,
            'date' => $today,
        ])->assertRedirect();
        $this->assertDatabaseHas('rooms', ['id' => 3, 'status' => 'Kosong']);
        $this->assertDatabaseHas('rooms', ['id' => 4, 'status' => 'Terisi']);
        $this->post('/penghuni/1/keluar', ['date' => $today])->assertRedirect();
        $this->assertDatabaseHas('tenants', ['id' => 1, 'end_date' => $today]);
        $this->assertDatabaseCount('room_occupancies', 2);
        $this->assertDatabaseCount('payments', 6);
    }

    public function test_authentication_and_authorization(): void
    {
        $admin = $this->admin();
        $this->get('/')->assertRedirect('/login');
        foreach (
            ['/login', '/daftar', '/lupa-kata-sandi', '/atur-kata-sandi/uji']
            as $url
        ) {
            $this->get($url)->assertOk();
        }
        $this->post('/login', [
            'email' => $admin->email,
            'password' => 'passphrase-kos-test',
        ])->assertRedirect('/');
        $this->assertAuthenticatedAs($admin);
        $this->post('/pengguna/' . $admin->id, [
            'name' => $admin->name,
            'role' => 'Viewer',
            'active' => 1,
        ])->assertSessionHasErrors('role');
        $this->post('/logout')->assertRedirect('/login');
        $this->assertGuest();
        $viewer = (new User())->forceFill([
            'name' => 'Baca',
            'email' => 'viewer@example.test',
            'password' => 'viewer-test-secret',
            'role' => 'Viewer',
            'active' => true,
        ]);
        $viewer->save();
        $this->actingAs($viewer);
        $this->get('/kamar')->assertOk();
        foreach (
            ['/backup', '/pengguna', '/kamar/tambah', '/laporan']
            as $url
        ) {
            $this->get($url)->assertForbidden();
        }
        $this->post('/tagihan/1/bayar')->assertForbidden();
        $viewer->active = false;
        $viewer->save();
        $this->get('/kamar')->assertRedirect('/login');
    }
}
