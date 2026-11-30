<?php

namespace App\Http\Controllers;

use App\Models\User;
use App\Support\AccountAudit;
use App\Support\AccountMail;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;
use Illuminate\Validation\Rule;
use Illuminate\Validation\ValidationException;

class TeamController
{
    public function index(Request $request)
    {
        $query = User::query()->orderBy('name');
        if ($request->filled('q') && is_string($request->query('q'))) {
            $term = '%' . $request->query('q') . '%';
            $query->where(
                fn($q) => $q
                    ->where('name', 'like', $term)
                    ->orWhere('email', 'like', $term),
            );
        }
        $users = $query->paginate(15)->withQueryString();
        $permissions = DB::table('role_permissions as rp')
            ->join('roles as r', 'r.id', '=', 'rp.role_id')
            ->join('permissions as p', 'p.id', '=', 'rp.permission_id')
            ->orderBy('p.id')
            ->get(['r.name as role', 'p.name as permission'])
            ->groupBy('role');
        $invites = DB::table('account_invitations')
            ->where('expires_at', '>', now())
            ->orderByDesc('id')
            ->paginate(15, ['email', 'role', 'expires_at'], 'undangan')
            ->withQueryString();
        return view(
            'accounts.team',
            compact('users', 'permissions', 'invites'),
        );
    }

    public function invite(Request $request)
    {
        if (is_string($request->input('email'))) {
            $request->merge([
                'email' => strtolower(trim($request->input('email'))),
            ]);
        }
        $data = $request->validate([
            'email' => 'required|email|max:254',
            'role' => ['required', Rule::in(User::ROLES)],
        ]);
        if (!AccountMail::ready()) {
            throw ValidationException::withMessages([
                'email' =>
                    'Atur layanan email pada server sebelum mengundang pengguna.',
            ]);
        }
        AccountMail::useConfiguredHost();
        DB::transaction(function () use ($request, $data) {
            if (
                User::whereEmail($data['email'])
                    ->where('active', true)
                    ->exists()
            ) {
                throw ValidationException::withMessages([
                    'email' => 'Pengguna ini sudah aktif.',
                ]);
            }
            $token = Str::random(64);
            DB::table('account_invitations')->updateOrInsert(
                ['email' => $data['email']],
                [
                    'token_hash' => hash('sha256', $token),
                    'role' => $data['role'],
                    'invited_by' => $request->user()->id,
                    'expires_at' => now()->addDays(3),
                    'created_at' => now(),
                    'updated_at' => now(),
                ],
            );
            $link = route('invite.accept', ['token' => $token]);
            AccountMail::deliver(
                $data['email'],
                'Undangan mengelola kos',
                "Anda diundang sebagai {$data['role']}. Atur akun melalui tautan ini dalam 3 hari:\n\n" .
                    $link,
            );
            AccountAudit::write(
                $request->user()->id,
                "Mengundang {$data['email']} sebagai {$data['role']}.",
            );
        });
        return back()->with('status', 'Undangan telah dikirim.');
    }

    public function update(Request $request, User $user)
    {
        $data = $request->validate([
            'name' => 'required|string|max:120',
            'role' => ['required', Rule::in(User::ROLES)],
            'active' => 'required|boolean',
        ]);
        DB::transaction(function () use ($request, $user, $data) {
            DB::table('roles')
                ->where('name', 'Super Admin')
                ->lockForUpdate()
                ->first();
            $actor = User::lockForUpdate()->findOrFail($request->user()->id);
            abort_unless($actor->active && $actor->role === 'Super Admin', 403);
            $target = User::lockForUpdate()->findOrFail($user->id);
            if (
                $request->boolean('active') &&
                !$target->email_verified_at &&
                !$target->active
            ) {
                throw ValidationException::withMessages([
                    'active' =>
                        'Pengguna harus memverifikasi alamat email terlebih dahulu.',
                ]);
            }
            if (
                $target->active &&
                $target->role === 'Super Admin' &&
                (!$request->boolean('active') ||
                    $data['role'] !== 'Super Admin') &&
                !User::where('id', '!=', $target->id)
                    ->where('role', 'Super Admin')
                    ->where('active', true)
                    ->exists()
            ) {
                throw ValidationException::withMessages([
                    'role' => 'Minimal satu Super Admin harus tetap aktif.',
                ]);
            }
            $before =
                $target->role .
                ' / ' .
                ($target->active ? 'aktif' : 'nonaktif') .
                ' / ' .
                $target->name;
            $target->forceFill($data);
            $changedAccess = $target->isDirty(['active', 'role']);
            if ($changedAccess) {
                $target->remember_token = Str::random(60);
            }
            $target->save();
            if ($changedAccess) {
                AccountAudit::revokeSessions($target->id);
                DB::table('account_invitations')
                    ->where('email', $target->email)
                    ->delete();
                DB::table('account_invitations')
                    ->where('invited_by', $target->id)
                    ->delete();
            }
            $after =
                $target->role .
                ' / ' .
                ($target->active ? 'aktif' : 'nonaktif') .
                ' / ' .
                $target->name;
            AccountAudit::write(
                $actor->id,
                "Mengubah pengguna #{$target->id} dari {$before} menjadi {$after}.",
            );
        }, 3);
        return redirect('/pengguna')->with('status', 'Akun diperbarui.');
    }
}
