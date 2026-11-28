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
            'tanggal_bongkar'   => 'required|date',
            'kondisi_perangkat' => 'required|string|max:100',
            'catatan_bongkar'   => 'nullable|string',
            'file_ba_bongkar'   => 'nullable|file|mimes:pdf,jpg,jpeg,png|max:10240',
        ];
    }
}

