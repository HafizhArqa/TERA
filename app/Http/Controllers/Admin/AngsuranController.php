<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\PembayaranInvoice;
use Illuminate\Http\Request;
use Carbon\Carbon;

class AngsuranController extends Controller
{
    /**
     * Menampilkan dashboard monitoring seluruh tagihan, invoice & angsuran sewa.
     */
    public function index(Request $request)
    {
        $status = $request->input('status', 'Semua');
        $tipe = $request->input('tipe', 'Semua');
        $search = $request->input('search');

        $query = PembayaranInvoice::with([
            'kontrakSewa.pelanggan',
            'rentalRequest.pelanggan',
            'detailPembayaran',
            'verifikator'
        ]);

        if ($status !== 'Semua') {
            if ($status === 'Menunggu') {
                $query->whereIn('status_bayar', ['Menunggu', 'Menunggu Pembayaran', 'Terkirim']);
            } elseif ($status === 'Terlambat') {
                $query->whereIn('status_bayar', ['Menunggu', 'Menunggu Pembayaran', 'Terkirim', 'Terlambat'])
                      ->where('tgl_jatuh_tempo', '<', Carbon::today());
            } else {
                $query->where('status_bayar', $status);
            }
        }

        if ($tipe !== 'Semua') {
            $query->where('tipe', $tipe);
        }

        if (!empty($search)) {
            $query->where(function ($q) use ($search) {
                $q->where('nomor_invoice', 'like', "%{$search}%")
                  ->orWhere('periode_tagihan', 'like', "%{$search}%")
                  ->orWhereHas('kontrakSewa', function ($kq) use ($search) {
                      $kq->where('nomor_kontrak', 'like', "%{$search}%")
                         ->orWhere('judul_proyek', 'like', "%{$search}%")
                         ->orWhereHas('pelanggan', function ($pq) use ($search) {
                             $pq->where('nama_perusahaan', 'like', "%{$search}%")
                                ->orWhere('pic_nama', 'like', "%{$search}%");
                         });
                  })
                  ->orWhereHas('rentalRequest', function ($rq) use ($search) {
                      $rq->where('nomor_request', 'like', "%{$search}%")
                         ->orWhereHas('pelanggan', function ($pq) use ($search) {
                             $pq->where('nama_perusahaan', 'like', "%{$search}%");
                         });
                  });
            });
        }

        $perPage = (int) $request->input('per_page', 10);
        if (!in_array($perPage, [5, 10, 15, 25, 50, 100])) {
            $perPage = 10;
        }

        $invoices = $query->orderBy('tgl_jatuh_tempo', 'asc')->paginate($perPage)->withQueryString();

        // Rekapitulasi Statistik Keuangan
        $today = Carbon::today();
        $totalTagihan = PembayaranInvoice::sum('total_tagihan');
        $totalLunas = PembayaranInvoice::where('status_bayar', 'Lunas')->sum('total_tagihan');
        $totalMenunggu = PembayaranInvoice::whereIn('status_bayar', ['Menunggu', 'Menunggu Pembayaran', 'Terkirim'])->sum('total_tagihan');
        $totalTerlambat = PembayaranInvoice::whereIn('status_bayar', ['Menunggu', 'Menunggu Pembayaran', 'Terkirim', 'Terlambat'])
            ->where('tgl_jatuh_tempo', '<', $today)
            ->sum('total_tagihan');

        $countMenunggu = PembayaranInvoice::whereIn('status_bayar', ['Menunggu', 'Menunggu Pembayaran', 'Terkirim'])->count();
        $countTerlambat = PembayaranInvoice::whereIn('status_bayar', ['Menunggu', 'Menunggu Pembayaran', 'Terkirim', 'Terlambat'])
            ->where('tgl_jatuh_tempo', '<', $today)
            ->count();
        $countLunas = PembayaranInvoice::where('status_bayar', 'Lunas')->count();

        $totalCount = PembayaranInvoice::count();
        $countDraft = PembayaranInvoice::where('status_bayar', 'Draft')->count();

        return view('admin.angsuran.index', compact(
            'invoices',
            'totalTagihan',
            'totalLunas',
            'totalMenunggu',
            'totalTerlambat',
            'totalCount',
            'countMenunggu',
            'countTerlambat',
            'countLunas',
            'countDraft',
            'status',
            'tipe',
            'search'
        ));
    }
}
