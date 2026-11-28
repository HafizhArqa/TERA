<?php

namespace App\Http\Requests\Admin;

use Illuminate\Foundation\Http\FormRequest;

class StoreTransaksiRequest extends FormRequest
{
    public function authorize(): bool
    {
        return $this->user() && strtolower((string) $this->user()->role) === 'admin';
    }

    public function rules(): array
    {
        $tipe = $this->input('tipe_pengadaan', 'Sewa') === 'Jual Lepas' ? 'Jual Lepas' : 'Sewa';

        return [
            'id_pelanggan'      => 'required|exists:pelanggan,id_pelanggan',
            'judul_proyek'      => 'required|string|max:150',
            'lokasi_site'       => $tipe === 'Sewa' ? 'required|string|max:150' : 'nullable|string|max:150',
            'tgl_mulai'         => 'required|date',
            'tgl_selesai'       => 'required|date|after_or_equal:tgl_mulai',
            'durasi_bulan'      => 'nullable|integer|min:1|max:120',
            'durasi_tahun'      => 'nullable|numeric|min:0.5',
            'unit_terpasang'    => 'nullable|integer|min:1',
            'nilai_kontrak'     => 'required|numeric|min:0',
            'biaya_otc'         => 'nullable|numeric|min:0',
            'nilai_dp'          => 'nullable|numeric|min:0',
            'angsuran_bulanan'  => 'nullable|numeric|min:0',
            'status_kontrak'    => 'nullable|string|max:50',
            'status_permohonan' => 'nullable|in:Baru,Ditinjau,Penawaran',
            'catatan'           => 'nullable|string',
            'id_unit'           => 'nullable|exists:unit,id_unit',
            'tahap_proses'      => 'nullable|string|max:100',
            'tipe_pengadaan'    => 'nullable|string|in:Sewa,Jual Lepas',
            'skema_pembayaran'  => 'nullable|string|max:100',
            'metode_pengiriman' => 'nullable|string|max:100',
            'nomor_kontrak'     => 'nullable|string|max:100',
            'nomor_po'          => 'nullable|string|max:100',
            'pic_lapangan'      => 'nullable|string|max:100',
            'kontak_pic'        => 'nullable|string|max:50',
            'items_json'        => 'required|string',
        ];
    }
}

