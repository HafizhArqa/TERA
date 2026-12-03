<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

class KontrakSewa extends Model
{
    use HasFactory;

    protected $table = 'kontrak_sewa';
    protected $primaryKey = 'id_kontrak';

    protected $fillable = [
        'id_pelanggan',
        'id_request',
        'nomor_kontrak',
        'tipe_transaksi',
        'skema_pembayaran',
        'metode_pengiriman',
        'nomor_po',
        'judul_proyek',
        'lokasi_site',
        'pic_lapangan',
        'kontak_pic',
        'tgl_mulai',
        'tgl_selesai',
        'durasi_tahun',
        'durasi_bulan',
        'unit_terpasang',
        'nilai_kontrak',
        'nilai_kontrak_dasar',
        'nilai_dp',
        'angsuran_bulanan',
        'angsuran_bulanan_dasar',
        'biaya_otc',
        'sla_persen_aktual',
        'sla_persen_manual',
        'sla_target_persen',
        'sla_evaluasi_klien_catatan',
        'sla_evaluasi_klien_at',
        'potongan_sla_nominal',
        'status_kontrak',
        'kondisi_pengembalian',
        'jumlah_unit_rusak',
        'jumlah_unit_hilang',
        'biaya_ganti_rugi_rusak',
        'biaya_ganti_rugi_hilang',
        'total_denda_kerusakan',
        'catatan_kondisi_kontrak',
        'sumber_transaksi',
        'id_user',
        'catatan',
    ];

    protected $casts = [
        'tgl_mulai' => 'date',
        'tgl_selesai' => 'date',
        'durasi_tahun' => 'integer',
        'durasi_bulan' => 'integer',
        'unit_terpasang' => 'integer',
        'nilai_kontrak'          => 'float',
        'nilai_kontrak_dasar'    => 'float',
        'nilai_dp'               => 'float',
        'angsuran_bulanan'       => 'float',
        'angsuran_bulanan_dasar' => 'float',
        'biaya_otc'              => 'float',
        'sla_persen_aktual'      => 'float',
        'sla_persen_manual'      => 'float',
        'sla_target_persen'      => 'float',
        'sla_evaluasi_klien_at'  => 'datetime',
        'potongan_sla_nominal'   => 'float',
        'jumlah_unit_rusak'      => 'integer',
        'jumlah_unit_hilang'     => 'integer',
        'biaya_ganti_rugi_rusak' => 'float',
        'biaya_ganti_rugi_hilang'=> 'float',
        'total_denda_kerusakan'  => 'float',
    ];

    /**
     * Relasi ke pelanggan.
     */
    public function pelanggan()
    {
        return $this->belongsTo(Pelanggan::class, 'id_pelanggan', 'id_pelanggan');
    }

    /**
     * Relasi ke user pembuat transaksi (Admin / Pelanggan).
     */
    public function pembuat()
    {
        return $this->belongsTo(User::class, 'id_user', 'id_user');
    }

    /**
     * Relasi ke daftar pembayaran invoice.
     */
    public function pembayaranInvoice()
    {
        return $this->hasMany(PembayaranInvoice::class, 'id_kontrak', 'id_kontrak');
    }

    /**
     * Relasi ke permohonan sewa asal (rental_request)
     */
    public function rentalRequest()
    {
        return $this->belongsTo(RentalRequest::class, 'id_request', 'id_request');
    }

    /**
     * Relasi ke dokumen proyek
     */
    public function dokumen()
    {
        return $this->hasMany(ProyekDokumen::class, 'id_kontrak', 'id_kontrak');
    }

    /**
     * Relasi ke addendum penambahan kontrak
     */
    public function addenda()
    {
        return $this->hasMany(KontrakAddendum::class, 'id_kontrak', 'id_kontrak')->orderBy('tanggal_efektif', 'asc');
    }

    /**
     * Relasi ke log aktivitas
     */
    public function activityLogs()
    {
        return $this->hasMany(ActivityLog::class, 'id_kontrak', 'id_kontrak')->orderBy('created_at', 'desc');
    }

    /**
     * Helper accessor untuk label sumber transaksi.
     */
    public function getSumberTransaksiLabelAttribute(): string
    {
        return $this->sumber_transaksi ?: 'Admin';
    }

    /**
     * Hitung sisa masa kontrak (dalam bulan) untuk default durasi addendum.
     */
    public function getSisaBulanAttribute(): int
    {
        if ($this->tgl_selesai) {
            $end = $this->tgl_selesai instanceof \Carbon\Carbon
                ? $this->tgl_selesai
                : \Carbon\Carbon::parse($this->tgl_selesai);
            if ($end->isFuture()) {
                return max(1, (int) ceil(now()->floatDiffInMonths($end)));
            }

            return 1;
        }

        return max(1, (int) ($this->durasi_bulan ?: (($this->durasi_tahun ?: 1) * 12)));
    }
}
