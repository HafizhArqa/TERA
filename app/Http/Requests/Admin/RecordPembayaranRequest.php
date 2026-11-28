<?php

namespace App\Http\Requests\Admin;

use Illuminate\Foundation\Http\FormRequest;

class RecordPembayaranRequest extends FormRequest
{
    public function authorize(): bool
    {
        return $this->user() && strtolower((string) $this->user()->role) === 'admin';
    }

    public function rules(): array
    {
        return [
            'id_pembayaran'       => 'required|exists:pembayaran_invoice,id_pembayaran',
            'tanggal_bayar'       => 'required|date',
            'nominal_diterima'    => 'required|numeric|min:1',
            'nama_pengirim'       => 'required|string|max:150',
            'bank_pengirim'       => 'nullable|string|max:100',
            'referensi_transfer'  => 'nullable|string|max:100',
            'catatan_admin'       => 'nullable|string',
            'file_bukti_transfer' => 'nullable|file|mimes:pdf,jpg,jpeg,png|max:10240',
            'file_bukti_mutasi'   => 'nullable|file|mimes:pdf,jpg,jpeg,png|max:10240',
        ];
    }
}

