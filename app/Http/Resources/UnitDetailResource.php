<?php

namespace App\Http\Resources;

use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

class UnitDetailResource extends JsonResource
{
    public static $wrap = null;

    public function toArray(Request $request): array
    {
        return [
            'unit'           => $this->resource,
            'gambar_url'     => $this->gambar_url,
            'harga_sewa_fmt' => $this->formatted_harga_sewa,
            'harga_jual_fmt' => $this->formatted_harga_jual,
            'riwayat'        => $this->riwayatStatus->map(function ($r) {
                return [
                    'id_status'   => $r->id_status,
                    'status_lama' => $r->status_lama ?? 'Awal',
                    'status_baru' => $r->status_baru,
                    'tanggal'     => $r->tanggal_perubahan ? $r->tanggal_perubahan->format('d M Y, H:i') : '-',
                    'admin'       => $r->admin ? ($r->admin->nama ?: $r->admin->username) : 'System Admin',
                    'keterangan'  => $r->keterangan,
                ];
            })->values()->all(),
        ];
    }
}

