<?php

namespace App\Http\Middleware;

use Closure;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;

class RoleAccess
{
    public function handle(Request $request, Closure $next, string ...$roles)
    {
        $user = $request->user();
        if (!$user || !$user->active) {
            Auth::logout();
            $request->session()->invalidate();
            $request->session()->regenerateToken();
            return redirect()
                ->route('login')
                ->withErrors(['email' => 'Silakan masuk dengan akun aktif.']);
        }
        abort_if(
            $roles && !in_array($user->role, $roles, true),
            403,
            'Anda tidak memiliki izin untuk tindakan ini.',
        );
        return $next($request);
    }
}
