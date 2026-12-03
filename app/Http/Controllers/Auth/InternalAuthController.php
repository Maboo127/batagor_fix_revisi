<?php

namespace App\Http\Controllers\Auth;

use App\Http\Controllers\Controller;
use App\Models\AuditLog;
use App\Models\Role;
use App\Models\User;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Hash;
use Illuminate\View\View;

class InternalAuthController extends Controller
{
    public function showOwnerLogin(): View|RedirectResponse
    {
        if (Auth::check() && Auth::user()?->is_active) {
            if (Auth::user()?->isOwner()) {
                return redirect()->route('owner.dashboard');
            }
}

        return view('auth.login', [
            'portal' => 'owner',
            'title' => 'Login Pemilik (Owner)',
            'subtitle' => 'Portal eksklusif Pemilik Batagor & Siomay Pak No.',
            'postRoute' => route('owner.login.submit'),
        ]);
    }

    public function loginOwner(Request $request): RedirectResponse
    {
        return $this->attemptLogin($request, Role::OWNER, 'owner.module');
    }

    public function logout(Request $request): RedirectResponse
    {
        $user = Auth::user();
        $redirectRoute = 'owner.login';

        if ($user !== null) {
            AuditLog::record(
                action: 'auth.logout',
                description: "{$user->name} keluar dari dashboard.",
                auditable: $user,
                actor: $user,
            );
        }

        Auth::logout();
        $request->session()->invalidate();
        $request->session()->regenerateToken();

        return redirect()->route($redirectRoute)->with('status', 'Anda berhasil keluar dari sistem.');
    }

    protected function attemptLogin(Request $request, string $expectedRole, string $redirectRoute): RedirectResponse
    {
        $validated = $request->validate([
            'identity' => ['required', 'string', 'max:150'],
            'password' => ['required', 'string'],
        ], [
            'identity.required' => 'Username atau email wajib diisi.',
            'password.required' => 'Kata sandi wajib diisi.',
        ]);

        $identity = trim($validated['identity']);

        $user = User::query()
            ->with('role')
            ->where(function ($query) use ($identity): void {
                $query->where('username', $identity);
            })
            ->first();

        if ($user === null || ! Hash::check($validated['password'], $user->password)) {
            return back()
                ->withInput($request->only('identity', 'remember'))
                ->withErrors(['identity' => 'Username atau kata sandi tidak valid.']);
        }

        if (! $user->is_active) {
            return back()
                ->withInput($request->only('identity', 'remember'))
                ->withErrors(['identity' => 'Akun Anda sedang nonaktif. Hubungi Pemilik usaha.']);
        }

        if ($user->role?->name !== $expectedRole) {
            $targetPortal = 'Pemilik';

            return back()
                ->withInput($request->only('identity', 'remember'))
                ->withErrors(['identity' => "Akun ini tidak memiliki akses ke portal {$targetPortal}."]);
        }

        Auth::login($user, $request->boolean('remember'));
        $request->session()->regenerate();

        $user->forceFill(['last_login_at' => now()])->save();

        AuditLog::record(
            action: 'auth.login',
            description: "{$user->name} ({$expectedRole}) berhasil masuk.",
            auditable: $user,
            actor: $user,
        );

        return redirect()->intended(route($redirectRoute, ['module' => 'orders']));
    }
}
