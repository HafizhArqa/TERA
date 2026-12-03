<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

class PembayaranDetail extends Model
{
    use HasFactory;

    protected $table = 'pembayaran_detail';
    protected $primaryKey = 'id_detail';

    protected $fillable = [
        'id_pembayaran',
        'tanggal_bayar',
        'nominal_diterima',
        'pph23_potongan_nominal',
        'nama_pengirim',
        'bank_pengirim',
        'referensi_transfer',
        'catatan_admin',
        'file_bukti_transfer',
        'file_bukti_mutasi',
        'status_verifikasi',
        'catatan_verifikasi',
        'id_admin_verifikator',
        'tanggal_verifikasi',
    ];

    protected $casts = [
        'tanggal_bayar'          => 'date',
        'nominal_diterima'       => 'float',
        'pph23_potongan_nominal' => 'float',
        'tanggal_verifikasi'     => 'datetime',
    ];

    public function pembayaran()
    {
        return $this->belongsTo(PembayaranInvoice::class, 'id_pembayaran', 'id_pembayaran');
    }

    public function invoice()
    {
        return $this->belongsTo(PembayaranInvoice::class, 'id_pembayaran', 'id_pembayaran');
    }

    public function verifikator()
    {
        return $this->belongsTo(User::class, 'id_admin_verifikator', 'id_user');
    }

    public function getFileBuktiTransferUrlAttribute(): ?string
    {
        return $this->file_bukti_transfer
            ? route('private.file', ['type' => 'pembayaran', 'id' => $this->id_detail, 'field' => 'file_bukti_transfer'])
            : null;
    }

    public function getFileBuktiMutasiUrlAttribute(): ?string
    {
        return $this->file_bukti_mutasi
            ? route('private.file', ['type' => 'pembayaran', 'id' => $this->id_detail, 'field' => 'file_bukti_mutasi'])
            : null;
    }

    public function getStatusBadgeAttribute(): string
    {
        return match ($this->status_verifikasi) {
            'Terverifikasi'      => 'bg-success text-white',
            'Menunggu Verifikasi' => 'bg-warning text-dark',
            'Ditolak'            => 'bg-danger text-white',
            default              => 'bg-secondary text-white',
        };
    }
}
