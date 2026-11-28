<?php

namespace App\Models;

use App\Services\ClientPortalService;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Facades\Auth;

class Unit extends Model
{
    use HasFactory;

    protected $table = 'unit';

    /**
     * Primary key tabel unit.
     */
    protected $primaryKey = 'id_unit';

    /**
     * Kolom yang dapat diisi secara mass-assignment.
     */
    protected $fillable = [
        'kode_unit',
        'nama_unit',
        'merk',
        'kategori',
        'tipe_unit',
        'harga_sewa',
        'harga_jual',
        'stok',
        'stok_total',
        'stok_disewa',
        'stok_terjual',
        'status_unit',
        'is_internal',
        'lokasi',
        'klien_aktif',
        'info_tambahan',
        'tgl_kembali',
        'deskripsi',
        'gambar',
    ];

    /**
     * Casting tipe data kolom.
     */
    protected $casts = [
        'harga_sewa'   => 'float',
        'harga_jual'   => 'float',
        'stok'         => 'integer',
        'stok_total'   => 'integer',
        'stok_disewa'  => 'integer',
        'stok_terjual' => 'integer',
        'is_internal'  => 'boolean',
        'tgl_kembali'  => 'date',
    ];

    /**
     * Boot model untuk mencatat otomatis riwayat status (Implementasi Trg_log_status_unit).
     */
    protected static function booted()
    {
        static::created(function ($unit) {
            RiwayatStatusUnit::create([
                'id_unit'           => $unit->id_unit,
                'status_lama'       => null,
                'status_baru'       => $unit->status_unit,
                'tanggal_perubahan' => now(),
                'id_admin'          => Auth::id(),
                'keterangan'        => 'Unit baru ditambahkan ke sistem inventaris',
            ]);
        });

        static::updating(function ($unit) {
            if ($unit->isDirty('status_unit')) {
                $statusLama = $unit->getOriginal('status_unit');
                $statusBaru = $unit->status_unit;

                RiwayatStatusUnit::create([
                    'id_unit'           => $unit->id_unit,
                    'status_lama'       => $statusLama,
                    'status_baru'       => $statusBaru,
                    'tanggal_perubahan' => now(),
                    'id_admin'          => Auth::id(),
                    'keterangan'        => request()->input('keterangan_status') ?? "Status unit diubah dari {$statusLama} ke {$statusBaru}",
                ]);
            }
        });
    }

    /**
     * Relasi ke riwayat status unit (Tabel 8 SDD).
     */
    public function riwayatStatus()
    {
        return $this->hasMany(RiwayatStatusUnit::class, 'id_unit', 'id_unit')
            ->orderBy('tanggal_perubahan', 'desc');
    }

    /**
     * Ambil nama dasar unit tanpa embel-embel suffix " - Nama Mitra" (pembersihan data lama).
     */
    public function getBaseNamaUnit(?string $extraMitraToStrip = null): string
    {
        $nama = trim($this->nama_unit ?? '');
        $candidates = array_filter([
            $extraMitraToStrip,
            $this->klien_aktif,
            $this->getOriginal('klien_aktif'),
        ]);

        try {
            $allPt = Pelanggan::pluck('nama_perusahaan')->toArray();
            $candidates = array_unique(array_merge($candidates, $allPt));
        } catch (\Throwable $e) {
        }

        // Juga pecah jika klien_aktif berisi beberapa nama PT dipisah koma
        $expanded = [];
        foreach ($candidates as $c) {
            foreach (explode(',', (string) $c) as $part) {
                $p = trim($part);
                if ($p !== '') {
                    $expanded[] = $p;
                }
            }
        }
        $expanded = array_unique($expanded);

        foreach ($expanded as $pt) {
            $suffix = ' - ' . $pt;
            if (str_ends_with(strtolower($nama), strtolower($suffix))) {
                $nama = trim(substr($nama, 0, -strlen($suffix)));
            }
        }

        return $nama;
    }

    /**
     * Ambil daftar ringkas nama mitra yang sedang aktif menyewa unit ini dari tabel transaksi.
     */
    public function getActiveRenterNames(?string $excludeMitra = null): array
    {
        try {
            $names = RentalRequestItem::query()
                ->where('rental_request_items.id_unit', $this->id_unit)
                ->join('rental_requests', 'rental_requests.id_request', '=', 'rental_request_items.id_request')
                ->join('pelanggan', 'pelanggan.id_pelanggan', '=', 'rental_requests.id_pelanggan')
                ->leftJoin('kontrak_addendum', 'kontrak_addendum.id_addendum', '=', 'rental_request_items.id_addendum')
                ->whereIn('rental_requests.status', ['Menang', 'Instalasi', 'Aktif'])
                ->where(function ($q) {
                    $q->whereNull('rental_request_items.id_addendum')
                      ->orWhereIn('kontrak_addendum.status_addendum', ['Aktif', 'Disetujui']);
                })
                ->distinct()
                ->pluck('pelanggan.nama_perusahaan')
                ->map(fn ($n) => trim((string) $n))
                ->filter()
                ->values()
                ->all();

            if ($excludeMitra !== null && trim($excludeMitra) !== '') {
                $ex = strtolower(trim($excludeMitra));
                $names = array_values(array_filter($names, fn ($n) => strtolower($n) !== $ex));
            }

            return $names;
        } catch (\Throwable $e) {
            return [];
        }
    }

    /**
     * Format daftar penyewa aktif ke string kolom klien_aktif (maks 150 karakter).
     */
    protected static function formatKlienAktif(array $names): ?string
    {
        $unique = array_values(array_unique(array_filter(array_map(fn ($n) => trim((string) $n), $names))));
        if (empty($unique)) {
            return null;
        }
        return mb_strimwidth(implode(', ', $unique), 0, 150, '...');
    }

    /**
     * Hitung ulang status_unit berdasarkan sisa stok riil (stok > 0 tetap 'Tersedia').
     */
    public function resolveStatusFromStock(string $tipeTransaksi = 'Sewa'): string
    {
        if ((int) $this->stok > 0) {
            return 'Tersedia';
        }
        if ($tipeTransaksi === 'Jual Lepas' && (int) ($this->stok_disewa ?? 0) <= 0) {
            return 'Terjual';
        }
        if ((int) ($this->stok_disewa ?? 0) > 0) {
            return 'Disewa';
        }
        if ((int) ($this->stok_terjual ?? 0) > 0) {
            return 'Terjual';
        }
        return 'Tersedia';
    }

    /**
     * Mencatat mitra penyewa aktif pada metadata unit TANPA mengubah/menambahkan nama PT ke nama_unit.
     * Unit dengan sisa stok > 0 tetap berstatus 'Tersedia' dan tetap terlihat oleh pelanggan lain.
     */
    public function tandaiDipinjamMitra(string $namaMitra, ?string $lokasi = null, $tglKembali = null, ?string $oldMitra = null): bool
    {
        $namaMitra = trim($namaMitra);
        // Pastikan nama_unit selalu bersih tanpa embel-embel nama PT/mitra
        $this->nama_unit = $this->getBaseNamaUnit($oldMitra);

        $activeRenters = $this->getActiveRenterNames($oldMitra);
        if ($namaMitra !== '' && !in_array($namaMitra, $activeRenters, true)) {
            $activeRenters[] = $namaMitra;
        }
        $this->klien_aktif = self::formatKlienAktif($activeRenters);

        if ($lokasi !== null) {
            $this->lokasi = $lokasi;
        }
        if ($tglKembali !== null) {
            $this->tgl_kembali = $tglKembali;
        }

        $this->status_unit = $this->resolveStatusFromStock('Sewa');

        return $this->save();
    }

    /**
     * Memperbarui metadata mitra ketika sebagian/seluruh masa pinjam selesai atau dibatalkan.
     * Tetap menjaga nama_unit bersih dan mempertahankan penyewa aktif lain jika masih ada.
     */
    public function lepaskanDariMitra(?string $oldMitra = null): bool
    {
        $this->nama_unit = $this->getBaseNamaUnit($oldMitra);

        $remainingRenters = ((int) ($this->stok_disewa ?? 0) > 0)
            ? $this->getActiveRenterNames($oldMitra)
            : [];

        if (!empty($remainingRenters)) {
            $this->klien_aktif = self::formatKlienAktif($remainingRenters);
        } else {
            $this->klien_aktif = null;
            $this->lokasi = 'Gudang Pusat PT Utama Telekomindo';
            $this->tgl_kembali = null;
        }

        $this->status_unit = $this->resolveStatusFromStock('Sewa');

        return $this->save();
    }

    /**
     * Accessor untuk URL Gambar Unit.
     */
    public function getGambarUrlAttribute(): string
    {
        if ($this->gambar) {
            if (str_starts_with($this->gambar, 'http://') || str_starts_with($this->gambar, 'https://')) {
                return $this->gambar;
            }
            if (Storage::disk('public')->exists($this->gambar)) {
                return asset('storage/' . $this->gambar);
            }
            if (file_exists(public_path($this->gambar))) {
                return asset($this->gambar);
            }
        }

        // SVG fallback placeholder jika unit belum memiliki gambar
        $inisial = urlencode(strtoupper(substr($this->nama_unit ?? 'U', 0, 2)));
        return "https://ui-avatars.com/api/?name={$inisial}&background=e2e8f0&color=475569&size=200&bold=true&format=svg";
    }

    /**
     * Format harga sewa rupiah.
     */
    public function getFormattedHargaSewaAttribute(): string
    {
        return 'Rp ' . number_format($this->harga_sewa, 0, ',', '.');
    }

    /**
     * Format harga jual rupiah.
     */
    public function getFormattedHargaJualAttribute(): string
    {
        return 'Rp ' . number_format($this->harga_jual, 0, ',', '.');
    }

    /**
     * Kurangi stok saat terjadi transaksi sewa atau jual lepas.
     * Jika masih ada sisa stok (stok > 0), status tetap 'Tersedia' agar dapat disewa pelanggan lain.
     */
    public function kurangiStok(int $qty, string $tipeTransaksi = 'Sewa'): bool
    {
        $qty = max(1, $qty);
        $this->stok_total = max((int) ($this->stok_total ?? 0), (int) ($this->stok ?? 0) + (int) ($this->stok_disewa ?? 0) + (int) ($this->stok_terjual ?? 0));
        $actualDeduct = min((int) ($this->stok ?? 0), $qty);
        $this->stok = max(0, (int) ($this->stok ?? 0) - $qty);

        if ($tipeTransaksi === 'Jual Lepas') {
            $this->stok_terjual = (int) ($this->stok_terjual ?? 0) + ($actualDeduct > 0 ? $actualDeduct : $qty);
        } else {
            $this->stok_disewa = (int) ($this->stok_disewa ?? 0) + ($actualDeduct > 0 ? $actualDeduct : $qty);
        }

        $this->status_unit = $this->resolveStatusFromStock($tipeTransaksi);

        return $this->save();
    }

    /**
     * Kembalikan stok saat kontrak sewa berakhir atau transaksi dibatalkan.
     */
    public function kembalikanStok(int $qty, string $tipeTransaksi = 'Sewa'): bool
    {
        $qty = max(1, $qty);

        if ($tipeTransaksi === 'Jual Lepas') {
            $this->stok_terjual = max(0, (int) ($this->stok_terjual ?? 0) - $qty);
        } else {
            $this->stok_disewa = max(0, (int) ($this->stok_disewa ?? 0) - $qty);
        }

        $restored = (int) ($this->stok ?? 0) + $qty;
        $this->stok = ((int) ($this->stok_total ?? 0) > 0) ? min((int) $this->stok_total, $restored) : $restored;
        $this->status_unit = $this->resolveStatusFromStock($tipeTransaksi);

        return $this->save();
    }

    /**
     * Scope untuk unit yang tampil di katalog Portal Pelanggan.
     * Seluruh unit publik (is_internal = 0 dan bukan template adendum internal) selalu dapat dilihat
     * oleh semua pelanggan beserta sisa stok aktualnya (shared-stock catalog), walaupun sebagian sedang disewa mitra lain.
     */
    public function scopePublik($query, ?Pelanggan $activePelanggan = null)
    {
        return $query->where(function ($q) {
            $q->where('is_internal', false)->orWhereNull('is_internal');
        })->where(function ($q) {
            $q->whereNull('kategori')
              ->orWhere(function ($sub) {
                  $sub->where('kategori', '!=', 'Adendum')
                      ->where('kategori', '!=', 'Addendum')
                      ->where('kategori', 'not like', '%adendum%')
                      ->where('kategori', 'not like', '%addendum%');
              });
        })->where(function ($q) {
            $q->where('nama_unit', 'not like', '%addendum%')
              ->where('nama_unit', 'not like', '%adendum%');
        });
    }

    /**
     * Scope untuk unit khusus internal Admin (adendum, aset kontrak khusus).
     */
    public function scopeKhususAdmin($query)
    {
        return $query->where(function ($q) {
            $q->where('is_internal', true)
              ->orWhere('kategori', 'like', '%adendum%')
              ->orWhere('kategori', 'like', '%addendum%')
              ->orWhere('nama_unit', 'like', '%[SE %')
              ->orWhere('nama_unit', 'like', '%[TRGP %')
              ->orWhere('nama_unit', 'like', '%mengoepeh%')
              ->orWhere('nama_unit', 'like', '%addendum%')
              ->orWhere('nama_unit', 'like', '%adendum%');
        });
    }
}
