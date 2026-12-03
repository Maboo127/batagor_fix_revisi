<?php

namespace App\Http\Controllers\Auth;

use App\Http\Controllers\Controller;
use App\Models\AuditLog;
use App\Models\User;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Password;
use Illuminate\Support\Str;
use Illuminate\Validation\Rules\Password as PasswordRule;
use Illuminate\View\View;

class PasswordResetController extends Controller
{
    public function showForgotForm(): View
    {
        return view('auth.forgot-password');
    }

    public function sendResetLink(Request $request): RedirectResponse
    {
        $validated = $request->validate([
            'email' => ['required', 'email'],
        ], [
            'email.required' => 'Email wajib diisi.',
            'email.email' => 'Format email tidak valid.',
        ]);

        $status = Password::broker()->sendResetLink($validated);

        if ($status === Password::RESET_LINK_SENT) {
            return back()->with('status', 'Tautan pengaturan ulang kata sandi telah dikirim ke email Anda.');
        }

        return back()->withInput($request->only('email'))->withErrors([
            'email' => __($status),
        ]);
    }

    public function showResetForm(Request $request, string $token): View
    {
        return view('auth.reset-password', [
            'token' => $token,
            'email' => $request->query('email', ''),
        ]);
    }

    public function resetPassword(Request $request): RedirectResponse
    {
        $validated = $request->validate([
            'token' => ['required', 'string'],
            'email' => ['required', 'email'],
            'password' => ['required', 'confirmed', PasswordRule::min(8)],
        ], [
            'password.confirmed' => 'Konfirmasi kata sandi tidak cocok.',
            'password.min' => 'Kata sandi minimal 8 karakter.',
        ]);

        $targetUser = null;

        $status = Password::broker()->reset(
            $validated,
            function (User $user, string $password) use (&$targetUser): void {
                $user->forceFill([
                    'password' => Hash::make($password),
                    'remember_token' => Str::random(60),
                ])->save();

                $targetUser = $user;
            }
        );

        if ($status === Password::PASSWORD_RESET) {
            if ($targetUser !== null) {
                AuditLog::record(
                    action: 'auth.password_reset',
                    description: "Kata sandi akun {$targetUser->username} diatur ulang.",
                    auditable: $targetUser,
                    actor: $targetUser,
                );
            }

            $loginRoute = $targetUser?->isOwner() ? 'owner.login' : 'admin.login';

            return redirect()->route($loginRoute)->with('status', 'Kata sandi berhasil diperbarui. Silakan login.');
        }

        return back()->withInput($request->only('email'))->withErrors([
            'email' => __($status),
        ]);
    }
}
