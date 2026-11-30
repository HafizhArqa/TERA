<?php

namespace App\Services;

use App\Models\ActivityLog;
use App\Models\KontrakAddendum;
use App\Models\KontrakSewa;
use App\Models\Pelanggan;
use App\Models\PembayaranInvoice;
use App\Models\RentalRequest;
use App\Models\Unit;
use App\Models\User;
use Carbon\Carbon;
use Illuminate\Support\Facades\Log;

class KontrakLifecycleService
{
    /**
     * Generate nomor kontrak otomatis format {PREFIX}/YYYYMM/XXXX.
     */
    public function generateNomorKontrak(string $prefixBase = 'TERA/KONT'): string
    {
        $prefix = rtrim($prefixBase, '/') . '/' . date('Ym') . '/';
        $latest = KontrakSewa::where('nomor_kontrak', 'like', $prefix . '%')
            ->orderBy('id_kontrak', 'desc')
            ->first();

        $nextNum = 1;
        if ($latest) {
            $parts = explode('/', $latest->nomor_kontrak);
            $nextNum = intval(end($parts)) + 1;
        }

        $nomor = $prefix . str_pad((string) $nextNum, 4, '0', STR_PAD_LEFT);
        while (KontrakSewa::where('nomor_kontrak', $nomor)->exists()) {
            $nextNum++;
            $nomor = $prefix . str_pad((string) $nextNum, 4, '0', STR_PAD_LEFT);
        }

        return $nomor;
    }

    /**
     * Generate nomor permohonan otomatis format REQ/SEWA/YYYYMM/XXXX atau REQ/JUAL/YYYYMM/XXXX.
     *
     * @return array{nomor: string, sequence: int}
     */
    public function generateNomorRequest(string $tipe = 'Sewa'): array
    {
        $reqPrefix = ($tipe === 'Jual Lepas') ? 'REQ/JUAL/' : 'REQ/SEWA/';
        $reqPrefix .= date('Ym') . '/';

        $latestReq = RentalRequest::where('nomor_request', 'like', $reqPrefix . '%')
            ->orderBy('id_request', 'desc')
            ->first();

        $nextNum = 1;
        if ($latestReq) {
            $parts = explode('/', $latestReq->nomor_request);
            $nextNum = intval(end($parts)) + 1;
        }

        $nomorReq = $reqPrefix . str_pad((string) $nextNum, 4, '0', STR_PAD_LEFT);
        while (RentalRequest::where('nomor_request', $nomorReq)->exists()) {
            $nextNum++;
            $nomorReq = $reqPrefix . str_pad((string) $nextNum, 4, '0', STR_PAD_LEFT);
        }

        return ['nomor' => $nomorReq, 'sequence' => $nextNum];
    }

    /**
     * Menerbitkan / menyinkronkan Invoice OTC (One-Time Charge) sekali bayar di awal kontrak.
     */
    public function pastikanInvoiceOtc(KontrakSewa $kontrak, RentalRequest $proyek): ?PembayaranInvoice
    {
        $biayaOtc = max(0, (float) ($kontrak->biaya_otc ?? 0));
        if ($biayaOtc <= 0) {
            return null;
        }

        $existingOtc = PembayaranInvoice::where(function ($q) use ($kontrak, $proyek) {
                $q->where('id_kontrak', $kontrak->id_kontrak)
                  ->orWhere('id_request', $proyek->id_request);
            })
            ->where('tipe', 'OTC')
            ->first();

        if ($existingOtc) {
            $hasVerified = $existingOtc->detailPembayaran()->where('status_verifikasi', 'Terverifikasi')->exists();
            if ($existingOtc->status_bayar !== 'Lunas' && !$hasVerified) {
                $existingOtc->update([
                    'id_kontrak'    => $kontrak->id_kontrak,
                    'total_tagihan' => $biayaOtc,
                    'nominal_dasar' => $biayaOtc,
                ]);
            }

            return $existingOtc;
        }

        $otcInv = PembayaranInvoice::create([
            'id_kontrak'      => $kontrak->id_kontrak,
            'id_request'      => $proyek->id_request,
            'nomor_invoice'   => PembayaranInvoice::generateNomorInvoice(),
            'tipe'            => 'OTC',
            'periode_tagihan' => 'Biaya Pemasangan Awal / One-Time Charge (OTC)',
            'tgl_jatuh_tempo' => date('Y-m-d', strtotime('+7 days')),
            'total_tagihan'   => $biayaOtc,
            'nominal_dasar'   => $biayaOtc,
            'status_bayar'    => 'Menunggu Pembayaran',
            'catatan'         => 'Tagihan sekali pakai di awal kontrak (One-Time Charge / instalasi & mobilisasi perangkat).',
        ]);

        ActivityLog::catat(
            $proyek->id_request,
            $kontrak->id_kontrak,
            'Penerbitan Tagihan OTC Awal',
            'Admin menetapkan biaya OTC sebesar Rp ' . number_format($biayaOtc, 0, ',', '.') . " (Invoice {$otcInv->nomor_invoice}) di awal kontrak {$kontrak->nomor_kontrak}."
        );

        return $otcInv;
    }

    /**
     * Memastikan record KontrakSewa resmi dibuat dan disinkronkan saat permohonan Menang/Instalasi/Aktif.
     */
    public function pastikanKontrakUntukMenang(RentalRequest $proyek): ?KontrakSewa
    {
        if ($proyek->kontrak) {
            return $proyek->kontrak;
        }

        $idPelanggan = $proyek->id_pelanggan;
        $pelanggan = $idPelanggan ? Pelanggan::find($idPelanggan) : null;

        if (!$pelanggan && $proyek->id_user) {
            $user = User::find($proyek->id_user);
            if ($user) {
                $pelanggan = Pelanggan::where('id_user', $user->id_user)->first()
                    ?: Pelanggan::where('pic_email', $user->email)->first()
                    ?: Pelanggan::where('nama_perusahaan', 'like', '%' . $user->nama . '%')->first();
            }
        }

        if (!$pelanggan) {
            Log::warning("pastikanKontrakUntukMenang: Request {$proyek->nomor_request} (ID {$proyek->id_request}) tidak memiliki data pelanggan yang valid. Membersihkan data orphan.");
            foreach ($proyek->items as $it) {
                if ($it->unit && ((int) $it->unit->stok_disewa > 0 || $it->unit->status_unit === 'Disewa')) {
                    $it->unit->kembalikanStok((int) $it->jumlah, 'Sewa');
                    $it->unit->lepaskanDariMitra();
                }
            }
            $proyek->items()->delete();
            $proyek->penawaran()->delete();
            $proyek->instalasi()->delete();
            $proyek->dokumen()->delete();
            $proyek->activityLogs()->delete();
            $proyek->delete();

            return null;
        }

        $proyek->id_pelanggan = $pelanggan->id_pelanggan;

        $autoNomor = $this->generateNomorKontrak('TERA/KONT');
        $durasiSewaBulan = max(6, min(60, (int) ($proyek->durasi_sewa_bulan ?: 12)));
        $durasiTahun = max(1, (int) round($durasiSewaBulan / 12));
        $tglMulai = now()->toDateString();
        $tglSelesai = Carbon::now()->addMonths($durasiSewaBulan)->toDateString();
        $nilaiKontrak = $proyek->estimasi_total ?: ($proyek->penawaran->nilai_penawaran_resmi ?? $proyek->penawaran->nilai_penawaran ?? 0);
        $unitCount = $proyek->items->sum('jumlah') ?: 1;
        $tipe = $proyek->tipe_transaksi ?: 'Sewa';
        $targetUserId = $pelanggan->id_user ?: ($proyek->id_user ?: (auth()->id() ?: 1));

        $qtyNeededByUnit = [];
        foreach ($proyek->items as $item) {
            if ($item->id_unit) {
                $qtyNeededByUnit[$item->id_unit] = ($qtyNeededByUnit[$item->id_unit] ?? 0) + max(1, (int) $item->jumlah);
            }
        }
        foreach ($qtyNeededByUnit as $uId => $reqQty) {
            $uFresh = Unit::find($uId);
            if ($uFresh && (int) $uFresh->stok < $reqQty) {
                throw new \RuntimeException("Stok unit \"{$uFresh->nama_unit}\" ({$uFresh->kode_unit}) di Kelola Data Unit tidak mencukupi untuk mengaktifkan kontrak. Dibutuhkan: {$reqQty} unit, tersedia: {$uFresh->stok} unit.");
            }
        }

        $judulProyek = "Sewa Perangkat Radio - {$pelanggan->nama_perusahaan}";
        if ($proyek->penawaran && !empty($proyek->penawaran->catatan_penawaran)) {
            $judulProyek = mb_strimwidth(trim($proyek->penawaran->catatan_penawaran), 0, 150, '');
        }
        $sumberTransaksi = ($proyek->user && strtolower($proyek->user->role) === 'pelanggan' && !str_contains((string) $proyek->catatan_internal, 'Dibuat Oleh Admin:'))
            ? 'Pelanggan'
            : 'Admin';

        $kontrak = KontrakSewa::create([
            'id_pelanggan'           => $pelanggan->id_pelanggan,
            'id_request'             => $proyek->id_request,
            'nomor_kontrak'          => $autoNomor,
            'tipe_transaksi'         => $tipe,
            'skema_pembayaran'       => $proyek->skema_pembayaran ?: 'Bulanan',
            'judul_proyek'           => $judulProyek,
            'lokasi_site'            => $proyek->lokasi_site ?: ($pelanggan->alamat_kantor ?: 'Site Lapangan'),
            'pic_lapangan'           => $pelanggan->pic_nama,
            'kontak_pic'             => $pelanggan->pic_telepon,
            'tgl_mulai'              => $tglMulai,
            'tgl_selesai'            => $tglSelesai,
            'durasi_tahun'           => $durasiTahun,
            'durasi_bulan'           => $durasiSewaBulan,
            'unit_terpasang'         => $unitCount,
            'nilai_kontrak'          => $nilaiKontrak,
            'nilai_kontrak_dasar'    => $nilaiKontrak,
            'nilai_dp'               => $proyek->nilai_dp ?: 0,
            'angsuran_bulanan'       => $proyek->angsuran_bulanan ?: round($nilaiKontrak / $durasiSewaBulan, 2),
            'angsuran_bulanan_dasar' => $proyek->angsuran_bulanan ?: round($nilaiKontrak / $durasiSewaBulan, 2),
            'biaya_otc'              => (float) ($proyek->biaya_otc ?? 0),
            'sla_persen_aktual'      => 100.00,
            'potongan_sla_nominal'   => 0,
            'status_kontrak'         => 'Aktif',
            'sumber_transaksi'       => $sumberTransaksi,
            'id_user'                => $targetUserId,
            'catatan'                => 'Diterbitkan otomatis dari permohonan sewa pemenang ' . $proyek->nomor_request,
        ]);

        $proyek->id_kontrak = $kontrak->id_kontrak;
        if (empty($proyek->tahap_proses) || str_contains($proyek->tahap_proses, 'Review')) {
            $proyek->tahap_proses = 'Pemenang Tender / Persiapan Instalasi';
        }
        $proyek->save();

        KontrakAddendum::where('id_request', $proyek->id_request)
            ->whereNull('id_kontrak')
            ->update(['id_kontrak' => $kontrak->id_kontrak]);

        $namaMitraPinjam = $pelanggan->nama_perusahaan ?: $proyek->nama_klien;
        foreach ($proyek->items as $item) {
            if ($item->unit) {
                $item->unit->kurangiStok((int) $item->jumlah, $tipe);
                $item->unit->tandaiDipinjamMitra($namaMitraPinjam, $kontrak->lokasi_site ?: 'Site Pelanggan', $kontrak->tgl_selesai);
                $item->update(['nama_unit_snapshot' => $item->unit->nama_unit]);
            }
        }

        if ((float) ($kontrak->biaya_otc ?? 0) > 0) {
            $this->pastikanInvoiceOtc($kontrak, $proyek);
        }

        $existingInvCount = PembayaranInvoice::where(function ($q) use ($kontrak, $proyek) {
                $q->where('id_kontrak', $kontrak->id_kontrak)
                  ->orWhere('id_request', $proyek->id_request);
            })
            ->where(function ($q) {
                $q->whereNull('tipe')->orWhere('tipe', '!=', 'OTC');
            })
            ->count();

        if ($existingInvCount === 0 && $nilaiKontrak > 0) {
            $nilaiBulanan = ($tipe === 'Jual Lepas') ? $nilaiKontrak : round($nilaiKontrak / max(1, $durasiSewaBulan), 2);
            PembayaranInvoice::create([
                'id_kontrak'      => $kontrak->id_kontrak,
                'id_request'      => $proyek->id_request,
                'nomor_invoice'   => PembayaranInvoice::generateNomorInvoice(),
                'tipe'            => ($tipe === 'Jual Lepas') ? 'Pelunasan' : 'Bulanan',
                'periode_tagihan' => ($tipe === 'Jual Lepas') ? 'Pelunasan Pembelian Perangkat' : ('Bulan Ke-1 (' . date('F Y') . ')'),
                'tgl_jatuh_tempo' => date('Y-m-d', strtotime('+14 days')),
                'total_tagihan'   => $nilaiBulanan,
                'nominal_dasar'   => $nilaiBulanan,
                'status_bayar'    => 'Menunggu Pembayaran',
            ]);
        }

        ActivityLog::catat(
            $proyek->id_request,
            $kontrak->id_kontrak,
            'Penerbitan Kontrak Otomatis',
            "Permohonan sewa {$proyek->nomor_request} berstatus Pemenang. Kontrak sewa {$kontrak->nomor_kontrak} otomatis diterbitkan ke Sewa Berjalan."
        );

        return $kontrak;
    }

    /**
     * Membatalkan kontrak terkait saat status berubah menjadi Kalah/Dibatalkan & kembalikan stok secara idempoten.
     */
    public function batalkanKontrakDanKembalikanStok(RentalRequest $proyek): void
    {
        $proyek->loadMissing(['kontrak', 'items.unit', 'pelanggan']);
        $kontrak = $proyek->kontrak;

        $wasActiveContract = $kontrak && !in_array($kontrak->status_kontrak, ['Dibatalkan', 'Berakhir']);

        if ($kontrak && $kontrak->status_kontrak !== 'Dibatalkan') {
            $kontrak->status_kontrak = 'Dibatalkan';
            $kontrak->save();
        }

        PembayaranInvoice::where(function ($q) use ($proyek, $kontrak) {
                $q->where('id_request', $proyek->id_request);
                if ($kontrak) {
                    $q->orWhere('id_kontrak', $kontrak->id_kontrak);
                }
            })
            ->whereNotIn('status_bayar', ['Lunas', 'Dibatalkan'])
            ->update(['status_bayar' => 'Dibatalkan']);

        if ($wasActiveContract) {
            $namaMitra = $proyek->pelanggan->nama_perusahaan ?? $proyek->nama_klien;
            foreach ($proyek->items as $item) {
                if ($item->unit) {
                    if ((int) $item->unit->stok_disewa > 0 || $item->unit->status_unit === 'Disewa') {
                        $item->unit->kembalikanStok((int) $item->jumlah, $proyek->tipe_transaksi ?: 'Sewa');
                    }
                    $item->unit->lepaskanDariMitra($namaMitra);
                }
            }

            ActivityLog::catat(
                $proyek->id_request,
                $kontrak->id_kontrak,
                'Pembatalan Kontrak (Tender Kalah/Dibatalkan)',
                "Kontrak {$kontrak->nomor_kontrak} diubah ke status Dibatalkan dan stok unit terkait dikembalikan ke gudang."
            );
        }
    }

    /**
     * Mengaktifkan kembali kontrak yang sebelumnya Dibatalkan apabila hasil tender diubah kembali ke Menang.
     */
    public function aktifkanKembaliKontrak(RentalRequest $proyek): void
    {
        $proyek->loadMissing(['kontrak', 'items.unit', 'pelanggan']);
        $kontrak = $proyek->kontrak;
        if (!$kontrak || $kontrak->status_kontrak !== 'Dibatalkan') {
            return;
        }

        $tipe = $proyek->tipe_transaksi ?: 'Sewa';
        foreach ($proyek->items as $item) {
            if ($item->id_unit) {
                $uFresh = Unit::find($item->id_unit);
                $qty = max(1, (int) $item->jumlah);
                if ($uFresh && (int) $uFresh->stok < $qty) {
                    throw new \RuntimeException("Stok unit \"{$uFresh->nama_unit}\" ({$uFresh->kode_unit}) tidak mencukupi untuk mengaktifkan kembali kontrak. Dibutuhkan: {$qty} unit, tersedia: {$uFresh->stok} unit.");
                }
            }
        }

        $kontrak->status_kontrak = 'Aktif';
        $kontrak->save();

        $namaMitra = $proyek->pelanggan->nama_perusahaan ?? $proyek->nama_klien;
        foreach ($proyek->items as $item) {
            if ($item->unit) {
                $item->unit->kurangiStok((int) $item->jumlah, $tipe);
                $item->unit->tandaiDipinjamMitra($namaMitra, $kontrak->lokasi_site ?: 'Site Pelanggan', $kontrak->tgl_selesai);
            }
        }

        PembayaranInvoice::where(function ($q) use ($proyek, $kontrak) {
                $q->where('id_request', $proyek->id_request)
                  ->orWhere('id_kontrak', $kontrak->id_kontrak);
            })
            ->where('status_bayar', 'Dibatalkan')
            ->update(['status_bayar' => 'Menunggu Pembayaran']);
    }
}

