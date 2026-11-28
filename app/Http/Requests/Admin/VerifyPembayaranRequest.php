<?php

namespace App\Http\Requests\Admin;

use Illuminate\Foundation\Http\FormRequest;

class VerifyPembayaranRequest extends FormRequest
{
    public function authorize(): bool
    {
        return $this->user() && strtolower((string) $this->user()->role) === 'admin';
    }

    public function rules(): array
    {
        return [
            'aksi'               => 'required|in:terima,tolak',
            'catatan_verifikasi' => 'nullable|string',
        ];
    }
}

