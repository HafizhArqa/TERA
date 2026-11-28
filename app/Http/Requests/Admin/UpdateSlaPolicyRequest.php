<?php

namespace App\Http\Requests\Admin;

use Illuminate\Foundation\Http\FormRequest;

class UpdateSlaPolicyRequest extends FormRequest
{
    public function authorize(): bool
    {
        return $this->user() && strtolower((string) $this->user()->role) === 'admin';
    }

    public function rules(): array
    {
        return [
            'label_layanan'        => 'required|string|max:120',
            'target_respon_menit'  => 'required|integer|min:5|max:2880',
            'target_selesai_jam'   => 'required|integer|min:1|max:720',
            'target_uptime_persen' => 'required|numeric|min:80|max:100',
            'auto_tukar_unit'      => 'nullable|boolean',
            'deskripsi'            => 'nullable|string|max:500',
        ];
    }
}

