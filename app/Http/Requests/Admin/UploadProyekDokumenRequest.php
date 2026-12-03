<?php

namespace App\Http\Requests\Admin;

use Illuminate\Foundation\Http\FormRequest;

class UploadProyekDokumenRequest extends FormRequest
{
    public function authorize(): bool
    {
        return $this->user() && strtolower((string) $this->user()->role) === 'admin';
    }

    public function rules(): array
    {
        return [
            'jenis_dokumen' => 'required|string|max:100',
            'file_dokumen'  => 'required|file|mimes:pdf,doc,docx,xls,xlsx,jpg,jpeg,png,webp|max:3072',
            'keterangan'    => 'nullable|string|max:255',
            'id_pembayaran' => 'nullable|exists:pembayaran_invoice,id_pembayaran',
        ];
    }

    public function messages(): array
    {
        return [
            'file_dokumen.mimes' => 'Format dokumen tidak diizinkan. Hanya menerima PDF, DOC/DOCX, XLS/XLSX, JPG, PNG, atau WEBP.',
            'file_dokumen.max'   => 'Ukuran dokumen/gambar maksimal adalah 3 MB agar server tetap ringan.',
        ];
    }
}

