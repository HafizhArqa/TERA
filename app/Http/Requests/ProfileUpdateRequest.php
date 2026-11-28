<?php

namespace App\Http\Requests;

use App\Models\Pelanggan;
use App\Models\User;
use Illuminate\Contracts\Validation\ValidationRule;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class ProfileUpdateRequest extends FormRequest
{
    protected function prepareForValidation(): void
    {
        $updates = [];
        if ($this->has('email')) {
            $updates['email'] = strtolower(trim((string) $this->input('email')));
        }
        if ($this->has('username')) {
            $updates['username'] = trim((string) $this->input('username'));
        }
        if ($this->has('nama')) {
            $updates['nama'] = preg_replace('/\s+/', ' ', trim((string) $this->input('nama')));
        }
        if ($this->has('nama_perusahaan')) {
            $updates['nama_perusahaan'] = preg_replace('/\s+/', ' ', trim((string) $this->input('nama_perusahaan')));
        }
        if ($this->has('npwp')) {
            $updates['npwp'] = trim((string) $this->input('npwp'));
        }
        if (!empty($updates)) {
            $this->merge($updates);
        }
    }

    /**
     * Get the validation rules that apply to the request.
     *
     * @return array<string, ValidationRule|array<mixed>|string>
     */
    public function rules(): array
    {
        $userId = $this->user()->getKey();

        return [
            'nama' => ['required', 'string', 'max:100'],
            'username' => [
                'sometimes',
                'required',
                'string',
                'max:50',
                Rule::unique(User::class, 'username')->ignore($userId, 'id_user'),
            ],
            'email' => [
                'required',
                'string',
                'lowercase',
                'email',
                'max:100',
                Rule::unique(User::class, 'email')->ignore($userId, 'id_user'),
            ],
            // Field opsional profil perusahaan pelanggan agar tersinkronisasi dua arah dengan Admin
            'nama_perusahaan' => [
                'nullable',
                'string',
                'max:150',
                function (string $attribute, mixed $value, \Closure $fail) use ($userId) {
                    $clean = strtolower(trim((string) $value));
                    if ($clean === '' || $clean === '-') {
                        return;
                    }
                    $conflict = Pelanggan::whereRaw('LOWER(TRIM(nama_perusahaan)) = ?', [$clean])
                        ->where(function ($q) use ($userId) {
                            $q->whereNull('id_user')->orWhere('id_user', '!=', $userId);
                        })
                        ->exists();
                    if ($conflict) {
                        $fail('Nama perusahaan tersebut sudah terdaftar pada akun mitra lain (duplikat tidak diperbolehkan).');
                    }
                },
            ],
            'pic_jabatan'     => ['nullable', 'string', 'max:100'],
            'pic_telepon'     => ['nullable', 'string', 'max:30'],
            'alamat_kantor'   => ['nullable', 'string', 'max:500'],
            'npwp'            => [
                'nullable',
                'string',
                'max:50',
                function (string $attribute, mixed $value, \Closure $fail) use ($userId) {
                    $digits = preg_replace('/\D+/', '', (string) $value);
                    if (strlen($digits) < 10) {
                        return;
                    }
                    $conflict = Pelanggan::whereNotNull('npwp')
                        ->where(function ($q) use ($userId) {
                            $q->whereNull('id_user')->orWhere('id_user', '!=', $userId);
                        })
                        ->get()
                        ->first(fn ($p) => preg_replace('/\D+/', '', (string) $p->npwp) === $digits);
                    if ($conflict) {
                        $fail('NPWP tersebut sudah terdaftar atas nama perusahaan lain di sistem TERA.');
                    }
                },
            ],
        ];
    }

    public function messages(): array
    {
        return [
            'email.unique'    => 'Alamat email tersebut sudah digunakan oleh akun lain.',
            'username.unique' => 'Username tersebut sudah digunakan oleh akun lain.',
        ];
    }
}
