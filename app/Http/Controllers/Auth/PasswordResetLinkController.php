<?php

namespace App\Http\Controllers\Auth;

use App\Http\Controllers\Controller;
use App\Http\Requests\Auth\SendPasswordResetOtpRequest;
use App\Mail\OtpMail;
use App\Models\User;
use App\Services\SchemaCompatibilityService;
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
        SchemaCompatibilityService::ensureUsersLockoutColumns();

        $cleanEmail = $request->validated()['email'];

        // Cek apakah email terdaftar di sistem (case-insensitive)
        $user = User::whereRaw('LOWER(email) = ?', [$cleanEmail])->first();

        // Jika admin memasukkan email pemulihan PT (pt.utama@ymail.com), arahkan otomatis ke akun Admin
        if (!$user) {
            $recoveryEmail = strtolower(trim((string) config('tera.admin_recovery_email', 'pt.utama@ymail.com')));
            if ($recoveryEmail !== '' && $cleanEmail === $recoveryEmail) {
                $user = User::whereRaw('LOWER(role) = ?', ['admin'])->orderBy('id_user')->first();
            }
        }

        if (!$user) {
            return back()
                ->withInput($request->only('email'))
                ->withErrors(['email' => "Email address \"{$cleanEmail}\" is not registered in TERA."]);
        }

        $targetEmail = strtolower(trim((string) $user->email));
        $deliveryEmail = $user->resolvePasswordResetDeliveryEmail();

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

        // Kirim OTP via email (untuk Admin @tera.com otomatis dirutekan ke email PT pt.utama@ymail.com)
        try {
            Mail::to($deliveryEmail)->send(new OtpMail($otp, $targetEmail));
        } catch (\Throwable $e) {
            Log::error('Gagal mengirim email OTP reset password', [
                'account_email'  => $targetEmail,
                'delivery_email' => $deliveryEmail,
                'error'          => $e->getMessage(),
            ]);
            DB::table('password_otp_codes')
                ->whereRaw('LOWER(email) = ?', [$targetEmail])
                ->where('type', 'password_reset')
                ->delete();
            return back()
                ->withInput($request->only('email'))
                ->withErrors(['email' => 'Failed to send verification email. Please try again shortly.']);
        }

        $statusMessage = $deliveryEmail !== $targetEmail
            ? 'Kode OTP reset password akun Admin telah dikirim ke email pemulihan PT (' . User::maskEmailForDisplay($deliveryEmail) . '). Silakan periksa kotak masuk.'
            : 'Kode OTP telah dikirim ke email Anda. Silakan periksa kotak masuk.';

        // Redirect ke halaman verifikasi OTP
        return redirect()->route('otp.verify.form', ['email' => $targetEmail])
            ->with('status', $statusMessage);
    }
}
