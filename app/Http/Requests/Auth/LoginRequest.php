<?php

namespace App\Http\Requests\Auth;

use App\Models\User;
use App\Services\SchemaCompatibilityService;
use Illuminate\Auth\Events\Lockout;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\RateLimiter;
use Illuminate\Support\Facades\Schema;
use Illuminate\Support\Str;
use Illuminate\Validation\ValidationException;

class LoginRequest extends FormRequest
{
    /**
     * Determine if the user is authorized to make this request.
     */
    public function authorize(): bool
    {
        return true;
    }

    /**
     * Get the validation rules that apply to the request.
     *
     * @return array<string, \Illuminate\Contracts\Validation\ValidationRule|array<mixed>|string>
     */
    public function rules(): array
    {
        return [
            'login' => ['required', 'string'],
            'password' => ['required', 'string'],
        ];
    }

    /**
     * Custom validation messages.
     */
    public function messages(): array
    {
        return [
            'login.required' => 'Email address or username is required.',
            'password.required' => 'Password is required.',
        ];
    }

    /**
     * Attempt to authenticate the request's credentials.
     *
     * @throws \Illuminate\Validation\ValidationException
     */
    public function authenticate(): void
    {
        SchemaCompatibilityService::ensureUsersLockoutColumns();

        $this->ensureIsNotRateLimited();

        $login = trim((string) $this->input('login'));
        $loginLower = strtolower($login);
        $isEmail = filter_var($login, FILTER_VALIDATE_EMAIL) !== false;

        // 1. Cek terlebih dahulu apakah email/username terdaftar di database (case-insensitive & bebas spasi berlebih)
        $user = $isEmail
            ? User::whereRaw('LOWER(TRIM(email)) = ?', [$loginLower])->first()
            : User::whereRaw('LOWER(TRIM(username)) = ?', [$loginLower])
                ->orWhereRaw('LOWER(TRIM(email)) = ?', [$loginLower])
                ->first();

        if (! $user) {
            // Rate limit IP+identifier (3x gagal -> jeda 2 jam)
            RateLimiter::hit($this->throttleKey(), 7200);

            throw ValidationException::withMessages([
                'login' => $isEmail
                    ? "Email address \"{$login}\" is not registered in TERA. Please create an account first."
                    : "Username \"{$login}\" is not registered in TERA.",
            ]);
        }

        // 1b. Cek apakah akun sedang dalam masa jeda/kunci sementara (database-backed agar persisten di serverless Vercel)
        $hasLockoutCols = Schema::hasColumn('users', 'login_locked_until')
            && Schema::hasColumn('users', 'failed_login_attempts');

        if ($hasLockoutCols && $user->login_locked_until && $user->login_locked_until->isFuture()) {
            $remainingMinutes = max(1, (int) ceil(now()->diffInSeconds($user->login_locked_until) / 60));
            $remainingLabel = $remainingMinutes >= 60
                ? floor($remainingMinutes / 60) . ' jam' . (($remainingMinutes % 60) > 0 ? ' ' . ($remainingMinutes % 60) . ' menit' : '')
                : $remainingMinutes . ' menit';

            $this->session()->flash('login_show_forgot_password', true);
            $this->session()->flash('login_forgot_email', $user->email);

            throw ValidationException::withMessages([
                'password' => "Akun sementara dikunci karena salah password berulang kali. Coba lagi dalam {$remainingLabel} atau reset melalui Forgot Password.",
            ]);
        }

        // 2. Validasi password akun yang ditemukan (termasuk toleransi spasi tak sengaja di awal/akhir hasil copy-paste)
        $rawPassword = (string) $this->input('password');
        $trimmedPassword = trim($rawPassword);
        $isValidPassword = Hash::check($rawPassword, (string) $user->password)
            || ($trimmedPassword !== $rawPassword && $trimmedPassword !== '' && Hash::check($trimmedPassword, (string) $user->password));

        if (! $isValidPassword) {
            RateLimiter::hit($this->throttleKey(), 7200);

            if ($hasLockoutCols) {
                $attempts = ((int) ($user->failed_login_attempts ?? 0)) + 1;

                if ($attempts >= 3) {
                    $newLockoutCount = Schema::hasColumn('users', 'lockout_count')
                        ? (((int) ($user->lockout_count ?? 0)) + 1)
                        : 1;

                    // Lockout 1: jeda 2 jam (rentang 1-3 jam); Lockout berulang (>=2): jeda 24 jam (1 hari)
                    $lockHours = $newLockoutCount >= 2 ? 24 : 2;
                    $lockLabel = $lockHours >= 24 ? '1 hari (24 jam)' : "{$lockHours} jam";

                    $user->failed_login_attempts = 0;
                    $user->login_locked_until = now()->addHours($lockHours);
                    if (Schema::hasColumn('users', 'lockout_count')) {
                        $user->lockout_count = $newLockoutCount;
                    }
                    $user->save();

                    event(new Lockout($this));

                    $this->session()->flash('login_show_forgot_password', true);
                    $this->session()->flash('login_forgot_email', $user->email);

                    throw ValidationException::withMessages([
                        'password' => "Password salah 3 kali berturut-turut. Demi keamanan akun, akses login dikunci sementara selama {$lockLabel}. Silakan gunakan fitur Forgot Password untuk reset kata sandi.",
                    ]);
                }

                $user->failed_login_attempts = $attempts;
                $user->save();

                $remaining = max(1, 3 - $attempts);
                $this->session()->flash('login_forgot_email', $user->email);
                if ($remaining === 1) {
                    $this->session()->flash('login_hint_forgot_password', true);
                }

                throw ValidationException::withMessages([
                    'password' => "The password you entered is incorrect. Sisa percobaan {$remaining}x lagi sebelum akun dikunci sementara.",
                ]);
            }

            throw ValidationException::withMessages([
                'password' => 'The password you entered is incorrect. Please check and try again.',
            ]);
        }

        // 3. Cek apakah akun pelanggan sedang dinonaktifkan (Suspend) oleh Admin
        if (strtolower((string) $user->role) === 'pelanggan') {
            $pelanggans = \App\Models\Pelanggan::where('id_user', $user->id_user)->get();
            if ($pelanggans->isNotEmpty() && $pelanggans->every(fn ($p) => strtolower((string) $p->status_aktif) !== 'aktif')) {
                throw ValidationException::withMessages([
                    'login' => 'Your client account is currently deactivated by the Administrator. Please contact support.',
                ]);
            }
        }

        // Reset penghitung gagal login saat berhasil autentikasi
        if ($hasLockoutCols && ((int) ($user->failed_login_attempts ?? 0) > 0 || $user->login_locked_until !== null || (int) ($user->lockout_count ?? 0) > 0)) {
            $user->failed_login_attempts = 0;
            $user->login_locked_until = null;
            if (Schema::hasColumn('users', 'lockout_count')) {
                $user->lockout_count = 0;
            }
            $user->save();
        }

        Auth::login($user, $this->boolean('remember'));

        RateLimiter::clear($this->throttleKey());
    }

    /**
     * Ensure the login request is not rate limited.
     *
     * @throws \Illuminate\Validation\ValidationException
     */
    public function ensureIsNotRateLimited(): void
    {
        if (! RateLimiter::tooManyAttempts($this->throttleKey(), 5)) {
            return;
        }

        event(new Lockout($this));

        $seconds = RateLimiter::availableIn($this->throttleKey());
        $minutes = max(1, (int) ceil($seconds / 60));
        $timeText = $minutes >= 60
            ? floor($minutes / 60) . ' jam' . (($minutes % 60) > 0 ? ' ' . ($minutes % 60) . ' menit' : '')
            : $minutes . ' menit';

        $this->session()->flash('login_show_forgot_password', true);
        $this->session()->flash('login_forgot_email', trim((string) $this->input('login')));

        throw ValidationException::withMessages([
            'login' => "Terlalu banyak percobaan login gagal. Akses dikunci sementara selama {$timeText}. Silakan gunakan Forgot Password jika lupa kata sandi.",
        ]);
    }

    /**
     * Get the rate limiting throttle key for the request.
     */
    public function throttleKey(): string
    {
        return Str::transliterate(Str::lower($this->string('login')).'|'.$this->ip());
    }
}
