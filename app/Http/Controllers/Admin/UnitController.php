<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Http\Requests\Admin\StoreUnitRequest;
use App\Http\Requests\Admin\UpdateUnitRequest;
use App\Http\Requests\Admin\UpdateUnitStatusRequest;
use App\Http\Resources\UnitDetailResource;
use App\Models\Unit;
use App\Models\RiwayatStatusUnit;
use App\Models\RentalRequestItem;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;

class UnitController extends Controller
{
    /**
     * Menampilkan daftar inventaris unit perangkat telekomunikasi (FR-010).
     */
    public function index(Request $request)
    {
        $query = Unit::query();

        // 1. Filter Pencarian Teks
        if ($request->filled('search')) {
            $search = trim($request->search);
            $query->where(function ($q) use ($search) {
                $q->where('nama_unit', 'like', "%{$search}%")
                  ->orWhere('kode_unit', 'like', "%{$search}%")
                  ->orWhere('merk', 'like', "%{$search}%")
                  ->orWhere('deskripsi', 'like', "%{$search}%");
            });
        }

        // 2. Filter Kategori (Semua, Repeater, Radio Base, Radio HT, Radio HF SSB)
        if ($request->filled('kategori') && $request->kategori !== 'Semua') {
            $query->where('kategori', $request->kategori);
        }

        // 3. Filter Status Unit (termasuk unit dengan sebagian stok sedang disewa saat filter 'Disewa')
        if ($request->filled('status_unit')) {
            if ($request->status_unit === 'Disewa') {
                $query->where(function ($q) {
                    $q->where('status_unit', 'Disewa')->orWhere('stok_disewa', '>', 0);
                });
            } elseif ($request->status_unit === 'Tersedia') {
                $query->where(function ($q) {
                    $q->where('status_unit', 'Tersedia')->orWhere('stok', '>', 0);
                });
            } else {
                $query->where('status_unit', $request->status_unit);
            }
        }

        // 4. Filter Tipe Unit (Sewa, Jual Lepas, Jual Kredit)
        if ($request->filled('tipe_unit')) {
            $query->where('tipe_unit', $request->tipe_unit);
        }

        // 5. Filter Visibilitas (Publik / Khusus Admin)
        if ($request->filled('visibilitas')) {
            if ($request->visibilitas === 'publik') {
                $query->where('is_internal', false);
            } elseif ($request->visibilitas === 'internal') {
                $query->where('is_internal', true);
            }
        }

        // Summary Metric Cards (Berdasarkan Kuantitas Stok Riil & Model Perangkat)
        $totalStok        = Unit::sum('stok_total');
        $stokTersedia     = Unit::sum('stok');
        $stokDisewa       = Unit::sum('stok_disewa');
        $stokTerjual      = Unit::sum('stok_terjual');

        $totalUnit        = Unit::count();
        $unitTersedia     = Unit::where('status_unit', 'Tersedia')->count();
        $unitDisewa       = Unit::where('status_unit', 'Disewa')->count();
        $unitTerjual      = Unit::whereIn('status_unit', ['Terjual', 'Terjual Kredit', 'Lunas Kredit'])->count();

        $persenTersedia = $totalStok > 0 ? round(($stokTersedia / $totalStok) * 100) : 0;
        $persenDisewa   = $totalStok > 0 ? round(($stokDisewa / $totalStok) * 100) : 0;

        // 5. Pagination & Sorting
        $units = $query->orderBy('id_unit', 'desc')->paginate(10)->withQueryString();

        // Kategori terdaftar secara dinamis (gabungan kategori bawaan + kategori baru yang ditambahkan admin di DB)
        $defaultKategori = ['Repeater', 'Radio Base', 'Radio HT', 'Radio HF SSB', 'Adendum'];
        $dbKategori = Unit::query()
            ->whereNotNull('kategori')
            ->where('kategori', '!=', '')
            ->distinct()
            ->pluck('kategori')
            ->map(fn($k) => trim((string) $k))
            ->filter()
            ->values()
            ->all();

        $kategoriOptions = array_values(array_unique(array_merge($defaultKategori, $dbKategori)));
        $kategoriList    = array_merge(['Semua'], $kategoriOptions);

        return view('admin.units.index', compact(
            'units',
            'totalStok',
            'stokTersedia',
            'stokDisewa',
            'stokTerjual',
            'totalUnit',
            'unitTersedia',
            'unitDisewa',
            'unitTerjual',
            'persenTersedia',
            'persenDisewa',
            'kategoriList',
            'kategoriOptions'
        ));
    }

    /**
     * Menyimpan data unit baru ke database dengan transaksi penuh & error handling.
     */
    public function store(StoreUnitRequest $request)
    {
        $validated     = $request->validated();
        $cleanKode     = $validated['kode_unit'];
        $cleanNama     = $validated['nama_unit'];
        $cleanMerk     = $validated['merk'];
        $cleanKategori = $validated['kategori'];

        // Anti-redundansi: cegah kode unit atau kombinasi nama + merk + kategori yang persis sama
        $dupKode = Unit::whereRaw('LOWER(TRIM(kode_unit)) = ?', [strtolower($cleanKode)])->first();
        if ($dupKode) {
            return redirect()->back()->withInput()
                ->with('error', "Data duplikat terdeteksi! Kode unit \"{$cleanKode}\" sudah terdaftar pada perangkat \"{$dupKode->nama_unit}\".");
        }

        $dupUnit = Unit::whereRaw('LOWER(TRIM(nama_unit)) = ?', [strtolower($cleanNama)])
            ->whereRaw('LOWER(TRIM(merk)) = ?', [strtolower($cleanMerk)])
            ->whereRaw('LOWER(TRIM(kategori)) = ?', [strtolower($cleanKategori)])
            ->first();
        if ($dupUnit) {
            return redirect()->back()->withInput()
                ->with('error', "Data duplikat terdeteksi! Unit \"{$cleanNama}\" ({$cleanMerk} - {$cleanKategori}) sudah terdaftar dengan kode {$dupUnit->kode_unit}. Silakan tambah stok pada unit yang sudah ada.");
        }

        DB::beginTransaction();
        try {
            $stokInput = intval($validated['stok'] ?? 1);
            $data = $validated;
            $data['kode_unit']    = $cleanKode;
            $data['nama_unit']    = $cleanNama;
            $data['merk']         = $cleanMerk;
            $data['kategori']     = $cleanKategori;
            $data['harga_sewa']   = ($data['tipe_unit'] === 'Jual Lepas') ? 0 : ($data['harga_sewa'] ?? 0);
            $data['harga_jual']   = ($data['tipe_unit'] === 'Sewa') ? 0 : ($data['harga_jual'] ?? 0);
            $data['stok_total']   = $stokInput;
            $data['stok_disewa']  = ($data['status_unit'] === 'Disewa') ? $stokInput : 0;
            $data['stok_terjual'] = in_array($data['status_unit'], ['Terjual', 'Terjual Kredit', 'Lunas Kredit']) ? $stokInput : 0;
            $data['stok']         = ($data['status_unit'] === 'Tersedia') ? $stokInput : max(0, $stokInput - $data['stok_disewa'] - $data['stok_terjual']);
            $data['is_internal']  = ($request->input('is_internal') == '1' || $request->boolean('is_internal') || stripos($data['kategori'], 'adendum') !== false) ? 1 : 0;

            if ($request->hasFile('gambar')) {
                $path = $request->file('gambar')->store('units', 'public');
                $data['gambar'] = $path;
            }

            $unit = Unit::create($data);

            DB::commit();

            return redirect()->route('admin.units.index')
                ->with('success', "Unit \"{$unit->nama_unit}\" ({$unit->kode_unit}) dengan stok {$unit->stok_total} unit berhasil disimpan ke database!");
        } catch (\Illuminate\Database\QueryException $e) {
            DB::rollBack();
            $msg = ((string) $e->getCode() === '23000')
                ? 'Data duplikat terdeteksi di database! Kode atau data unit yang sama sudah terdaftar.'
                : 'Terjadi kesalahan database saat menyimpan unit baru.';
            return redirect()->back()->withInput()->with('error', $msg);
        } catch (\Throwable $e) {
            DB::rollBack();
            return redirect()->back()->withInput()->with('error', 'Gagal menyimpan unit baru: ' . $e->getMessage());
        }
    }

    /**
     * Memperbarui informasi data unit dan foto (Use Case 6) dengan transaksi penuh & sinkronisasi stok.
     */
    public function update(UpdateUnitRequest $request, $id)
    {
        $unit          = Unit::findOrFail($id);
        $validated     = $request->validated();
        $cleanKode     = $validated['kode_unit'];
        $cleanNama     = $validated['nama_unit'];
        $cleanMerk     = $validated['merk'];
        $cleanKategori = $validated['kategori'];

        // Anti-redundansi case-insensitive pada kode unit & nama+merk+kategori
        $dupKode = Unit::where('id_unit', '!=', $unit->id_unit)
            ->whereRaw('LOWER(TRIM(kode_unit)) = ?', [strtolower($cleanKode)])
            ->first();
        if ($dupKode) {
            return redirect()->back()->withInput()
                ->with('error', "Data duplikat terdeteksi! Kode unit \"{$cleanKode}\" sudah digunakan oleh perangkat \"{$dupKode->nama_unit}\".");
        }

        $dupUnit = Unit::where('id_unit', '!=', $unit->id_unit)
            ->whereRaw('LOWER(TRIM(nama_unit)) = ?', [strtolower($cleanNama)])
            ->whereRaw('LOWER(TRIM(merk)) = ?', [strtolower($cleanMerk)])
            ->whereRaw('LOWER(TRIM(kategori)) = ?', [strtolower($cleanKategori)])
            ->first();
        if ($dupUnit) {
            return redirect()->back()->withInput()
                ->with('error', "Data duplikat terdeteksi! Unit \"{$cleanNama}\" ({$cleanMerk} - {$cleanKategori}) sudah terdaftar dengan kode {$dupUnit->kode_unit}.");
        }

        DB::beginTransaction();
        try {
            $data = $validated;
            unset($data['keterangan_status']);
            $data['kategori']    = trim((string) $data['kategori']);
            $data['harga_sewa']  = ($data['tipe_unit'] === 'Jual Lepas') ? 0 : ($data['harga_sewa'] ?? 0);
            $data['harga_jual']  = ($data['tipe_unit'] === 'Sewa') ? 0 : ($data['harga_jual'] ?? 0);
            $data['is_internal'] = ($request->input('is_internal') == '1' || $request->boolean('is_internal') || stripos($data['kategori'], 'adendum') !== false) ? 1 : 0;

            if ($request->filled('stok')) {
                $stokInput = max(0, intval($request->stok));
                $data['stok'] = $stokInput;
                $data['stok_total'] = $stokInput + (int) ($unit->stok_disewa ?? 0) + (int) ($unit->stok_terjual ?? 0);
            }

            if ($data['status_unit'] === 'Tersedia' && (int) ($unit->stok_disewa ?? 0) === 0) {
                $data['klien_aktif'] = null;
            }
            // Pastikan nama_unit selalu bersih tanpa embel-embel nama perusahaan penyewa
            if (!empty($unit->klien_aktif)) {
                foreach (explode(',', (string) $unit->klien_aktif) as $partKlien) {
                    $pk = trim($partKlien);
                    if ($pk !== '' && str_ends_with(strtolower($data['nama_unit']), strtolower(' - ' . $pk))) {
                        $data['nama_unit'] = trim(substr($data['nama_unit'], 0, -strlen(' - ' . $pk)));
                    }
                }
            }

            if ($request->hasFile('gambar')) {
                if ($unit->gambar && Storage::disk('public')->exists($unit->gambar)) {
                    Storage::disk('public')->delete($unit->gambar);
                }
                $path = $request->file('gambar')->store('units', 'public');
                $data['gambar'] = $path;
            }

            $unit->update($data);

            // Sinkronkan snapshot nama/kode unit pada permohonan yang masih berstatus Baru/Ditinjau
            RentalRequestItem::where('id_unit', $unit->id_unit)
                ->whereHas('rentalRequest', fn($q) => $q->whereIn('status', ['Baru', 'Ditinjau']))
                ->update([
                    'nama_unit_snapshot' => $unit->nama_unit,
                    'kode_unit_snapshot' => $unit->kode_unit,
                ]);

            DB::commit();

            return redirect()->route('admin.units.index')
                ->with('success', "Data unit \"{$unit->nama_unit}\" (Stok Tersedia: {$unit->stok}) berhasil diperbarui di database!");
        } catch (\Throwable $e) {
            DB::rollBack();
            return redirect()->back()->withInput()->with('error', 'Gagal memperbarui data unit: ' . $e->getMessage());
        }
    }

    /**
     * Menghapus data unit dan riwayat status terkait (Use Case 6).
     */
    public function destroy($id)
    {
        $unit = Unit::findOrFail($id);
        $nama = $unit->nama_unit;
        $kode = $unit->kode_unit;

        DB::beginTransaction();
        try {
            // Hapus file gambar dari disk
            if ($unit->gambar && Storage::disk('public')->exists($unit->gambar)) {
                Storage::disk('public')->delete($unit->gambar);
            }

            // Hapus semua riwayat status unit
            RiwayatStatusUnit::where('id_unit', $unit->id_unit)->delete();

            // Hapus relasi item permohonan yang merujuk ke unit ini
            RentalRequestItem::where('id_unit', $unit->id_unit)->delete();

            // Hapus record unit
            $unit->delete();

            DB::commit();
            return redirect()->route('admin.units.index')
                ->with('success', "Unit \"{$nama}\" ({$kode}) beserta riwayat status berhasil dihapus bersih dari database.");
        } catch (\Throwable $e) {
            DB::rollBack();
            return redirect()->route('admin.units.index')
                ->with('error', "Gagal menghapus unit: " . $e->getMessage());
        }
    }

    /**
     * Memperbarui status unit secara cepat (FR-015 & Use Case 10 Kelola Status Unit).
     */
    public function updateStatus(UpdateUnitStatusRequest $request, $id)
    {
        $unit = Unit::findOrFail($id);
        $validated = $request->validated();

        DB::beginTransaction();
        try {
            $statusBaru = $validated['status_unit'];
            $unit->status_unit = $statusBaru;

            if ($statusBaru === 'Tersedia') {
                if ($unit->stok_disewa > 0) {
                    $unit->stok += $unit->stok_disewa;
                    $unit->stok_disewa = 0;
                }
                $unit->lepaskanDariMitra();
            } else {
                $unit->save();
            }

            DB::commit();

            return redirect()->route('admin.units.index')
                ->with('success', "Status unit {$unit->kode_unit} berhasil diubah menjadi {$statusBaru} dan disimpan di database.");
        } catch (\Throwable $e) {
            DB::rollBack();
            return redirect()->route('admin.units.index')
                ->with('error', "Gagal mengubah status unit: " . $e->getMessage());
        }
    }

    /**
     * Mengambil data unit dan riwayat status dalam format JSON melalui UnitDetailResource.
     */
    public function show($id)
    {
        $unit = Unit::with(['riwayatStatus.admin'])->findOrFail($id);

        return response()->json((new UnitDetailResource($unit))->resolve());
    }
}
