<?php

namespace App\Http\Middleware;

use Closure;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Symfony\Component\HttpFoundation\Response;

class EnsureRole
{
    public function handle(Request $request, Closure $next, string ...$roles): Response
    {
        $user = $request->user();

        if ($user === null) {
            $loginRoute = $request->is('owner*') ? 'owner.login' : 'admin.login';

            return redirect()->route($loginRoute);
        }

        if (! $user->is_active) {
            $loginRoute = $user->isOwner() ? 'owner.login' : 'admin.login';
            Auth::logout();
            $request->session()->invalidate();
            $request->session()->regenerateToken();

            return redirect()->route($loginRoute)->withErrors([
                'identity' => 'Akun Anda telah dinonaktifkan. Hubungi Pemilik usaha.',
            ]);
        }

        if (! $user->hasRole($roles)) {
            abort(403, 'Anda tidak memiliki hak akses untuk halaman ini.');
        }

        return $next($request);
    }
}
