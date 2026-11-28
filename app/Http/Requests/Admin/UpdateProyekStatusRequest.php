<?php

namespace App\Http\Requests\Admin;

use Illuminate\Foundation\Http\FormRequest;

class UpdateProyekStatusRequest extends FormRequest
{
    public function authorize(): bool
    {
        return $this->user() && strtolower((string) $this->user()->role) === 'admin';
    }

    public function rules(): array
    {
        return [
            'status'       => 'required|in:Baru,Ditinjau,Penawaran,Menang,Kalah,Instalasi,Aktif,Selesai,Dibatalkan',
            'tahap_proses' => 'nullable|string|max:100',
            'catatan'      => 'nullable|string',
        ];
    }
}

