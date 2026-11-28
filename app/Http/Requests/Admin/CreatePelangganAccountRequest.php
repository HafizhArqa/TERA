<?php

namespace App\Http\Requests\Admin;

use Illuminate\Foundation\Http\FormRequest;

class CreatePelangganAccountRequest extends FormRequest
{
    public function authorize(): bool
    {
        return $this->user() && strtolower((string) $this->user()->role) === 'admin';
    }

    public function rules(): array
    {
        return [
            'username'           => 'nullable|string|max:50|unique:users,username',
            'generated_password' => 'nullable|string|min:8|max:64',
        ];
    }
}

