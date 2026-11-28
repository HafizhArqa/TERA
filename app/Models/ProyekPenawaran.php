<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

class ProyekPenawaran extends Model
{
    use HasFactory;

    protected $table = 'proyek_penawaran';
    protected $primaryKey = 'id_penawaran';

    protected $fillable = [
        'id_request',
        'nomor_penawaran',
        'tanggal_penawaran',
        'nilai_penawaran',
        'masa_berlaku',
        'catatan_penawaran',
        'file_penawaran',
        'nomor_penawaran_resmi',
        'tanggal_penawaran_resmi',
        'nilai_penawaran_resmi',
        'file_penawaran_resmi',
        'status_lelang',
        'tanggal_hasil_lelang',
        'file_hasil_lelang',
        'catatan_lelang',
        'id_admin',
        'client_notif_unread',
        'client_notif_summary',
        'client_notif_at',
    ];

    protected $casts = [
        'tanggal_penawaran'       => 'date',
        'masa_berlaku'            => 'date',
        'nilai_penawaran'         => 'float',
        'tanggal_penawaran_resmi' => 'date',
        'nilai_penawaran_resmi'   => 'float',
        'tanggal_hasil_lelang'    => 'date',
        'client_notif_unread'     => 'boolean',
        'client_notif_at'         => 'datetime',
    ];

    public function rentalRequest()
    {
        return $this->belongsTo(RentalRequest::class, 'id_request', 'id_request');
    }

    public function admin()
    {
        return $this->belongsTo(User::class, 'id_admin', 'id_user');
    }

    public function getFilePenawaranUrlAttribute(): ?string
    {
        return $this->file_penawaran
            ? route('private.file', ['type' => 'penawaran', 'id' => $this->id_penawaran, 'field' => 'file_penawaran'])
            : null;
    }

    public function getFilePenawaranResmiUrlAttribute(): ?string
    {
        return $this->file_penawaran_resmi
            ? route('private.file', ['type' => 'penawaran', 'id' => $this->id_penawaran, 'field' => 'file_penawaran_resmi'])
            : null;
    }

    public function getFileHasilLelangUrlAttribute(): ?string
    {
        return $this->file_hasil_lelang
            ? route('private.file', ['type' => 'penawaran', 'id' => $this->id_penawaran, 'field' => 'file_hasil_lelang'])
            : null;
    }
}
