<?php

namespace App\Http\Requests\Auth;

use App\Models\User;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rules;

class RegisterRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true;
    }

    protected function prepareForValidation(): void
    {
        $this->merge([
            'nama'     => preg_replace('/\s+/', ' ', trim((string) $this->input('nama'))),
            'username' => trim((string) $this->input('username')),
            'email'    => strtolower(trim((string) $this->input('email'))),
        ]);
    }

    public function rules(): array
    {
        return [
            'nama'     => ['required', 'string', 'max:100'],
            'username' => ['required', 'string', 'max:50', 'alpha_dash', 'unique:' . User::class],
            'email'    => ['required', 'string', 'lowercase', 'email', 'max:100', 'unique:' . User::class],
            'password' => ['required', 'confirmed', Rules\Password::defaults()],
        ];
    }

    public function messages(): array
    {
        return [
            'nama.required'       => 'Full name is required.',
            'username.required'   => 'Username is required.',
            'username.alpha_dash' => 'Username may only contain letters, numbers, dashes (-), and underscores (_).',
            'username.unique'     => 'This username is already taken. Please choose a different username.',
            'email.required'      => 'Email address is required.',
            'email.email'         => 'Please enter a valid email address.',
            'email.unique'        => 'This email address is already registered in TERA. Please log in or use another email.',
            'password.required'   => 'Password is required.',
            'password.confirmed'  => 'Password confirmation does not match.',
            'password.min'        => 'Password must be at least :min characters.',
        ];
    }
}

