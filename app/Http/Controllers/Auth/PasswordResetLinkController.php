<?php

namespace App\Http\Controllers\Auth;

use App\Http\Controllers\Controller;
use App\Http\Requests\Auth\SendPasswordResetOtpRequest;
use App\Mail\OtpMail;
use App\Models\User;
use Illuminate\Http\RedirectResponse;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\Mail;
use Illuminate\View\View;

class PasswordResetLinkController extends Controller
{
    /**
     * Display the password reset link request view.
     */
    public function create(): View
    {
        return view('auth.forgot-password');
    }

    /**
     * Handle an incoming password reset link request.
     * Generate OTP and send via email.
     */
    public function store(SendPasswordResetOtpRequest $request): RedirectResponse
    {
        $cleanEmail = $request->validated()['email'];

        // Cek apakah email terdaftar di sistem (case-insensitive)
        $user = User::whereRaw('LOWER(email) = ?', [$cleanEmail])->first();

        if (!$user) {
            return back()
                ->withInput($request->only('email'))
                ->withErrors(['email' => "Email address \"{$cleanEmail}\" is not registered in TERA."]);
        }

        $targetEmail = strtolower(trim((string) $user->email));

        // Generate OTP 6 digit
        $otp = str_pad((string) random_int(0, 999999), 6, '0', STR_PAD_LEFT);

        // Hapus OTP reset password lama untuk email ini, simpan hash OTP baru
        DB::table('password_otp_codes')
            ->whereRaw('LOWER(email) = ?', [$targetEmail])
            ->where('type', 'password_reset')
            ->delete();
        DB::table('password_otp_codes')->insert([
            'email'      => $targetEmail,
            'type'       => 'password_reset',
            'otp'        => Hash::make($otp),
            'attempts'   => 0,
            'payload'    => null,
            'expires_at' => now()->addMinutes(10),
            'created_at' => now(),
            'updated_at' => now(),
        ]);

        session(['otp_email' => $targetEmail]);

        // Kirim OTP via email
        try {
            Mail::to($targetEmail)->send(new OtpMail($otp, $targetEmail));
        } catch (\Throwable $e) {
            Log::error('Gagal mengirim email OTP reset password', ['email' => $targetEmail, 'error' => $e->getMessage()]);
            DB::table('password_otp_codes')
                ->whereRaw('LOWER(email) = ?', [$targetEmail])
                ->where('type', 'password_reset')
                ->delete();
            return back()
                ->withInput($request->only('email'))
                ->withErrors(['email' => 'Failed to send verification email. Please try again shortly.']);
        }

        // Redirect ke halaman verifikasi OTP
        return redirect()->route('otp.verify.form', ['email' => $targetEmail])
            ->with('status', 'Kode OTP telah dikirim ke email Anda. Silakan periksa kotak masuk.');
    }
}
