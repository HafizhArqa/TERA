<?php

namespace App\Http\Requests\Admin;

use Illuminate\Foundation\Http\FormRequest;

class StoreAddendumRequest extends FormRequest
{
    public function authorize(): bool
    {
        return $this->user() && strtolower((string) $this->user()->role) === 'admin';
    }

    public function rules(): array
    {
        return [
            'nomor_addendum' => 'nullable|string|max:100',
            'judul_addendum' => 'nullable|string|max:150',
            'tgl_efektif'    => 'required|date',
            'catatan'        => 'nullable|string',
            'items_json'     => 'nullable|string',
            'id_unit'        => 'nullable|exists:unit,id_unit',
            'nama_unit'      => 'nullable|string|max:150',
            'jumlah'         => 'nullable|integer|min:1',
            'tarif_sewa'     => 'nullable|numeric|min:0',
        ];
    }
}

