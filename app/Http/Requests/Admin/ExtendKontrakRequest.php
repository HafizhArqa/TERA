<?php

namespace App\Http\Requests\Admin;

use Illuminate\Foundation\Http\FormRequest;

class ExtendKontrakRequest extends FormRequest
{
    public function authorize(): bool
    {
        return $this->user() && strtolower((string) $this->user()->role) === 'admin';
    }

    public function rules(): array
    {
        return [
            'durasi_tahun'       => 'required|integer|min:1|max:10',
            'tgl_mulai'          => 'required|date',
            'tgl_selesai'        => 'required|date|after:tgl_mulai',
            'tarif_bulanan_baru' => 'nullable|numeric|min:0',
            'nilai_kontrak_baru' => 'required|numeric|min:0',
            'catatan'            => 'nullable|string',
        ];
    }
}

