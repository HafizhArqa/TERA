<?php

namespace App\Http\Requests\Admin;

use Illuminate\Foundation\Http\FormRequest;

class VerifyLegacyInvoiceRequest extends FormRequest
{
    public function authorize(): bool
    {
        return $this->user() && strtolower((string) $this->user()->role) === 'admin';
    }

    public function rules(): array
    {
        return [
            'metode_bayar'       => 'nullable|string|max:50',
            'catatan_verifikasi' => 'nullable|string|max:500',
        ];
    }
}

