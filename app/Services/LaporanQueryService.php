<?php

namespace App\Services;

use App\Models\PembayaranInvoice;
use App\Models\Unit;
use Illuminate\Database\Eloquent\Builder;

class LaporanQueryService
{
    /**
     * Query builder terpusat untuk filter unit inventaris pada Laporan Penyewaan (Web & PDF).
     */
    public function buildFilteredUnitsQuery(string $search = '', string $kategori = 'Semua', string $status = 'Semua'): Builder
    {
        $query = Unit::query();

        if ($search !== '') {
            $query->where(function (Builder $q) use ($search) {
                $q->where('nama_unit', 'like', "%{$search}%")
                  ->orWhere('kode_unit', 'like', "%{$search}%")
                  ->orWhere('merk', 'like', "%{$search}%")
                  ->orWhere('klien_aktif', 'like', "%{$search}%");
            });
        }

        if ($kategori !== 'Semua' && $kategori !== '') {
            $query->where('kategori', $kategori);
        }

        if ($status !== 'Semua' && $status !== '') {
            if ($status === 'Disewa') {
                $query->where(function (Builder $q) {
                    $q->where('status_unit', 'Disewa')->orWhere('stok_disewa', '>', 0);
                });
            } elseif ($status === 'Tersedia') {
                $query->where(function (Builder $q) {
                    $q->where('status_unit', 'Tersedia')->orWhere('stok', '>', 0);
                });
            } else {
                $query->where('status_unit', $status);
            }
        }

        return $query;
    }

    /**
     * Query builder terpusat untuk filter faktur pembayaran pada Laporan Pendapatan (Web & PDF).
     * Mendukung filter Keseluruhan vs Per Klien serta periode Bulanan / Tahunan.
     */
    public function buildFilteredInvoicesQuery(
        string $search = '',
        string $status = 'Semua',
        ?int $kontrakId = null,
        ?int $pelangganId = null,
        string $periodeMode = 'semua',
        ?int $bulan = null,
        ?int $tahun = null
    ): Builder {
        $query = PembayaranInvoice::with(['kontrakSewa.pelanggan', 'rentalRequest.pelanggan']);

        if ($kontrakId !== null) {
            $query->where('id_kontrak', $kontrakId);
        }

        if ($pelangganId !== null && $pelangganId > 0) {
            $query->where(function (Builder $q) use ($pelangganId) {
                $q->whereHas('kontrakSewa', fn (Builder $sub) => $sub->where('id_pelanggan', $pelangganId))
                  ->orWhereHas('rentalRequest', fn (Builder $sub) => $sub->where('id_pelanggan', $pelangganId));
            });
        }

        if ($periodeMode === 'bulanan' && $tahun && $bulan) {
            $query->where(function (Builder $q) use ($tahun, $bulan) {
                $q->where(function (Builder $sub) use ($tahun, $bulan) {
                    $sub->whereNotNull('tgl_bayar')
                        ->whereYear('tgl_bayar', $tahun)
                        ->whereMonth('tgl_bayar', $bulan);
                })->orWhere(function (Builder $sub) use ($tahun, $bulan) {
                    $sub->whereNull('tgl_bayar')
                        ->whereNotNull('tgl_jatuh_tempo')
                        ->whereYear('tgl_jatuh_tempo', $tahun)
                        ->whereMonth('tgl_jatuh_tempo', $bulan);
                })->orWhere(function (Builder $sub) use ($tahun, $bulan) {
                    $sub->whereNull('tgl_bayar')
                        ->whereNull('tgl_jatuh_tempo')
                        ->whereYear('created_at', $tahun)
                        ->whereMonth('created_at', $bulan);
                });
            });
        } elseif ($periodeMode === 'tahunan' && $tahun) {
            $query->where(function (Builder $q) use ($tahun) {
                $q->where(function (Builder $sub) use ($tahun) {
                    $sub->whereNotNull('tgl_bayar')->whereYear('tgl_bayar', $tahun);
                })->orWhere(function (Builder $sub) use ($tahun) {
                    $sub->whereNull('tgl_bayar')->whereNotNull('tgl_jatuh_tempo')->whereYear('tgl_jatuh_tempo', $tahun);
                })->orWhere(function (Builder $sub) use ($tahun) {
                    $sub->whereNull('tgl_bayar')->whereNull('tgl_jatuh_tempo')->whereYear('created_at', $tahun);
                });
            });
        }

        if ($search !== '') {
            $query->where(function (Builder $q) use ($search) {
                $q->where('nomor_invoice', 'like', "%{$search}%")
                  ->orWhere('periode_tagihan', 'like', "%{$search}%")
                  ->orWhereHas('kontrakSewa.pelanggan', function (Builder $sub) use ($search) {
                      $sub->where('nama_perusahaan', 'like', "%{$search}%")
                          ->orWhere('pic_nama', 'like', "%{$search}%");
                  })
                  ->orWhereHas('rentalRequest.pelanggan', function (Builder $sub) use ($search) {
                      $sub->where('nama_perusahaan', 'like', "%{$search}%")
                          ->orWhere('pic_nama', 'like', "%{$search}%");
                  });
            });
        }

        if ($status !== 'Semua' && $status !== '') {
            if ($status === 'Lunas') {
                $query->where('status_bayar', 'Lunas');
            } elseif ($status === 'Menunggu') {
                $query->whereIn('status_bayar', ['Menunggu', 'Menunggu Pembayaran', 'Terkirim']);
            } else {
                $query->where('status_bayar', $status);
            }
        }

        return $query;
    }

    /**
     * Kelompokkan & hitung ringkasan pemasukan invoice terpisah per klien + breakdown per bulan.
     *
     * @param  \Illuminate\Support\Collection<int, \App\Models\PembayaranInvoice>  $invoices
     * @return array{clients: array<int, array<string, mixed>>, monthly: array<int, array<string, mixed>>, grand_total_pemasukan: float, grand_total_tagihan: float, grand_total_dpp: float, grand_total_ppn: float, grand_total_pph23: float}
     */
    public function summarizeIncomeByClient(\Illuminate\Support\Collection $invoices): array
    {
        $bulanNames = [
            1 => 'Januari', 2 => 'Februari', 3 => 'Maret', 4 => 'April', 5 => 'Mei', 6 => 'Juni',
            7 => 'Juli', 8 => 'Agustus', 9 => 'September', 10 => 'Oktober', 11 => 'November', 12 => 'Desember',
        ];

        $clientsMap = [];
        $monthlyMap = [];
        for ($m = 1; $m <= 12; $m++) {
            $monthlyMap[$m] = [
                'bulan'           => $m,
                'nama_bulan'      => $bulanNames[$m],
                'jumlah_invoice'  => 0,
                'jumlah_lunas'    => 0,
                'total_pemasukan' => 0.0,
                'total_tagihan'   => 0.0,
            ];
        }

        $grandPemasukan = 0.0;
        $grandTagihan   = 0.0;
        $grandDpp       = 0.0;
        $grandPpn       = 0.0;
        $grandPph23     = 0.0;

        foreach ($invoices as $inv) {
            if ($inv->status_bayar === 'Dibatalkan') {
                continue;
            }

            $pel = $inv->kontrakSewa?->pelanggan ?? $inv->rentalRequest?->pelanggan;
            $clientKey = $pel ? ('pel_' . $pel->id_pelanggan) : 'pel_unknown';
            $clientId  = $pel ? (int) $pel->id_pelanggan : 0;
            $clientName = $pel?->nama_perusahaan ?: 'Mitra Perusahaan';

            if (!isset($clientsMap[$clientKey])) {
                $clientsMap[$clientKey] = [
                    'id_pelanggan'    => $clientId,
                    'nama_perusahaan' => $clientName,
                    'jumlah_invoice'  => 0,
                    'jumlah_lunas'    => 0,
                    'total_dpp'       => 0.0,
                    'total_ppn'       => 0.0,
                    'total_pph23'     => 0.0,
                    'total_tagihan'   => 0.0,
                    'total_pemasukan' => 0.0,
                    'invoices'        => [],
                ];
            }

            $tagihan = (float) $inv->total_tagihan;
            $dpp     = (float) $inv->dpp_amount;
            $ppn     = (float) ($inv->ppn_nominal ?? 0);
            $pph23   = (float) ($inv->pph23_nominal ?? 0);
            $isLunas = $inv->status_bayar === 'Lunas';
            $pemasukan = $isLunas ? $tagihan : (float) $inv->total_terbayar;

            $clientsMap[$clientKey]['jumlah_invoice']++;
            if ($isLunas) {
                $clientsMap[$clientKey]['jumlah_lunas']++;
            }
            $clientsMap[$clientKey]['total_dpp']       += $dpp;
            $clientsMap[$clientKey]['total_ppn']       += $ppn;
            $clientsMap[$clientKey]['total_pph23']     += $pph23;
            $clientsMap[$clientKey]['total_tagihan']   += $tagihan;
            $clientsMap[$clientKey]['total_pemasukan'] += $pemasukan;
            $clientsMap[$clientKey]['invoices'][]       = $inv;

            $grandTagihan   += $tagihan;
            $grandPemasukan += $pemasukan;
            $grandDpp       += $dpp;
            $grandPpn       += $ppn;
            $grandPph23     += $pph23;

            $refDate = $inv->tgl_bayar ?: ($inv->tgl_jatuh_tempo ?: $inv->created_at);
            if ($refDate) {
                $mIdx = (int) $refDate->month;
                if (isset($monthlyMap[$mIdx])) {
                    $monthlyMap[$mIdx]['jumlah_invoice']++;
                    if ($isLunas) {
                        $monthlyMap[$mIdx]['jumlah_lunas']++;
                    }
                    $monthlyMap[$mIdx]['total_tagihan']   += $tagihan;
                    $monthlyMap[$mIdx]['total_pemasukan'] += $pemasukan;
                }
            }
        }

        $clientsList = array_values($clientsMap);
        usort($clientsList, fn ($a, $b) => $b['total_pemasukan'] <=> $a['total_pemasukan'] ?: strcmp($a['nama_perusahaan'], $b['nama_perusahaan']));

        return [
            'clients'               => $clientsList,
            'monthly'               => array_values($monthlyMap),
            'grand_total_pemasukan' => round($grandPemasukan, 2),
            'grand_total_tagihan'   => round($grandTagihan, 2),
            'grand_total_dpp'       => round($grandDpp, 2),
            'grand_total_ppn'       => round($grandPpn, 2),
            'grand_total_pph23'     => round($grandPph23, 2),
        ];
    }

    /**
     * Ringkasan utilisasi armada konsisten di seluruh laporan.
     *
     * @return array{has_stock: bool, total_unit: int, unit_disewa: int, tingkat_utilisasi: float}
     */
    public function getFleetUtilizationSummary(): array
    {
        $hasStockData = Unit::where('stok_total', '>', 0)->exists();
        $totalUnit    = $hasStockData ? (int) Unit::sum('stok_total') : Unit::count();
        $unitDisewa   = $hasStockData ? (int) Unit::sum('stok_disewa') : Unit::where('status_unit', 'Disewa')->count();

        return [
            'has_stock'         => $hasStockData,
            'total_unit'        => $totalUnit,
            'unit_disewa'       => $unitDisewa,
            'tingkat_utilisasi' => $totalUnit > 0 ? round(($unitDisewa / $totalUnit) * 100, 1) : 0.0,
        ];
    }
}

