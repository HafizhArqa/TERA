<?php

namespace App\Http\Requests\Pelanggan;

use Illuminate\Foundation\Http\FormRequest;

class StoreRentalRequestRequest extends FormRequest
{
    public function authorize(): bool
    {
        return $this->user() && strtolower((string) $this->user()->role) === 'pelanggan';
    }

    public function rules(): array
    {
        return [
            'id_unit_direct'    => 'nullable|integer|exists:unit,id_unit',
            'jumlah_direct'     => 'nullable|integer|min:1|max:1000',
            'id_pelanggan'      => 'nullable|exists:pelanggan,id_pelanggan',
            'nama_perusahaan'   => 'nullable|string|max:150',
            'npwp'              => 'nullable|string|max:50',
            'pic_nama'          => 'nullable|string|max:100',
            'pic_telepon'       => 'nullable|string|max:30',
            'pic_email'         => 'nullable|email|max:100',
            'tipe_transaksi'    => 'nullable|in:Sewa,Jual Lepas',
            'skema_pembayaran'  => 'nullable|in:Bulanan,Termin,Lunas',
            'lokasi_site'       => 'required|string|max:150',
            'durasi_sewa_bulan' => 'nullable|integer|min:6|max:60',
            'catatan_pelanggan' => 'nullable|string',
        ];
    }
}

