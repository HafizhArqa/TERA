<?php

namespace Database\Seeders;

use Illuminate\Database\Seeder;
use App\Models\KontrakSewa;
use App\Models\RentalRequest;
use App\Models\PembayaranInvoice;
use App\Models\ProyekPenawaran;
use App\Models\ProyekInstalasi;
use App\Models\ActivityLog;
use Carbon\Carbon;

class SyncRentalRequestSeeder extends Seeder
{
    public function run(): void
    {
        $kontrakList = KontrakSewa::all();
        foreach ($kontrakList as $k) {
            if (!$k->id_request) {
                $createdAt = $k->created_at ?: Carbon::now();
                $req = RentalRequest::create([
                    'nomor_request' => 'REQ/' . $createdAt->format('Ym') . '/' . str_pad($k->id_kontrak, 4, '0', STR_PAD_LEFT),
                    'id_pelanggan' => $k->id_pelanggan,
                    'id_user' => $k->id_user,
                    'status' => ($k->status_kontrak === 'Aktif' ? 'Aktif' : ($k->status_kontrak === 'Berakhir' ? 'Selesai' : 'Ditinjau')),
                    'tahap_proses' => ($k->status_kontrak === 'Aktif' ? 'Operasional Kontrak Aktif' : 'Purna Sewa'),
                    'lokasi_site' => $k->lokasi_site,
                    'durasi_sewa_bulan' => ($k->durasi_tahun ?: 1) * 12,
                    'estimasi_nilai_bulanan' => round($k->nilai_kontrak / (($k->durasi_tahun ?: 1) * 12), 2),
                    'estimasi_total' => $k->nilai_kontrak,
                    'catatan_pelanggan' => $k->catatan,
                    'id_kontrak' => $k->id_kontrak,
                ]);

                $k->id_request = $req->id_request;
                $k->save();

                PembayaranInvoice::where('id_kontrak', $k->id_kontrak)->update(['id_request' => $req->id_request]);

                $tglMulai = $k->tgl_mulai ? Carbon::parse($k->tgl_mulai) : Carbon::now();

                ProyekPenawaran::create([
                    'id_request' => $req->id_request,
                    'nomor_penawaran' => 'QUO/' . $createdAt->format('Ym') . '/' . str_pad($k->id_kontrak, 4, '0', STR_PAD_LEFT),
                    'tanggal_penawaran' => $tglMulai->copy()->subDays(14),
                    'nilai_penawaran' => $k->nilai_kontrak,
                    'status_lelang' => 'Menang',
                    'nomor_penawaran_resmi' => 'OFFER/RESMI/' . str_pad($k->id_kontrak, 4, '0', STR_PAD_LEFT),
                    'tanggal_penawaran_resmi' => $tglMulai->copy()->subDays(7),
                    'nilai_penawaran_resmi' => $k->nilai_kontrak,
                    'id_admin' => $k->id_user,
                ]);

                ProyekInstalasi::create([
                    'id_request' => $req->id_request,
                    'tanggal_mulai_rencana' => $tglMulai->copy(),
                    'tanggal_selesai_rencana' => $tglMulai->copy()->addDays(5),
                    'tanggal_selesai_aktual' => $tglMulai->copy()->addDays(4),
                    'lokasi_instalasi' => $k->lokasi_site,
                    'status_instalasi' => 'Selesai',
                    'catatan_pekerjaan' => 'Instalasi dan commissioning perangkat telah selesai dilakukan oleh tim teknis.',
                    'id_admin' => $k->id_user,
                ]);

                ActivityLog::create([
                    'id_request' => $req->id_request,
                    'id_kontrak' => $k->id_kontrak,
                    'id_user' => $k->id_user,
                    'aksi' => 'Inisialisasi Data Proyek',
                    'deskripsi' => 'Data proyek disinkronkan dengan kontrak sewa ' . $k->nomor_kontrak,
                ]);
            }
        }
    }
}
