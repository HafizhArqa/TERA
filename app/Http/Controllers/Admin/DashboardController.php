<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\Unit;
use App\Models\Pelanggan;
use App\Models\KontrakSewa;
use App\Models\PembayaranInvoice;
use App\Models\ActivityLog;
use App\Models\RiwayatStatusUnit;
use Carbon\Carbon;
use Illuminate\Http\Request;

class DashboardController extends Controller
{
    /**
     * Menampilkan dashboard utama admin dengan data riil dari modul transaksi & unit.
     */
    public function index(Request $request)
    {
        // 1. KPI Metrik Utama (Gunakan stok agregat jika kolom stok terisi)
        $hasStockData           = Unit::where('stok_total', '>', 0)->exists();
        $totalUnit              = $hasStockData ? (int) Unit::sum('stok_total') : Unit::count();
        $unitTersedia           = $hasStockData ? (int) Unit::sum('stok') : Unit::where('status_unit', 'Tersedia')->count();
        $unitDisewa             = $hasStockData ? (int) Unit::sum('stok_disewa') : Unit::where('status_unit', 'Disewa')->count();
        $unitTerjual            = $hasStockData ? (int) Unit::sum('stok_terjual') : Unit::whereIn('status_unit', ['Terjual', 'Terjual Kredit', 'Lunas Kredit'])->count();
        $totalPelanggan         = Pelanggan::count();
        $kontrakAktif           = KontrakSewa::where('status_kontrak', 'Aktif')->count();
        $totalNilaiKontrakAktif = KontrakSewa::where('status_kontrak', 'Aktif')->sum('nilai_kontrak');

        $totalKasMasuk          = PembayaranInvoice::where('status_bayar', 'Lunas')->sum('total_tagihan');
        $totalTagihanMenunggu   = PembayaranInvoice::whereIn('status_bayar', ['Menunggu', 'Menunggu Pembayaran', 'Terkirim'])->sum('total_tagihan');

        // 2. Data Grafik Revenue 6 Bulan Terakhir Berdasarkan Transaksi & Invoice Riil
        $chartLabels = [];
        $chartDataJuta = [];
        $chartDataRaw = [];

        $bulanIndo = [
            1 => 'Jan', 2 => 'Feb', 3 => 'Mar', 4 => 'Apr', 5 => 'Mei', 6 => 'Jun',
            7 => 'Jul', 8 => 'Agu', 9 => 'Sep', 10 => 'Okt', 11 => 'Nov', 12 => 'Des'
        ];

        // 6 bulan terakhir sampai bulan berjalan
        $now = Carbon::now();
        for ($i = 5; $i >= 0; $i--) {
            $date = Carbon::now()->subMonths($i);
            $year = $date->year;
            $month = $date->month;
            $label = $bulanIndo[$month] . ' ' . $year;
            $chartLabels[] = $label;

            // Hitung total invoice yang jatuh tempo / diterbitkan pada bulan tersebut
            $monthlySum = PembayaranInvoice::whereYear('tgl_jatuh_tempo', $year)
                ->whereMonth('tgl_jatuh_tempo', $month)
                ->sum('total_tagihan');

            // Jika tidak ada di jatuh tempo, cek tgl dibuat
            if ($monthlySum == 0) {
                $monthlySum = PembayaranInvoice::whereYear('created_at', $year)
                    ->whereMonth('created_at', $month)
                    ->sum('total_tagihan');
            }

            $chartDataRaw[] = (float) $monthlySum;
            $chartDataJuta[] = round($monthlySum / 1000000, 2);
        }

        // 3. Target Bulanan Berjalan
        $currentMonthSum = end($chartDataRaw);
        $targetBulanan = 150000000; // Rp 150.000.000 target bulanan
        $persenTercapai = $targetBulanan > 0 ? min(100, round(($currentMonthSum / $targetBulanan) * 100, 1)) : 0;

        // 4. Aktivitas Terkini (Menggabungkan ActivityLog transaksi dan RiwayatStatusUnit)
        $activityLogs = ActivityLog::with(['kontrak', 'rentalRequest.pelanggan'])
            ->orderBy('created_at', 'desc')
            ->limit(5)
            ->get();

        $aktivitasTerkini = [];
        foreach ($activityLogs as $log) {
            $aktivitasTerkini[] = (object) [
                'judul'        => $log->aksi ?: ($log->aktivitas ?? 'Aktivitas Transaksi'),
                'keterangan'   => $log->deskripsi ?: ($log->kontrak->judul_proyek ?? 'Transaksi Sistem'),
                'waktu'        => $log->created_at,
                'tipe'         => 'transaksi',
                'badge'        => 'Transaksi',
                'color'        => '#2563eb',
            ];
        }

        // Jika kurang dari 5, tambahkan dari riwayat unit
        if (count($aktivitasTerkini) < 5) {
            $unitLogs = RiwayatStatusUnit::with(['unit', 'admin'])
                ->orderBy('tanggal_perubahan', 'desc')
                ->limit(5 - count($aktivitasTerkini))
                ->get();

            foreach ($unitLogs as $ul) {
                $aktivitasTerkini[] = (object) [
                    'judul'        => ($ul->unit->nama_unit ?? 'Unit') . ' (' . $ul->status_baru . ')',
                    'keterangan'   => $ul->keterangan ?: 'Perubahan status operasional unit',
                    'waktu'        => $ul->tanggal_perubahan,
                    'tipe'         => 'unit',
                    'badge'        => 'Status Unit',
                    'color'        => str_contains(strtolower($ul->status_baru), 'tersedia') ? '#16a34a' : '#ea580c',
                ];
            }
        }

        // 4b. Riwayat Lengkap Aktivitas Admin untuk Modal Audit Trail
        $fullActivityLogs = ActivityLog::with(['kontrak.pelanggan', 'rentalRequest.pelanggan', 'user'])
            ->orderBy('created_at', 'desc')
            ->limit(100)
            ->get();

        $fullUnitLogs = RiwayatStatusUnit::with(['unit', 'admin'])
            ->orderBy('tanggal_perubahan', 'desc')
            ->limit(100)
            ->get();

        $allAdminLogs = collect();
        foreach ($fullActivityLogs as $log) {
            $userNama = 'Administrator';
            $userRole = 'Admin';
            if ($log->user) {
                $userNama = !empty($log->user->nama) ? $log->user->nama : ($log->user->name ?: 'Administrator');
                $userRole = $log->user->role ?: 'Admin';
            }

            $ref = '';
            if ($log->kontrak) {
                $ref = 'Kontrak: ' . $log->kontrak->nomor_kontrak;
            } elseif ($log->rentalRequest) {
                $ref = 'Request: ' . $log->rentalRequest->nomor_request;
            }

            $isClient = strtolower($userRole) === 'pelanggan';

            $allAdminLogs->push((object) [
                'id'           => 'ACT-' . $log->id_log,
                'judul'        => $log->aksi ?: 'Aktivitas Transaksi',
                'deskripsi'    => $log->deskripsi ?: '-',
                'referensi'    => $ref,
                'user_nama'    => $userNama,
                'user_role'    => $userRole,
                'waktu'        => $log->created_at,
                'tipe'         => 'transaksi',
                'tipe_label'   => 'Transaksi & Kontrak',
                'border_color' => $isClient ? '#10b981' : '#2563eb',
                'avatar_bg'    => $isClient ? '#ecfdf5' : '#eff6ff',
                'avatar_color' => $isClient ? '#047857' : '#1d4ed8',
                'badge'        => $isClient ? 'bg-success-subtle text-success border border-success-subtle' : 'bg-primary-subtle text-primary border border-primary-subtle',
                'icon'         => $isClient ? 'bi-person-check-fill' : 'bi-receipt-cutoff',
                'data_lama'    => $log->data_lama,
                'data_baru'    => $log->data_baru,
            ]);
        }

        foreach ($fullUnitLogs as $ul) {
            $adminNama = 'Administrator';
            $adminRole = 'Admin Gudang/Operasional';
            if ($ul->admin) {
                $adminNama = !empty($ul->admin->nama) ? $ul->admin->nama : ($ul->admin->name ?: 'Administrator');
                $adminRole = $ul->admin->role ?: 'Admin Operasional';
            }

            $unitName = $ul->unit ? $ul->unit->nama_unit : 'Perangkat Radio';
            $unitKode = $ul->unit ? ($ul->unit->kode_unit ?? '-') : '-';
            $transition = ($ul->status_lama ? $ul->status_lama . ' ➔ ' : '') . $ul->status_baru;

            $allAdminLogs->push((object) [
                'id'           => 'UNT-' . $ul->id_status,
                'judul'        => 'Status Unit: ' . $unitName,
                'deskripsi'    => $transition . ($ul->keterangan ? ' (' . $ul->keterangan . ')' : ''),
                'referensi'    => 'Kode: ' . $unitKode,
                'transition'   => $transition,
                'user_nama'    => $adminNama,
                'user_role'    => $adminRole,
                'waktu'        => $ul->tanggal_perubahan,
                'tipe'         => 'unit',
                'tipe_label'   => 'Inventaris Unit',
                'border_color' => '#f59e0b',
                'avatar_bg'    => '#fef3c7',
                'avatar_color' => '#b45309',
                'badge'        => 'bg-warning-subtle text-warning-emphasis border border-warning-subtle',
                'icon'         => 'bi-broadcast',
                'data_lama'    => $ul->status_lama,
                'data_baru'    => $ul->status_baru,
            ]);
        }

        $allAdminLogs = $allAdminLogs->sortByDesc('waktu')->values();

        // 5. Unit yang sedang disewa (dengan Pagination)
        $perPageUnit = (int) $request->input('per_page_unit', 5);
        if (!in_array($perPageUnit, [5, 10, 25, 50, 100])) {
            $perPageUnit = 5;
        }

        $unitDisewaList = Unit::where(function ($q) {
                $q->where('status_unit', 'Disewa')->orWhere('stok_disewa', '>', 0);
            })
            ->orderBy('id_unit', 'desc')
            ->paginate($perPageUnit, ['*'], 'page_unit')
            ->withQueryString();

        return view('admin.dashboard', compact(
            'totalUnit',
            'unitTersedia',
            'unitDisewa',
            'unitTerjual',
            'totalPelanggan',
            'kontrakAktif',
            'totalNilaiKontrakAktif',
            'totalKasMasuk',
            'totalTagihanMenunggu',
            'chartLabels',
            'chartDataJuta',
            'chartDataRaw',
            'currentMonthSum',
            'targetBulanan',
            'persenTercapai',
            'aktivitasTerkini',
            'allAdminLogs',
            'unitDisewaList'
        ));
    }
}

