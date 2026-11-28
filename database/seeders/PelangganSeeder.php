<?php

namespace Database\Seeders;

use Illuminate\Database\Seeder;
use App\Models\Pelanggan;

class PelangganSeeder extends Seeder
{
    /**
     * Run the database seeds for B2B Corporate Clients.
     */
    public function run(): void
    {
        $corporates = [
            [
                'nama_perusahaan' => 'PT Energi Khatulistiwa Hulu Tbk',
                'pic_nama'        => 'Andi Pratama',
                'pic_jabatan'     => 'General Manager',
                'pic_telepon'     => '+62 21-5550-1001',
                'pic_email'       => 'andi.pratama@energikhatulistiwa.example.id',
                'alamat_kantor'   => 'Menara Energi Lt. 15, Jl. Jend. Sudirman Kav. 52, Jakarta Selatan 12190',
                'npwp'            => '01.002.345.6-092.000',
                'status_aktif'    => 'Aktif',
                'catatan'         => 'Mitra demo operator energi lapangan. Kontrak No: TERA/DEMO/2026/001 Radio HT Communication (36 Bulan).',
            ],
            [
                'nama_perusahaan' => 'PT Carbine Telekomunikasi Nusantara',
                'pic_nama'        => 'Jack Karabiner',
                'pic_jabatan'     => 'Procurement & Telecom Director',
                'pic_telepon'     => '+62 812-3400-5678',
                'pic_email'       => 'jack.karabiner@carbinetelekom.co.id',
                'alamat_kantor'   => 'Wisma Carbine Tower Lt. 12, Jl. Jend. Gatot Subroto Kav. 18, Jakarta Selatan',
                'npwp'            => '02.884.512.9-063.000',
                'status_aktif'    => 'Aktif',
                'catatan'         => 'Mitra penyewaan perangkat Radio HF SSB Tactical & Sistem Komunikasi Lapangan.',
            ],
            [
                'nama_perusahaan' => 'PT Kalimantan Energi Prima',
                'pic_nama'        => 'Ir. Bambang Suryono',
                'pic_jabatan'     => 'Head of Supply Chain & Telecom',
                'pic_telepon'     => '+62 811-5544-3321',
                'pic_email'       => 'b.suryono@kalimantanenergi.co.id',
                'alamat_kantor'   => 'Talavera Office Park Lt. 18, Jl. TB Simatupang Kav. 22-26, Jakarta Selatan (Site: Sangatta, Kaltim)',
                'npwp'            => '01.423.891.4-061.000',
                'status_aktif'    => 'Aktif',
                'catatan'         => 'Mitra penyewaan sistem repeater Motorola SLR 5300 & armada 50 radio HT tambang batubara (Kontrak 3 Tahun).',
            ],
            [
                'nama_perusahaan' => 'PT Nusantara Gas & Petrochemical',
                'pic_nama'        => 'Siti Rahmadani, S.T.',
                'pic_jabatan'     => 'Lead Telecom & Instrument Engineer',
                'pic_telepon'     => '+62 812-9876-1234',
                'pic_email'       => 's.rahmadani@nusantaragas.com',
                'alamat_kantor'   => 'Menara Astra Lt. 32, Jl. Jend. Sudirman Kav. 5-6, Jakarta Pusat (Site: Kilang Bontang)',
                'npwp'            => '02.115.782.3-014.000',
                'status_aktif'    => 'Aktif',
                'catatan'         => 'Sewa radio base station dan HT intrinsically safe ATEX bersertifikasi tahan ledak untuk area kilang migas.',
            ],
            [
                'nama_perusahaan' => 'PT Bangun Jaya Telekom',
                'pic_nama'        => 'Hendro Wicaksono',
                'pic_jabatan'     => 'Project Director',
                'pic_telepon'     => '+62 813-4455-6677',
                'pic_email'       => 'h.wicaksono@bangunjayatel.co.id',
                'alamat_kantor'   => 'Graha Mandiri Lt. 12, Jl. Imam Bonjol No. 61, Menteng, Jakarta Pusat',
                'npwp'            => '01.890.123.5-072.000',
                'status_aktif'    => 'Aktif',
                'catatan'         => 'Kontraktor telekomunikasi infrastruktur fiber & link transmisi radio microwave tower (Kontrak 2 Tahun).',
            ],
            [
                'nama_perusahaan' => 'PT Artha Daya Mining',
                'pic_nama'        => 'Dedi Wijaya, M.T.',
                'pic_jabatan'     => 'Site Operations & Safety Manager',
                'pic_telepon'     => '+62 856-7890-1234',
                'pic_email'       => 'dedi.wijaya@arthadayamining.id',
                'alamat_kantor'   => 'Menara Palma Lt. 9, Jl. HR Rasuna Said Blok X-2 Kav. 6, Kuningan, Jakarta Selatan (Site: Muara Enim)',
                'npwp'            => '03.224.567.8-018.000',
                'status_aktif'    => 'Aktif',
                'catatan'         => 'Penyewaan armada radio HT trunking frekuensi UHF untuk koordinasi K3 operasional alat berat tambang.',
            ],
            [
                'nama_perusahaan' => 'PT Samudera Raya Logistik',
                'pic_nama'        => 'Capt. Ronald Marpaung',
                'pic_jabatan'     => 'Marine Fleet Superintendent',
                'pic_telepon'     => '+62 811-9012-3456',
                'pic_email'       => 'r.marpaung@samuderaraya.com',
                'alamat_kantor'   => 'Terminal Pelabuhan Tanjung Priok Blok B No. 14, Jakarta Utara',
                'npwp'            => '01.334.556.7-005.000',
                'status_aktif'    => 'Aktif',
                'catatan'         => 'Radio HF SSB maritim Barrett 4050 Tactical untuk komunikasi kapal tunda & tongkang rute Selat Makassar.',
            ],
            [
                'nama_perusahaan' => 'PT Indo Tower Konstruksi Ltd',
                'pic_nama'        => 'Ir. Rian Ardiansyah',
                'pic_jabatan'     => 'Procurement Specialist',
                'pic_telepon'     => '+62 812-3344-5566',
                'pic_email'       => 'procurement@indotower.co.id',
                'alamat_kantor'   => 'Wisma 46 Kota BNI Lt. 24, Jl. Jend. Sudirman Kav. 1, Jakarta Pusat',
                'npwp'            => '02.778.990.1-022.000',
                'status_aktif'    => 'Tidak Aktif',
                'catatan'         => 'Kontrak sewa menara mobile selesai Oktober 2026. Sedang dalam tahap evaluasi tender periode berikutnya.',
            ],
            [
                'nama_perusahaan' => 'PT Tech Solutions Mitra Nusantara',
                'pic_nama'        => 'Kevin Santoso',
                'pic_jabatan'     => 'IT Infrastructure Lead',
                'pic_telepon'     => '+62 818-1234-5678',
                'pic_email'       => 'kevin.s@techsolutions.id',
                'alamat_kantor'   => 'Cyber 2 Tower Lt. 15, Jl. HR Rasuna Said Blok X-5 No. 13, Jakarta Selatan',
                'npwp'            => '01.992.334.5-015.000',
                'status_aktif'    => 'Aktif',
                'catatan'         => 'Penyewaan perangkat Microwave Links Ericsson & gateway RoIP (Radio over IP) integrasi sistem.',
            ],
        ];

        foreach ($corporates as $item) {
            Pelanggan::updateOrCreate(
                ['nama_perusahaan' => $item['nama_perusahaan']],
                $item
            );
        }
    }
}

