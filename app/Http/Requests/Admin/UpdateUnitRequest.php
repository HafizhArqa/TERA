<?php

namespace App\Http\Requests\Admin;

use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class UpdateUnitRequest extends FormRequest
{
    public function authorize(): bool
    {
        return $this->user() !== null && strtolower((string) $this->user()->role) === 'admin';
    }

    protected function prepareForValidation(): void
    {
        $kategori = $this->input('kategori');
        if ($kategori === '__baru__' || $this->filled('kategori_baru')) {
            $kategori = (string) $this->input('kategori_baru');
        }

        $this->merge([
            'kode_unit' => strtoupper(trim((string) $this->input('kode_unit'))),
            'nama_unit' => preg_replace('/\s+/', ' ', trim((string) $this->input('nama_unit'))),
            'merk'      => preg_replace('/\s+/', ' ', trim((string) $this->input('merk'))),
            'kategori'  => preg_replace('/\s+/', ' ', trim((string) $kategori)),
        ]);
    }

    public function rules(): array
    {
        $unitId = $this->route('id');

        return [
            'kode_unit'         => ['required', 'string', 'max:20', Rule::unique('unit', 'kode_unit')->ignore($unitId, 'id_unit')],
            'nama_unit'         => ['required', 'string', 'max:255'],
            'merk'              => ['required', 'string', 'max:50'],
            'kategori'          => ['required', 'string', 'max:50'],
            'tipe_unit'         => ['required', 'string', 'in:Sewa,Jual Lepas,Jual Kredit'],
            'harga_sewa'        => ['nullable', 'numeric', 'min:0'],
            'harga_jual'        => ['nullable', 'numeric', 'min:0'],
            'stok'              => ['nullable', 'integer', 'min:0'],
            'status_unit'       => ['required', 'string', 'in:Tersedia,Disewa,Terjual,Terjual Kredit,Lunas Kredit'],
            'is_internal'       => ['nullable'],
            'deskripsi'         => ['nullable', 'string', 'max:1000'],
            'gambar'            => ['nullable', 'image', 'mimes:jpeg,png,jpg,webp', 'max:2048'],
            'keterangan_status' => ['nullable', 'string', 'max:255'],
        ];
    }

    public function messages(): array
    {
        return [
            'kode_unit.unique'  => 'Data duplikat! Kode unit sudah digunakan oleh perangkat lain.',
            'kategori.required' => 'Kategori unit wajib dipilih atau diisi.',
            'gambar.image'      => 'Berkas harus berupa gambar valid.',
            'gambar.max'        => 'Ukuran gambar maksimal 2 MB agar tidak membebani server.',
        ];
    }
}

