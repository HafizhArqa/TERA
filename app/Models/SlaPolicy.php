<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class SlaPolicy extends Model
{
    protected $table = 'sla_policies';
    protected $primaryKey = 'id_policy';

    protected $fillable = [
        'prioritas',
        'label_layanan',
        'target_respon_menit',
        'target_selesai_jam',
        'target_uptime_persen',
        'auto_tukar_unit',
        'deskripsi',
        'is_active',
    ];

    protected $casts = [
        'target_respon_menit'  => 'integer',
        'target_selesai_jam'   => 'integer',
        'target_uptime_persen' => 'float',
        'auto_tukar_unit'      => 'boolean',
        'is_active'            => 'boolean',
    ];

    public function tickets()
    {
        return $this->hasMany(SlaTicket::class, 'id_policy', 'id_policy');
    }

    public function getTargetResponLabelAttribute(): string
    {
        $m = (int) $this->target_respon_menit;
        if ($m >= 60 && $m % 60 === 0) {
            return ($m / 60) . ' Jam';
        }
        return $m . ' Menit';
    }
}

