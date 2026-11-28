<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

class PembayaranInvoice extends Model
{
    use HasFactory;

    protected $table = 'pembayaran_invoice';
    protected $primaryKey = 'id_pembayaran';

    protected $fillable = [
        'id_kontrak',
        'id_request',
        'nomor_invoice',
        'tipe',
        'periode_tagihan',
        'tgl_jatuh_tempo',
        'total_tagihan',
        'nominal_dasar',
        'status_bayar',
        'tgl_bayar',
        'tanggal_kirim',
        'metode_bayar',
        'bukti_bayar',
        'catatan_verifikasi',
        'catatan',
        'last_notification_sent_at',
        'notification_count',
        'id_admin_verifikator',
    ];

    protected $casts = [
        'tgl_jatuh_tempo'           => 'date',
        'tgl_bayar'                 => 'date',
        'tanggal_kirim'             => 'datetime',
        'last_notification_sent_at' => 'datetime',
        'notification_count'        => 'integer',
        'total_tagihan'             => 'float',
        'nominal_dasar'             => 'float',
    ];

    /**
     * Relasi ke kontrak sewa.
     */
    public function kontrakSewa()
    {
        return $this->belongsTo(KontrakSewa::class, 'id_kontrak', 'id_kontrak');
    }

    /**
     * Relasi ke permintaan sewa
     */
    public function rentalRequest()
    {
        return $this->belongsTo(RentalRequest::class, 'id_request', 'id_request');
    }

    /**
     * Relasi ke admin yang memverifikasi.
     */
    public function verifikator()
    {
        return $this->belongsTo(User::class, 'id_admin_verifikator', 'id_user');
    }

    /**
     * Relasi ke rincian pembayaran parsial / mutasi transfer
     */
    public function detailPembayaran()
    {
        return $this->hasMany(PembayaranDetail::class, 'id_pembayaran', 'id_pembayaran')->orderBy('tanggal_bayar', 'desc');
    }

    /**
     * Relasi ke dokumen faktur / lampiran
     */
    public function dokumen()
    {
        return $this->hasMany(ProyekDokumen::class, 'id_pembayaran', 'id_pembayaran');
    }

    /**
     * Relasi ke riwayat log notifikasi (Email & WhatsApp)
     */
    public function notificationLogs()
    {
        return $this->hasMany(InvoiceNotificationLog::class, 'id_pembayaran', 'id_pembayaran')->orderBy('created_at', 'desc');
    }

    /**
     * Total nominal pembayaran yang terverifikasi
     */
    public function getTotalTerbayarAttribute(): float
    {
        if ($this->relationLoaded('detailPembayaran')) {
            $totalDetail = $this->detailPembayaran
                ->where('status_verifikasi', 'Terverifikasi')
                ->sum('nominal_diterima');
        } else {
            $totalDetail = $this->detailPembayaran()
                ->where('status_verifikasi', 'Terverifikasi')
                ->sum('nominal_diterima');
        }

        if ($totalDetail > 0) {
            return (float) $totalDetail;
        }

        if ($this->status_bayar === 'Lunas') {
            return (float) $this->total_tagihan;
        }

        return 0.0;
    }

    /**
     * Sisa tagihan belum dibayar
     */
    public function getSisaTagihanAttribute(): float
    {
        $sisa = $this->total_tagihan - $this->total_terbayar;
        return max(0, (float) $sisa);
    }

    /**
     * Badge status tagihan
     */
    public function getStatusBadgeAttribute(): string
    {
        return match ($this->status_bayar) {
            'Lunas'               => 'bg-success text-white',
            'Menunggu',
            'Menunggu Pembayaran' => 'bg-warning text-dark',
            'Draft'               => 'bg-secondary text-white',
            'Terkirim'            => 'bg-info text-dark',
            'Terlambat'           => 'bg-danger text-white',
            'Dibatalkan'          => 'bg-dark text-white',
            default               => 'bg-secondary text-white',
        };
    }

    /**
     * Generate nomor invoice otomatis yang unik dan aman dari tabrakan / duplicate entry.
     */
    public static function generateNomorInvoice(?string $prefix = null): string
    {
        $prefix = $prefix ?: ('INV/' . date('Ym') . '/');

        $existing = self::where('nomor_invoice', 'like', $prefix . '%')
            ->pluck('nomor_invoice');

        $maxNumber = 0;
        foreach ($existing as $no) {
            $lastPart = substr($no, strlen($prefix));
            if (preg_match('/^(\d+)$/', $lastPart, $matches)) {
                $num = intval($matches[1]);
                if ($num > $maxNumber) {
                    $maxNumber = $num;
                }
            }
        }

        $next = $maxNumber + 1;
        $nomorInvoice = $prefix . str_pad($next, 4, '0', STR_PAD_LEFT);

        while (self::where('nomor_invoice', $nomorInvoice)->exists()) {
            $next++;
            $nomorInvoice = $prefix . str_pad($next, 4, '0', STR_PAD_LEFT);
        }

        return $nomorInvoice;
    }
}
