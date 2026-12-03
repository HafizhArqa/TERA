<?php

namespace App\Http\Requests\Admin;

use Illuminate\Foundation\Http\FormRequest;

class UpdateContractSlaRequest extends FormRequest
{
    public function authorize(): bool
    {
        return $this->user() && strtolower((string) $this->user()->role) === 'admin';
    }

    public function rules(): array
    {
        if ($this->boolean('reset_auto')) {
            return [
                'reset_auto' => 'nullable|boolean',
            ];
        }

        return [
            'sla_persen'        => 'required|numeric|min:50|max:100',
            'sla_target_persen' => 'nullable|numeric|min:80|max:100',
            'catatan'           => 'nullable|string|max:300',
        ];
    }

    public function messages(): array
    {
        return [
            'sla_persen.required' => 'Persentase SLA kontrak wajib diisi.',
            'sla_persen.min'      => 'Persentase SLA minimum adalah 50%.',
            'sla_persen.max'      => 'Persentase SLA maksimum adalah 100%.',
        ];
    }
}

