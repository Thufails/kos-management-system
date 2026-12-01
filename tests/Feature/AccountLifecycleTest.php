<?php

namespace Tests\Feature;

use App\Models\User;
use App\Notifications\ResetKosPassword;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Mail;
use Illuminate\Support\Facades\Notification;
use Illuminate\Support\Facades\URL;
use Tests\TestCase;

class AccountLifecycleTest extends TestCase
{
    use RefreshDatabase;
    public function test_registration_invitation_reset_and_revocation(): void
    {
        $admin = (new User())->forceFill([
            'email' => 'pemilik@example.test',
            'name' => 'Pemilik',
            'password' => 'contoh-admin-123',
            'role' => 'Super Admin',
            'active' => true,
            'email_verified_at' => now(),
        ]);
        $admin->save();
        $password = [
            'password' => 'contoh-akun-123',
            'password_confirmation' => 'contoh-akun-123',
        ];
        $this->get('/daftar')->assertOk();
        $this->post(
            '/daftar',
            $password + ['name' => 'Uji', 'email' => 'uji@example.test'],
        )->assertSessionHasNoErrors()->assertRedirect('/login');
        $pending = User::whereEmail('uji@example.test')->firstOrFail();
        $this->assertSame('Viewer', $pending->role);
        $this->assertFalse($pending->active);
        $this->get('/daftar')->assertOk();
        $this->post('/login', [
            'email' => $pending->email,
            'password' => $password['password'],
        ])->assertSessionHasErrors('email');
        $verify = URL::temporarySignedRoute(
            'accounts.verify',
            now()->addHour(),
            ['id' => $pending->id, 'hash' => sha1($pending->email)],
        );
        $this->get($verify)->assertOk();
        $this->post($verify, $password)->assertSessionHasNoErrors();
        $this->actingAs($admin)
            ->post('/pengguna/' . $pending->id, [
                'name' => 'Uji',
                'active' => 1,
                'role' => 'Pengelola',
            ])
            ->assertRedirect();
        $this->post('/pengguna/undang', [
            'email' => 'diundang@example.test',
            'role' => 'Viewer',
        ])->assertSessionHasNoErrors();
        $mail = Mail::mailer()
            ->getSymfonyTransport()
            ->messages()
            ->last()
            ->getOriginalMessage()
            ->getTextBody();
        $this->assertSame(
            1,
            preg_match(
                '~https?://[^\s]+/undangan/[A-Za-z0-9]+~',
                $mail,
                $links,
            ),
        );
        $this->post('/logout');
        $this->get($links[0])->assertOk();
        $this->post(
            $links[0],
            $password + ['name' => 'Tamu'],
        )->assertSessionHasNoErrors();
        $this->assertDatabaseHas('users', [
            'email' => 'diundang@example.test',
            'role' => 'Viewer',
            'active' => 1,
        ]);
        $this->get($links[0])->assertStatus(410);
        Notification::fake();
        $this->withoutExceptionHandling();
        $this->post('/lupa-kata-sandi', [
            'email' => $pending->email,
        ])->assertSessionHasNoErrors();
        $token = Notification::sent($pending, ResetKosPassword::class)->first()
            ->token;
        $this->post('/atur-kata-sandi', [
            'token' => $token,
            'email' => $pending->email,
            'password' => 'kata-sandi-baru-123',
            'password_confirmation' => 'kata-sandi-baru-123',
        ])->assertSessionHasNoErrors();
        $this->assertTrue(
            Hash::check('kata-sandi-baru-123', $pending->fresh()->password),
        );
    }
}
