<?php

namespace App\Http\Requests\Admin;

use Illuminate\Foundation\Http\FormRequest;

class ResetPelangganPasswordRequest extends FormRequest
{
    public function authorize(): bool
    {
        return $this->user() && strtolower((string) $this->user()->role) === 'admin';
    }

    public function rules(): array
    {
        return [
            'generated_password' => 'nullable|string|min:8|max:64',
            'link_id_user'       => 'nullable|exists:users,id_user',
        ];
    }
}

