<?php

namespace App\Http\Requests\Admin;

use Illuminate\Foundation\Http\FormRequest;

class UpdateSlaTicketRequest extends FormRequest
{
    public function authorize(): bool
    {
        return $this->user() && strtolower((string) $this->user()->role) === 'admin';
    }

    public function rules(): array
    {
        return [
            'status'               => 'required|in:Terbuka,Direspon,Dalam Penanganan,Penggantian Unit,Selesai,Ditutup',
            'prioritas'            => 'nullable|in:Kritis,Tinggi,Normal,Rendah',
            'sla_selesai_status'   => 'nullable|in:Otomatis,Tepat Waktu,Terlewat',
            'tindakan_teknisi'     => 'nullable|string|max:2000',
            'unit_pengganti_info'  => 'nullable|string|max:255',
            'catatan_penyelesaian' => 'nullable|string|max:2000',
        ];
    }
}

