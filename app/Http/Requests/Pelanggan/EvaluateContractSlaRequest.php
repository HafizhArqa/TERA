<?php

namespace App\Http\Requests\Pelanggan;

use App\Services\SlaAutomationService;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class EvaluateContractSlaRequest extends FormRequest
{
    public function authorize(): bool
    {
        return $this->user() !== null && strtolower((string) $this->user()->role) === 'pelanggan';
    }

    public function rules(): array
    {
        return [
            'tingkat_kinerja' => [
                'required',
                'string',
                Rule::in(array_keys(SlaAutomationService::CLIENT_SLA_EVALUATION_TIERS)),
            ],
            'catatan_evaluasi' => ['nullable', 'string', 'max:500'],
        ];
    }

    public function messages(): array
    {
        return [
            'tingkat_kinerja.required' => 'Pilih tingkat penilaian kinerja layanan PT sesuai ketentuan kontrak.',
            'tingkat_kinerja.in'       => 'Pilihan penilaian SLA harus mengikuti standar kontrak yang ditetapkan.',
        ];
    }
}

