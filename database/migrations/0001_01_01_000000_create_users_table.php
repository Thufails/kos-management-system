<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration {
    public function up(): void
    {
        Schema::create('roles', function (Blueprint $table) {
            $table->id();
            $table->string('name')->unique();
        });
        Schema::create('permissions', function (Blueprint $table) {
            $table->id();
            $table->string('name')->unique();
        });
        Schema::create('role_permissions', function (Blueprint $table) {
            $table->foreignId('role_id')->constrained();
            $table->foreignId('permission_id')->constrained();
            $table->primary(['role_id', 'permission_id']);
        });
        Schema::create('users', function (Blueprint $table) {
            $table->id();
            $table->string('name');
            $table->string('email')->unique();
            $table->timestamp('email_verified_at')->nullable();
            $table->string('password');
            $table->string('role')->default('Viewer');
            $table->foreign('role')->references('name')->on('roles');
            $table->boolean('active')->default(false);
            $table->rememberToken();
            $table->timestamps();
        });
        Schema::create('user_roles', function (Blueprint $table) {
            $table->foreignId('user_id')->primary()->constrained();
            $table->foreignId('role_id')->constrained();
        });
        Schema::create('password_reset_tokens', function (Blueprint $table) {
            $table->string('email')->primary();
            $table->string('token');
            $table->timestamp('created_at')->nullable();
        });
        Schema::create('sessions', function (Blueprint $table) {
            $table->string('id')->primary();
            $table->unsignedBigInteger('user_id')->nullable()->index();
            $table->string('ip_address', 45)->nullable();
            $table->text('user_agent')->nullable();
            $table->longText('payload');
            $table->integer('last_activity')->index();
        });
        Schema::create('account_invitations', function (Blueprint $table) {
            $table->id();
            $table->string('email')->unique();
            $table->string('role');
            $table->foreign('role')->references('name')->on('roles');
            $table->char('token_hash', 64)->unique();
            $table->foreignId('invited_by')->constrained('users');
            $table->timestamp('expires_at');
            $table->timestamps();
        });
        $matrix = [
            'Super Admin' => [
                'Lihat operasional',
                'Kelola kamar dan penghuni',
                'Catat pembayaran',
                'Unduh laporan',
                'Kelola sistem dan pengguna',
            ],
            'Pengelola' => [
                'Lihat operasional',
                'Kelola kamar dan penghuni',
                'Catat pembayaran',
                'Unduh laporan',
            ],
            'Viewer' => ['Lihat operasional'],
        ];
        foreach ($matrix as $name => $permissions) {
            $role = DB::table('roles')->insertGetId(['name' => $name]);
            foreach ($permissions as $permission) {
                DB::table('permissions')->insertOrIgnore([
                    'name' => $permission,
                ]);
                DB::table('role_permissions')->insert([
                    'role_id' => $role,
                    'permission_id' => DB::table('permissions')
                        ->where('name', $permission)
                        ->value('id'),
                ]);
            }
        }
    }

    public function down(): void
    {
        foreach (
            [
                'account_invitations',
                'sessions',
                'password_reset_tokens',
                'user_roles',
                'users',
                'role_permissions',
                'permissions',
                'roles',
            ]
            as $table
        ) {
            Schema::dropIfExists($table);
        }
    }
};
