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
use Illuminate\Support\Facades\DB;

class DashboardController extends Controller
{
    /**
     * Menampilkan dashboard utama admin dengan data riil dari modul transaksi & unit.
     */
    public function index(Request $request)
    {
        // 1. KPI Metrik Utama (Digabung menjadi 4 query agregasi untuk memangkas round-trip DB)
        $unitAgg = DB::table('unit')->selectRaw("
            COUNT(*) as total_rows,
            COALESCE(SUM(CASE WHEN stok_total > 0 THEN 1 ELSE 0 END), 0) as stock_rows,
            COALESCE(SUM(stok_total), 0) as sum_total,
            COALESCE(SUM(stok), 0) as sum_stok,
            COALESCE(SUM(stok_disewa), 0) as sum_disewa,
            COALESCE(SUM(stok_terjual), 0) as sum_terjual,
            COALESCE(SUM(CASE WHEN status_unit = 'Tersedia' THEN 1 ELSE 0 END), 0) as cnt_tersedia,
            COALESCE(SUM(CASE WHEN status_unit = 'Disewa' THEN 1 ELSE 0 END), 0) as cnt_disewa,
            COALESCE(SUM(CASE WHEN status_unit IN ('Terjual', 'Terjual Kredit', 'Lunas Kredit') THEN 1 ELSE 0 END), 0) as cnt_terjual
        ")->first();

        $hasStockData           = ((int) ($unitAgg->stock_rows ?? 0)) > 0;
        $totalUnit              = $hasStockData ? (int) ($unitAgg->sum_total ?? 0) : (int) ($unitAgg->total_rows ?? 0);
        $unitTersedia           = $hasStockData ? (int) ($unitAgg->sum_stok ?? 0) : (int) ($unitAgg->cnt_tersedia ?? 0);
        $unitDisewa             = $hasStockData ? (int) ($unitAgg->sum_disewa ?? 0) : (int) ($unitAgg->cnt_disewa ?? 0);
        $unitTerjual            = $hasStockData ? (int) ($unitAgg->sum_terjual ?? 0) : (int) ($unitAgg->cnt_terjual ?? 0);

        $totalPelanggan         = Pelanggan::count();

        $kontrakAgg = DB::table('kontrak_sewa')
            ->where('status_kontrak', 'Aktif')
            ->selectRaw('COUNT(*) as cnt, COALESCE(SUM(nilai_kontrak), 0) as total_nilai')
            ->first();
        $kontrakAktif           = (int) ($kontrakAgg->cnt ?? 0);
        $totalNilaiKontrakAktif = (float) ($kontrakAgg->total_nilai ?? 0);

        $invAgg = DB::table('pembayaran_invoice')->selectRaw("
            COALESCE(SUM(CASE WHEN status_bayar = 'Lunas' THEN total_tagihan ELSE 0 END), 0) as kas_masuk,
            COALESCE(SUM(CASE WHEN status_bayar IN ('Menunggu', 'Menunggu Pembayaran', 'Terkirim') THEN total_tagihan ELSE 0 END), 0) as tagihan_menunggu
        ")->first();
        $totalKasMasuk          = (float) ($invAgg->kas_masuk ?? 0);
        $totalTagihanMenunggu   = (float) ($invAgg->tagihan_menunggu ?? 0);

        // 2. Data Grafik Revenue 6 Bulan Terakhir (1 query tunggal, agregasi per bulan di PHP)
        $chartLabels = [];
        $chartDataJuta = [];
        $chartDataRaw = [];

        $bulanIndo = [
            1 => 'Jan', 2 => 'Feb', 3 => 'Mar', 4 => 'Apr', 5 => 'Mei', 6 => 'Jun',
            7 => 'Jul', 8 => 'Agu', 9 => 'Sep', 10 => 'Okt', 11 => 'Nov', 12 => 'Des'
        ];

        $windowStart = Carbon::now()->subMonths(5)->startOfMonth();
        $recentInvoices = PembayaranInvoice::select(['tgl_jatuh_tempo', 'created_at', 'total_tagihan'])
            ->where(function ($q) use ($windowStart) {
                $q->where('tgl_jatuh_tempo', '>=', $windowStart)
                  ->orWhere('created_at', '>=', $windowStart);
            })
            ->get();

        $byDueMonth = [];
        $byCreatedMonth = [];
        foreach ($recentInvoices as $inv) {
            $amt = (float) $inv->total_tagihan;
            if ($inv->tgl_jatuh_tempo) {
                $k = $inv->tgl_jatuh_tempo->format('Y-m');
                $byDueMonth[$k] = ($byDueMonth[$k] ?? 0.0) + $amt;
            }
            if ($inv->created_at) {
                $k = $inv->created_at->format('Y-m');
                $byCreatedMonth[$k] = ($byCreatedMonth[$k] ?? 0.0) + $amt;
            }
        }

        for ($i = 5; $i >= 0; $i--) {
            $date = Carbon::now()->subMonths($i);
            $ymKey = $date->format('Y-m');
            $chartLabels[] = $bulanIndo[$date->month] . ' ' . $date->year;

            $monthlySum = (float) ($byDueMonth[$ymKey] ?? 0.0);
            if ($monthlySum == 0.0) {
                $monthlySum = (float) ($byCreatedMonth[$ymKey] ?? 0.0);
            }

            $chartDataRaw[] = $monthlySum;
            $chartDataJuta[] = round($monthlySum / 1000000, 2);
        }

        // 3. Target Bulanan Berjalan
        $currentMonthSum = end($chartDataRaw);
        $targetBulanan = 150000000; // Rp 150.000.000 target bulanan
        $persenTercapai = $targetBulanan > 0 ? min(100, round(($currentMonthSum / $targetBulanan) * 100, 1)) : 0;

        // 4. Riwayat Aktivitas Admin (2 query gabungan untuk widget Terkini sekaligus Modal Audit Trail)
        $fullActivityLogs = ActivityLog::with(['kontrak.pelanggan', 'rentalRequest.pelanggan', 'user'])
            ->orderBy('created_at', 'desc')
            ->limit(50)
            ->get();

        $fullUnitLogs = RiwayatStatusUnit::with(['unit', 'admin'])
            ->orderBy('tanggal_perubahan', 'desc')
            ->limit(50)
            ->get();

        $aktivitasTerkini = [];
        foreach ($fullActivityLogs->take(5) as $log) {
            $aktivitasTerkini[] = (object) [
                'judul'        => $log->aksi ?: ($log->aktivitas ?? 'Aktivitas Transaksi'),
                'keterangan'   => $log->deskripsi ?: ($log->kontrak->judul_proyek ?? 'Transaksi Sistem'),
                'waktu'        => $log->created_at,
                'tipe'         => 'transaksi',
                'badge'        => 'Transaksi',
                'color'        => '#2563eb',
            ];
        }

        if (count($aktivitasTerkini) < 5) {
            foreach ($fullUnitLogs->take(5 - count($aktivitasTerkini)) as $ul) {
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

