<?php

namespace App\Http\Controllers\Auth;

use App\Http\Controllers\Controller;
use App\Http\Requests\Auth\VerifyOtpRequest;
use App\Mail\RegisterOtpMail;
use App\Models\User;
use App\Services\AccountSyncPurgeService;
use Illuminate\Auth\Events\Registered;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\Mail;
use Illuminate\View\View;

class RegisterOtpVerificationController extends Controller
{
    private const MAX_OTP_ATTEMPTS = 5;

    public function __construct(
        private readonly AccountSyncPurgeService $accountSyncService
    ) {}

    /**
     * Tampilkan halaman verifikasi OTP register.
     */
    public function show(Request $request): View
    {
        $email = strtolower(trim((string) ($request->query('email') ?: session('register_otp_email', ''))));
        if ($email) {
            session(['register_otp_email' => $email]);
        }

        return view('auth.verify-register-otp', [
            'email' => $email,
        ]);
    }

    /**
     * Verifikasi OTP dan buat akun jika valid.
     */
    public function verify(VerifyOtpRequest $request): RedirectResponse
    {
        $validated = $request->validated();
        $email = $validated['email'];

        $record = DB::table('password_otp_codes')
            ->whereRaw('LOWER(email) = ?', [$email])
            ->where('type', 'register')
            ->orderByDesc('id')
            ->first();

        // Record OTP tidak ditemukan
        if (!$record) {
            return back()
                ->withInput($request->only('email'))
                ->withErrors(['otp' => 'Kode OTP tidak valid atau sudah kedaluwarsa. Silakan minta kode baru.']);
        }

        // OTP sudah expired
        if (now()->isAfter($record->expires_at)) {
            DB::table('password_otp_codes')->where('id', $record->id)->delete();
            return back()
                ->withInput($request->only('email'))
                ->withErrors(['otp' => 'Kode OTP sudah kedaluwarsa. Silakan daftar ulang atau kirim ulang kode.']);
        }

        // Verifikasi hash OTP (mendukung fallback kompatibilitas OTP lama 6 digit)
        $inputOtp = trim((string) $request->otp);
        $storedOtp = (string) $record->otp;
        $isOtpValid = strlen($storedOtp) > 10
            ? Hash::check($inputOtp, $storedOtp)
            : hash_equals($storedOtp, $inputOtp);

        if (!$isOtpValid) {
            $attempts = ((int) ($record->attempts ?? 0)) + 1;
            if ($attempts >= self::MAX_OTP_ATTEMPTS) {
                DB::table('password_otp_codes')->where('id', $record->id)->delete();
                return redirect()->route('register')
                    ->withErrors(['email' => 'Terlalu banyak percobaan OTP gagal. Demi keamanan, kode dibatalkan — silakan daftar ulang.']);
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

        // OTP valid — bersihkan data sisa/yatim jika email pernah dihapus, lalu buat akun + profil pelanggan baru yang bersih
        $data = json_decode($record->payload, true);
        $cleanEmail = strtolower(trim((string) ($data['email'] ?? $request->email)));
        $cleanUsername = trim((string) ($data['username'] ?? ''));

        if (User::whereRaw('LOWER(email) = ?', [$cleanEmail])->exists() || User::where('username', $cleanUsername)->exists()) {
            DB::table('password_otp_codes')->where('id', $record->id)->delete();
            return redirect()->route('register')
                ->withErrors(['email' => 'Email atau username sudah terdaftar. Silakan login atau gunakan data lain.']);
        }

        $user = DB::transaction(function () use ($record, $data, $cleanEmail, $cleanUsername) {
            DB::table('password_otp_codes')->where('id', $record->id)->delete();

            // Pastikan 100% tidak ada sisa data lama/yatim dari akun sebelumnya yang pernah dihapus
            $this->accountSyncService->purgeOrphanedDataByEmail($cleanEmail);

            // Buat akun user baru
            $newUser = User::create([
                'nama'     => $data['nama'],
                'username' => $cleanUsername,
                'email'    => $cleanEmail,
                'password' => $data['password'], // sudah di-hash sebelumnya
                'role'     => 'Pelanggan',
            ]);

            // Buat entitas Pelanggan baru yang bersih & terisolasi agar langsung tersinkronisasi dengan Admin
            $this->accountSyncService->createFreshPelangganForUser($newUser);

            return $newUser;
        });

        // Hapus sisa session lama di browser agar akun baru benar-benar bersih
        session()->forget([
            'register_otp_email',
            'client_active_pelanggan_id',
            'client_active_user_id',
            'cart',
            'cart_durasi_default',
        ]);

        event(new Registered($user));
        Auth::login($user);
        $request->session()->regenerate();

        return redirect()->route('pelanggan.dashboard')
            ->with('status', 'Akun berhasil dibuat! Selamat datang di TERA.');
    }

    /**
     * Kirim ulang OTP register.
     */
    public function resend(Request $request): RedirectResponse
    {
        $email = strtolower(trim((string) ($request->input('email') ?: session('register_otp_email'))));
        if (!$email) {
            return redirect()->route('register')
                ->withErrors(['email' => 'Sesi pendaftaran tidak ditemukan. Silakan daftar ulang.']);
        }

        $record = DB::table('password_otp_codes')
            ->whereRaw('LOWER(email) = ?', [$email])
            ->where('type', 'register')
            ->first();

        if (!$record) {
            return redirect()->route('register')
                ->withErrors(['email' => 'Sesi pendaftaran tidak ditemukan. Silakan daftar ulang.']);
        }

        // Generate OTP baru dan simpan dalam bentuk hash
        $otp = str_pad((string) random_int(0, 999999), 6, '0', STR_PAD_LEFT);
        $payload = json_decode($record->payload, true);

        DB::table('password_otp_codes')
            ->where('id', $record->id)
            ->update([
                'otp'        => Hash::make($otp),
                'attempts'   => 0,
                'expires_at' => now()->addMinutes(10),
                'updated_at' => now(),
            ]);

        session(['register_otp_email' => $email]);

        try {
            Mail::to($email)->send(new RegisterOtpMail($otp, $payload['nama'] ?? 'Pengguna'));
        } catch (\Throwable $e) {
            Log::error('Gagal mengirim ulang email OTP registrasi', ['email' => $email, 'error' => $e->getMessage()]);
            return back()->withErrors(['email' => 'Gagal mengirim ulang kode OTP. Silakan coba beberapa saat lagi atau hubungi Admin TERA.']);
        }

        return redirect()->route('register.otp.form', ['email' => $email])
            ->with('status', 'Kode OTP baru telah dikirim ke email Anda.');
    }
}
