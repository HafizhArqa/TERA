<?php

namespace App\Http\Requests\Pelanggan;

use Illuminate\Foundation\Http\FormRequest;

class ConfirmClientSlaRequest extends FormRequest
{
    public function authorize(): bool
    {
        return $this->user() !== null && strtolower((string) $this->user()->role) === 'pelanggan';
    }

    protected function prepareForValidation(): void
    {
        if ($this->has('ulasan_klien')) {
            $this->merge([
                'ulasan_klien' => trim((string) $this->input('ulasan_klien')),
            ]);
        }
    }

    public function rules(): array
    {
        return [
            'rating_klien' => ['required', 'integer', 'min:1', 'max:5'],
            'ulasan_klien' => ['nullable', 'string', 'max:1000'],
        ];
    }
}

