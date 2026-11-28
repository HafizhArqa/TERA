<?php

namespace App\Http\Requests\Admin;

use Illuminate\Foundation\Http\FormRequest;

class StoreLegacyInvoiceRequest extends FormRequest
{
    public function authorize(): bool
    {
        return $this->user() && strtolower((string) $this->user()->role) === 'admin';
    }

    public function rules(): array
    {
        return [
            'tipe'            => 'required|in:OTC,Bulanan,Pelunasan,Termin',
            'periode_tagihan' => 'nullable|string|max:50',
            'tgl_jatuh_tempo' => 'required|date',
            'total_tagihan'   => 'required|numeric|min:0',
        ];
    }
}

