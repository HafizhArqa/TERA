<?php

namespace App\Http\Requests\Admin;

use Illuminate\Foundation\Http\FormRequest;

class ApproveAddendumRequest extends FormRequest
{
    public function authorize(): bool
    {
        return $this->user() && strtolower((string) $this->user()->role) === 'admin';
    }

    public function rules(): array
    {
        return [
            'tambahan_bulanan'  => 'required|numeric|min:0',
            'durasi_bulan'      => 'nullable|integer|min:1|max:120',
            'total_unit'        => 'nullable|integer|min:0',
            'catatan_admin'     => 'nullable|string',
            'terbitkan_invoice' => 'nullable|boolean',
        ];
    }
}

