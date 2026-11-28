<?php

namespace App\Http\Requests\Auth;

use Illuminate\Foundation\Http\FormRequest;

class VerifyOtpRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true;
    }

    protected function prepareForValidation(): void
    {
        $fallbackKey = $this->routeIs('register.otp.*') ? 'register_otp_email' : 'otp_email';
        $email = strtolower(trim((string) ($this->input('email') ?: session($fallbackKey, ''))));

        $this->merge([
            'email' => $email,
            'otp'   => trim((string) $this->input('otp')),
        ]);
    }

    public function rules(): array
    {
        return [
            'email' => ['required', 'email'],
            'otp'   => ['required', 'string', 'size:6'],
        ];
    }
}

