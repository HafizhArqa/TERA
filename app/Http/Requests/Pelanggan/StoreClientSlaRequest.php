<?php

namespace App\Http\Requests\Pelanggan;

use Illuminate\Foundation\Http\FormRequest;

class StoreClientSlaRequest extends FormRequest
{
    public function authorize(): bool
    {
        return $this->user() !== null && strtolower((string) $this->user()->role) === 'pelanggan';
    }

    protected function prepareForValidation(): void
    {
        $this->merge([
            'kategori_gangguan' => trim((string) $this->input('kategori_gangguan')),
            'judul'             => trim((string) $this->input('judul')),
            'deskripsi'         => trim((string) $this->input('deskripsi')),
            'lokasi_site'       => trim((string) $this->input('lokasi_site')),
        ]);
    }

    public function rules(): array
    {
        return [
            'id_kontrak'            => ['required', 'integer', 'exists:kontrak_sewa,id_kontrak'],
            'id_unit'               => ['nullable', 'integer', 'exists:unit,id_unit'],
            'kategori_gangguan'     => ['required', 'string', 'max:100'],
            'judul'                 => ['required', 'string', 'max:160'],
            'deskripsi'             => ['required', 'string', 'max:2000'],
            'lokasi_site'           => ['nullable', 'string', 'max:160'],
            'jumlah_unit_terdampak' => ['nullable', 'integer', 'min:1', 'max:500'],
            'butuh_tukar_unit'      => ['nullable', 'boolean'],
        ];
    }

    public function messages(): array
    {
        return [
            'id_kontrak.required'        => 'Pilih kontrak sewa aktif terlebih dahulu. Layanan SLA hanya tersedia untuk kontrak yang sudah disetujui Admin.',
            'kategori_gangguan.required' => 'Pilih kategori gangguan atau layanan SLA.',
            'judul.required'             => 'Ringkasan kendala wajib diisi.',
            'deskripsi.required'         => 'Detail kronologi kendala wajib diisi.',
        ];
    }
}

