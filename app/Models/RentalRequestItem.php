<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

class RentalRequestItem extends Model
{
    use HasFactory;

    protected $table = 'rental_request_items';
    protected $primaryKey = 'id_item';

    protected $fillable = [
        'id_request',
        'id_addendum',
        'id_unit',
        'nama_unit_snapshot',
        'kode_unit_snapshot',
        'harga_sewa_snapshot',
        'jumlah',
        'subtotal_per_bulan',
        'catatan',
    ];

    protected $casts = [
        'harga_sewa_snapshot' => 'float',
        'jumlah'              => 'integer',
        'subtotal_per_bulan'  => 'float',
    ];

    /**
     * Relasi ke permintaan sewa induk
     */
    public function rentalRequest()
    {
        return $this->belongsTo(RentalRequest::class, 'id_request', 'id_request');
    }

    /**
     * Relasi ke unit perangkat katalog
     */
    public function unit()
    {
        return $this->belongsTo(Unit::class, 'id_unit', 'id_unit');
    }

    /**
     * Relasi ke addendum kontrak (jika item merupakan penambahan via addendum)
     */
    public function addendum()
    {
        return $this->belongsTo(KontrakAddendum::class, 'id_addendum', 'id_addendum');
    }
}
