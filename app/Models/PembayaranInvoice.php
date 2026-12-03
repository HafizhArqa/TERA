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
        'jenis_pajak',
        'ppn_persen',
        'ppn_nominal',
        'pph23_persen',
        'pph23_nominal',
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
        'ppn_persen'                => 'float',
        'ppn_nominal'               => 'float',
        'pph23_persen'              => 'float',
        'pph23_nominal'             => 'float',
    ];

    public const TAX_PRESETS = [
        'none'           => 'Tanpa Pajak (0%)',
        'ppn_11'         => 'PPN 11% (Sewa / Penjualan Barang)',
        'pph23_2'        => 'Potongan PPh 23 2% (Jasa Instalasi / Jasa)',
        'ppn_11_pph23_2' => 'PPN 11% + Potongan PPh 23 2% (Sewa / Jasa Lengkap)',
    ];

    /**
     * Hitung rincian pajak terstandarisasi (tanpa input persentase manual):
     * - PPN 11% menambah tagihan (Sewa / Penjualan Barang)
     * - PPh 23 2% memotong tagihan yang dibayar klien (Jasa Instalasi / Jasa Barang)
     *
     * @return array{nominal_dasar: float, jenis_pajak: string, ppn_persen: float, ppn_nominal: float, pph23_persen: float, pph23_nominal: float, total_tagihan: float}
     */
    public static function calculateTaxPayload(float $dpp, string $jenisPajak = 'none'): array
    {
        $base = max(0.0, round($dpp, 2));
        $mode = array_key_exists($jenisPajak, self::TAX_PRESETS) ? $jenisPajak : 'none';

        $ppnPersen   = in_array($mode, ['ppn_11', 'ppn_11_pph23_2'], true) ? 11.0 : 0.0;
        $pph23Persen = in_array($mode, ['pph23_2', 'ppn_11_pph23_2'], true) ? 2.0 : 0.0;

        $ppnNominal   = round($base * ($ppnPersen / 100.0), 2);
        $pph23Nominal = round($base * ($pph23Persen / 100.0), 2);
        $totalNeto    = round(max(0.0, $base + $ppnNominal - $pph23Nominal), 2);

        return [
            'nominal_dasar' => $base,
            'jenis_pajak'   => $mode,
            'ppn_persen'    => $ppnPersen,
            'ppn_nominal'   => $ppnNominal,
            'pph23_persen'  => $pph23Persen,
            'pph23_nominal' => $pph23Nominal,
            'total_tagihan' => $totalNeto,
        ];
    }

    public function getDppAmountAttribute(): float
    {
        if ($this->nominal_dasar !== null && (float) $this->nominal_dasar > 0) {
            return (float) $this->nominal_dasar;
        }

        return (float) $this->total_tagihan;
    }

    public function getTaxLabelAttribute(): string
    {
        $mode = $this->jenis_pajak ?: 'none';
        if ($mode === 'none' && ((float) $this->ppn_persen > 0 || (float) $this->pph23_persen > 0)) {
            if ((float) $this->ppn_persen > 0 && (float) $this->pph23_persen > 0) {
                $mode = 'ppn_11_pph23_2';
            } elseif ((float) $this->ppn_persen > 0) {
                $mode = 'ppn_11';
            } elseif ((float) $this->pph23_persen > 0) {
                $mode = 'pph23_2';
            }
        }

        return self::TAX_PRESETS[$mode] ?? self::TAX_PRESETS['none'];
    }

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
