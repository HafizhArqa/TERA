<?php

namespace App\Http\Controllers\Auth;

use App\Http\Controllers\Controller;
use App\Http\Requests\Auth\VerifyOtpRequest;
use App\Mail\OtpMail;
use App\Models\User;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\Mail;
use Illuminate\View\View;

class OtpVerificationController extends Controller
{
    private const MAX_OTP_ATTEMPTS = 5;

    /**
     * Tampilkan form input OTP.
     */
    public function show(Request $request): View
    {
        $email = strtolower(trim((string) ($request->query('email') ?: session('otp_email', ''))));
        if ($email) {
            session(['otp_email' => $email]);
        }

        $deliveryDisplay = $email;
        $isRoutedRecovery = false;

        if ($email !== '') {
            $user = User::whereRaw('LOWER(email) = ?', [$email])->first();
            if ($user) {
                $deliveryEmail = $user->resolvePasswordResetDeliveryEmail();
                if ($deliveryEmail !== strtolower(trim((string) $user->email))) {
                    $isRoutedRecovery = true;
                    $deliveryDisplay = User::maskEmailForDisplay($deliveryEmail);
                }
            }
        }

        return view('auth.verify-otp', [
            'email'            => $email,
            'deliveryDisplay'  => $deliveryDisplay,
            'isRoutedRecovery' => $isRoutedRecovery,
        ]);
    }

    /**
     * Verifikasi kode OTP yang diinput user.
     */
    public function verify(VerifyOtpRequest $request): RedirectResponse
    {
        $validated = $request->validated();
        $email = $validated['email'];

        $record = DB::table('password_otp_codes')
            ->whereRaw('LOWER(email) = ?', [$email])
            ->where('type', 'password_reset')
            ->orderByDesc('id')
            ->first();

        // OTP tidak ditemukan
        if (!$record) {
            return back()
                ->withInput($request->only('email'))
                ->withErrors(['otp' => 'Kode OTP tidak valid atau sudah kedaluwarsa. Silakan minta kode baru.']);
        }

        // OTP expired
        if (now()->isAfter($record->expires_at)) {
            DB::table('password_otp_codes')->where('id', $record->id)->delete();
            return back()
                ->withInput($request->only('email'))
                ->withErrors(['otp' => 'Kode OTP sudah kedaluwarsa. Silakan minta kode baru.']);
        }

        // Verifikasi hash OTP (dengan fallback kompatibilitas OTP lama 6 digit)
        $inputOtp  = trim((string) $request->otp);
        $storedOtp = (string) $record->otp;
        $isOtpValid = strlen($storedOtp) > 10
            ? Hash::check($inputOtp, $storedOtp)
            : hash_equals($storedOtp, $inputOtp);

        if (!$isOtpValid) {
            $attempts = ((int) ($record->attempts ?? 0)) + 1;
            if ($attempts >= self::MAX_OTP_ATTEMPTS) {
                DB::table('password_otp_codes')->where('id', $record->id)->delete();
                return redirect()->route('password.request')
                    ->withErrors(['email' => 'Terlalu banyak percobaan OTP gagal. Demi keamanan, kode dibatalkan — silakan minta kode OTP baru.']);
            }
            DB::table('password_otp_codes')->where('id', $record->id)->update([
                'attempts'   => $attempts,
                'updated_at' => now(),
            ]);
            $sisa = self::MAX_OTP_ATTEMPTS - $attempts;
            return back()
                ->withInput($request->only('email'))
                ->withErrors(['otp' => "Kode OTP tidak valid. Sisa percobaan: {$sisa} kali."]);
        }

        // OTP valid -> generate reset token Laravel & simpan fallback email agar aman walau halaman direfresh
        $user = \App\Models\User::whereRaw('LOWER(email) = ?', [$email])->first();
        if (!$user) {
            DB::table('password_otp_codes')->where('id', $record->id)->delete();
            return redirect()->route('password.request')
                ->withErrors(['email' => 'Akun dengan email tersebut tidak ditemukan.']);
        }

        DB::table('password_otp_codes')->where('id', $record->id)->delete();
        session()->forget('otp_email');
        session(['password_reset_email' => $user->email]);

        $token = app('auth.password.broker')->createToken($user);

        return redirect()->route('password.reset', ['token' => $token, 'email' => $user->email])
            ->withInput(['email' => $user->email]);
    }

    /**
     * Kirim ulang OTP reset password.
     */
    public function resend(Request $request): RedirectResponse
    {
        $email = $request->input('email') ?: session('otp_email');
        if (!$email) {
            return redirect()->route('password.request')
                ->withErrors(['email' => 'Sesi verifikasi telah berakhir. Silakan masukkan email Anda kembali.']);
        }

        $cleanEmail = strtolower(trim((string) $email));
        $user = User::whereRaw('LOWER(email) = ?', [$cleanEmail])->first();

        if (!$user) {
            $recoveryEmail = strtolower(trim((string) config('tera.admin_recovery_email', 'pt.utama@ymail.com')));
            if ($recoveryEmail !== '' && $cleanEmail === $recoveryEmail) {
                $user = User::whereRaw('LOWER(role) = ?', ['admin'])->orderBy('id_user')->first();
            }
        }

        if (!$user) {
            return redirect()->route('password.request')
                ->withErrors(['email' => "Alamat email \"{$cleanEmail}\" belum terdaftar di database TERA."]);
        }
        $email = strtolower(trim((string) $user->email));
        $deliveryEmail = $user->resolvePasswordResetDeliveryEmail();

        // Generate OTP baru
        $otp = str_pad((string) random_int(0, 999999), 6, '0', STR_PAD_LEFT);

        // Hapus OTP reset password lama, simpan hash OTP baru
        DB::table('password_otp_codes')
            ->whereRaw('LOWER(email) = ?', [$email])
            ->where('type', 'password_reset')
            ->delete();
        DB::table('password_otp_codes')->insert([
            'email'      => $email,
            'type'       => 'password_reset',
            'otp'        => Hash::make($otp),
            'attempts'   => 0,
            'payload'    => null,
            'expires_at' => now()->addMinutes(10),
            'created_at' => now(),
            'updated_at' => now(),
        ]);

        session(['otp_email' => $email]);

        try {
            Mail::to($deliveryEmail)->send(new OtpMail($otp, $email));
        } catch (\Throwable $e) {
            Log::error('Gagal mengirim ulang email OTP reset password', [
                'account_email'  => $email,
                'delivery_email' => $deliveryEmail,
                'error'          => $e->getMessage(),
            ]);
            return back()->withErrors(['email' => 'Gagal mengirim ulang kode OTP. Silakan coba beberapa saat lagi atau hubungi Admin TERA.']);
        }

        $statusMessage = $deliveryEmail !== $email
            ? 'Kode OTP baru telah dikirim ke email pemulihan PT (' . User::maskEmailForDisplay($deliveryEmail) . ').'
            : 'Kode OTP baru telah dikirim ke email Anda.';

        return redirect()->route('otp.verify.form', ['email' => $email])
            ->with('status', $statusMessage);
    }
}
