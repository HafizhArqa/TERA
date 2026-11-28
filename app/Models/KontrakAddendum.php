<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

class KontrakAddendum extends Model
{
    use HasFactory;

    protected $table = 'kontrak_addendum';
    protected $primaryKey = 'id_addendum';

    protected $fillable = [
        'id_kontrak',
        'id_request',
        'nomor_addendum',
        'judul_addendum',
        'tanggal_efektif',
        'tanggal_selesai',
        'durasi_bulan',
        'total_unit',
        'tambahan_bulanan',
        'total_nilai_addendum',
        'status_addendum',
        'catatan',
        'file_dokumen',
        'id_user',
    ];

    protected $casts = [
        'tanggal_efektif'      => 'date',
        'tanggal_selesai'      => 'date',
        'tambahan_bulanan'     => 'decimal:2',
        'total_nilai_addendum' => 'decimal:2',
    ];

    /**
     * Accessor untuk link file dokumen permohonan addendum
     */
    public function getFileUrlAttribute(): ?string
    {
        if (!$this->file_dokumen) {
            return null;
        }
        if (str_starts_with($this->file_dokumen, 'http://') || str_starts_with($this->file_dokumen, 'https://')) {
            return $this->file_dokumen;
        }
        return route('private.file', ['type' => 'addendum', 'id' => $this->id_addendum]);
    }

    /**
     * Badge status addendum
     */
    public function getStatusBadgeAttribute(): string
    {
        return match ($this->status_addendum) {
            'Aktif', 'Disetujui'            => 'bg-success',
            'Menunggu Review', 'Diajukan Klien' => 'bg-warning text-dark',
            'Ditolak'                       => 'bg-danger',
            default                         => 'bg-secondary',
        };
    }

    /**
     * Generator nomor addendum aman anti-duplikasi
     */
    public static function generateNomorAddendum($kontrak = null, $proyek = null): string
    {
        if ($kontrak && !empty($kontrak->nomor_kontrak)) {
            $prefix = $kontrak->nomor_kontrak . '/ADD-';
        } elseif ($proyek && !empty($proyek->nomor_request)) {
            $prefix = $proyek->nomor_request . '/ADD-';
        } else {
            $prefix = 'ADD/' . date('Ym') . '/';
        }

        $count = self::where('nomor_addendum', 'like', $prefix . '%')->count() + 1;
        $nomor = $prefix . str_pad($count, 2, '0', STR_PAD_LEFT);

        while (self::where('nomor_addendum', $nomor)->exists()) {
            $count++;
            $nomor = $prefix . str_pad($count, 2, '0', STR_PAD_LEFT);
        }

        return $nomor;
    }

    public function kontrak()
    {
        return $this->belongsTo(KontrakSewa::class, 'id_kontrak', 'id_kontrak');
    }

    public function request()
    {
        return $this->belongsTo(RentalRequest::class, 'id_request', 'id_request');
    }

    public function items()
    {
        return $this->hasMany(RentalRequestItem::class, 'id_addendum', 'id_addendum');
    }

    public function user()
    {
        return $this->belongsTo(User::class, 'id_user', 'id_user');
    }
}

