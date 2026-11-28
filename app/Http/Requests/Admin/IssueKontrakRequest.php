<?php

namespace App\Http\Requests\Admin;

use Illuminate\Foundation\Http\FormRequest;

class IssueKontrakRequest extends FormRequest
{
    public function authorize(): bool
    {
        return $this->user() && strtolower((string) $this->user()->role) === 'admin';
    }

    public function rules(): array
    {
        return [
            'judul_proyek'   => 'required|string|max:150',
            'lokasi_site'    => 'nullable|string|max:150',
            'tgl_mulai'      => 'required|date',
            'tgl_selesai'    => 'required|date|after_or_equal:tgl_mulai',
            'durasi_bulan'   => 'nullable|integer|min:1',
            'durasi_tahun'   => 'nullable|numeric|min:0.5',
            'nilai_kontrak'  => 'required|numeric|min:0',
            'biaya_otc'      => 'nullable|numeric|min:0',
            'status_kontrak' => 'required|in:Aktif,Menunggu,Berakhir,Dibatalkan',
            'catatan'        => 'nullable|string',
            'nomor_kontrak'  => 'nullable|string|max:100',
        ];
    }
}

