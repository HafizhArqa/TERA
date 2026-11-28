<?php

namespace App\Http\Requests\Admin;

use Illuminate\Foundation\Http\FormRequest;

class StorePelangganRequest extends FormRequest
{
    public function authorize(): bool
    {
        return $this->user() && strtolower((string) $this->user()->role) === 'admin';
    }

    protected function prepareForValidation(): void
    {
        $cleanNpwp = trim((string) $this->input('npwp'));
        $cleanUsername = trim((string) $this->input('user_username'));

        $this->merge([
            'nama_perusahaan' => preg_replace('/\s+/', ' ', trim((string) $this->input('nama_perusahaan'))),
            'pic_email'       => strtolower(trim((string) $this->input('pic_email'))),
            'npwp'            => $cleanNpwp !== '' ? $cleanNpwp : null,
            'user_username'   => $cleanUsername !== '' ? $cleanUsername : null,
        ]);
    }

    public function rules(): array
    {
        return [
            'nama_perusahaan'     => 'required|string|max:150',
            'pic_nama'            => 'required|string|max:100',
            'pic_jabatan'         => 'nullable|string|max:100',
            'pic_telepon'         => 'required|string|max:30',
            'pic_email'           => 'required|email|max:100',
            'alamat_kantor'       => 'nullable|string',
            'alamat'              => 'nullable|string',
            'npwp'                => 'nullable|string|max:50',
            'status_aktif'        => 'required|in:Aktif,Tidak Aktif',
            'catatan'             => 'nullable|string',
            'link_id_user'        => 'nullable|exists:users,id_user',
            'create_user_account' => 'nullable',
            'user_username'       => 'nullable|string|max:50|unique:users,username',
            'generated_password'  => 'nullable|string|min:8|max:64',
        ];
    }

    public function messages(): array
    {
        return [
            'user_username.unique' => 'Data duplikat! Username portal tersebut sudah digunakan oleh akun lain.',
            'pic_email.email'      => 'Format email PIC perusahaan tidak valid.',
        ];
    }
}

