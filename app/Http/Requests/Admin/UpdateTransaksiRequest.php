<?php

namespace App\Http\Requests\Admin;

use Illuminate\Foundation\Http\FormRequest;

class UpdateTransaksiRequest extends FormRequest
{
    public function authorize(): bool
    {
        return $this->user() && strtolower((string) $this->user()->role) === 'admin';
    }

    public function rules(): array
    {
        return [
            'id_pelanggan'      => 'required|exists:pelanggan,id_pelanggan',
            'judul_proyek'      => 'required|string|max:150',
            'lokasi_site'       => 'nullable|string|max:150',
            'tgl_mulai'         => 'required|date',
            'tgl_selesai'       => 'required|date|after_or_equal:tgl_mulai',
            'durasi_tahun'      => 'nullable|integer|min:1',
            'unit_terpasang'    => 'required|integer|min:1',
            'nilai_kontrak'     => 'required|numeric|min:0',
            'biaya_otc'         => 'nullable|numeric|min:0',
            'nilai_dp'          => 'nullable|numeric|min:0',
            'angsuran_bulanan'  => 'nullable|numeric|min:0',
            'status_kontrak'    => 'required|in:Aktif,Berakhir,Menunggu,Dibatalkan',
            'catatan'           => 'nullable|string',
            'tipe_transaksi'    => 'nullable|string|max:50',
            'skema_pembayaran'  => 'nullable|string|max:100',
            'nomor_kontrak'     => 'nullable|string|max:100',
            'nomor_po'          => 'nullable|string|max:100',
            'pic_lapangan'      => 'nullable|string|max:100',
            'kontak_pic'        => 'nullable|string|max:50',
            'metode_pengiriman' => 'nullable|string|max:100',
        ];
    }
}

