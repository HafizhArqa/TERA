<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

class InvoiceNotificationLog extends Model
{
    use HasFactory;

    protected $table = 'invoice_notification_logs';
    protected $primaryKey = 'id_log';

    protected $fillable = [
        'id_pembayaran',
        'tipe_notifikasi',
        'channel',
        'email_klien',
        'email_admin',
        'wa_klien',
        'wa_admin',
        'status_email',
        'status_wa',
        'pesan_wa',
        'catatan',
        'id_admin_pengirim',
    ];

    /**
     * Relasi ke invoice terkait.
     */
    public function invoice()
    {
        return $this->belongsTo(PembayaranInvoice::class, 'id_pembayaran', 'id_pembayaran');
    }

    /**
     * Relasi ke admin pengirim.
     */
    public function adminPengirim()
    {
        return $this->belongsTo(User::class, 'id_admin_pengirim', 'id_user');
    }
}

