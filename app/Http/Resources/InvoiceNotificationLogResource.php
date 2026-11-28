<?php

namespace App\Http\Resources;

use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

class InvoiceNotificationLogResource extends JsonResource
{
    public static $wrap = null;

    public function toArray(Request $request): array
    {
        return [
            'id_log'          => $this->id_log,
            'id_pembayaran'   => $this->id_pembayaran,
            'tipe_notifikasi' => $this->tipe_notifikasi,
            'channel'         => $this->channel,
            'email_klien'     => $this->email_klien,
            'email_admin'     => $this->email_admin,
            'wa_klien'        => $this->wa_klien,
            'wa_admin'        => $this->wa_admin,
            'status_email'    => $this->status_email,
            'status_wa'       => $this->status_wa,
            'pesan_wa'        => $this->pesan_wa,
            'catatan'         => $this->catatan,
            'created_at'      => $this->created_at,
            'admin_pengirim'  => $this->whenLoaded('adminPengirim', fn () => $this->adminPengirim ? [
                'id_user'  => $this->adminPengirim->id_user,
                'nama'     => $this->adminPengirim->nama,
                'username' => $this->adminPengirim->username,
            ] : null),
        ];
    }
}

