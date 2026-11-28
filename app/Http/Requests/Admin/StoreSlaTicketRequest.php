<?php

namespace App\Http\Requests\Admin;

use Illuminate\Foundation\Http\FormRequest;

class StoreSlaTicketRequest extends FormRequest
{
    public function authorize(): bool
    {
        return $this->user() && strtolower((string) $this->user()->role) === 'admin';
    }

    public function rules(): array
    {
        return [
            'id_pelanggan'          => 'required|exists:pelanggan,id_pelanggan',
            'id_kontrak'            => 'nullable|exists:kontrak_sewa,id_kontrak',
            'id_unit'               => 'nullable|exists:unit,id_unit',
            'kategori_gangguan'     => 'required|string|max:100',
            'prioritas'             => 'required|in:Kritis,Tinggi,Normal,Rendah',
            'judul'                 => 'required|string|max:160',
            'deskripsi'             => 'required|string|max:2000',
            'lokasi_site'           => 'nullable|string|max:160',
            'jumlah_unit_terdampak' => 'nullable|integer|min:1|max:500',
            'butuh_tukar_unit'      => 'nullable|boolean',
        ];
    }

    public function messages(): array
    {
        return [
            'id_pelanggan.required'      => 'Mitra pelanggan wajib dipilih.',
            'kategori_gangguan.required' => 'Kategori gangguan wajib dipilih.',
            'judul.required'             => 'Judul laporan SLA wajib diisi.',
            'deskripsi.required'         => 'Deskripsi kronologi gangguan wajib diisi.',
        ];
    }
}

