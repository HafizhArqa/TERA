@extends('layouts.pelanggan')

@section('title', 'Daftar Unit - TERA Client Portal')

@section('content')
    @php
        $catalogMissingProfile = \App\Services\ClientPortalService::getIncompleteProfileFields();
        $hasActiveFilter = !empty($search) || !empty($kategori) || $status !== 'Semua' || $sort !== 'default';
    @endphp

    <!-- Clean Page Header -->
    <div class="cp-page-header">
        <div>
            <h1 class="cp-page-title">Daftar Unit</h1>
            <p class="cp-page-subtitle">Pilih perangkat telekomunikasi radio dengan ketersediaan stok gudang real-time.</p>
        </div>
        <a href="{{ route('pelanggan.keranjang') }}" class="btn btn-primary rounded-pill px-3.5 py-2 fw-semibold shadow-sm d-inline-flex align-items-center gap-2">
            <i class="bi bi-cart3"></i>
            <span>Keranjang</span>
            <span class="badge bg-white text-primary rounded-pill">{{ $totalCartItems }}</span>
        </a>
    </div>

    <!-- Profile & NPWP Requirement Notice -->
    @if(!empty($catalogMissingProfile))
        <div class="cp-notice-strip warn">
            <div class="d-flex align-items-center gap-3">
                <span class="cp-kpi-icon amber"><i class="bi bi-person-vcard"></i></span>
                <div>
                    <div class="fw-bold text-dark small">Profil Perusahaan &amp; NPWP Belum Lengkap</div>
                    <div class="text-secondary" style="font-size: 0.8rem;">
                        Wajib dilengkapi sebelum mengajukan sewa: <strong class="text-dark">{{ implode(', ', $catalogMissingProfile) }}</strong>.
                    </div>
                </div>
            </div>
            <a href="{{ route('profile.edit', ['from' => 'keranjang']) }}" class="btn btn-warning btn-sm text-dark fw-semibold rounded-pill px-3 py-1.5 text-nowrap">
                Lengkapi Profil &amp; NPWP <i class="bi bi-arrow-right ms-1"></i>
            </a>
        </div>
    @endif

    <!-- Active Cart Strip -->
    @if($totalCartItems > 0)
        @php
            $sumUnitsInCart = collect($cart)->sum('jumlah');
            $sumMonthlyInCart = collect($cart)->sum(fn($c) => $c['harga_sewa'] * $c['jumlah']);
        @endphp
        <div class="cp-notice-strip info">
            <div class="d-flex align-items-center gap-3">
                <span class="cp-kpi-icon blue"><i class="bi bi-cart-check-fill"></i></span>
                <div>
                    <div class="fw-bold text-dark small">
                        {{ $totalCartItems }} model ({{ $sumUnitsInCart }} unit) di keranjang
                    </div>
                    <div class="text-secondary" style="font-size: 0.8rem;">
                        Estimasi biaya sewa: <strong class="text-secondary fw-semibold">Rp {{ number_format($sumMonthlyInCart, 0, ',', '.') }} / bulan</strong>
                    </div>
                </div>
            </div>
            <a href="{{ route('pelanggan.keranjang') }}" class="btn btn-primary btn-sm rounded-pill px-3.5 py-1.5 fw-semibold text-nowrap">
                Lanjut ke Keranjang <i class="bi bi-arrow-right ms-1"></i>
            </a>
        </div>
    @endif

    <!-- Single Unified Search & Filter Toolbar -->
    <form action="{{ route('pelanggan.unit.index') }}" method="GET" class="cp-toolbar">
        <div class="cp-search-box">
            <i class="bi bi-search"></i>
            <input type="text" name="search" value="{{ $search }}" placeholder="Cari nama perangkat, kode, merk, atau frekuensi...">
        </div>

        <div class="d-flex flex-wrap align-items-center gap-2">
            <select name="kategori" class="form-select cp-filter-select" style="width: auto; min-width: 160px;" onchange="this.form.submit()">
                <option value="">Semua Kategori</option>
                @foreach($daftarKategori as $kat)
                    <option value="{{ $kat }}" {{ $kategori === $kat ? 'selected' : '' }}>{{ $kat }}</option>
                @endforeach
            </select>

            <select name="status" class="form-select cp-filter-select" style="width: auto; min-width: 140px;" onchange="this.form.submit()">
                <option value="Semua" {{ $status === 'Semua' ? 'selected' : '' }}>Semua Stok</option>
                <option value="Tersedia" {{ $status === 'Tersedia' ? 'selected' : '' }}>Siap Sewa</option>
            </select>

            <select name="sort" class="form-select cp-filter-select" style="width: auto; min-width: 150px;" onchange="this.form.submit()">
                <option value="default" {{ $sort === 'default' ? 'selected' : '' }}>Urutan Default</option>
                <option value="price-asc" {{ $sort === 'price-asc' ? 'selected' : '' }}>Harga Terendah</option>
                <option value="price-desc" {{ $sort === 'price-desc' ? 'selected' : '' }}>Harga Tertinggi</option>
                <option value="stock-desc" {{ $sort === 'stock-desc' ? 'selected' : '' }}>Stok Terbanyak</option>
                <option value="name-asc" {{ $sort === 'name-asc' ? 'selected' : '' }}>Nama (A–Z)</option>
            </select>

            <button type="submit" class="btn btn-primary btn-sm rounded-3 px-3 fw-semibold" style="height: 38px;">
                Cari
            </button>

            @if($hasActiveFilter)
                <a href="{{ route('pelanggan.unit.index') }}" class="cp-action-icon" style="height: 38px; width: 38px;" title="Reset Filter">
                    <i class="bi bi-arrow-counterclockwise"></i>
                </a>
            @endif
        </div>
    </form>

    <!-- Compact Inventory Counter -->
    <div class="d-flex flex-wrap justify-content-between align-items-center gap-2 mb-3 px-1 text-muted" style="font-size: 0.8rem;">
        <span>
            Menampilkan <strong class="text-dark">{{ $units->firstItem() ?? 0 }}–{{ $units->lastItem() ?? 0 }}</strong> dari <strong class="text-dark">{{ number_format($units->total()) }}</strong> model
        </span>
        <span>
            <span class="d-inline-block rounded-circle bg-success me-1" style="width: 7px; height: 7px;"></span>
            <strong class="text-dark">{{ number_format($totalUnitTersedia) }} unit</strong> siap sewa ({{ number_format($totalJenisTersedia) }} model)
        </span>
    </div>

    <!-- Compact Eye-Catching 4-Column Unit Grid -->
    <div class="row g-3">
        @forelse($units as $unit)
            @php
                $stokReady = max(0, (int) $unit->stok);
                $stokTotal = max($stokReady, (int) ($unit->stok_total ?: $unit->stok));
                $isAvailable = ($stokReady > 0);
                $inCartQty = isset($cart[$unit->id_unit]) ? (int) $cart[$unit->id_unit]['jumlah'] : 0;
                $hasRealImage = $unit->gambar && !str_contains($unit->gambar_url ?? '', 'ui-avatars.com');
            @endphp

            <div class="col-12 col-sm-6 col-lg-4 col-xl-3">
                <div class="cp-unit-card">
                    <div class="cp-unit-stage">
                        @if($hasRealImage)
                            <img src="{{ $unit->gambar_url }}" alt="{{ $unit->nama_unit }}">
                        @else
                            <div class="text-center text-primary opacity-25">
                                <i class="bi bi-broadcast fs-1 d-block"></i>
                            </div>
                        @endif

                        <span class="cp-stock-chip {{ !$isAvailable ? 'empty' : '' }}">
                            <span class="cp-stock-dot"></span>
                            {{ $isAvailable ? "Stok {$stokReady}/{$stokTotal}" : 'Habis' }}
                        </span>

                        @if($inCartQty > 0)
                            <span class="cp-cart-chip">
                                <i class="bi bi-cart-check"></i> {{ $inCartQty }}
                            </span>
                        @endif
                    </div>

                    <div class="cp-unit-body">
                        <div class="cp-unit-meta">
                            <span class="cp-unit-cat">{{ $unit->kategori ?: 'Radio' }}</span>
                            <span class="cp-unit-code" title="{{ $unit->kode_unit }}">{{ $unit->kode_unit }}</span>
                        </div>

                        <div class="cp-unit-name" title="{{ $unit->nama_unit }}">{{ $unit->nama_unit }}</div>

                        <div class="cp-unit-desc">
                            {{ $unit->deskripsi ?: ($unit->info_tambahan ?: 'Perangkat telekomunikasi radio standar industri siap operasional.') }}
                        </div>

                        <div class="cp-unit-price-box">
                            <div class="cp-unit-price">
                                Rp {{ number_format($unit->harga_sewa, 0, ',', '.') }} <small>/bln</small>
                            </div>
                            <span class="cp-unit-merk-pill">{{ $unit->merk ?: 'OEM' }}</span>
                        </div>

                        <form action="{{ route('pelanggan.keranjang.tambah', $unit->id_unit) }}" method="POST" class="mt-auto cp-unit-controls">
                            @csrf
                            <input type="hidden" name="durasi_bulan" value="12">
                            <input type="hidden" name="jumlah" value="1">

                            @if($isAvailable)
                                <div class="d-grid gap-1.5" style="grid-template-columns: 1fr 1fr;">
                                    <button type="submit" name="redirect_checkout" value="0" class="cp-unit-btn cp-unit-btn-outline">
                                        <i class="bi bi-cart-plus"></i><span>Keranjang</span>
                                    </button>
                                    <button type="submit" name="redirect_checkout" value="1" class="cp-unit-btn cp-unit-btn-primary">
                                        <span>Ajukan Sewa</span>
                                    </button>
                                </div>
                            @else
                                <button type="button" class="cp-unit-btn cp-unit-btn-disabled w-100" disabled>
                                    <i class="bi bi-lock"></i><span>Stok Habis</span>
                                </button>
                            @endif
                        </form>
                    </div>
                </div>
            </div>
        @empty
            <div class="col-12">
                <div class="cp-card cp-empty-state">
                    <div class="cp-empty-icon"><i class="bi bi-search"></i></div>
                    <div class="fw-bold text-dark mb-1">Perangkat tidak ditemukan</div>
                    <div class="small mb-3">Coba ubah kata kunci atau reset filter kategori di atas.</div>
                    <a href="{{ route('pelanggan.unit.index') }}" class="btn btn-primary btn-sm rounded-pill px-4 fw-semibold">Reset Filter</a>
                </div>
            </div>
        @endforelse
    </div>

    <!-- Clean Pagination Bar -->
    @if($units->hasPages())
        <div class="cp-card cp-pagination-card mt-4 py-3 px-4">
            {{ $units->links('partials.admin-pagination', ['label' => 'perangkat']) }}
        </div>
    @endif
@endsection
