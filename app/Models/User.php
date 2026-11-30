<?php

namespace App\Models;

use App\Notifications\ResetKosPassword;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Foundation\Auth\User as Authenticatable;
use Illuminate\Notifications\Notifiable;
use Illuminate\Support\Facades\DB;

class User extends Authenticatable
{
    use HasFactory, Notifiable;

    public const ROLES = ['Super Admin', 'Pengelola', 'Viewer'];
    protected $fillable = ['name', 'email', 'password'];
    protected $hidden = ['password', 'remember_token'];

    protected function casts(): array
    {
        return [
            'active' => 'boolean',
            'email_verified_at' => 'datetime',
            'password' => 'hashed',
        ];
    }

    protected static function booted(): void
    {
        static::saved(function (self $user) {
            if ($user->wasRecentlyCreated || $user->wasChanged('role')) {
                $role = DB::table('roles')
                    ->where('name', $user->role ?? 'Viewer')
                    ->value('id');
                DB::table('user_roles')->updateOrInsert(
                    ['user_id' => $user->id],
                    ['role_id' => $role],
                );
            }
        });
    }

    public function sendPasswordResetNotification($token): void
    {
        $this->notify(new ResetKosPassword($token));
    }
}
