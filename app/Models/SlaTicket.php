<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class SlaTicket extends Model
{
    protected $table = 'sla_tickets';
    protected $primaryKey = 'id_sla';

    protected $fillable = [
        'nomor_tiket',
        'id_kontrak',
        'id_pelanggan',
        'id_unit',
        'id_policy',
        'id_user_pelapor',
        'id_admin_penangan',
        'kategori_gangguan',
        'prioritas',
        'judul',
        'deskripsi',
        'lokasi_site',
        'jumlah_unit_terdampak',
        'butuh_tukar_unit',
        'status',
        'batas_respon_at',
        'batas_selesai_at',
        'direspon_at',
        'selesai_at',
        'sla_respon_status',
        'sla_selesai_status',
        'eskalasi_level',
        'unit_pengganti_info',
        'tindakan_teknisi',
        'catatan_penyelesaian',
        'rating_klien',
        'ulasan_klien',
    ];

    protected $casts = [
        'jumlah_unit_terdampak' => 'integer',
        'butuh_tukar_unit'      => 'boolean',
        'eskalasi_level'        => 'integer',
        'rating_klien'          => 'integer',
        'batas_respon_at'       => 'datetime',
        'batas_selesai_at'      => 'datetime',
        'direspon_at'           => 'datetime',
        'selesai_at'            => 'datetime',
    ];

    public function kontrak()
    {
        return $this->belongsTo(KontrakSewa::class, 'id_kontrak', 'id_kontrak');
    }

    public function pelanggan()
    {
        return $this->belongsTo(Pelanggan::class, 'id_pelanggan', 'id_pelanggan');
    }

    public function unit()
    {
        return $this->belongsTo(Unit::class, 'id_unit', 'id_unit');
    }

    public function policy()
    {
        return $this->belongsTo(SlaPolicy::class, 'id_policy', 'id_policy');
    }

    public function pelapor()
    {
        return $this->belongsTo(User::class, 'id_user_pelapor', 'id_user');
    }

    public function penangan()
    {
        return $this->belongsTo(User::class, 'id_admin_penangan', 'id_user');
    }

    public function logs()
    {
        return $this->hasMany(SlaLog::class, 'id_sla', 'id_sla')->orderBy('created_at', 'desc');
    }

    public function getIsOpenAttribute(): bool
    {
        return !in_array($this->status, ['Selesai', 'Ditutup'], true);
    }

    public function getIsBreachedAttribute(): bool
    {
        return $this->sla_selesai_status === 'Terlewat' || $this->sla_respon_status === 'Terlewat';
    }

    public function getIsAtRiskAttribute(): bool
    {
        return !$this->is_breached && $this->sla_selesai_status === 'Mendekati Batas';
    }

    public function getSisaWaktuLabelAttribute(): string
    {
        if (!$this->is_open) {
            return $this->sla_selesai_status === 'Terlewat' ? 'Selesai (Lewat SLA)' : 'Selesai Tepat Waktu';
        }

        if (!$this->batas_selesai_at) {
            return 'Aktif';
        }

        $now = now();
        if ($now->gt($this->batas_selesai_at)) {
            $diffMinutes = (int) $this->batas_selesai_at->diffInMinutes($now);
            $hours = intdiv($diffMinutes, 60);
            $mins  = $diffMinutes % 60;
            return $hours > 0 ? "Lewat {$hours}j {$mins}m" : "Lewat {$mins} menit";
        }

        $diffMinutes = (int) $now->diffInMinutes($this->batas_selesai_at);
        $hours = intdiv($diffMinutes, 60);
        $mins  = $diffMinutes % 60;
        return $hours > 0 ? "Sisa {$hours}j {$mins}m" : "Sisa {$mins} menit";
    }

    public function getWaktuResponMenitAttribute(): ?int
    {
        if (!$this->direspon_at || !$this->created_at) {
            return null;
        }
        return max(1, (int) $this->created_at->diffInMinutes($this->direspon_at));
    }

    public function getWaktuSelesaiJamAttribute(): ?float
    {
        if (!$this->selesai_at || !$this->created_at) {
            return null;
        }
        return round($this->created_at->diffInMinutes($this->selesai_at) / 60, 1);
    }
}

