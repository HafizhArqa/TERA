<?php

namespace Database\Seeders;

use Illuminate\Database\Seeder;
use App\Models\KontrakSewa;
use App\Models\PembayaranInvoice;
use App\Models\Pelanggan;

class KontrakSewaSeeder extends Seeder
{
    /**
     * Run the database seeds.
     */
    public function run(): void
    {
        $pKhatulistiwa = Pelanggan::where('nama_perusahaan', 'like', '%Khatulistiwa%')->value('id_pelanggan') ?: 1;
        $pKaltim    = Pelanggan::where('nama_perusahaan', 'like', '%Kalimantan%')->value('id_pelanggan') ?: $pKhatulistiwa;
        $pNusantara = Pelanggan::where('nama_perusahaan', 'like', '%Nusantara%')->value('id_pelanggan') ?: $pKhatulistiwa;
        $pBangun    = Pelanggan::where('nama_perusahaan', 'like', '%Bangun Jaya%')->value('id_pelanggan') ?: $pKhatulistiwa;
        $pArtha     = Pelanggan::where('nama_perusahaan', 'like', '%Artha Daya%')->value('id_pelanggan') ?: $pKhatulistiwa;
        $pSamudera  = Pelanggan::where('nama_perusahaan', 'like', '%Samudera%')->value('id_pelanggan') ?: $pKhatulistiwa;
        $pIndoTower = Pelanggan::where('nama_perusahaan', 'like', '%Indo Tower%')->value('id_pelanggan') ?: $pKhatulistiwa;

        $contracts = [
            [
                'id_pelanggan'   => $pKhatulistiwa, // PT Energi Khatulistiwa Hulu Tbk (Demo)
                'nomor_kontrak'  => 'TERA/DEMO/2026/001',
                'judul_proyek'   => 'RADIO HT COMMUNICATION AT DEMO ENERGY FIELD',
                'lokasi_site'    => 'Blok Eksplorasi Hulu Selatan (Demo Site)',
                'tgl_mulai'      => '2026-08-01',
                'tgl_selesai'    => '2029-07-31',
                'durasi_tahun'   => 3,
                'unit_terpasang' => 35,
                'nilai_kontrak'  => 540000000,
                'biaya_otc'      => 0,
                'status_kontrak' => 'Aktif',
                'catatan'        => 'Data demo kontrak sewa 36 bulan (Rp 15.000.000/bln) untuk keperluan pengujian sistem.',
            ],
            [
                'id_pelanggan'   => $pKaltim, // PT Kalimantan Energi Prima
                'nomor_kontrak'  => 'TERA/KONT/202610/0041',
                'judul_proyek'   => 'Sistem Repeater Motorola SLR 5300 Tambang Batubara (4 Site)',
                'lokasi_site'    => 'Site Bukit Barat KM 48, Sangatta, Kutai Timur',
                'tgl_mulai'      => '2026-01-15',
                'tgl_selesai'    => '2029-01-14',
                'durasi_tahun'   => 3,
                'unit_terpasang' => 54,
                'nilai_kontrak'  => 432000000,
                'biaya_otc'      => 35000000,
                'status_kontrak' => 'Aktif',
                'catatan'        => 'Kontrak sewa 3 tahun mencakup repeater SLR 5300 & armada HT Motorola XiR P6620i K3 tambang.',
            ],
            [
                'id_pelanggan'   => $pNusantara, // PT Nusantara Gas & Petrochemical
                'nomor_kontrak'  => 'TERA/KONT/202610/0040',
                'judul_proyek'   => 'Radio Base Station & ATEX Intrinsically Safe Kilang Gas',
                'lokasi_site'    => 'Refinery Area 1 & Jetty Loading, Bontang, Kaltim',
                'tgl_mulai'      => '2026-03-01',
                'tgl_selesai'    => '2028-02-28',
                'durasi_tahun'   => 2,
                'unit_terpasang' => 25,
                'nilai_kontrak'  => 264000000,
                'biaya_otc'      => 20000000,
                'status_kontrak' => 'Aktif',
                'catatan'        => 'Perangkat radio base station dan HT tersertifikasi anti-ledak ATEX area kilang migas.',
            ],
            [
                'id_pelanggan'   => $pBangun, // PT Bangun Jaya Telekom
                'nomor_kontrak'  => 'TERA/KONT/202610/0039',
                'judul_proyek'   => 'Transmisi Microwave Point-to-Point Menara Cilegon',
                'lokasi_site'    => 'Menara Cilegon Site A ke Site B, Banten',
                'tgl_mulai'      => '2026-06-01',
                'tgl_selesai'    => '2027-05-31',
                'durasi_tahun'   => 1,
                'unit_terpasang' => 8,
                'nilai_kontrak'  => 96000000,
                'biaya_otc'      => 15000000,
                'status_kontrak' => 'Aktif',
                'catatan'        => 'Link transmisi interkoneksi microwave kapasitas tinggi.',
            ],
            [
                'id_pelanggan'   => $pArtha, // PT Artha Daya Mining
                'nomor_kontrak'  => 'TERA/KONT/202610/0038',
                'judul_proyek'   => 'Armada Fleet Radio HT XiR P6620i Operasional Tambang',
                'lokasi_site'    => 'Pit Tambang Muara Enim, Sumatera Selatan',
                'tgl_mulai'      => '2026-10-15',
                'tgl_selesai'    => '2027-10-14',
                'durasi_tahun'   => 1,
                'unit_terpasang' => 40,
                'nilai_kontrak'  => 144000000,
                'biaya_otc'      => 12000000,
                'status_kontrak' => 'Menunggu',
                'catatan'        => 'Menunggu konfirmasi jadwal mobilisasi tim instalasi site.',
            ],
            [
                'id_pelanggan'   => $pSamudera, // PT Samudera Raya Logistik
                'nomor_kontrak'  => 'TERA/KONT/202610/0037',
                'judul_proyek'   => 'Sistem Komunikasi Maritim Radio HF SSB Armada Kapal',
                'lokasi_site'    => 'Dermaga Tanjung Priok & Selat Makassar',
                'tgl_mulai'      => '2025-08-01',
                'tgl_selesai'    => '2027-07-31',
                'durasi_tahun'   => 2,
                'unit_terpasang' => 12,
                'nilai_kontrak'  => 180000000,
                'biaya_otc'      => 18000000,
                'status_kontrak' => 'Aktif',
                'catatan'        => 'Radio HF SSB Barrett 4050 Tactical untuk kapal laut jarak jauh.',
            ],
            [
                'id_pelanggan'   => $pIndoTower, // PT Indo Tower Konstruksi Ltd
                'nomor_kontrak'  => 'TERA/KONT/202510/0020',
                'judul_proyek'   => 'Sewa Temporary Mobile Repeater Site Cikarang',
                'lokasi_site'    => 'Kawasan Industri GIIC Cikarang, Bekasi',
                'tgl_mulai'      => '2025-10-01',
                'tgl_selesai'    => '2026-09-30',
                'durasi_tahun'   => 1,
                'unit_terpasang' => 6,
                'nilai_kontrak'  => 84000000,
                'biaya_otc'      => 10000000,
                'status_kontrak' => 'Berakhir',
                'catatan'        => 'Masa sewa selesai dan seluruh unit repeater telah didecommissioning ke gudang TERA.',
            ],
        ];

        foreach ($contracts as $c) {
            $kontrak = KontrakSewa::updateOrCreate(
                ['nomor_kontrak' => $c['nomor_kontrak']],
                $c
            );

            // Buat invoice OTC jika berlaku
            if ($kontrak->biaya_otc > 0) {
                $invOTCNum = 'INV/OTC/' . date('Ym') . '/' . str_pad($kontrak->id_kontrak, 4, '0', STR_PAD_LEFT);
                PembayaranInvoice::updateOrCreate(
                    ['nomor_invoice' => $invOTCNum],
                    [
                        'id_kontrak'      => $kontrak->id_kontrak,
                        'nomor_invoice'   => $invOTCNum,
                        'tipe'            => 'OTC',
                        'periode_tagihan' => 'Biaya Instalasi & Mobilisasi Awal',
                        'tgl_jatuh_tempo' => date('Y-m-d', strtotime($kontrak->tgl_mulai . ' +14 days')),
                        'total_tagihan'   => $kontrak->biaya_otc,
                        'status_bayar'    => ($kontrak->status_kontrak === 'Aktif' || $kontrak->status_kontrak === 'Berakhir') ? 'Lunas' : 'Menunggu',
                        'tgl_bayar'       => ($kontrak->status_kontrak === 'Aktif' || $kontrak->status_kontrak === 'Berakhir') ? $kontrak->tgl_mulai : null,
                        'metode_bayar'    => 'Transfer Bank Mandiri',
                        'catatan_verifikasi' => 'Diverifikasi oleh finance admin',
                    ]
                );
            }

            // Buat invoice bulanan berjalan
            $invMonthlyNum = 'INV/' . date('Ym') . '/' . str_pad($kontrak->id_kontrak, 4, '0', STR_PAD_LEFT);
            $monthlyRate = ($kontrak->nilai_kontrak - $kontrak->biaya_otc) / ($kontrak->durasi_tahun * 12);
            PembayaranInvoice::updateOrCreate(
                ['nomor_invoice' => $invMonthlyNum],
                [
                    'id_kontrak'      => $kontrak->id_kontrak,
                    'nomor_invoice'   => $invMonthlyNum,
                    'tipe'            => 'Bulanan',
                    'periode_tagihan' => 'Sewa Bulan Berjalan (' . date('F Y') . ')',
                    'tgl_jatuh_tempo' => date('Y-m-d', strtotime('+14 days')),
                    'total_tagihan'   => $monthlyRate,
                    'status_bayar'    => ($kontrak->status_kontrak === 'Aktif') ? 'Lunas' : 'Menunggu',
                    'tgl_bayar'       => ($kontrak->status_kontrak === 'Aktif') ? now() : null,
                    'metode_bayar'    => 'Transfer Bank Mandiri',
                    'catatan_verifikasi' => 'Diverifikasi oleh finance admin',
                ]
            );
        }
    }
}

