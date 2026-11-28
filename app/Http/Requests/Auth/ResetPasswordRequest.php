<?php

namespace App\Http\Requests\Auth;

use App\Models\User;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rules;

class ResetPasswordRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true;
    }

    protected function prepareForValidation(): void
    {
        $resolvedEmail = strtolower(trim((string) ($this->input('email') ?: session('password_reset_email', ''))));
        if ($resolvedEmail !== '') {
            $matchedUser = User::whereRaw('LOWER(email) = ?', [$resolvedEmail])->first();
            $this->merge(['email' => $matchedUser ? $matchedUser->email : $resolvedEmail]);
        }
    }

    public function rules(): array
    {
        return [
            'token'    => ['required'],
            'email'    => ['required', 'email'],
            'password' => ['required', 'confirmed', Rules\Password::defaults()],
        ];
    }
}

