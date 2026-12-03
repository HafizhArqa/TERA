<?php

namespace App\Http\Requests\Admin;

use Illuminate\Foundation\Http\FormRequest;

class DecommissionProyekRequest extends FormRequest
{
    public function authorize(): bool
    {
        return $this->user() && strtolower((string) $this->user()->role) === 'admin';
    }

    public function rules(): array
    {
        return [
            'tanggal_bongkar'            => 'required|date',
            'kondisi_perangkat'          => 'required|string|max:100',
            'jumlah_unit_rusak'          => 'nullable|integer|min:0|max:1000',
            'jumlah_unit_hilang'         => 'nullable|integer|min:0|max:1000',
            'harga_penggantian_unit'     => 'nullable|numeric|min:0',
            'persen_denda_rusak'         => 'nullable|numeric|min:0|max:100',
            'terbitkan_invoice_denda'    => 'nullable|boolean',
            'catatan_bongkar'            => 'nullable|string|max:1000',
            'file_ba_bongkar'            => 'nullable|file|mimes:pdf,jpg,jpeg,png|max:2048',
        ];
    }

    public function messages(): array
    {
        return [
            'file_ba_bongkar.max' => 'Ukuran file Berita Acara maksimal 2 MB agar tidak membebani server.',
        ];
    }
}

