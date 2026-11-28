<?php

namespace App\Http\Controllers\Auth;

use App\Http\Controllers\Controller;
use App\Http\Requests\Auth\RegisterRequest;
use App\Mail\RegisterOtpMail;
use App\Models\User;
use Illuminate\Http\RedirectResponse;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\Mail;
use Illuminate\Validation\ValidationException;
use Illuminate\View\View;

class RegisteredUserController extends Controller
{
    /**
     * Display the registration view.
     */
    public function create(): View
    {
        return view('auth.register');
    }

    /**
     * Handle an incoming registration request.
     * Validate data, generate OTP, save pending data, send email OTP.
     *
     * @throws ValidationException
     */
    public function store(RegisterRequest $request): RedirectResponse
    {
        $validated     = $request->validated();
        $cleanNama     = $validated['nama'];
        $cleanUsername = $validated['username'];
        $cleanEmail    = $validated['email'];

        // Cek ganda case-insensitive agar 100% bebas redundansi
        if (User::whereRaw('LOWER(email) = ?', [$cleanEmail])->exists()) {
            return back()
                ->withInput($request->except('password', 'password_confirmation'))
                ->withErrors(['email' => "Email \"{$cleanEmail}\" is already registered in TERA. Please log in using your account."]);
        }

        if (User::whereRaw('LOWER(username) = ?', [strtolower($cleanUsername)])->exists()) {
            return back()
                ->withInput($request->except('password', 'password_confirmation'))
                ->withErrors(['username' => "Username \"{$cleanUsername}\" is already taken. Please choose a different username."]);
        }

        // Generate OTP 6 digit
        $otp = str_pad(random_int(0, 999999), 6, '0', STR_PAD_LEFT);

        // Payload data register (password sudah di-hash)
        $payload = json_encode([
            'nama'     => $request->nama,
            'username' => $request->username,
            'email'    => $request->email,
            'password' => Hash::make($request->password),
        ]);

        // Hapus OTP register lama untuk email ini, simpan hash OTP baru
        DB::table('password_otp_codes')
            ->whereRaw('LOWER(email) = ?', [$cleanEmail])
            ->where('type', 'register')
            ->delete();
        DB::table('password_otp_codes')->insert([
            'email'      => $cleanEmail,
            'type'       => 'register',
            'otp'        => Hash::make($otp),
            'attempts'   => 0,
            'payload'    => $payload,
            'expires_at' => now()->addMinutes(10),
            'created_at' => now(),
            'updated_at' => now(),
        ]);

        // Kirim OTP via email
        try {
            Mail::to($cleanEmail)->send(new RegisterOtpMail($otp, $request->nama));
        } catch (\Throwable $e) {
            Log::error('Gagal mengirim email OTP registrasi', ['email' => $cleanEmail, 'error' => $e->getMessage()]);
            DB::table('password_otp_codes')
                ->whereRaw('LOWER(email) = ?', [$cleanEmail])
                ->where('type', 'register')
                ->delete();
            return back()
                ->withInput($request->except('password', 'password_confirmation'))
                ->withErrors(['email' => 'Failed to send verification email. Please try again shortly.']);
        }

        // Redirect ke halaman verifikasi OTP register
        return redirect()->route('register.otp.form', ['email' => $request->email])
            ->with('status', 'Kode OTP telah dikirim ke email Anda. Silakan periksa kotak masuk atau kotak spam untuk mengaktifkan akun.');
    }
}
