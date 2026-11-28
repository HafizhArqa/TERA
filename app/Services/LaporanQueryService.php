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
     */
    public function buildFilteredInvoicesQuery(
        string $search = '',
        string $status = 'Semua',
        ?int $kontrakId = null
    ): Builder {
        $query = PembayaranInvoice::with(['kontrakSewa.pelanggan', 'rentalRequest.pelanggan']);

        if ($kontrakId !== null) {
            $query->where('id_kontrak', $kontrakId);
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

