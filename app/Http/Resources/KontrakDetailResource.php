<?php

namespace App\Http\Resources;

use Carbon\Carbon;
use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

class KontrakDetailResource extends JsonResource
{
    public static $wrap = null;

    public function toArray(Request $request): array
    {
        return [
            'success'   => true,
            'kontrak'   => [
                'id_kontrak'       => $this->id_kontrak,
                'id_request'       => $this->id_request,
                'nomor_kontrak'    => $this->nomor_kontrak,
                'judul_proyek'     => $this->judul_proyek,
                'lokasi_site'      => $this->lokasi_site ?? '—',
                'tgl_mulai'        => $this->tgl_mulai ? $this->tgl_mulai->format('d M Y') : '—',
                'tgl_selesai'      => $this->tgl_selesai ? $this->tgl_selesai->format('d M Y') : '—',
                'durasi_tahun'     => $this->durasi_tahun,
                'unit_terpasang'   => $this->unit_terpasang,
                'nilai_kontrak'    => number_format($this->nilai_kontrak, 0, ',', '.'),
                'biaya_otc'        => number_format($this->biaya_otc, 0, ',', '.'),
                'status_kontrak'   => $this->status_kontrak,
                'sumber_transaksi' => $this->sumber_transaksi_label,
                'pembuat_nama'     => $this->pembuat ? ($this->pembuat->nama ?: $this->pembuat->username) : 'Admin',
                'catatan'          => $this->catatan ?? 'Tidak ada catatan tambahan.',
                'created_at'       => $this->created_at ? $this->created_at->format('d M Y, H:i') : '—',
            ],
            'pelanggan' => [
                'nama_perusahaan' => $this->pelanggan->nama_perusahaan ?? '—',
                'npwp'            => $this->pelanggan->npwp ?? '—',
                'pic_nama'        => $this->pelanggan->pic_nama ?? '—',
                'pic_jabatan'     => $this->pelanggan->pic_jabatan ?? '—',
                'pic_telepon'     => $this->pelanggan->pic_telepon ?? '—',
                'pic_email'       => $this->pelanggan->pic_email ?? '—',
                'alamat_kantor'   => $this->pelanggan->alamat_kantor ?? '—',
            ],
            'invoices'  => $this->pembayaranInvoice->map(function ($inv) {
                return [
                    'id_pembayaran'   => $inv->id_pembayaran,
                    'nomor_invoice'   => $inv->nomor_invoice,
                    'tipe'            => $inv->tipe,
                    'periode_tagihan' => $inv->periode_tagihan ?: '—',
                    'tgl_jatuh_tempo' => $inv->tgl_jatuh_tempo ? Carbon::parse($inv->tgl_jatuh_tempo)->format('d M Y') : '—',
                    'total_tagihan'   => number_format($inv->total_tagihan, 0, ',', '.'),
                    'status_bayar'    => $inv->status_bayar,
                    'verifikator'     => $inv->verifikator ? ($inv->verifikator->nama ?: $inv->verifikator->username) : null,
                ];
            })->values()->all(),
        ];
    }
}

