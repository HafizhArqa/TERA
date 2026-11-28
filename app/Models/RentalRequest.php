<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

class RentalRequest extends Model
{
    use HasFactory;

    protected $table = 'rental_requests';
    protected $primaryKey = 'id_request';

    protected $fillable = [
        'nomor_request',
        'tipe_transaksi',
        'skema_pembayaran',
        'id_user',
        'id_pelanggan',
        'status',
        'tahap_proses',
        'lokasi_site',
        'durasi_sewa_bulan',
        'estimasi_nilai_bulanan',
        'estimasi_total',
        'nilai_dp',
        'angsuran_bulanan',
        'biaya_otc',
        'catatan_pelanggan',
        'catatan_internal',
        'id_kontrak',
    ];

    protected $casts = [
        'durasi_sewa_bulan'      => 'integer',
        'estimasi_nilai_bulanan' => 'float',
        'estimasi_total'         => 'float',
        'nilai_dp'               => 'float',
        'angsuran_bulanan'       => 'float',
        'biaya_otc'              => 'float',
    ];

    /**
     * Relasi ke item permohonan sewa
     */
    public function items()
    {
        return $this->hasMany(RentalRequestItem::class, 'id_request', 'id_request');
    }

    /**
     * Relasi ke data penawaran / lelang
     */
    public function penawaran()
    {
        return $this->hasOne(ProyekPenawaran::class, 'id_request', 'id_request');
    }

    /**
     * Relasi ke data jadwal & catatan instalasi
     */
    public function instalasi()
    {
        return $this->hasOne(ProyekInstalasi::class, 'id_request', 'id_request');
    }

    /**
     * Relasi ke dokumen proyek
     */
    public function dokumen()
    {
        return $this->hasMany(ProyekDokumen::class, 'id_request', 'id_request');
    }

    /**
     * Relasi ke kontrak sewa resmi
     */
    public function kontrak()
    {
        return $this->belongsTo(KontrakSewa::class, 'id_kontrak', 'id_kontrak');
    }

    /**
     * Relasi ke addendum penambahan kontrak
     */
    public function addenda()
    {
        return $this->hasMany(KontrakAddendum::class, 'id_request', 'id_request')->orderBy('tanggal_efektif', 'asc');
    }

    /**
     * Relasi ke akun pengguna (Pelanggan)
     */
    public function user()
    {
        return $this->belongsTo(User::class, 'id_user', 'id_user');
    }

    /**
     * Relasi ke entitas profil perusahaan Pelanggan
     */
    public function pelanggan()
    {
        return $this->belongsTo(Pelanggan::class, 'id_pelanggan', 'id_pelanggan');
    }

    /**
     * Relasi ke invoice yang terkait langsung dengan request ini
     */
    public function invoices()
    {
        return $this->hasMany(PembayaranInvoice::class, 'id_request', 'id_request');
    }

    /**
     * Relasi ke log aktivitas
     */
    public function activityLogs()
    {
        return $this->hasMany(ActivityLog::class, 'id_request', 'id_request')->orderBy('created_at', 'desc');
    }

    /**
     * Accessor untuk nama klien
     */
    public function getNamaKlienAttribute(): string
    {
        if ($this->pelanggan && $this->pelanggan->nama_perusahaan) {
            return $this->pelanggan->nama_perusahaan;
        }
        if ($this->user) {
            return $this->user->displayName;
        }
        return 'Pelanggan Umum';
    }

    /**
     * Accessor untuk warna badge status
     */
    public function getStatusBadgeAttribute(): string
    {
        return match ($this->status) {
            'Baru'        => 'bg-info text-dark',
            'Ditinjau'    => 'bg-secondary text-white',
            'Penawaran'   => 'bg-primary text-white',
            'Menang'      => 'bg-success text-white',
            'Kalah'       => 'bg-danger text-white',
            'Instalasi'   => 'bg-warning text-dark',
            'Aktif'       => 'bg-success text-white',
            'Selesai'     => 'bg-dark text-white',
            'Dibatalkan'  => 'bg-danger text-white',
            default       => 'bg-secondary text-white',
        };
    }

    /**
     * Menghitung step aktif pada timeline (1..8)
     */
    public function getStepIndexAttribute(): int
    {
        return match ($this->status) {
            'Baru'       => 1, // Permintaan Masuk
            'Ditinjau'   => 1,
            'Penawaran'  => 2, // Penawaran & Lelang
            'Menang'     => 3, // Pemenang & Persiapan
            'Instalasi'  => 4, // Instalasi Perangkat
            'Aktif'      => 5, // Kontrak & Penagihan Berjalan
            'Selesai'    => 8, // Selesai / Purna Sewa
            'Kalah'      => 2,
            'Dibatalkan' => 1,
            default      => 1,
        };
    }
}
