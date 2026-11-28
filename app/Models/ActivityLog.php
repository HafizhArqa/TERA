<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Facades\Auth;

class ActivityLog extends Model
{
    use HasFactory;

    protected $table = 'activity_log';
    protected $primaryKey = 'id_log';

    protected $fillable = [
        'id_request',
        'id_kontrak',
        'id_user',
        'aksi',
        'deskripsi',
        'data_lama',
        'data_baru',
    ];

    public function rentalRequest()
    {
        return $this->belongsTo(RentalRequest::class, 'id_request', 'id_request');
    }

    public function kontrak()
    {
        return $this->belongsTo(KontrakSewa::class, 'id_kontrak', 'id_kontrak');
    }

    public function user()
    {
        return $this->belongsTo(User::class, 'id_user', 'id_user');
    }

    /**
     * Helper cepat untuk mencatat audit trail aktivitas
     */
    public static function catat($idRequest, $idKontrak, string $aksi, ?string $deskripsi = null, $dataLama = null, $dataBaru = null)
    {
        return self::create([
            'id_request' => $idRequest,
            'id_kontrak' => $idKontrak,
            'id_user'    => Auth::id(),
            'aksi'       => $aksi,
            'deskripsi'  => $deskripsi,
            'data_lama'  => is_array($dataLama) ? json_encode($dataLama) : $dataLama,
            'data_baru'  => is_array($dataBaru) ? json_encode($dataBaru) : $dataBaru,
        ]);
    }
}
