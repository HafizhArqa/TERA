<?php

namespace App\Http\Requests\Admin;

use Illuminate\Foundation\Http\FormRequest;

class UpdateUnitStatusRequest extends FormRequest
{
    public function authorize(): bool
    {
        return $this->user() && strtolower((string) $this->user()->role) === 'admin';
    }

    public function rules(): array
    {
        return [
            'status_unit' => 'required|string|in:Tersedia,Disewa,Terjual,Terjual Kredit,Lunas Kredit',
            'keterangan'  => 'nullable|string|max:255',
        ];
    }
}

