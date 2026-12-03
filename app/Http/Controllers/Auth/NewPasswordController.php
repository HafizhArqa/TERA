<?php

namespace App\Http\Controllers\Auth;

use App\Http\Controllers\Controller;
use App\Http\Requests\Auth\ResetPasswordRequest;
use App\Models\User;
use Illuminate\Auth\Events\PasswordReset;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Password;
use Illuminate\Support\Facades\Schema;
use Illuminate\Support\Str;
use Illuminate\Validation\ValidationException;
use Illuminate\View\View;

class NewPasswordController extends Controller
{
    /**
     * Display the password reset view.
     */
    public function create(Request $request): View
    {
        $resolvedEmail = $request->query('email') ?: session('password_reset_email', '');
        if ($resolvedEmail !== '') {
            session(['password_reset_email' => $resolvedEmail]);
        }

        return view('auth.reset-password', [
            'request'       => $request,
            'resolvedEmail' => $resolvedEmail,
        ]);
    }

    /**
     * Handle an incoming new password request.
     *
     * @throws ValidationException
     */
    public function store(ResetPasswordRequest $request): RedirectResponse
    {
        $request->validated();

        // Simpan password baru ke database secara langsung & putus sesi lama pengguna
        $status = Password::reset(
            $request->only('email', 'password', 'password_confirmation', 'token'),
            function (User $user) use ($request) {
                $updates = [
                    'password'       => Hash::make($request->password),
                    'remember_token' => Str::random(60),
                ];
                if (Schema::hasColumn('users', 'failed_login_attempts')) {
                    $updates['failed_login_attempts'] = 0;
                }
                if (Schema::hasColumn('users', 'login_locked_until')) {
                    $updates['login_locked_until'] = null;
                }
                if (Schema::hasColumn('users', 'lockout_count')) {
                    $updates['lockout_count'] = 0;
                }
                $user->forceFill($updates)->save();

                if (Schema::hasTable('sessions')) {
                    DB::table('sessions')->where('user_id', $user->id_user)->delete();
                }

                event(new PasswordReset($user));
            }
        );

        if ($status == Password::PASSWORD_RESET) {
            session()->forget('password_reset_email');
        }

        $messages = [
            Password::PASSWORD_RESET => 'Your password has been reset successfully! Please log in with your new password.',
            Password::INVALID_USER => 'That email address is not registered in TERA.',
            Password::INVALID_TOKEN => 'This password reset link or token is invalid or has expired.',
            Password::RESET_THROTTLED => 'Please wait a moment before trying again.',
        ];

        return $status == Password::PASSWORD_RESET
                    ? redirect()->route('login')->with('status', $messages[$status] ?? __($status))
                    : back()->withInput($request->only('email'))
                        ->withErrors(['email' => $messages[$status] ?? __($status)]);
    }
}
