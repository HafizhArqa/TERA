<?php

namespace App\Http\Requests\Admin;

use Illuminate\Foundation\Http\FormRequest;

class StorePenawaranRequest extends FormRequest
{
    public function authorize(): bool
    {
        return $this->user() && strtolower((string) $this->user()->role) === 'admin';
    }

    public function rules(): array
    {
        return [
            'nomor_penawaran'         => 'required|string|max:100',
            'tanggal_penawaran'       => 'required|date',
            'nilai_penawaran'         => 'required|numeric|min:0',
            'masa_berlaku'            => 'nullable|date',
            'catatan_penawaran'       => 'nullable|string',
            'nomor_penawaran_resmi'   => 'nullable|string|max:100',
            'tanggal_penawaran_resmi' => 'nullable|date',
            'nilai_penawaran_resmi'   => 'nullable|numeric|min:0',
            'biaya_otc'               => 'nullable|numeric|min:0',
            'status_lelang'           => 'required|in:Menunggu,Menang,Kalah',
            'tanggal_hasil_lelang'    => 'nullable|date',
            'catatan_lelang'          => 'nullable|string',
            'file_penawaran'          => 'nullable|file|mimes:pdf,doc,docx,xls,xlsx,jpg,png|max:3072',
            'file_penawaran_resmi'    => 'nullable|file|mimes:pdf,doc,docx,xls,xlsx,jpg,png|max:3072',
            'file_hasil_lelang'       => 'nullable|file|mimes:pdf,doc,docx,xls,xlsx,jpg,png|max:3072',
        ];
    }

    public function messages(): array
    {
        return [
            'file_penawaran.max'       => 'Ukuran berkas penawaran maksimal 3 MB agar tidak membebani server.',
            'file_penawaran_resmi.max' => 'Ukuran berkas penawaran resmi maksimal 3 MB agar tidak membebani server.',
            'file_hasil_lelang.max'    => 'Ukuran berkas hasil lelang maksimal 3 MB agar tidak membebani server.',
        ];
    }
}

