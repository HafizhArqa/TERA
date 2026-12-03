<?php

namespace App\Http\Requests\Admin;

use Illuminate\Foundation\Http\FormRequest;

class StoreInstalasiRequest extends FormRequest
{
    public function authorize(): bool
    {
        return $this->user() && strtolower((string) $this->user()->role) === 'admin';
    }

    public function rules(): array
    {
        return [
            'tanggal_mulai_rencana'   => 'nullable|date',
            'tanggal_selesai_rencana' => 'nullable|date|after_or_equal:tanggal_mulai_rencana',
            'tanggal_selesai_aktual'  => 'nullable|date',
            'lokasi_instalasi'        => 'nullable|string|max:255',
            'status_instalasi'        => 'required|in:Belum Dimulai,Sedang Berlangsung,Selesai',
            'catatan_pekerjaan'       => 'nullable|string',
            'file_ba_instalasi'       => 'nullable|file|mimes:pdf,jpg,jpeg,png|max:2048',
        ];
    }

    public function messages(): array
    {
        return [
            'file_ba_instalasi.max' => 'Ukuran file Berita Acara Instalasi maksimal 2 MB agar tidak membebani server.',
        ];
    }
}

