<?php

namespace App\Http\Controllers\Pelanggan;

use App\Http\Controllers\Controller;
use App\Models\Unit;
use App\Services\ClientPortalService;
use Illuminate\Http\Request;

class KatalogController extends Controller
{
    public function __construct(
        private readonly ClientPortalService $clientPortalService
    ) {}

    /**
     * Menampilkan katalog / daftar unit telekomunikasi yang terhubung dengan database stok Admin.
     */
    public function index(Request $request)
    {
        $search   = trim($request->input('search', ''));
        $kategori = $request->input('kategori', '');
        $status   = $request->input('status', 'Semua');
        $sort     = $request->input('sort', 'default');

        $activePelanggan = $this->clientPortalService->getActivePelanggan();
        $query = Unit::publik($activePelanggan);

        if ($status === 'Tersedia') {
            $query->where('stok', '>', 0);
        }

        if (!empty($kategori)) {
            $query->where('kategori', $kategori);
        }

        if (!empty($search)) {
            $query->where(function ($q) use ($search) {
                $q->where('nama_unit', 'like', "%{$search}%")
                  ->orWhere('kode_unit', 'like', "%{$search}%")
                  ->orWhere('merk', 'like', "%{$search}%")
                  ->orWhere('kategori', 'like', "%{$search}%")
                  ->orWhere('deskripsi', 'like', "%{$search}%")
                  ->orWhere('info_tambahan', 'like', "%{$search}%");
            });
        }

        switch ($sort) {
            case 'price-asc':
                $query->orderBy('harga_sewa', 'asc');
                break;
            case 'price-desc':
                $query->orderBy('harga_sewa', 'desc');
                break;
            case 'name-asc':
                $query->orderBy('nama_unit', 'asc');
                break;
            case 'stock-desc':
                $query->orderBy('stok', 'desc');
                break;
            default:
                $query->orderByRaw("CASE WHEN status_unit = 'Tersedia' AND stok > 0 THEN 0 ELSE 1 END")
                      ->orderBy('kategori', 'asc')
                      ->orderBy('nama_unit', 'asc');
                break;
        }

        $units = $query->paginate(12)->withQueryString();

        // Kategori publik klien (menggunakan scope publik, otomatis mengecualikan unit mitra lain & adendum internal)
        $daftarKategori = Unit::publik($activePelanggan)
            ->select('kategori')
            ->distinct()
            ->whereNotNull('kategori')
            ->where('kategori', '!=', '')
            ->pluck('kategori');

        $totalUnitTersedia = (int) Unit::publik($activePelanggan)
            ->where('stok', '>', 0)
            ->sum('stok');

        $totalJenisTersedia = Unit::publik($activePelanggan)
            ->where('stok', '>', 0)
            ->count();

        $cart = session()->get('cart', []);
        $totalCartItems = count($cart);

        return view('pelanggan.unit', compact(
            'units',
            'activePelanggan',
            'daftarKategori',
            'totalUnitTersedia',
            'totalJenisTersedia',
            'cart',
            'totalCartItems',
            'search',
            'kategori',
            'status',
            'sort'
        ));
    }

    /**
     * Menambahkan unit ke keranjang permohonan sewa / beli.
     */
    public function tambahKeranjang(Request $request, $id)
    {
        $unit = Unit::findOrFail($id);
        $stokTersedia = max(0, (int) $unit->stok);

        if ($unit->is_internal || stripos((string) $unit->kategori, 'adendum') !== false || stripos((string) $unit->kategori, 'addendum') !== false || stripos((string) $unit->nama_unit, 'addendum') !== false) {
            return redirect()->back()->with('error', "Perangkat ini merupakan unit khusus internal Admin dan tidak dapat diajukan langsung melalui katalog umum.");
        }

        if ($stokTersedia <= 0) {
            return redirect()->back()->with('error', "Mohon maaf, stok unit {$unit->nama_unit} sedang kosong / sedang disewa penuh.");
        }

        $cart = session()->get('cart', []);
        $jumlahReq = max(1, (int) $request->input('jumlah', 1));
        $durasiReq = max(6, min(60, (int) $request->input('durasi_bulan', 12)));

        $currentQty = isset($cart[$id]) ? (int) $cart[$id]['jumlah'] : 0;
        $newQty = min($stokTersedia, $currentQty + $jumlahReq);

        $cart[$id] = [
            'id_unit'       => $unit->id_unit,
            'nama_unit'     => $unit->nama_unit,
            'kode_unit'     => $unit->kode_unit,
            'merk'          => $unit->merk,
            'kategori'      => $unit->kategori,
            'harga_sewa'    => (float) $unit->harga_sewa,
            'harga_jual'    => (float) ($unit->harga_jual ?: ($unit->harga_sewa * 24)),
            'stok_tersedia' => $stokTersedia,
            'gambar'        => $unit->gambar_url,
            'jumlah'        => $newQty,
            'durasi_bulan'  => $durasiReq,
        ];

        session()->put('cart', $cart);

        // Simpan preferensi durasi jika dipilih dari kartu unit
        if ($request->filled('durasi_bulan')) {
            session()->put('cart_durasi_default', $durasiReq);
        }

        if ($request->ajax() || $request->wantsJson()) {
            return response()->json([
                'success'   => true,
                'message'   => "{$unit->nama_unit} ({$newQty} unit) berhasil ditambahkan ke keranjang.",
                'totalCart' => count($cart),
            ]);
        }

        if ($request->boolean('redirect_checkout')) {
            return redirect()->route('pelanggan.keranjang')
                ->with('success', "{$unit->nama_unit} ditambahkan! Silakan lengkapi detail pengajuan & lanjutkan transaksi.");
        }

        return redirect()->back()
            ->with('success', "{$unit->nama_unit} ({$jumlahReq} unit) berhasil masuk ke Keranjang Sewa!");
    }

    /**
     * Memperbarui jumlah item dalam keranjang.
     */
    public function updateKeranjang(Request $request, $id)
    {
        $cart = session()->get('cart', []);
        $jumlah = max(1, (int) $request->input('jumlah', 1));

        if (isset($cart[$id])) {
            $unit = Unit::find($id);
            $maxStok = $unit ? max(1, (int) $unit->stok) : 100;
            $cart[$id]['jumlah'] = min($maxStok, $jumlah);
            $cart[$id]['stok_tersedia'] = $maxStok;
            session()->put('cart', $cart);
        }

        return redirect()->route('pelanggan.keranjang')->with('success', 'Jumlah unit dalam keranjang berhasil diperbarui.');
    }

    /**
     * Menghapus satu unit dari keranjang.
     */
    public function hapusKeranjang($id)
    {
        $cart = session()->get('cart', []);

        if (isset($cart[$id])) {
            unset($cart[$id]);
            session()->put('cart', $cart);
        }

        return redirect()->route('pelanggan.keranjang')->with('success', 'Unit telah dikeluarkan dari keranjang.');
    }

    /**
     * Mengosongkan seluruh isi keranjang.
     */
    public function kosongkanKeranjang()
    {
        session()->forget('cart');
        return redirect()->route('pelanggan.unit.index')->with('success', 'Keranjang permohonan telah dikosongkan.');
    }

    /**
     * Menampilkan halaman Keranjang & Lanjutan Pengajuan Transaksi (via Sistem & Chat WA Admin).
     */
    public function keranjang()
    {
        $cart = session()->get('cart', []);
        $subtotalBulanan = 0;
        $subtotalJual = 0;

        foreach ($cart as $id => &$item) {
            $unit = Unit::find($id);
            if ($unit) {
                $item['stok_tersedia'] = max(1, (int) $unit->stok);
                $item['harga_sewa'] = (float) $unit->harga_sewa;
                $item['harga_jual'] = (float) ($unit->harga_jual ?: ($unit->harga_sewa * 24));
            }
            $subtotalBulanan += ($item['harga_sewa'] * $item['jumlah']);
            $subtotalJual += (($item['harga_jual'] ?? ($item['harga_sewa'] * 24)) * $item['jumlah']);
        }
        unset($item);
        session()->put('cart', $cart);

        $pelanggan = $this->clientPortalService->getActivePelanggan();
        $daftarPerusahaan = $this->clientPortalService->getDaftarPerusahaan();
        $defaultDurasi = max(6, min(60, (int) session('cart_durasi_default', 12)));
        $unitsList = Unit::publik($pelanggan)->where('stok', '>', 0)->orderBy('nama_unit')->get();
        $missingProfileFields = $this->clientPortalService->getIncompleteProfileFields($pelanggan);
        $isProfileComplete = count($missingProfileFields) === 0;

        return view('pelanggan.keranjang', compact(
            'cart',
            'subtotalBulanan',
            'subtotalJual',
            'pelanggan',
            'daftarPerusahaan',
            'defaultDurasi',
            'unitsList',
            'missingProfileFields',
            'isProfileComplete'
        ));
    }
}
