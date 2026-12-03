<?php

namespace App\Http\Requests\Pelanggan;

use Illuminate\Foundation\Http\FormRequest;

class StoreClientPaymentRequest extends FormRequest
{
    public function authorize(): bool
    {
        return $this->user() !== null && strtolower((string) $this->user()->role) === 'pelanggan';
    }

    protected function prepareForValidation(): void
    {
        $this->merge([
            'nama_pengirim'      => trim((string) $this->input('nama_pengirim')),
            'bank_pengirim'      => trim((string) $this->input('bank_pengirim')),
            'referensi_transfer' => trim((string) $this->input('referensi_transfer')),
            'catatan'            => trim((string) $this->input('catatan')),
        ]);
    }

    public function rules(): array
    {
        return [
            'tanggal_bayar'       => ['required', 'date'],
            'nominal_diterima'    => ['required', 'numeric', 'min:1000'],
            'potong_pph23'        => ['nullable', 'boolean'],
            'nama_pengirim'       => ['required', 'string', 'max:150'],
            'bank_pengirim'       => ['required', 'string', 'max:100'],
            'referensi_transfer'  => ['nullable', 'string', 'max:100'],
            'catatan'             => ['nullable', 'string', 'max:500'],
            'file_bukti_transfer' => ['nullable', 'file', 'mimes:pdf,jpg,jpeg,png', 'max:2048'],
        ];
    }

    public function messages(): array
    {
        return [
            'tanggal_bayar.required'    => 'Tanggal transfer wajib diisi.',
            'nominal_diterima.required' => 'Nominal transfer wajib diisi.',
            'nominal_diterima.min'      => 'Nominal transfer minimal Rp 1.000.',
            'file_bukti_transfer.mimes' => 'Bukti transfer hanya mendukung format PDF, JPG, JPEG, atau PNG.',
            'file_bukti_transfer.max'   => 'Ukuran berkas bukti transfer maksimal 2 MB agar tidak membebani server.',
        ];
    }
}

