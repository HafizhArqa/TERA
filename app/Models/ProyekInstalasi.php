<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

class ProyekInstalasi extends Model
{
    use HasFactory;

    protected $table = 'proyek_instalasi';
    protected $primaryKey = 'id_instalasi';

    protected $fillable = [
        'id_request',
        'tanggal_mulai_rencana',
        'tanggal_selesai_rencana',
        'tanggal_selesai_aktual',
        'lokasi_instalasi',
        'status_instalasi',
        'catatan_pekerjaan',
        'id_admin',
    ];

    protected $casts = [
        'tanggal_mulai_rencana'   => 'date',
        'tanggal_selesai_rencana' => 'date',
        'tanggal_selesai_aktual'  => 'date',
    ];

    public function rentalRequest()
    {
        return $this->belongsTo(RentalRequest::class, 'id_request', 'id_request');
    }

    public function admin()
    {
        return $this->belongsTo(User::class, 'id_admin', 'id_user');
    }

    public function getStatusBadgeAttribute(): string
    {
        return match ($this->status_instalasi) {
            'Belum Dimulai'     => 'bg-secondary text-white',
            'Sedang Berlangsung' => 'bg-warning text-dark',
            'Selesai'           => 'bg-success text-white',
            default             => 'bg-light text-dark',
        };
    }
}
