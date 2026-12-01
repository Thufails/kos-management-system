<?php

namespace App\Http\Controllers;

use App\Models\User;
use App\Support\AccountAudit;
use App\Support\AccountMail;
use Illuminate\Auth\Events\PasswordReset;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Password;
use Illuminate\Support\Facades\URL;
use Illuminate\Support\Str;
use Illuminate\Validation\ValidationException;

class AccountController
{
    public function loginForm()
    {
        return view('accounts.login', [
            'canRegister' => !User::query()->exists(),
        ]);
    }
    public function registerForm()
    {
        if (User::query()->exists()) {
            return redirect('/login')->with(
                'status',
                'Pendaftaran pengelola pertama sudah selesai. Silakan masuk.',
            );
        }

        return view('accounts.register');
    }
    public function forgotForm()
    {
        return view('accounts.forgot');
    }
    public function profile()
    {
        return view('accounts.profile');
    }

    private function normalizeEmail(Request $request): void
    {
        $email = $request->input('email');
        if (is_string($email)) {
            $request->merge(['email' => strtolower(trim($email))]);
        }
    }

    public function login(Request $request)
    {
        $this->normalizeEmail($request);
        $data = $request->validate([
            'email' => 'required|email|max:254',
            'password' => 'required|string',
        ]);
        if (
            !Auth::attempt(
                $data + ['active' => true],
                $request->boolean('remember'),
            )
        ) {
            throw ValidationException::withMessages([
                'email' =>
                    'Email atau kata sandi tidak sesuai, atau akun belum aktif.',
            ]);
        }
        $request->session()->regenerate();
        AccountAudit::write(Auth::id(), 'Masuk ke aplikasi.');
        return redirect()->intended('/');
    }

    public function logout(Request $request)
    {
        AccountAudit::write(Auth::id(), 'Keluar dari aplikasi.');
        Auth::logout();
        $request->session()->invalidate();
        $request->session()->regenerateToken();
        return redirect('/login');
    }

    public function register(Request $request)
    {
        $this->normalizeEmail($request);
        $data = $request->validate([
            'name' => 'required|string|max:120',
            'email' => 'required|email|max:254',
            'password' => 'required|string|min:8|max:72|confirmed',
        ]);
        $user = DB::transaction(function () use ($data) {
            // Serialize first-account setup so two simultaneous registrations cannot both pass.
            DB::table('roles')
                ->where('name', 'Pengelola')
                ->lockForUpdate()
                ->first();
            if (User::query()->exists()) {
                throw ValidationException::withMessages([
                    'email' =>
                        'Akun pengelola pertama sudah dibuat. Silakan masuk.',
                ]);
            }

            $user = (new User())->forceFill(
                $data + [
                    'role' => 'Pengelola',
                    'active' => true,
                    'email_verified_at' => now(),
                ],
            );
            $user->save();
            AccountAudit::write(
                $user->id,
                "Membuat akun pengelola pertama #{$user->id}.",
            );

            return $user;
        }, 3);

        Auth::login($user);
        $request->session()->regenerate();
        AccountAudit::write(
            $user->id,
            'Masuk setelah membuat akun pengelola pertama.',
        );

        return redirect('/');
    }

    public function verify(Request $request, int $id, string $hash)
    {
        $user = User::findOrFail($id);
        abort_unless(hash_equals(sha1($user->email), $hash), 403);
        if (!$user->email_verified_at) {
            return view('accounts.verify', ['email' => $user->email]);
        }
        return redirect('/login')->with('status', 'Email sudah terverifikasi.');
    }

    public function confirmEmail(Request $request, int $id, string $hash)
    {
        $data = $request->validate([
            'password' => 'required|string|min:12|max:72|confirmed',
        ]);
        DB::transaction(function () use ($data, $hash, $id) {
            $user = User::lockForUpdate()->findOrFail($id);
            abort_unless(hash_equals(sha1($user->email), $hash), 403);
            abort_if(
                $user->email_verified_at || $user->active,
                410,
                'Alamat email sudah diverifikasi.',
            );
            $user
                ->forceFill([
                    'password' => $data['password'],
                    'email_verified_at' => now(),
                ])
                ->save();
            AccountAudit::write(
                $id,
                "Verifikasi alamat email pengguna #{$id}.",
            );
        }, 3);
        return redirect('/login')->with(
            'status',
            'Email terverifikasi. Tunggu persetujuan Super Admin sebelum masuk.',
        );
    }

    public function inviteForm(string $token)
    {
        $invitation = DB::table('account_invitations')
            ->where('token_hash', hash('sha256', $token))
            ->where('expires_at', '>', now())
            ->first();
        abort_unless(
            $invitation,
            410,
            'Undangan telah digunakan atau kedaluwarsa.',
        );
        return view('accounts.invited', compact('invitation', 'token'));
    }

    public function accept(Request $request, string $token)
    {
        $data = $request->validate([
            'name' => 'required|string|max:120',
            'password' => 'required|string|min:12|max:72|confirmed',
        ]);
        DB::transaction(function () use ($token, $data) {
            $invite = DB::table('account_invitations')
                ->where('token_hash', hash('sha256', $token))
                ->where('expires_at', '>', now())
                ->lockForUpdate()
                ->first();
            abort_unless(
                $invite,
                410,
                'Undangan telah digunakan atau kedaluwarsa.',
            );
            $sender = User::lockForUpdate()->find($invite->invited_by);
            abort_unless(
                $sender?->active && $sender->role === 'Super Admin',
                410,
                'Pengundang sudah tidak berwenang.',
            );
            $user =
                User::whereEmail($invite->email)->lockForUpdate()->first() ??
                new User();
            abort_if($user->exists && $user->active, 409, 'Akun sudah aktif.');
            $user
                ->forceFill(
                    $data + [
                        'email' => $invite->email,
                        'role' => $invite->role,
                        'active' => true,
                        'email_verified_at' => now(),
                        'remember_token' => Str::random(60),
                    ],
                )
                ->save();
            AccountAudit::revokeSessions($user->id);
            DB::table('password_reset_tokens')
                ->where('email', $user->email)
                ->delete();
            DB::table('account_invitations')
                ->where('id', $invite->id)
                ->delete();
            AccountAudit::write(
                $user->id,
                "Undangan diterima untuk pengguna #{$user->id} sebagai {$user->role}.",
            );
        }, 3);
        return redirect('/login')->with('status', 'Akun aktif. Silakan masuk.');
    }

    public function forgot(Request $request)
    {
        $this->normalizeEmail($request);
        $data = $request->validate(['email' => 'required|email|max:254']);
        if (!AccountMail::ready()) {
            throw ValidationException::withMessages([
                'email' =>
                    'Pengiriman email belum dikonfigurasi. Hubungi Super Admin.',
            ]);
        }
        AccountMail::useConfiguredHost();
        Password::sendResetLink($data);
        return back()->with(
            'status',
            'Jika email terdaftar, tautan untuk mengatur kata sandi akan dikirim.',
        );
    }

    public function resetForm(Request $request, string $token)
    {
        return view('accounts.reset', [
            'email' => $request->query('email'),
            'token' => $token,
        ]);
    }

    public function reset(Request $request)
    {
        $this->normalizeEmail($request);
        $data = $request->validate([
            'email' => 'required|email|max:254',
            'token' => 'required|string',
            'password' => 'required|string|min:12|max:72|confirmed',
        ]);
        $result = DB::transaction(
            fn() => Password::reset(
                $data + [
                    'password_confirmation' => $request->input(
                        'password_confirmation',
                    ),
                ],
                function (User $user, string $password) {
                    $user
                        ->forceFill([
                            'password' => $password,
                            'remember_token' => Str::random(60),
                            'email_verified_at' => now(),
                        ])
                        ->save();
                    AccountAudit::revokeSessions($user->id);
                    AccountAudit::write(
                        $user->id,
                        "Atur ulang kata sandi melalui email pengguna #{$user->id}.",
                    );
                    event(new PasswordReset($user));
                },
            ),
        );
        if ($result !== Password::PASSWORD_RESET) {
            throw ValidationException::withMessages([
                'email' => 'Tautan tidak berlaku. Minta tautan baru.',
            ]);
        }
        return redirect('/login')->with(
            'status',
            'Kata sandi diperbarui. Akun baru memerlukan persetujuan Super Admin.',
        );
    }

    public function updateProfile(Request $request)
    {
        $data = $request->validate(['name' => 'required|string|max:120']);
        DB::transaction(function () use ($request, $data) {
            $request->user()->update($data);
            AccountAudit::write(Auth::id(), 'Memperbarui nama profil.');
        });
        return back()->with('status', 'Profil diperbarui.');
    }

    public function changePassword(Request $request)
    {
        $data = $request->validate([
            'current_password' => 'required|current_password',
            'password' =>
                'required|string|min:12|max:72|confirmed|different:current_password',
        ]);
        DB::transaction(function () use ($request, $data) {
            $user = $request->user();
            $user
                ->forceFill([
                    'password' => $data['password'],
                    'remember_token' => Str::random(60),
                ])
                ->save();
            AccountAudit::revokeSessions(
                $user->id,
                $request->session()->getId(),
            );
            DB::table('password_reset_tokens')
                ->where('email', $user->email)
                ->delete();
            AccountAudit::write($user->id, 'Mengubah kata sandi profil.');
        });
        $request->session()->regenerate();
        return back()->with('status', 'Kata sandi diperbarui.');
    }
}
