<?php

namespace App\Http\Requests\Admin;

use Illuminate\Foundation\Http\FormRequest;

class UpdateInvoiceRequest extends FormRequest
{
    public function authorize(): bool
    {
        return $this->user() && strtolower((string) $this->user()->role) === 'admin';
    }

    protected function prepareForValidation(): void
    {
        if ($this->has('periode_tagihan')) {
            $this->merge([
                'periode_tagihan' => preg_replace('/\s+/', ' ', trim((string) $this->input('periode_tagihan'))),
            ]);
        }
    }

    public function rules(): array
    {
        return [
            'tipe'            => 'required|in:OTC,Bulanan,Pelunasan,Termin',
            'periode_tagihan' => 'required|string|max:100',
            'tgl_jatuh_tempo' => 'required|date',
            'total_tagihan'   => 'required|numeric|min:0',
            'status_bayar'    => 'required|in:Draft,Menunggu Pembayaran,Lunas,Dibatalkan,Terlambat',
            'catatan'         => 'nullable|string',
        ];
    }
}

