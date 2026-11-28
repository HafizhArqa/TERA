<?php

namespace App\Services;

use App\Models\ProyekDokumen;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;

class ProyekDocumentService
{
    /**
     * Simpan berkas sensitif ke disk private 'local' dengan nama acak aman
     * dan catat metadata pada tabel proyek_dokumen secara terpusat.
     */
    public function storePrivateDocument(
        UploadedFile $file,
        string $directory,
        array $attributes
    ): ProyekDokumen {
        $path = $file->store($directory, 'local');

        return ProyekDokumen::create([
            'id_request'    => $attributes['id_request'] ?? null,
            'id_kontrak'    => $attributes['id_kontrak'] ?? null,
            'id_pembayaran' => $attributes['id_pembayaran'] ?? null,
            'jenis_dokumen' => $attributes['jenis_dokumen'] ?? 'Dokumen Proyek',
            'nama_file'     => $file->getClientOriginalName(),
            'path_file'     => $path,
            'ukuran_file'   => $file->getSize(),
            'keterangan'    => $attributes['keterangan'] ?? null,
            'id_uploader'   => $attributes['id_uploader'] ?? auth()->id(),
        ]);
    }

    /**
     * Hapus sekumpulan path file fisik dari disk private maupun public (mencegah orphan files).
     *
     * @param  array<int, string>  $paths
     */
    public function deleteFiles(array $paths): void
    {
        foreach (array_unique(array_filter($paths)) as $filePath) {
            if (Storage::disk('local')->exists($filePath)) {
                Storage::disk('local')->delete($filePath);
            }
            if (Storage::disk('public')->exists($filePath)) {
                Storage::disk('public')->delete($filePath);
            }
        }
    }
}

