<?php

namespace App\Http\Requests\Admin;

use Illuminate\Foundation\Http\FormRequest;

class StoreInvoiceDraftRequest extends FormRequest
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
            'tipe'            => 'required|in:OTC,Bulanan,Pelunasan,Termin,Ganti Rugi',
            'periode_tagihan' => 'required|string|max:100',
            'tgl_jatuh_tempo' => 'required|date',
            'nominal_dasar'   => 'nullable|numeric|min:1',
            'total_tagihan'   => 'required_without:nominal_dasar|nullable|numeric|min:1',
            'jenis_pajak'     => 'nullable|in:none,ppn_11,pph23_2,ppn_11_pph23_2',
            'catatan'         => 'nullable|string',
        ];
    }
}

