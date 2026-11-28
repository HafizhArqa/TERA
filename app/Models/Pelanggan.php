<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

class Pelanggan extends Model
{
    use HasFactory;

    protected $table = 'pelanggan';
    protected $primaryKey = 'id_pelanggan';

    protected $fillable = [
        'id_user',
        'nama_perusahaan',
        'pic_nama',
        'pic_jabatan',
        'pic_telepon',
        'pic_email',
        'alamat_kantor',
        'npwp',
        'status_aktif',
        'catatan',
    ];

    /**
     * Relasi ke akun user (login portal).
     */
    public function user()
    {
        return $this->belongsTo(User::class, 'id_user', 'id_user');
    }

    /**
     * Accessor untuk mendapatkan akun user terkait (strict: berdasarkan id_user atau email unik yang belum bertuan).
     */
    public function getUserAccountAttribute()
    {
        if ($this->relationLoaded('user') && $this->user) {
            return $this->user;
        }

        if ($this->id_user) {
            $u = User::find($this->id_user);
            if ($u) {
                return $u;
            }
        }

        // Fallback aman: hanya cocokkan email PIC jika akun user Pelanggan tersebut tidak dimiliki pelanggan lain
        if (!empty($this->pic_email)) {
            $byEmail = User::whereRaw('LOWER(email) = ?', [strtolower(trim((string) $this->pic_email))])
                ->whereRaw('LOWER(role) = ?', ['pelanggan'])
                ->first();
            if ($byEmail && !self::where('id_user', $byEmail->id_user)->where('id_pelanggan', '!=', $this->id_pelanggan)->exists()) {
                return $byEmail;
            }
        }

        return null;
    }

    /**
     * Relasi ke kontrak sewa.
     */
    public function kontrakSewa()
    {
        return $this->hasMany(KontrakSewa::class, 'id_pelanggan', 'id_pelanggan');
    }

    /**
     * Relasi ke permintaan sewa rental_requests.
     */
    public function rentalRequests()
    {
        return $this->hasMany(RentalRequest::class, 'id_pelanggan', 'id_pelanggan');
    }
}
