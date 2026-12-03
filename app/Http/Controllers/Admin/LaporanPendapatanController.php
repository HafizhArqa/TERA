<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\KontrakSewa;
use App\Models\Pelanggan;
use App\Models\PembayaranInvoice;
use App\Models\RentalRequestItem;
use App\Models\Unit;
use App\Services\LaporanQueryService;
use Carbon\Carbon;
use Illuminate\Http\Request;

class LaporanPendapatanController extends Controller
{
    public function __construct(
        private readonly LaporanQueryService $laporanQuery
    ) {}
    /**
     * Menampilkan laporan keuangan dan arus kas berbasis data riil modul transaksi.
     */
    public function index(Request $request)
    {
        // 1. KPI Finansial (kecualikan kontrak yang dibatalkan)
        $totalKomitmenKontrak = KontrakSewa::where('status_kontrak', '!=', 'Dibatalkan')->sum('nilai_kontrak');
        $totalKasMasuk        = PembayaranInvoice::where('status_bayar', 'Lunas')->sum('total_tagihan');
        $totalPiutang         = PembayaranInvoice::whereIn('status_bayar', ['Menunggu', 'Menunggu Pembayaran', 'Terkirim'])->sum('total_tagihan');
        $transaksiLunasCount  = PembayaranInvoice::where('status_bayar', 'Lunas')->count();

        $avgMonthlyInvoice    = PembayaranInvoice::where('tipe', 'Bulanan')->avg('total_tagihan') ?: 24000000;

        // Target Tahunan (Rp 3.5 Miliar)
        $targetTahunan = 3500000000;
        $persenTargetTahunan = $targetTahunan > 0 ? min(100, round(($totalKomitmenKontrak / $targetTahunan) * 100)) : 0;

        // 2. Data Grafik Arus Kas Penerimaan / Tagihan 6 Bulan Terakhir
        $chartLabels = [];
        $chartDataJuta = [];
        $chartDataRaw = [];
        $bulanIndo = [
            1 => 'Jan', 2 => 'Feb', 3 => 'Mar', 4 => 'Apr', 5 => 'Mei', 6 => 'Jun',
            7 => 'Jul', 8 => 'Agu', 9 => 'Sep', 10 => 'Okt', 11 => 'Nov', 12 => 'Des'
        ];

        for ($i = 5; $i >= 0; $i--) {
            $date = Carbon::now()->subMonths($i);
            $year = $date->year;
            $month = $date->month;

            $chartLabels[] = $bulanIndo[$month] . ' ' . $year;

            $monthlySum = PembayaranInvoice::whereYear('tgl_jatuh_tempo', $year)
                ->whereMonth('tgl_jatuh_tempo', $month)
                ->sum('total_tagihan');

            if ($monthlySum == 0) {
                $monthlySum = PembayaranInvoice::whereYear('created_at', $year)
                    ->whereMonth('created_at', $month)
                    ->sum('total_tagihan');
            }

            $chartDataRaw[] = (float) $monthlySum;
            $chartDataJuta[] = round($monthlySum / 1000000, 2);
        }

        // 3. Sumber Pendapatan Berdasarkan Kategori Perangkat Telekomunikasi Riil
        // Dihitung dari real item kontrak / permintaan sewa berdasarkan kategori unit di database
        $palette = ['#2563eb', '#0ea5e9', '#10b981', '#f59e0b', '#6366f1', '#ec4899'];
        $kontrakDurasiByRequest = KontrakSewa::whereNotNull('id_request')
            ->pluck('durasi_bulan', 'id_request');

        $groupedKategori = [];
        $validItems = RentalRequestItem::with(['unit', 'rentalRequest'])
            ->whereHas('rentalRequest', function ($q) {
                $q->whereNotIn('status', ['Dibatalkan', 'Kalah']);
            })
            ->get();
        foreach ($validItems as $item) {
            $kat = trim((string) ($item->unit->kategori ?? '')) ?: 'Lainnya';
            $durasi = max(1, (int) ($kontrakDurasiByRequest[$item->id_request] ?? ($item->rentalRequest->durasi_sewa_bulan ?? 12)));
            $bobot = (float) ($item->subtotal_per_bulan ?? 0) * $durasi;
            if ($bobot <= 0) {
                continue;
            }
            if (!isset($groupedKategori[$kat])) {
                $groupedKategori[$kat] = ['kategori' => $kat, 'nilai_bobot' => 0.0, 'total_unit' => 0];
            }
            $groupedKategori[$kat]['nilai_bobot'] += $bobot;
            $groupedKategori[$kat]['total_unit'] += (int) ($item->jumlah ?? 0);
        }

        if (empty($groupedKategori)) {
            foreach (Unit::where('stok_disewa', '>', 0)->get() as $u) {
                $kat = trim((string) ($u->kategori ?? '')) ?: 'Lainnya';
                $bobot = (float) ($u->stok_disewa ?? 0) * (float) ($u->harga_sewa ?? 0) * 12;
                if ($bobot <= 0) {
                    continue;
                }
                if (!isset($groupedKategori[$kat])) {
                    $groupedKategori[$kat] = ['kategori' => $kat, 'nilai_bobot' => 0.0, 'total_unit' => 0];
                }
                $groupedKategori[$kat]['nilai_bobot'] += $bobot;
                $groupedKategori[$kat]['total_unit'] += (int) ($u->stok_disewa ?? 0);
            }
        }

        usort($groupedKategori, fn ($a, $b) => $b['nilai_bobot'] <=> $a['nilai_bobot']);

        $sumberPendapatan = [];
        $totalBobot = array_sum(array_column($groupedKategori, 'nilai_bobot'));
        if (!empty($groupedKategori) && $totalBobot > 0) {
            $baseTotal = $totalKomitmenKontrak > 0 ? (float) $totalKomitmenKontrak : (float) $totalBobot;
            $allocatedPct = 0.0;
            $allocatedNominal = 0.0;
            $lastIdx = count($groupedKategori) - 1;

            foreach ($groupedKategori as $idx => $row) {
                $ratio = $row['nilai_bobot'] / $totalBobot;
                if ($idx === $lastIdx) {
                    $pct = max(0, round(100 - $allocatedPct, 1));
                    $nominal = max(0, round($baseTotal - $allocatedNominal));
                } else {
                    $pct = round($ratio * 100, 1);
                    $nominal = round($baseTotal * $ratio);
                    $allocatedPct += $pct;
                    $allocatedNominal += $nominal;
                }

                $sumberPendapatan[] = [
                    'kategori'   => $row['kategori'],
                    'persen'     => $pct,
                    'nominal'    => $nominal,
                    'total_unit' => $row['total_unit'],
                    'color'      => $palette[$idx % count($palette)],
                ];
            }
        }

        // 4. Daftar Transaksi Terkini Berdasarkan Pembayaran Invoice Riil dengan Pagination & Filter
        $perPageTransaksi = (int) $request->input('per_page_transaksi', 10);
        if (!in_array($perPageTransaksi, [5, 10, 25, 50, 100])) {
            $perPageTransaksi = 10;
        }

        $searchTransaksi = trim((string) $request->input('search_transaksi', ''));
        $statusTransaksi = trim((string) $request->input('status_transaksi', 'Semua'));
        $periodeMode     = in_array($request->input('periode_mode'), ['semua', 'bulanan', 'tahunan'], true)
            ? (string) $request->input('periode_mode')
            : 'semua';
        $selectedBulan   = max(1, min(12, (int) $request->input('bulan', now()->month)));
        $selectedTahun   = max(2020, min(2099, (int) $request->input('tahun', now()->year)));
        $selectedPelangganId = $request->filled('pelanggan_id') ? (int) $request->input('pelanggan_id') : null;

        $daftarPelanggan = Pelanggan::orderBy('nama_perusahaan', 'asc')->get();
        $daftarTahun = range(max(2024, now()->year - 2), now()->year + 1);

        $filteredCollection = $this->laporanQuery
            ->buildFilteredInvoicesQuery($searchTransaksi, $statusTransaksi, null, $selectedPelangganId, $periodeMode, $selectedBulan, $selectedTahun)
            ->orderBy('id_pembayaran', 'desc')
            ->get();
        $incomeSummary = $this->laporanQuery->summarizeIncomeByClient($filteredCollection);

        $queryInvoices = $this->laporanQuery
            ->buildFilteredInvoicesQuery($searchTransaksi, $statusTransaksi, null, $selectedPelangganId, $periodeMode, $selectedBulan, $selectedTahun)
            ->orderBy('id_pembayaran', 'desc');

        $paginatedInvoices = $queryInvoices->paginate($perPageTransaksi, ['*'], 'page_transaksi')
            ->appends($request->except('page_transaksi'));

        $avatarColors = ['#dbeafe', '#ffedd5', '#e0e7ff', '#f1f5f9', '#dcfce7', '#fae8ff'];

        $transactions = $paginatedInvoices->through(function ($inv, $idx) use ($avatarColors) {
            $customerName = 'Klien Perusahaan';
            $kontrakId = null;
            if ($inv->kontrakSewa && $inv->kontrakSewa->pelanggan) {
                $customerName = $inv->kontrakSewa->pelanggan->nama_perusahaan;
                $kontrakId = $inv->kontrakSewa->id_kontrak;
            } elseif ($inv->rentalRequest && $inv->rentalRequest->pelanggan) {
                $customerName = $inv->rentalRequest->pelanggan->nama_perusahaan;
            }

            return [
                'id_pembayaran' => $inv->id_pembayaran,
                'id'           => $inv->nomor_invoice,
                'customer'     => $customerName,
                'avatar_color' => $avatarColors[$idx % count($avatarColors)],
                'date'         => $inv->tgl_jatuh_tempo ? $inv->tgl_jatuh_tempo->format('d M Y') : $inv->created_at->format('d M Y'),
                'unit_type'    => $inv->periode_tagihan ?: ($inv->kontrakSewa->judul_proyek ?? 'Tagihan Sistem Sewa'),
                'amount'       => 'Rp ' . number_format($inv->total_tagihan, 0, ',', '.'),
                'status'       => $inv->status_bayar,
                'tipe'         => $inv->tipe,
                'kontrak_id'   => $kontrakId,
                'nomor_kontrak'=> $inv->kontrakSewa->nomor_kontrak ?? null,
            ];
        });

        return view('admin.laporan-pendapatan.index', compact(
            'totalKomitmenKontrak',
            'totalKasMasuk',
            'totalPiutang',
            'transaksiLunasCount',
            'avgMonthlyInvoice',
            'targetTahunan',
            'persenTargetTahunan',
            'chartLabels',
            'chartDataJuta',
            'chartDataRaw',
            'sumberPendapatan',
            'transactions',
            'searchTransaksi',
            'statusTransaksi',
            'periodeMode',
            'selectedBulan',
            'selectedTahun',
            'selectedPelangganId',
            'daftarPelanggan',
            'daftarTahun',
            'incomeSummary'
        ));
    }

    /**
     * Tampilan Cetak Laporan Pendapatan & Contract Expenditure Report (PDF Korporat PT Utama Telekomindo / U-TEL).
     * Mendukung filter Keseluruhan vs Per Klien dan periode Bulanan / Tahunan dengan penjumlahan pemasukan dipisah per klien.
     */
    public function cetakPdf(Request $request)
    {
        $searchTransaksi = trim((string) $request->input('search_transaksi', ''));
        $statusTransaksi = trim((string) $request->input('status_transaksi', 'Semua'));
        $selectedKontrakId = $request->filled('kontrak_id') ? (int) $request->input('kontrak_id') : null;
        $selectedPelangganId = $request->filled('pelanggan_id') ? (int) $request->input('pelanggan_id') : null;
        $periodeMode = in_array($request->input('periode_mode'), ['semua', 'bulanan', 'tahunan'], true)
            ? (string) $request->input('periode_mode')
            : 'semua';
        $selectedBulan = max(1, min(12, (int) $request->input('bulan', now()->month)));
        $selectedTahun = max(2020, min(2099, (int) $request->input('tahun', now()->year)));

        $daftarPelanggan = Pelanggan::orderBy('nama_perusahaan', 'asc')->get();
        $selectedPelanggan = $selectedPelangganId ? $daftarPelanggan->firstWhere('id_pelanggan', $selectedPelangganId) : null;
        $daftarTahun = range(max(2024, now()->year - 2), now()->year + 1);

        $bulanNamaList = [
            1 => 'Januari', 2 => 'Februari', 3 => 'Maret', 4 => 'April', 5 => 'Mei', 6 => 'Juni',
            7 => 'Juli', 8 => 'Agustus', 9 => 'September', 10 => 'Oktober', 11 => 'November', 12 => 'Desember',
        ];
        $periodeLabel = match ($periodeMode) {
            'bulanan' => 'Bulan ' . ($bulanNamaList[$selectedBulan] ?? $selectedBulan) . ' ' . $selectedTahun,
            'tahunan' => 'Tahun ' . $selectedTahun . ' (Rekap Tahunan)',
            default   => 'Semua Periode',
        };
        $scopeLabel = $selectedPelanggan
            ? ('Per Klien: ' . $selectedPelanggan->nama_perusahaan)
            : 'Keseluruhan (Semua Klien — Penjumlahan Terpisah per Klien)';

        $daftarKontrak = KontrakSewa::with(['pelanggan'])
            ->where('status_kontrak', '!=', 'Dibatalkan')
            ->orderBy('tgl_mulai', 'desc')
            ->get();

        $selectedKontrak = null;
        if ($selectedKontrakId) {
            $selectedKontrak = KontrakSewa::with([
                'pelanggan',
                'rentalRequest.items.unit',
                'addenda.items.unit',
                'pembayaranInvoice' => fn ($q) => $q->orderBy('tgl_jatuh_tempo', 'asc')->orderBy('id_pembayaran', 'asc'),
            ])->find($selectedKontrakId);
        }

        $printInvoices = $this->laporanQuery
            ->buildFilteredInvoicesQuery(
                $searchTransaksi,
                $statusTransaksi,
                $selectedKontrak?->id_kontrak,
                $selectedPelanggan?->id_pelanggan,
                $periodeMode,
                $selectedBulan,
                $selectedTahun
            )
            ->orderBy('tgl_jatuh_tempo', 'asc')
            ->orderBy('id_pembayaran', 'asc')
            ->get();

        $incomeSummary = $this->laporanQuery->summarizeIncomeByClient($printInvoices);

        if ($selectedKontrak) {
            $totalContractValue = (float) $selectedKontrak->nilai_kontrak;
            $totalInvoiceToDate = (float) $printInvoices->where('status_bayar', 'Lunas')->sum('total_tagihan');
            $totalBilledValue   = (float) $printInvoices->sum('total_tagihan');
            $remainingValue     = max(0, $totalContractValue - $totalInvoiceToDate);
            $effectiveDate      = $selectedKontrak->tgl_mulai ? Carbon::parse($selectedKontrak->tgl_mulai) : null;
            $expirationDate     = $selectedKontrak->tgl_selesai ? Carbon::parse($selectedKontrak->tgl_selesai) : null;
        } else {
            $totalContractValue = (float) KontrakSewa::where('status_kontrak', '!=', 'Dibatalkan')->sum('nilai_kontrak');
            $totalInvoiceToDate = (float) $printInvoices->where('status_bayar', 'Lunas')->sum('total_tagihan');
            $totalBilledValue   = (float) $printInvoices->sum('total_tagihan');
            $remainingValue     = max(0, $totalContractValue - $totalInvoiceToDate);
            $firstStart         = KontrakSewa::where('status_kontrak', '!=', 'Dibatalkan')->min('tgl_mulai');
            $lastEnd            = KontrakSewa::where('status_kontrak', '!=', 'Dibatalkan')->max('tgl_selesai');
            $effectiveDate      = $firstStart ? Carbon::parse($firstStart) : null;
            $expirationDate     = $lastEnd ? Carbon::parse($lastEnd) : null;
        }

        // Schedule of Rates items (jika spesifik 1 kontrak: daftar perangkat kontrak + addendum; jika konsolidasi: rekap per kategori perangkat)
        $scheduleItems = [];
        if ($selectedKontrak) {
            $durasiBulan = max(1, (int) ($selectedKontrak->durasi_bulan ?: ($selectedKontrak->durasi_tahun * 12)));
            if ($selectedKontrak->rentalRequest && $selectedKontrak->rentalRequest->items->isNotEmpty()) {
                foreach ($selectedKontrak->rentalRequest->items as $item) {
                    $qty = max(1, (int) $item->jumlah);
                    $rate = (float) $item->harga_per_bulan;
                    $scheduleItems[] = [
                        'description' => $item->nama_unit_snapshot ?: ($item->unit->nama_unit ?? 'Perangkat Radio'),
                        'sub_info'    => trim(($item->unit->merk ?? '') . ' ' . ($item->unit->kode_unit ?? '') . ($item->unit?->info_tambahan ? ' — ' . $item->unit->info_tambahan : '')),
                        'qty'         => $qty,
                        'uom'         => 'Unit',
                        'period'      => $durasiBulan,
                        'unit_rate'   => $rate,
                        'total'       => $qty * $durasiBulan * $rate,
                    ];
                }
            }
            if ((float) ($selectedKontrak->biaya_otc ?? 0) > 0) {
                $scheduleItems[] = [
                    'description' => 'One-Time Charge (OTC) — Instalasi, Konfigurasi Frekuensi & Mobilisasi Site',
                    'sub_info'    => 'Biaya Pemasangan Awal Kontrak',
                    'qty'         => 1,
                    'uom'         => 'Lot',
                    'period'      => 1,
                    'unit_rate'   => (float) $selectedKontrak->biaya_otc,
                    'total'       => (float) $selectedKontrak->biaya_otc,
                ];
            }
        } else {
            $grouped = [];
            $validItems = RentalRequestItem::with(['unit', 'rentalRequest.kontrak'])
                ->whereHas('rentalRequest', fn ($q) => $q->whereNotIn('status', ['Dibatalkan', 'Kalah']))
                ->get();
            foreach ($validItems as $item) {
                $kat = trim((string) ($item->unit->kategori ?? '')) ?: 'Perangkat Telekomunikasi';
                $dur = max(1, (int) ($item->rentalRequest?->kontrak?->durasi_bulan ?? ($item->rentalRequest?->durasi_sewa_bulan ?? 12)));
                $qty = max(1, (int) $item->jumlah);
                $rate = (float) ($item->harga_per_bulan ?: 0);
                if (!isset($grouped[$kat])) {
                    $grouped[$kat] = ['description' => $kat, 'sub_info' => 'Rekapitulasi Perangkat Kontrak Aktif', 'qty' => 0, 'uom' => 'Unit', 'period_sum' => 0, 'items_cnt' => 0, 'total' => 0.0];
                }
                $grouped[$kat]['qty'] += $qty;
                $grouped[$kat]['period_sum'] += $dur;
                $grouped[$kat]['items_cnt']++;
                $grouped[$kat]['total'] += ($qty * $dur * $rate);
            }
            foreach ($grouped as $g) {
                $avgPeriod = max(1, (int) round($g['period_sum'] / max(1, $g['items_cnt'])));
                $avgRate = $g['qty'] > 0 ? round($g['total'] / ($g['qty'] * $avgPeriod)) : 0;
                $scheduleItems[] = [
                    'description' => $g['description'],
                    'sub_info'    => $g['sub_info'],
                    'qty'         => $g['qty'],
                    'uom'         => 'Unit',
                    'period'      => $avgPeriod,
                    'unit_rate'   => $avgRate,
                    'total'       => $g['total'],
                ];
            }
        }

        $reportNo = $selectedKontrak
            ? $selectedKontrak->nomor_kontrak
            : 'TERA/RPT-REV/' . now()->format('Ym') . '/' . str_pad((string) max(1, $printInvoices->count()), 3, '0', STR_PAD_LEFT);
        $adminName = auth()->user()?->nama ?: auth()->user()?->username ?: 'Administrasi TERA';

        return view('admin.laporan.pdf-pendapatan', compact(
            'daftarKontrak',
            'selectedKontrak',
            'printInvoices',
            'scheduleItems',
            'totalContractValue',
            'totalInvoiceToDate',
            'totalBilledValue',
            'remainingValue',
            'effectiveDate',
            'expirationDate',
            'searchTransaksi',
            'statusTransaksi',
            'reportNo',
            'adminName',
            'daftarPelanggan',
            'selectedPelanggan',
            'daftarTahun',
            'periodeMode',
            'selectedBulan',
            'selectedTahun',
            'periodeLabel',
            'scopeLabel',
            'bulanNamaList',
            'incomeSummary'
        ));
    }
}
