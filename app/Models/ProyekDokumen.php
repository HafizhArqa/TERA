<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

class ProyekDokumen extends Model
{
    use HasFactory;

    protected $table = 'proyek_dokumen';
    protected $primaryKey = 'id_dokumen';

    protected $fillable = [
        'id_request',
        'id_kontrak',
        'id_pembayaran',
        'jenis_dokumen',
        'nama_file',
        'path_file',
        'ukuran_file',
        'keterangan',
        'id_uploader',
    ];

    protected $casts = [
        'ukuran_file' => 'integer',
    ];

    public function rentalRequest()
    {
        return $this->belongsTo(RentalRequest::class, 'id_request', 'id_request');
    }

    public function kontrakSewa()
    {
        return $this->belongsTo(KontrakSewa::class, 'id_kontrak', 'id_kontrak');
    }

    public function pembayaranInvoice()
    {
        return $this->belongsTo(PembayaranInvoice::class, 'id_pembayaran', 'id_pembayaran');
    }

    public function uploader()
    {
        return $this->belongsTo(User::class, 'id_uploader', 'id_user');
    }

    public function getFileUrlAttribute(): string
    {
        return route('private.file', ['type' => 'dokumen', 'id' => $this->id_dokumen]);
    }

    public function getUkuranFormattedAttribute(): string
    {
        if (!$this->ukuran_file) {
            return '—';
        }
        if ($this->ukuran_file >= 1048576) {
            return number_format($this->ukuran_file / 1048576, 2) . ' MB';
        }
        return number_format($this->ukuran_file / 1024, 1) . ' KB';
    }

    public function getIconClassAttribute(): string
    {
        $ext = strtolower(pathinfo($this->nama_file, PATHINFO_EXTENSION));
        return match ($ext) {
            'pdf' => 'bi-file-earmark-pdf text-danger',
            'doc', 'docx' => 'bi-file-earmark-word text-primary',
            'xls', 'xlsx' => 'bi-file-earmark-excel text-success',
            'jpg', 'jpeg', 'png' => 'bi-file-earmark-image text-warning',
            default => 'bi-file-earmark text-secondary',
        };
    }
}
