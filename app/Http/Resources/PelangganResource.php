<?php

namespace App\Http\Resources;

use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

class PelangganResource extends JsonResource
{
    public static $wrap = null;

    public function toArray(Request $request): array
    {
        return [
            'id_pelanggan'    => $this->id_pelanggan,
            'id_user'         => $this->id_user,
            'nama_perusahaan' => $this->nama_perusahaan,
            'pic_nama'        => $this->pic_nama,
            'pic_jabatan'     => $this->pic_jabatan,
            'pic_telepon'     => $this->pic_telepon,
            'pic_email'       => $this->pic_email,
            'alamat_kantor'   => $this->alamat_kantor,
            'npwp'            => $this->npwp,
            'status_aktif'    => $this->status_aktif,
            'catatan'         => $this->catatan,
            'user'            => $this->whenLoaded('user', fn () => $this->user ? [
                'id_user'  => $this->user->id_user,
                'username' => $this->user->username,
                'nama'     => $this->user->nama,
                'email'    => $this->user->email,
                'role'     => $this->user->role,
            ] : null),
        ];
    }
}

