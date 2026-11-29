<?php

namespace App\Http\Controllers\Pelanggan;

use App\Http\Controllers\Controller;
use App\Models\Unit;
use App\Services\ClientPortalService;
use Illuminate\Http\Request;

class ClientDashboardController extends Controller
{
    public function __construct(
        private readonly ClientPortalService $clientPortalService
    ) {}

    /**
     * Menampilkan Dashboard Klien yang terhubung langsung dengan data transaksi, unit, dan angsuran.
     */
    public function index(Request $request)
    {
        $activePelanggan = $this->clientPortalService->getActivePelanggan();
        $daftarPerusahaan = $this->clientPortalService->getDaftarPerusahaan();

        // Data Permintaan & Proyek Klien
        $requests = $this->clientPortalService->getClientRequestsQuery()
            ->orderBy('created_at', 'desc')
            ->get();

        // Data Kontrak Sewa Aktif
        $contracts = $this->clientPortalService->getClientContractsQuery()
            ->orderBy('created_at', 'desc')
            ->get();

        // Data Tagihan / Invoice Klien
        $invoices = $this->clientPortalService->getClientInvoicesQuery()
            ->where('status_bayar', '!=', 'Dibatalkan')
            ->orderBy('tgl_jatuh_tempo', 'asc')
            ->get();

        // Hitung KPI Dashboard Klien
        $totalPerangkatAktif = 0;
        foreach ($contracts->where('status_kontrak', 'Aktif') as $k) {
            if ($k->unit_terpasang > 0) {
                $totalPerangkatAktif += $k->unit_terpasang;
            } elseif ($k->rentalRequest) {
                $totalPerangkatAktif += $k->rentalRequest->items->sum('jumlah');
            }
        }
        if ($totalPerangkatAktif === 0) {
            foreach ($requests->whereIn('status', ['Aktif', 'Instalasi', 'Menang']) as $r) {
                $totalPerangkatAktif += $r->items->sum('jumlah');
            }
        }

        $unpaidInvoices = $invoices->whereNotIn('status_bayar', ['Lunas', 'Draft']);
        $totalSisaTagihan = $unpaidInvoices->sum(fn($inv) => $inv->sisa_tagihan);
        $totalTerbayar = $invoices->sum(fn($inv) => $inv->total_terbayar);
        $nearestDueInvoice = $unpaidInvoices->sortBy('tgl_jatuh_tempo')->first();

        // Statistik & Showcase Katalog Unit (1 query tunggal untuk hemat round-trip DB)
        $publikUnits = Unit::publik($activePelanggan)
            ->orderByRaw("CASE WHEN stok > 0 THEN 1 ELSE 2 END")
            ->orderBy('harga_sewa', 'asc')
            ->get();

        $totalJenisUnit = $publikUnits->count();
        $totalStokTersedia = (int) $publikUnits->where('stok', '>', 0)->sum('stok');
        $featuredUnits = $publikUnits->take(6);
        $daftarKategori = $publikUnits->pluck('kategori')
            ->filter(fn ($k) => !empty($k))
            ->unique()
            ->values();

        // Keranjang saat ini
        $cart = session('cart', []);
        $cartCount = count($cart);

        return view('pelanggan.dashboard', compact(
            'activePelanggan',
            'daftarPerusahaan',
            'requests',
            'contracts',
            'invoices',
            'unpaidInvoices',
            'totalPerangkatAktif',
            'totalSisaTagihan',
            'totalTerbayar',
            'nearestDueInvoice',
            'totalJenisUnit',
            'totalStokTersedia',
            'featuredUnits',
            'daftarKategori',
            'cartCount'
        ));
    }

    /**
     * Mengubah konteks perusahaan aktif (HANYA untuk entitas perusahaan milik user yang sedang login).
     */
    public function switchPerusahaan(Request $request)
    {
        $id = $request->input('id_pelanggan');
        $userId = auth()->id();

        if (!is_numeric($id)) {
            return redirect()->back()->with('error', 'Pilihan profil perusahaan tidak valid.');
        }

        $owned = \App\Models\Pelanggan::where('id_pelanggan', (int) $id)
            ->where('id_user', $userId)
            ->where('status_aktif', 'Aktif')
            ->first();

        if (!$owned) {
            return redirect()->back()->with('error', 'Anda tidak memiliki akses ke profil perusahaan tersebut.');
        }

        session([
            'client_active_pelanggan_id' => (int) $owned->id_pelanggan,
            'client_active_user_id'      => $userId,
        ]);

        return redirect()->back()->with('success', 'Profil perusahaan aktif berhasil dialihkan ke ' . $owned->nama_perusahaan . '.');
    }
}

