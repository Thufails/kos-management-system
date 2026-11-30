<?php

namespace App\Console\Commands;

use App\Models\User;
use App\Support\AccountAudit;
use Illuminate\Console\Command;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Validator;

class InitialKosAdmin extends Command
{
    protected $signature = 'kos:admin';
    protected $description = 'Siapkan akun Super Admin pertama pada terminal server.';

    public function handle(): int
    {
        if (
            User::where('role', 'Super Admin')->where('active', true)->exists()
        ) {
            $this->error(
                'Super Admin sudah tersedia. Gunakan menu Manajemen Pengguna.',
            );
            return self::FAILURE;
        }
        $name = trim((string) $this->ask('Nama lengkap'));
        $email = strtolower(trim((string) $this->ask('Alamat email')));
        $password = (string) $this->secret('Kata sandi (minimal 12 karakter)');
        $confirmation = (string) $this->secret('Ulangi kata sandi');
        $validator = Validator::make(
            compact('name', 'email', 'password') + [
                'password_confirmation' => $confirmation,
            ],
            [
                'name' => 'required|string|max:120',
                'email' => 'required|email|max:254|unique:users,email',
                'password' => 'required|string|min:12|max:72|confirmed',
            ],
        );
        if ($validator->fails()) {
            $this->error(
                'Periksa nama, email unik, dan konfirmasi kata sandi.',
            );
            return self::FAILURE;
        }
        $created = DB::transaction(function () use ($name, $email, $password) {
            DB::table('roles')
                ->where('name', 'Super Admin')
                ->lockForUpdate()
                ->first();
            if (
                User::where('role', 'Super Admin')
                    ->where('active', true)
                    ->exists()
            ) {
                return false;
            }
            $user = (new User())->forceFill(
                compact('name', 'email', 'password') + [
                    'role' => 'Super Admin',
                    'active' => true,
                    'email_verified_at' => now(),
                ],
            );
            $user->save();
            AccountAudit::write(
                $user->id,
                "Konfigurasi Super Admin pertama #{$user->id}.",
            );
            return true;
        }, 3);
        $this->line(
            $created
                ? 'Super Admin siap digunakan.'
                : 'Super Admin telah dibuat.',
        );
        return $created ? self::SUCCESS : self::FAILURE;
    }
}
