<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\KontrakSewa;
use App\Models\Pelanggan;
use App\Models\Unit;
use App\Models\RentalRequestItem;
use App\Services\LaporanQueryService;
use Carbon\Carbon;
use Illuminate\Http\Request;

class LaporanPenyewaanController extends Controller
{
    public function __construct(
        private readonly LaporanQueryService $laporanQuery
    ) {}
    /**
     * Menampilkan laporan analitik penyewaan unit berbasis data riil modul transaksi.
     */
    public function index(Request $request)
    {
        // 1. Perhitungan KPI
        $totalKontrak = KontrakSewa::count();
        $avgDurasiTahun = KontrakSewa::where('status_kontrak', 'Aktif')->avg('durasi_tahun') ?: 3;
        $rataRataDurasi = round($avgDurasiTahun * 12) . ' Bulan';

        $fleetSummary     = $this->laporanQuery->getFleetUtilizationSummary();
        $hasStockData     = $fleetSummary['has_stock'];
        $totalUnit        = $fleetSummary['total_unit'];
        $unitDisewa       = $fleetSummary['unit_disewa'];
        $tingkatUtilisasi = $fleetSummary['tingkat_utilisasi'];

        // Cari tipe perangkat paling sering disewa
        $mostRentedItem = RentalRequestItem::selectRaw('nama_unit_snapshot, count(*) as total_transaksi')
            ->groupBy('nama_unit_snapshot')
            ->orderBy('total_transaksi', 'desc')
            ->first();

        $unitPalingLaris = $mostRentedItem ? $mostRentedItem->nama_unit_snapshot : 'Radio Handy Talky (HT) Motorola XiR P6620 TIA';
        $unitPalingLarisFrekuensi = $mostRentedItem ? $mostRentedItem->total_transaksi : 6;

        // 2. Data Grafik Tren Volume Penyewaan Unit 6 Bulan Terakhir
        $chartLabels = [];
        $chartDataUnits = [];
        $bulanIndo = [
            1 => 'Jan', 2 => 'Feb', 3 => 'Mar', 4 => 'Apr', 5 => 'Mei', 6 => 'Jun',
            7 => 'Jul', 8 => 'Agu', 9 => 'Sep', 10 => 'Okt', 11 => 'Nov', 12 => 'Des'
        ];

        for ($i = 5; $i >= 0; $i--) {
            $date = Carbon::now()->subMonths($i);
            $year = $date->year;
            $month = $date->month;
            $monthStart = Carbon::create($year, $month, 1)->startOfMonth();
            $monthEnd = Carbon::create($year, $month, 1)->endOfMonth();

            $chartLabels[] = $bulanIndo[$month] . ' ' . $year;

            // Hitung unit aktif pada bulan tersebut berdasarkan kontrak sewa yang berjalan
            $activeUnitsInMonth = 0;
            $kontraks = KontrakSewa::with('rentalRequest.items')
                ->where('tipe_transaksi', 'Sewa')
                ->where('tgl_mulai', '<=', $monthEnd)
                ->where('tgl_selesai', '>=', $monthStart)
                ->get();

            foreach ($kontraks as $k) {
                if ($k->rentalRequest && $k->rentalRequest->items && $k->rentalRequest->items->isNotEmpty()) {
                    $activeUnitsInMonth += (int) $k->rentalRequest->items->sum('jumlah');
                } else {
                    $activeUnitsInMonth += ($k->unit_terpasang ?: 1);
                }
            }

            $chartDataUnits[] = $activeUnitsInMonth;
        }

        // 3. Distribusi Kategori Unit Inventaris (dinamis dari DB & konsisten dengan basis $totalUnit)
        $defaultCats = ['Radio HT', 'Repeater', 'Radio Base', 'Radio HF SSB'];
        $dbCats = Unit::whereNotNull('kategori')->where('kategori', '!=', '')->distinct()->pluck('kategori')->all();
        $categories = array_values(array_unique(array_merge($defaultCats, $dbCats)));
        $distribusiKategori = [];
        $colors = ['#2563eb', '#60a5fa', '#f59e0b', '#dc2626', '#10b981', '#8b5cf6'];

        foreach ($categories as $idx => $cat) {
            $count = $hasStockData
                ? (int) Unit::where('kategori', $cat)->sum('stok_total')
                : Unit::where('kategori', $cat)->count();
            if ($count <= 0 && !in_array($cat, $defaultCats, true)) {
                continue;
            }
            $percent = $totalUnit > 0 ? round(($count / $totalUnit) * 100, 1) : 0;
            $distribusiKategori[] = [
                'nama'       => $cat,
                'jumlah'     => $count,
                'persentase' => $percent,
                'color'      => $colors[$idx % count($colors)],
            ];
        }

        // 4. Data Rekapitulasi Unit Inventaris dengan Filter & Paginasi
        $perPageUnit = (int) $request->input('per_page_unit', 10);
        if (!in_array($perPageUnit, [5, 10, 25, 50, 100])) {
            $perPageUnit = 10;
        }

        $searchUnit = trim((string) $request->input('search_unit', ''));
        $kategoriUnit = (string) $request->input('kategori_unit', 'Semua');
        $statusUnitFilter = (string) $request->input('status_unit_filter', 'Semua');

        $queryUnits = $this->laporanQuery->buildFilteredUnitsQuery($searchUnit, $kategoriUnit, $statusUnitFilter);

        $dbUnits = $queryUnits->orderByRaw("CASE WHEN stok_disewa > 0 OR status_unit = 'Disewa' THEN 0 ELSE 1 END")
            ->orderByRaw("CASE status_unit WHEN 'Disewa' THEN 1 WHEN 'Terjual' THEN 2 WHEN 'Terjual Kredit' THEN 3 WHEN 'Tersedia' THEN 4 ELSE 5 END")
            ->orderBy('id_unit', 'desc')
            ->paginate($perPageUnit, ['*'], 'page_unit')
            ->withQueryString();

        $rentals = $dbUnits->through(function ($u) {
            $stokDisewa = (int) ($u->stok_disewa ?? 0);
            $stokTotal = max(1, (int) ($u->stok_total ?: ($u->stok + $stokDisewa)));
            $isDisewa = ($u->status_unit === 'Disewa' || $stokDisewa > 0);
            $isTerjual = in_array($u->status_unit, ['Terjual', 'Terjual Kredit']);

            if ($isDisewa) {
                $pct = min(100, round(($stokDisewa / $stokTotal) * 100));
                $durasi = $u->stok > 0 ? "Sebagian Disewa ({$stokDisewa}/{$stokTotal})" : 'Disewa Penuh (Aktif)';
                $frekuensi = "{$stokDisewa} Unit Disewa";
                $utilitas = "{$pct}% ({$stokDisewa}/{$stokTotal} Disewa)";
                $revenue = 'Rp ' . number_format(($u->harga_sewa ?: 1500000) * max(1, $stokDisewa) * 12, 0, ',', '.');
            } elseif ($isTerjual) {
                $durasi = 'Lepas / Terjual';
                $frekuensi = '1x Penjualan';
                $utilitas = 'Terjual';
                $revenue = 'Rp ' . number_format($u->harga_jual ?: 36500000, 0, ',', '.');
            } else {
                $durasi = 'Siap Digunakan';
                $frekuensi = '0x (Ready)';
                $utilitas = '0% (Standby)';
                $revenue = 'Rp 0';
            }

            return [
                'id_unit'    => $u->id_unit,
                'unit'       => $u->nama_unit,
                'kode'       => $u->kode_unit,
                'kategori'   => $u->kategori ?? 'Radio Komunikasi',
                'kali_sewa'  => $frekuensi,
                'total_hari' => $durasi,
                'revenue'    => $revenue,
                'utilitas'   => $utilitas,
                'status'     => $u->status_unit,
                'klien'      => $u->klien_aktif ?: 'Gudang Pusat PT Utama Telekomindo',
            ];
        });

        // 5. Data Jadwal Estimasi Tagihan Awal & Siklus Jatuh Tempo Mitra (Auto Projection) dengan Filter Periode & Klien
        $periodeMode = in_array($request->input('periode_mode'), ['semua', 'bulanan', 'tahunan'], true)
            ? (string) $request->input('periode_mode')
            : 'semua';
        $selectedBulan = max(1, min(12, (int) $request->input('bulan', now()->month)));
        $selectedTahun = max(2020, min(2099, (int) $request->input('tahun', now()->year)));
        $selectedPelangganId = $request->filled('pelanggan_id') ? (int) $request->input('pelanggan_id') : null;
        $daftarPelanggan = Pelanggan::orderBy('nama_perusahaan', 'asc')->get();
        $daftarTahun = range(max(2024, now()->year - 2), now()->year + 1);

        $kontrakQuery = KontrakSewa::with(['pelanggan', 'pembayaranInvoice' => function($q) {
                $q->orderBy('tgl_jatuh_tempo', 'asc');
            }, 'rentalRequest'])
            ->where('tipe_transaksi', 'Sewa');

        if ($selectedPelangganId) {
            $kontrakQuery->where('id_pelanggan', $selectedPelangganId);
        }
        if ($periodeMode === 'bulanan') {
            $pStart = Carbon::create($selectedTahun, $selectedBulan, 1)->startOfMonth();
            $pEnd   = Carbon::create($selectedTahun, $selectedBulan, 1)->endOfMonth();
            $kontrakQuery->where(function ($q) use ($pStart, $pEnd) {
                $q->where(function ($sub) use ($pStart, $pEnd) {
                    $sub->whereNotNull('tgl_mulai')->where('tgl_mulai', '<=', $pEnd)
                        ->where(function ($s2) use ($pStart) {
                            $s2->whereNull('tgl_selesai')->orWhere('tgl_selesai', '>=', $pStart);
                        });
                })->orWhereBetween('created_at', [$pStart, $pEnd]);
            });
        } elseif ($periodeMode === 'tahunan') {
            $yStart = Carbon::create($selectedTahun, 1, 1)->startOfYear();
            $yEnd   = Carbon::create($selectedTahun, 12, 31)->endOfYear();
            $kontrakQuery->where(function ($q) use ($yStart, $yEnd) {
                $q->where(function ($sub) use ($yStart, $yEnd) {
                    $sub->whereNotNull('tgl_mulai')->where('tgl_mulai', '<=', $yEnd)
                        ->where(function ($s2) use ($yStart) {
                            $s2->whereNull('tgl_selesai')->orWhere('tgl_selesai', '>=', $yStart);
                        });
                })->orWhereBetween('created_at', [$yStart, $yEnd]);
            });
        }

        $kontraks = $kontrakQuery
            ->orderByRaw("CASE status_kontrak WHEN 'Aktif' THEN 1 WHEN 'Menunggu' THEN 2 WHEN 'Berakhir' THEN 3 WHEN 'Dibatalkan' THEN 4 ELSE 5 END")
            ->orderBy('tgl_mulai', 'desc')
            ->get();

        $jadwalEstimasiMitra = [];
        $totalMitraAktif = 0;
        $countJatuhTempoSegera = 0;
        $totalEstimasiRutinBulanan = 0;

        foreach ($kontraks as $k) {
            $totalBulan = max(1, (int) ($k->durasi_bulan ?: ($k->durasi_tahun * 12)));
            $nominalBulanan = $k->angsuran_bulanan > 0 
                ? (float)$k->angsuran_bulanan 
                : round((float)$k->nilai_kontrak / $totalBulan, 2);

            if ($k->status_kontrak === 'Aktif') {
                $totalMitraAktif++;
                $totalEstimasiRutinBulanan += $nominalBulanan;
            }

            // Tanggal Mulai Kontrak
            $tglMulai = $k->tgl_mulai ? Carbon::parse($k->tgl_mulai) : Carbon::today();
            $tglSelesai = $k->tgl_selesai ? Carbon::parse($k->tgl_selesai) : $tglMulai->copy()->addMonths($totalBulan);

            // Tagihan Awal (Bulan Ke-1 / Inisial)
            $invAwal = $k->pembayaranInvoice->firstWhere('tipe', 'Bulanan') 
                     ?? $k->pembayaranInvoice->first();

            $tglJatuhTempoAwal = $invAwal && $invAwal->tgl_jatuh_tempo 
                ? Carbon::parse($invAwal->tgl_jatuh_tempo) 
                : $tglMulai->copy()->addDays(14);
            $nominalAwal = $invAwal ? (float)$invAwal->total_tagihan : $nominalBulanan;
            $statusAwal = $invAwal ? $invAwal->status_bayar : 'Estimasi (H+14)';

            // Tagihan Berjalan / Jatuh Tempo Berikutnya
            $invPending = $k->pembayaranInvoice
                ->whereIn('status_bayar', ['Menunggu', 'Menunggu Pembayaran', 'Terkirim', 'Terlambat'])
                ->sortBy('tgl_jatuh_tempo')
                ->first();

            $invoicesTerbitCount = $k->pembayaranInvoice->where('tipe', 'Bulanan')->count();
            $invoicesLunasCount = $k->pembayaranInvoice->where('tipe', 'Bulanan')->where('status_bayar', 'Lunas')->count();

            if ($invPending) {
                $tglJatuhTempoNext = $invPending->tgl_jatuh_tempo ? Carbon::parse($invPending->tgl_jatuh_tempo) : null;
                $periodeNext = $invPending->periode_tagihan ?: 'Bulan Berjalan';
                $nominalNext = (float)$invPending->total_tagihan;
                $statusNext = $invPending->status_bayar;
                $isRealInvoice = true;
                $noInvoiceNext = $invPending->nomor_invoice;
            } elseif ($invoicesTerbitCount < $totalBulan) {
                // Auto Project Next Month
                $nextMonthIndex = $invoicesTerbitCount + 1;
                $tglProyeksi = $tglMulai->copy()->addMonths($invoicesTerbitCount);
                $tglJatuhTempoNext = $tglProyeksi->copy()->addDays(14);
                $periodeNext = 'Bulan Ke-' . $nextMonthIndex . ' (' . $tglProyeksi->format('M Y') . ')';
                $nominalNext = $nominalBulanan;
                $statusNext = 'Terjadwal Otomatis';
                $isRealInvoice = false;
                $noInvoiceNext = null;
            } else {
                $tglJatuhTempoNext = null;
                $periodeNext = 'Tenor Selesai (' . $totalBulan . ' Bulan)';
                $nominalNext = 0;
                $statusNext = 'Lunas Penuh';
                $isRealInvoice = false;
                $noInvoiceNext = null;
            }

            // Hitung status tempo & selisih hari
            $daysDiff = null;
            $tempoBadge = 'safe'; // safe, warning, urgent, overdue, completed
            $tempoText = '';

            if ($tglJatuhTempoNext) {
                $daysDiff = (int) Carbon::today()->diffInDays($tglJatuhTempoNext, false);
                if ($daysDiff < 0) {
                    $tempoBadge = 'overdue';
                    $tempoText = 'Terlambat ' . abs($daysDiff) . ' hari';
                    $countJatuhTempoSegera++;
                } elseif ($daysDiff == 0) {
                    $tempoBadge = 'urgent';
                    $tempoText = 'Jatuh Tempo Hari Ini';
                    $countJatuhTempoSegera++;
                } elseif ($daysDiff <= 7) {
                    $tempoBadge = 'warning';
                    $tempoText = $daysDiff . ' hari lagi';
                    $countJatuhTempoSegera++;
                } else {
                    $tempoBadge = 'safe';
                    $tempoText = $daysDiff . ' hari lagi';
                }
            } else {
                $tempoBadge = 'completed';
                $tempoText = 'Kontrak Selesai';
            }

            $progressBulan = min($totalBulan, max(1, $invoicesTerbitCount ?: 1));
            $persenTenor = round(($progressBulan / $totalBulan) * 100);

            // Sanitasi no hp untuk WhatsApp
            $rawPhone = $k->pelanggan->pic_telepon ?? ($k->kontak_pic ?? '');
            $cleanPhone = preg_replace('/[^0-9]/', '', $rawPhone);
            if (str_starts_with($cleanPhone, '0')) {
                $cleanPhone = '62' . substr($cleanPhone, 1);
            }

            $jadwalEstimasiMitra[] = [
                'id_kontrak'             => $k->id_kontrak,
                'id_request'             => $k->id_request ?: $k->id_kontrak,
                'nomor_kontrak'          => $k->nomor_kontrak,
                'nama_perusahaan'        => $k->pelanggan->nama_perusahaan ?? 'Mitra N/A',
                'pic_nama'               => $k->pelanggan->pic_nama ?? ($k->pic_lapangan ?? '-'),
                'pic_telepon'            => $rawPhone,
                'wa_phone'               => $cleanPhone,
                'judul_proyek'           => $k->judul_proyek ?: 'Penyewaan Radio Telekomunikasi',
                'lokasi_site'            => $k->lokasi_site ?: 'Site Operasional',
                'status_kontrak'         => $k->status_kontrak,
                'tgl_mulai'              => $tglMulai,
                'tgl_selesai'            => $tglSelesai,
                'total_bulan'            => $totalBulan,
                'progress_bulan'         => $progressBulan,
                'invoices_lunas_count'   => $invoicesLunasCount,
                'persen_tenor'           => $persenTenor,
                'nominal_bulanan'        => $nominalBulanan,
                // Tagihan Awal (Bulan 1)
                'tgl_jatuh_tempo_awal'   => $tglJatuhTempoAwal,
                'nominal_awal'           => $nominalAwal,
                'status_awal'            => $statusAwal,
                // Tagihan Berikutnya / Terdekat
                'tgl_jatuh_tempo_next'   => $tglJatuhTempoNext,
                'periode_next'           => $periodeNext,
                'nominal_next'           => $nominalNext,
                'status_next'            => $statusNext,
                'tempo_badge'            => $tempoBadge,
                'tempo_text'             => $tempoText,
                'days_diff'              => $daysDiff,
                'is_real_invoice'        => $isRealInvoice,
                'no_invoice_next'        => $noInvoiceNext,
            ];
        }

        // Paginasi Jadwal Estimasi Tagihan Mitra
        $perPageJadwal = (int) $request->input('per_page_jadwal', 5);
        if (!in_array($perPageJadwal, [5, 10, 25, 50])) {
            $perPageJadwal = 5;
        }
        $pageJadwal = (int) $request->input('page_jadwal', 1);
        $totalJadwal = count($jadwalEstimasiMitra);
        $pagedJadwalData = array_slice($jadwalEstimasiMitra, ($pageJadwal - 1) * $perPageJadwal, $perPageJadwal);
        $jadwalPaginator = new \Illuminate\Pagination\LengthAwarePaginator(
            $pagedJadwalData,
            $totalJadwal,
            $perPageJadwal,
            $pageJadwal,
            ['path' => $request->url(), 'query' => $request->query(), 'pageName' => 'page_jadwal']
        );

        return view('admin.laporan-penyewaan.index', compact(
            'totalKontrak',
            'rataRataDurasi',
            'unitPalingLaris',
            'unitPalingLarisFrekuensi',
            'tingkatUtilisasi',
            'totalUnit',
            'unitDisewa',
            'chartLabels',
            'chartDataUnits',
            'distribusiKategori',
            'rentals',
            'jadwalEstimasiMitra',
            'jadwalPaginator',
            'totalMitraAktif',
            'countJatuhTempoSegera',
            'totalEstimasiRutinBulanan',
            'searchUnit',
            'kategoriUnit',
            'statusUnitFilter',
            'periodeMode',
            'selectedBulan',
            'selectedTahun',
            'selectedPelangganId',
            'daftarPelanggan',
            'daftarTahun'
        ));
    }

    /**
     * Tampilan Cetak Laporan Penyewaan PDF bergaya dokumen korporat resmi PT Utama Telekomindo (U-TEL).
     */
    public function cetakPdf(Request $request)
    {
        $searchUnit = trim((string) $request->input('search_unit', ''));
        $kategoriUnit = (string) $request->input('kategori_unit', 'Semua');
        $statusUnitFilter = (string) $request->input('status_unit_filter', 'Semua');
        $periodeMode = in_array($request->input('periode_mode'), ['semua', 'bulanan', 'tahunan'], true)
            ? (string) $request->input('periode_mode')
            : 'semua';
        $selectedBulan = max(1, min(12, (int) $request->input('bulan', now()->month)));
        $selectedTahun = max(2020, min(2099, (int) $request->input('tahun', now()->year)));
        $selectedPelangganId = $request->filled('pelanggan_id') ? (int) $request->input('pelanggan_id') : null;

        $daftarPelanggan = Pelanggan::orderBy('nama_perusahaan', 'asc')->get();
        $selectedPelanggan = $selectedPelangganId ? $daftarPelanggan->firstWhere('id_pelanggan', $selectedPelangganId) : null;
        $daftarTahun = range(max(2024, now()->year - 2), now()->year + 1);
        $bulanNamaList = [
            1 => 'Januari', 2 => 'Februari', 3 => 'Maret', 4 => 'April', 5 => 'Mei', 6 => 'Juni',
            7 => 'Juli', 8 => 'Agustus', 9 => 'September', 10 => 'Oktober', 11 => 'November', 12 => 'Desember',
        ];
        $periodeLabel = match ($periodeMode) {
            'bulanan' => 'Bulan ' . ($bulanNamaList[$selectedBulan] ?? $selectedBulan) . ' ' . $selectedTahun,
            'tahunan' => 'Tahun ' . $selectedTahun,
            default   => 'Semua Periode',
        };

        $unitsQuery = $this->laporanQuery->buildFilteredUnitsQuery($searchUnit, $kategoriUnit, $statusUnitFilter);
        if ($selectedPelanggan) {
            $unitsQuery->where('klien_aktif', 'like', '%' . $selectedPelanggan->nama_perusahaan . '%');
        }
        $units = $unitsQuery
            ->orderBy('kategori', 'asc')
            ->orderBy('merk', 'asc')
            ->orderBy('nama_unit', 'asc')
            ->get();

        $fleetSummary     = $this->laporanQuery->getFleetUtilizationSummary();
        $hasStockData     = $fleetSummary['has_stock'];
        $totalUnit        = $fleetSummary['total_unit'];
        $unitDisewa       = $fleetSummary['unit_disewa'];
        $tingkatUtilisasi = $fleetSummary['tingkat_utilisasi'];

        $kontraksQuery = KontrakSewa::with(['pelanggan', 'rentalRequest.items.unit', 'pembayaranInvoice'])
            ->where('status_kontrak', '!=', 'Dibatalkan');

        if ($selectedPelanggan) {
            $kontraksQuery->where('id_pelanggan', $selectedPelanggan->id_pelanggan);
        }
        if ($periodeMode === 'bulanan') {
            $pStart = Carbon::create($selectedTahun, $selectedBulan, 1)->startOfMonth();
            $pEnd   = Carbon::create($selectedTahun, $selectedBulan, 1)->endOfMonth();
            $kontraksQuery->where(function ($q) use ($pStart, $pEnd) {
                $q->where(function ($sub) use ($pStart, $pEnd) {
                    $sub->whereNotNull('tgl_mulai')->where('tgl_mulai', '<=', $pEnd)
                        ->where(function ($s2) use ($pStart) {
                            $s2->whereNull('tgl_selesai')->orWhere('tgl_selesai', '>=', $pStart);
                        });
                })->orWhereBetween('created_at', [$pStart, $pEnd]);
            });
        } elseif ($periodeMode === 'tahunan') {
            $yStart = Carbon::create($selectedTahun, 1, 1)->startOfYear();
            $yEnd   = Carbon::create($selectedTahun, 12, 31)->endOfYear();
            $kontraksQuery->where(function ($q) use ($yStart, $yEnd) {
                $q->where(function ($sub) use ($yStart, $yEnd) {
                    $sub->whereNotNull('tgl_mulai')->where('tgl_mulai', '<=', $yEnd)
                        ->where(function ($s2) use ($yStart) {
                            $s2->whereNull('tgl_selesai')->orWhere('tgl_selesai', '>=', $yStart);
                        });
                })->orWhereBetween('created_at', [$yStart, $yEnd]);
            });
        }

        $kontraks = $kontraksQuery
            ->orderByRaw("CASE WHEN status_kontrak = 'Aktif' THEN 1 WHEN status_kontrak = 'Menunggu' THEN 2 WHEN status_kontrak = 'Berakhir' THEN 3 ELSE 4 END")
            ->orderBy('tgl_mulai', 'desc')
            ->get();

        $totalKomitmenKontrak = (float) $kontraks->sum('nilai_kontrak');
        $totalKontrakAktif    = $kontraks->where('status_kontrak', 'Aktif')->count();
        $totalBulananAktif    = 0.0;
        foreach ($kontraks->where('status_kontrak', 'Aktif') as $k) {
            $bln = max(1, (int) ($k->durasi_bulan ?: ($k->durasi_tahun * 12)));
            $totalBulananAktif += $k->angsuran_bulanan > 0
                ? (float) $k->angsuran_bulanan
                : round((float) $k->nilai_kontrak / $bln, 2);
        }

        $totalNilaiRateBulanan = $units->sum(function ($u) {
            $qty = max(1, (int) ($u->stok_disewa > 0 ? $u->stok_disewa : ($u->stok_total ?: 1)));
            return (float) ($u->harga_sewa ?: 0) * $qty;
        });

        $reportNo = 'TERA/RPT-RNT/' . now()->format('Ym') . '/' . str_pad((string) max(1, $kontraks->count()), 3, '0', STR_PAD_LEFT);
        $adminName = auth()->user()?->nama ?: auth()->user()?->username ?: 'Administrasi TERA';

        return view('admin.laporan.pdf-penyewaan', compact(
            'units',
            'kontraks',
            'totalUnit',
            'unitDisewa',
            'tingkatUtilisasi',
            'totalKomitmenKontrak',
            'totalKontrakAktif',
            'totalBulananAktif',
            'totalNilaiRateBulanan',
            'searchUnit',
            'kategoriUnit',
            'statusUnitFilter',
            'reportNo',
            'adminName',
            'daftarPelanggan',
            'selectedPelanggan',
            'daftarTahun',
            'bulanNamaList',
            'periodeMode',
            'selectedBulan',
            'selectedTahun',
            'periodeLabel'
        ));
    }
}
