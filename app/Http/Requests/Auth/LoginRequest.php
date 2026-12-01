<?php

namespace App\Http\Requests\Auth;

use App\Models\User;
use Illuminate\Auth\Events\Lockout;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\RateLimiter;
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
            RateLimiter::hit($this->throttleKey());

            throw ValidationException::withMessages([
                'login' => $isEmail
                    ? "Email address \"{$login}\" is not registered in TERA. Please create an account first."
                    : "Username \"{$login}\" is not registered in TERA.",
            ]);
        }

        // 2. Validasi password akun yang ditemukan (termasuk toleransi spasi tak sengaja di awal/akhir hasil copy-paste)
        $rawPassword = (string) $this->input('password');
        $trimmedPassword = trim($rawPassword);
        $isValidPassword = Hash::check($rawPassword, (string) $user->password)
            || ($trimmedPassword !== $rawPassword && $trimmedPassword !== '' && Hash::check($trimmedPassword, (string) $user->password));

        if (! $isValidPassword) {
            RateLimiter::hit($this->throttleKey());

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

        throw ValidationException::withMessages([
            'login' => trans('auth.throttle', [
                'seconds' => $seconds,
                'minutes' => ceil($seconds / 60),
            ]),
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
