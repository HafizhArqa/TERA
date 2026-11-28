<?php

namespace App\Http\Requests\Pelanggan;

use Illuminate\Foundation\Http\FormRequest;

class StoreClientAddendumRequest extends FormRequest
{
    public function authorize(): bool
    {
        return $this->user() && strtolower((string) $this->user()->role) === 'pelanggan';
    }

    public function rules(): array
    {
        return [
            'judul_addendum'  => 'required|string|max:150',
            'tanggal_efektif' => 'required|date',
            'durasi_bulan'    => 'nullable|integer|min:6|max:60',
            'total_unit'      => 'nullable|integer|min:0|max:1000',
            'id_unit'         => 'nullable|exists:unit,id_unit',
            'perkiraan_biaya' => 'nullable|numeric|min:0',
            'catatan'         => 'nullable|string',
            'file_dokumen'    => 'nullable|file|mimes:pdf,jpg,jpeg,png|max:5120',
        ];
    }
}

