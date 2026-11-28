@extends('layouts.admin')

@push('styles')
<link rel="stylesheet" href="{{ asset('css/admin/units.css') }}?v={{ filemtime(public_path('css/admin/units.css')) }}">
<style>
    /* Clean Flat Page Hero Header */
    .units-page-header {
        background-color: #ffffff;
        border: 1px solid #e2e8f0;
        border-radius: 0.875rem;
        padding: 1.15rem 1.4rem;
        box-shadow: 0 1px 3px rgba(15, 23, 42, 0.04);
    }
    .units-header-icon {
        width: 46px;
        height: 46px;
        border-radius: 12px;
        background-color: #2563eb;
        color: #ffffff;
        display: inline-flex;
        align-items: center;
        justify-content: center;
        font-size: 1.3rem;
        box-shadow: 0 6px 14px -4px rgba(37, 99, 235, 0.35);
        flex-shrink: 0;
    }

    /* Spaced Floating Card Rows (Polished & Crisp) */
    .unit-table-container {
        background-color: #f8fafc;
        padding: 0.85rem 1.1rem 1.15rem 1.1rem;
        overflow-x: auto;
    }
    .unit-table {
        margin-bottom: 0;
        border-collapse: separate !important;
        border-spacing: 0 10px !important;
        width: 100%;
    }
    .unit-table thead th {
        font-size: 0.72rem;
        font-weight: 700;
        text-transform: uppercase;
        letter-spacing: 0.06em;
        color: #64748b;
        padding: 0.45rem 1rem !important;
        background: transparent !important;
        border: none !important;
        white-space: nowrap;
    }
    .unit-table tbody tr {
        background-color: #ffffff;
        box-shadow: 0 1px 3px rgba(15, 23, 42, 0.04), 0 1px 2px rgba(15, 23, 42, 0.02);
        border-radius: 12px;
        transition: transform 0.18s cubic-bezier(0.4, 0, 0.2, 1), box-shadow 0.18s cubic-bezier(0.4, 0, 0.2, 1);
    }
    .unit-table tbody tr:hover {
        transform: translateY(-2px);
        box-shadow: 0 10px 22px -6px rgba(37, 99, 235, 0.12), 0 3px 8px -2px rgba(15, 23, 42, 0.05);
    }
    .unit-table tbody td {
        padding: 1rem 1rem !important;
        vertical-align: middle;
        background-color: #ffffff;
        border-top: 1px solid #e2e8f0 !important;
        border-bottom: 1px solid #e2e8f0 !important;
        border-left: none !important;
        border-right: none !important;
        font-size: 0.86rem;
    }
    .unit-table tbody td:first-child {
        border-left: 1px solid #e2e8f0 !important;
        border-top-left-radius: 12px;
        border-bottom-left-radius: 12px;
    }
    .unit-table tbody tr:hover td:first-child {
        border-left-color: #bfdbfe !important;
    }
    .unit-table tbody td:last-child {
        border-right: 1px solid #e2e8f0 !important;
        border-top-right-radius: 12px;
        border-bottom-right-radius: 12px;
    }
    .unit-table tbody tr:hover td {
        border-top-color: #bfdbfe !important;
        border-bottom-color: #bfdbfe !important;
    }
    .unit-table tbody tr:hover td:last-child {
        border-right-color: #bfdbfe !important;
    }

    /* Crisp Badge & Category Pill Icon Alignment (No Double Spacing) */
    .unit-table .badge {
        display: inline-flex !important;
        align-items: center !important;
        gap: 0.38rem !important;
        padding: 0.35rem 0.68rem !important;
        font-weight: 600;
    }
    .unit-table .badge i {
        line-height: 1 !important;
        flex-shrink: 0 !important;
        margin-right: 0 !important;
    }
    .category-tab-btn {
        display: inline-flex !important;
        align-items: center !important;
        gap: 0.42rem !important;
    }
    .category-tab-btn i {
        line-height: 1 !important;
        flex-shrink: 0 !important;
        margin-right: 0 !important;
    }

    /* Clean Inventory Card Shell */
    .units-inventory-card {
        border: 1px solid #e2e8f0 !important;
        border-radius: 0.875rem !important;
        box-shadow: 0 2px 10px -4px rgba(15, 23, 42, 0.06) !important;
        overflow: hidden;
    }
    .units-filter-group .input-group-text {
        background: #f8fafc;
        border-color: #e2e8f0;
        color: #64748b;
    }
    .units-filter-group .form-control,
    .units-filter-group .form-select {
        border-color: #e2e8f0;
        background-color: #ffffff;
        font-size: 0.82rem;
    }
    .units-filter-group .form-control:focus,
    .units-filter-group .form-select:focus {
        border-color: #2563eb;
        box-shadow: 0 0 0 3px rgba(37, 99, 235, 0.12);
    }

    /* Action Buttons */
    .action-btn {
        width: 34px;
        height: 34px;
        border-radius: 9px;
        display: inline-flex;
        align-items: center;
        justify-content: center;
        background: #ffffff;
        border: 1px solid #e2e8f0;
        padding: 0;
        cursor: pointer;
        transition: all 0.18s cubic-bezier(0.4, 0, 0.2, 1);
        font-size: 0.88rem;
        box-shadow: 0 1px 2px rgba(15, 23, 42, 0.04);
        flex-shrink: 0;
    }
    .action-btn i {
        line-height: 1;
        display: inline-flex;
        align-items: center;
        justify-content: center;
    }
    .action-btn-detail { color: #2563eb; }
    .action-btn-detail:hover { background: #2563eb; color: #fff; border-color: #2563eb; box-shadow: 0 4px 10px rgba(37,99,235,0.28); transform: translateY(-1px); }
    .action-btn-edit { color: #d97706; }
    .action-btn-edit:hover { background: #f59e0b; color: #fff; border-color: #f59e0b; box-shadow: 0 4px 10px rgba(245,158,11,0.28); transform: translateY(-1px); }
    .action-btn-delete { color: #dc2626; }
    .action-btn-delete:hover { background: #dc2626; color: #fff; border-color: #dc2626; box-shadow: 0 4px 10px rgba(220,38,38,0.28); transform: translateY(-1px); }
</style>
@endpush

@section('title', 'Kelola Data Unit')

@section('content')
<div class="container-fluid px-0">
    <!-- Eye-Catching Page Header -->
    <header class="units-page-header d-flex flex-column flex-md-row justify-content-between align-items-md-center gap-3 mb-4">
        <div class="d-flex align-items-center gap-3">
            <span class="units-header-icon">
                <i class="bi bi-boxes"></i>
            </span>
            <div>
                <div class="d-flex align-items-center gap-2 flex-wrap">
                    <h1 class="h4 fw-bold text-dark mb-0" style="letter-spacing: -0.02em;">Kelola Data Unit</h1>
                    <span class="kpi-badge-blue-solid">
                        {{ number_format($totalUnit) }} Model Aktif
                    </span>
                </div>
                <p class="text-body-secondary small mb-0 mt-1">Manajemen inventaris peralatan telekomunikasi, visibilitas katalog, dan sinkronisasi stok real-time.</p>
            </div>
        </div>
        <div class="d-flex align-items-center gap-2">
            <button type="button" class="btn btn-primary fw-semibold px-3.5 py-2 rounded-3 shadow-sm d-inline-flex align-items-center gap-2"
                    style="font-size: 0.875rem;" data-bs-toggle="modal" data-bs-target="#tambahUnitModal">
                <i class="bi bi-plus-circle-fill"></i>
                <span>Tambah Unit</span>
            </button>
        </div>
    </header>

    <!-- 4 Metric Cards (Identik dengan Desain Dashboard TERA) -->
    <section aria-label="Ringkasan Stok Inventaris" class="row g-3 mb-4">
        <!-- 1. Total Stok Aset -->
        <div class="col-12 col-sm-6 col-xl-3">
            <a href="{{ route('admin.units.index') }}#sectionDaftarUnit" class="card h-100 kpi-card-blue-solid shadow-sm text-decoration-none">
                <div class="card-body p-4 d-flex flex-column justify-content-between">
                    <div class="d-flex justify-content-between align-items-start mb-3">
                        <span class="kpi-icon-blue-solid">
                            <i class="bi bi-boxes"></i>
                        </span>
                        <span class="kpi-badge-blue-solid">
                            {{ number_format($totalUnit) }} Model
                        </span>
                    </div>
                    <div>
                        <h2 class="small text-body-secondary fw-semibold mb-1">Total Stok Aset</h2>
                        <p class="h3 fw-bold text-dark mb-1">{{ number_format($totalStok) }}</p>
                        <small class="text-secondary fw-medium d-inline-flex align-items-center" style="font-size: 0.75rem;">
                            <i class="bi bi-layers me-1"></i>Inventaris perangkat terdata
                        </small>
                    </div>
                </div>
            </a>
        </div>

        <!-- 2. Stok Tersedia -->
        <div class="col-12 col-sm-6 col-xl-3">
            <a href="{{ route('admin.units.index', ['status_unit' => 'Tersedia']) }}#sectionDaftarUnit" class="card h-100 kpi-card-blue-solid shadow-sm text-decoration-none">
                <div class="card-body p-4 d-flex flex-column justify-content-between">
                    <div class="d-flex justify-content-between align-items-start mb-3">
                        <span class="kpi-icon-blue-solid">
                            <i class="bi bi-check-circle-fill"></i>
                        </span>
                        <span class="kpi-badge-blue-solid">
                            {{ $persenTersedia }}% Siap
                        </span>
                    </div>
                    <div>
                        <h2 class="small text-body-secondary fw-semibold mb-1">Stok Tersedia</h2>
                        <p class="h3 fw-bold text-dark mb-1">{{ number_format($stokTersedia) }}</p>
                        <small class="text-secondary fw-medium d-inline-flex align-items-center" style="font-size: 0.75rem;">
                            <i class="bi bi-shield-check me-1"></i>Siap disewakan di gudang
                        </small>
                    </div>
                </div>
            </a>
        </div>

        <!-- 3. Sedang Disewa -->
        <div class="col-12 col-sm-6 col-xl-3">
            <a href="{{ route('admin.units.index', ['status_unit' => 'Disewa']) }}#sectionDaftarUnit" class="card h-100 kpi-card-blue-solid shadow-sm text-decoration-none">
                <div class="card-body p-4 d-flex flex-column justify-content-between">
                    <div class="d-flex justify-content-between align-items-start mb-3">
                        <span class="kpi-icon-blue-solid">
                            <i class="bi bi-broadcast"></i>
                        </span>
                        <span class="kpi-badge-blue-solid">
                            {{ $persenDisewa }}% Aktif
                        </span>
                    </div>
                    <div>
                        <h2 class="small text-body-secondary fw-semibold mb-1">Sedang Disewa</h2>
                        <p class="h3 fw-bold text-dark mb-1">{{ number_format($stokDisewa) }}</p>
                        <small class="text-secondary fw-medium d-inline-flex align-items-center" style="font-size: 0.75rem;">
                            <i class="bi bi-geo-alt me-1"></i>Terpasang di lokasi klien
                        </small>
                    </div>
                </div>
            </a>
        </div>

        <!-- 4. Terjual Lepas -->
        <div class="col-12 col-sm-6 col-xl-3">
            <a href="{{ route('admin.units.index', ['status_unit' => 'Terjual']) }}#sectionDaftarUnit" class="card h-100 kpi-card-blue-solid shadow-sm text-decoration-none">
                <div class="card-body p-4 d-flex flex-column justify-content-between">
                    <div class="d-flex justify-content-between align-items-start mb-3">
                        <span class="kpi-icon-blue-solid">
                            <i class="bi bi-bag-check-fill"></i>
                        </span>
                        <span class="kpi-badge-blue-solid">
                            {{ $totalStok > 0 ? round(($stokTerjual / $totalStok) * 100) : 0 }}% Out
                        </span>
                    </div>
                    <div>
                        <h2 class="small text-body-secondary fw-semibold mb-1">Terjual Lepas</h2>
                        <p class="h3 fw-bold text-dark mb-1">{{ number_format($stokTerjual) }}</p>
                        <small class="text-secondary fw-medium d-inline-flex align-items-center" style="font-size: 0.75rem;">
                            <i class="bi bi-box-arrow-up-right me-1"></i>Unit dilepas kepemilikan
                        </small>
                    </div>
                </div>
            </a>
        </div>
    </section>

    <!-- Inventory Data Card -->
    <section id="sectionDaftarUnit" aria-label="Daftar Unit Inventaris" class="card units-inventory-card">
        <!-- Tabbed Card Header -->
        <header class="card-header bg-white p-3 px-4 border-bottom">
            <div class="d-flex flex-column flex-lg-row justify-content-between align-items-lg-center gap-3 pb-3 border-bottom">
                <div class="d-flex align-items-center gap-3">
                    <div class="kpi-icon-blue-solid" style="width: 40px; height: 40px; font-size: 1.1rem;">
                        <i class="bi bi-cpu-fill"></i>
                    </div>
                    <div>
                        <div class="d-flex align-items-center gap-2">
                            <h2 class="h6 fw-bold text-dark mb-0">Daftar Unit Inventaris</h2>
                            <span class="badge bg-primary text-white rounded-pill px-2.5 py-1 fw-semibold" style="font-size: 0.72rem;">
                                {{ number_format($units->total()) }} Unit
                            </span>
                        </div>
                        <p class="text-body-secondary small mb-0 mt-0.5">Katalog perangkat telekomunikasi, ketersediaan stok, dan status sewa aktif.</p>
                    </div>
                </div>

                <!-- Compact Filter Form -->
                <form action="{{ route('admin.units.index') }}" method="GET" class="d-flex align-items-center gap-2 flex-wrap units-filter-group">
                    @if(request('kategori'))
                        <input type="hidden" name="kategori" value="{{ request('kategori') }}">
                    @endif

                    <div class="input-group input-group-sm" style="min-width: 210px;">
                        <span class="input-group-text border-end-0">
                            <i class="bi bi-search"></i>
                        </span>
                        <input type="text" name="search" class="form-control form-control-sm border-start-0 ps-1" placeholder="Cari unit, kode, merk..." value="{{ request('search') }}">
                        @if(request('search'))
                            <a href="{{ route('admin.units.index', request()->except('search', 'page')) }}" class="btn btn-sm btn-outline-secondary border-start-0" title="Hapus Pencarian">
                                <i class="bi bi-x"></i>
                            </a>
                        @endif
                    </div>

                    <div class="input-group input-group-sm" style="width: auto;">
                        <span class="input-group-text border-end-0">
                            <i class="bi bi-eye"></i>
                        </span>
                        <select name="visibilitas" class="form-select form-select-sm border-start-0 ps-1" onchange="this.form.submit()" aria-label="Filter Visibilitas">
                            <option value="">Semua Visibilitas</option>
                            <option value="publik" {{ request('visibilitas') === 'publik' ? 'selected' : '' }}>Publik</option>
                            <option value="internal" {{ request('visibilitas') === 'internal' ? 'selected' : '' }}>Admin</option>
                        </select>
                    </div>

                    <div class="input-group input-group-sm" style="width: auto;">
                        <span class="input-group-text border-end-0">
                            <i class="bi bi-funnel"></i>
                        </span>
                        <select name="status_unit" class="form-select form-select-sm border-start-0 ps-1" onchange="this.form.submit()" aria-label="Filter Status Unit">
                            <option value="">Semua Status</option>
                            @foreach(['Tersedia', 'Disewa', 'Terjual', 'Terjual Kredit', 'Lunas Kredit'] as $stOpt)
                                <option value="{{ $stOpt }}" {{ request('status_unit') === $stOpt ? 'selected' : '' }}>{{ $stOpt }}</option>
                            @endforeach
                        </select>
                    </div>

                    @if(request()->hasAny(['search', 'kategori', 'status_unit', 'tipe_unit', 'visibilitas']))
                        <a href="{{ route('admin.units.index') }}" class="btn btn-sm btn-outline-danger rounded-3" title="Reset Semua Filter">
                            <i class="bi bi-x-circle me-1"></i>Reset
                        </a>
                    @endif
                </form>
            </div>

            <!-- Category Pills Filter Bar -->
            <div class="category-pills-wrap pt-3 pb-1 d-flex align-items-center gap-2 flex-wrap">
                <span class="small fw-bold text-dark me-1 text-nowrap d-flex align-items-center gap-1.5" style="font-size: 0.78rem;">
                    <i class="bi bi-funnel-fill text-primary"></i>Kategori:
                </span>
                @foreach($kategoriList as $kat)
                    @php
                        $isActive = (request('kategori') == $kat) || (!request('kategori') && $kat == 'Semua');
                        $katIcon = match($kat) {
                            'Semua'        => 'bi-grid-fill',
                            'Repeater'     => 'bi-broadcast-pin',
                            'Radio Base'   => 'bi-hdd-network-fill',
                            'Radio HT'     => 'bi-broadcast',
                            'Radio HF SSB' => 'bi-reception-4',
                            'Adendum'      => 'bi-shield-lock-fill',
                            default        => 'bi-tag-fill',
                        };
                    @endphp
                    <a href="{{ route('admin.units.index', array_merge(request()->except('kategori', 'page'), ['kategori' => $kat])) }}"
                       class="category-tab-btn {{ $isActive ? 'active' : '' }}">
                        <i class="bi {{ $katIcon }}"></i><span>{{ $kat }}</span>
                    </a>
                @endforeach
            </div>
        </header>

        <!-- Table View with Spaced Card-Row Architecture (Anti-Numpuk & Anti-Dempet) -->
        <div class="unit-table-container">
            <table class="table unit-table align-middle mb-0">
                <thead>
                    <tr>
                        <th class="ps-3" style="min-width: 190px;">Perangkat</th>
                        <th style="min-width: 110px;">Kategori</th>
                        <th style="min-width: 95px;">Visibilitas</th>
                        <th style="min-width: 125px;">Tarif Sewa</th>
                        <th style="min-width: 130px;">Ketersediaan Stok</th>
                        <th style="min-width: 100px;">Status</th>
                        <th style="min-width: 155px;">Penyewa / Lokasi</th>
                        <th class="pe-3 text-end" style="min-width: 115px;">Aksi</th>
                    </tr>
                </thead>
                <tbody>
                    @forelse($units as $unit)
                        @php
                            $isInternal = $unit->is_internal || stripos($unit->kategori, 'adendum') !== false || stripos($unit->nama_unit, '[SE ') !== false || stripos($unit->nama_unit, 'addendum') !== false;
                            $katIcon = match($unit->kategori) {
                                'Repeater'     => 'bi-broadcast-pin',
                                'Radio Base'   => 'bi-hdd-network-fill',
                                'Radio HT'     => 'bi-broadcast',
                                'Radio HF SSB' => 'bi-reception-4',
                                'Adendum'      => 'bi-shield-lock-fill',
                                default        => 'bi-tag-fill',
                            };
                            $statusClass = match($unit->status_unit) {
                                'Tersedia'       => 'bg-success-subtle text-success-emphasis border border-success-subtle',
                                'Disewa'         => 'bg-danger-subtle text-danger-emphasis border border-danger-subtle',
                                'Terjual'        => 'bg-secondary-subtle text-secondary-emphasis border border-secondary-subtle',
                                'Terjual Kredit' => 'bg-warning-subtle text-warning-emphasis border border-warning-subtle',
                                'Lunas Kredit'   => 'bg-primary-subtle text-primary-emphasis border border-primary-subtle',
                                default          => 'bg-light text-dark border',
                            };
                            $statusIcon = match($unit->status_unit) {
                                'Tersedia'       => 'bi-check-circle-fill text-success',
                                'Disewa'         => 'bi-broadcast-pin text-danger',
                                'Terjual'        => 'bi-bag-check-fill text-secondary',
                                'Terjual Kredit' => 'bi-clock-history text-warning',
                                'Lunas Kredit'   => 'bi-patch-check-fill text-primary',
                                default          => 'bi-circle',
                            };
                        @endphp
                        <tr>
                            <!-- 1. Perangkat (Ringkas & Proporsional) -->
                            <td class="ps-3">
                                <div class="d-flex align-items-center gap-3">
                                    <div class="unit-thumb-frame shadow-xs">
                                        <img src="{{ $unit->gambar_url }}"
                                             alt="{{ $unit->nama_unit }}"
                                             onerror="this.src='https://ui-avatars.com/api/?name={{ urlencode(substr($unit->nama_unit, 0, 2)) }}&background=2563eb&color=ffffff&size=100';">
                                    </div>
                                    <div class="min-w-0" style="max-width: 175px;">
                                        <div class="fw-bold text-dark text-truncate" style="font-size: 0.84rem;" title="{{ $unit->nama_unit }}">
                                            {{ Str::limit($unit->nama_unit, 24) }}
                                        </div>
                                        <div class="d-flex align-items-center gap-2 mt-1 small text-body-secondary" style="font-size: 0.72rem;">
                                            <span class="badge bg-light text-secondary border font-monospace px-2 py-0.5" style="font-size: 0.68rem;">{{ $unit->kode_unit }}</span>
                                            <span class="text-body-tertiary">•</span>
                                            <span class="text-truncate fw-medium" style="max-width: 80px;" title="{{ $unit->merk }}">{{ $unit->merk }}</span>
                                        </div>
                                    </div>
                                </div>
                            </td>

                            <!-- 2. Kategori -->
                            <td>
                                <span class="badge bg-primary-subtle text-primary border border-primary-subtle fw-semibold rounded-pill text-nowrap" style="font-size: 0.74rem;">
                                    <i class="bi {{ $katIcon }}" style="font-size: 0.75rem;"></i>
                                    <span>{{ $unit->kategori ?: $unit->tipe_unit }}</span>
                                </span>
                            </td>

                            <!-- 3. Visibilitas -->
                            <td>
                                @if($isInternal)
                                    <span class="badge bg-dark-subtle text-dark border border-secondary-subtle rounded-pill fw-semibold text-nowrap" style="font-size: 0.72rem;">
                                        <i class="bi bi-shield-lock-fill text-secondary" style="font-size: 0.72rem;"></i>
                                        <span>Admin</span>
                                    </span>
                                @else
                                    <span class="badge bg-success-subtle text-success-emphasis border border-success-subtle rounded-pill fw-semibold text-nowrap" style="font-size: 0.72rem;">
                                        <i class="bi bi-globe2 text-success" style="font-size: 0.72rem;"></i>
                                        <span>Publik</span>
                                    </span>
                                @endif
                            </td>

                            <!-- 4. Tarif Sewa -->
                            <td>
                                <div class="fw-bold text-dark text-nowrap" style="font-size: 0.88rem; font-feature-settings: 'tnum';">
                                    {{ $unit->formatted_harga_sewa }} <span class="text-body-secondary fw-normal" style="font-size: 0.72rem;">/bln</span>
                                </div>
                                @if($unit->harga_jual > 0)
                                    <div class="text-body-secondary text-nowrap mt-1" style="font-size: 0.7rem;">
                                        Beli: <strong class="text-secondary fw-semibold">{{ $unit->formatted_harga_jual }}</strong>
                                    </div>
                                @endif
                            </td>

                            <!-- 5. Ketersediaan Stok -->
                            <td>
                                <div class="d-flex flex-column" style="gap: 0.35rem;">
                                    <div class="d-flex align-items-baseline gap-1 text-nowrap">
                                        <span class="fw-bold {{ $unit->stok > 0 ? 'text-success' : 'text-danger' }}" style="font-size: 0.92rem; font-feature-settings: 'tnum';">
                                            {{ number_format($unit->stok) }}
                                        </span>
                                        <span class="text-body-secondary small" style="font-size: 0.74rem;">unit</span>
                                        <span class="text-body-tertiary" style="font-size: 0.72rem;">/ {{ number_format($unit->stok_total) }} total</span>
                                    </div>
                                    @php
                                        $stokPct = $unit->stok_total > 0 ? min(100, round(($unit->stok / $unit->stok_total) * 100)) : 0;
                                        $barCls = $stokPct > 20 ? 'bg-success' : ($stokPct > 0 ? 'bg-warning' : 'bg-danger');
                                    @endphp
                                    <div class="progress" style="height: 5px; width: 108px; background-color: #e2e8f0; border-radius: 99px;" title="{{ $stokPct }}% stok tersedia">
                                        <div class="progress-bar {{ $barCls }} rounded-pill" style="width: {{ $stokPct }}%"></div>
                                    </div>
                                    @if((int) ($unit->stok_disewa ?? 0) > 0)
                                        <span class="text-primary fw-medium d-inline-flex align-items-center text-nowrap" style="font-size: 0.71rem; gap: 0.4rem; margin-top: 2px;">
                                            <i class="bi bi-broadcast flex-shrink-0"></i>
                                            <span>{{ number_format($unit->stok_disewa) }} sedang disewa</span>
                                        </span>
                                    @endif
                                </div>
                            </td>

                            <!-- 6. Status -->
                            <td>
                                <span class="badge {{ $statusClass }} rounded-pill fw-semibold text-nowrap" style="font-size: 0.74rem;">
                                    <i class="bi {{ $statusIcon }}" style="font-size: 0.72rem;"></i>
                                    <span>{{ $unit->status_unit }}</span>
                                </span>
                            </td>

                            <!-- 7. Penyewa / Lokasi -->
                            <td>
                                @if($unit->klien_aktif)
                                    <div class="d-flex align-items-center gap-2">
                                        <div class="rounded-circle bg-primary-subtle text-primary d-inline-flex align-items-center justify-content-center flex-shrink-0" style="width: 26px; height: 26px; font-size: 0.72rem;">
                                            <i class="bi bi-building"></i>
                                        </div>
                                        <div class="min-w-0" style="max-width: 140px;">
                                            <div class="fw-semibold text-dark text-truncate" style="font-size: 0.8rem;" title="{{ $unit->klien_aktif }}">
                                                {{ Str::limit($unit->klien_aktif, 18) }}
                                            </div>
                                            <div class="text-primary small fw-medium" style="font-size: 0.68rem;">
                                                {{ (int) ($unit->stok_disewa ?? 0) > 0 ? ($unit->stok_disewa . ' unit disewa') : 'Sewa Berjalan' }}
                                            </div>
                                        </div>
                                    </div>
                                @elseif($unit->lokasi)
                                    <div class="d-flex align-items-center gap-2 text-body-secondary" style="font-size: 0.8rem;">
                                        <div class="rounded-circle bg-light text-secondary d-inline-flex align-items-center justify-content-center flex-shrink-0 border" style="width: 26px; height: 26px; font-size: 0.72rem;">
                                            <i class="bi bi-geo-alt-fill text-muted"></i>
                                        </div>
                                        <span class="text-truncate" style="max-width: 140px;" title="{{ $unit->lokasi }}">{{ Str::limit($unit->lokasi, 18) }}</span>
                                    </div>
                                @else
                                    <span class="text-body-tertiary small ps-2">-</span>
                                @endif
                            </td>

                            <!-- 8. Aksi -->
                            <td class="pe-3 text-end">
                                <div class="d-flex align-items-center justify-content-end gap-2">
                                    <button type="button" class="action-btn action-btn-detail" onclick="openDetailModal({{ $unit->id_unit }})" title="Lihat Detail & Riwayat Unit" aria-label="Detail Unit">
                                        <i class="bi bi-eye-fill"></i>
                                    </button>
                                    <button type="button" class="action-btn action-btn-edit" onclick="openEditModal(@js($unit))" title="Edit Data Unit" aria-label="Edit Unit">
                                        <i class="bi bi-pencil-fill"></i>
                                    </button>
                                    <button type="button" class="action-btn action-btn-delete" onclick="confirmDelete({{ $unit->id_unit }}, '{{ addslashes($unit->nama_unit) }}', '{{ $unit->kode_unit }}')" title="Hapus Unit dari Sistem" aria-label="Hapus Unit">
                                        <i class="bi bi-trash-fill"></i>
                                    </button>
                                </div>
                            </td>
                        </tr>
                    @empty
                        <tr>
                            <td colspan="8" class="text-center py-5 text-body-secondary">
                                <i class="bi bi-box-seam fs-2 d-block mb-2 opacity-50"></i>
                                Tidak ada data unit yang sesuai filter pencarian.
                            </td>
                        </tr>
                    @endforelse
                </tbody>
            </table>
        </div>

        <!-- Pagination Footer -->
        <footer class="card-footer bg-white border-top py-3 px-4">
            {{ $units->links('partials.admin-pagination') }}
        </footer>
    </section>
</div>

<!-- MODAL: TAMBAH UNIT BARU -->
<div class="modal fade modal-modern" id="tambahUnitModal" tabindex="-1" aria-labelledby="tambahUnitModalLabel" aria-hidden="true">
    <div class="modal-dialog modal-dialog-centered modal-dialog-scrollable" style="max-width: 780px; width: 100%;">
        <form action="{{ route('admin.units.store') }}" method="POST" enctype="multipart/form-data" class="modal-content">
            @csrf
            <div class="modal-header d-flex align-items-center justify-content-between">
                <div class="d-flex align-items-center gap-3">
                    <div class="modal-header-icon bg-primary-subtle text-primary border border-primary-subtle">
                        <i class="bi bi-plus-circle-fill fs-5"></i>
                    </div>
                    <div>
                        <h2 class="h5 fw-bold text-dark mb-0" id="tambahUnitModalLabel">Tambah Unit Inventaris</h2>
                        <p class="text-body-secondary small mb-0">Daftarkan perangkat baru ke dalam katalog dan sistem inventaris TERA.</p>
                    </div>
                </div>
                <button type="button" class="btn-close shadow-none" data-bs-dismiss="modal" aria-label="Tutup"></button>
            </div>

            <div class="modal-body p-4" style="overflow-y: auto; max-height: calc(86vh - 140px);">
                <div class="row g-4 align-items-start">
                    <!-- Foto Perangkat -->
                    <div class="col-12 col-md-4">
                        <label class="form-label-modern unit-modal-label-row">
                            <span><i class="bi bi-image text-primary me-1"></i>Foto Perangkat</span>
                        </label>
                        <div class="upload-zone-modern d-flex flex-column align-items-center justify-content-center p-3 text-center mx-auto"
                             style="height: 224px; width: 100%; max-width: 240px;"
                             onclick="document.getElementById('gambarInputTambah').click()">
                            <img id="previewGambarTambah" src="" alt="Pratinjau Foto" class="rounded-2 bg-white" style="display: none;">
                            <div id="placeholderGambarTambah" class="text-center p-2 text-body-secondary">
                                <div class="modal-header-icon bg-white text-primary border border-primary-subtle rounded-circle shadow-xs mx-auto mb-2" style="width: 48px; height: 48px;">
                                    <i class="bi bi-cloud-arrow-up-fill fs-4 text-primary"></i>
                                </div>
                                <span class="small fw-bold text-dark d-block">Pilih Foto Perangkat</span>
                                <span class="text-secondary d-block mt-1" style="font-size: 0.73rem;">PNG, JPG, WEBP (Maks. 4MB)</span>
                                <span class="badge bg-light text-primary border border-primary-subtle rounded-pill mt-2 px-3 py-1" style="font-size: 0.72rem;">
                                    <i class="bi bi-folder2-open me-1"></i>Jelajahi File
                                </span>
                            </div>
                        </div>
                        <input type="file" name="gambar" id="gambarInputTambah" class="d-none" accept="image/*"
                               onchange="previewImage(this, 'previewGambarTambah', 'placeholderGambarTambah')">
                    </div>

                    <!-- Data Utama Unit -->
                    <div class="col-12 col-md-8">
                        <div class="row g-3 align-items-start">
                            <div class="col-12 col-sm-7">
                                <label for="kodeUnitTambah" class="form-label-modern unit-modal-label-row">
                                    <span>Kode Unit <span class="text-danger">*</span></span>
                                </label>
                                <div class="input-group input-group-modern">
                                    <span class="input-group-text"><i class="bi bi-qr-code"></i></span>
                                    <input type="text" name="kode_unit" id="kodeUnitTambah" class="form-control font-monospace fw-semibold" required
                                           placeholder="TERA-REP-010" value="{{ old('kode_unit') }}">
                                    <button class="btn btn-outline-primary fw-semibold px-3" type="button" onclick="generateKodeUnit('tambah')" title="Generate Kode Otomatis">
                                        <i class="bi bi-magic me-1"></i>Auto
                                    </button>
                                </div>
                            </div>

                            <div class="col-12 col-sm-5">
                                <label for="merkTambah" class="form-label-modern unit-modal-label-row">
                                    <span>Merk Perangkat <span class="text-danger">*</span></span>
                                </label>
                                <div class="input-group input-group-modern">
                                    <span class="input-group-text"><i class="bi bi-tag-fill"></i></span>
                                    <input type="text" name="merk" id="merkTambah" class="form-control" required
                                           placeholder="Motorola" value="{{ old('merk', 'Motorola') }}" list="merkList">
                                </div>
                                <datalist id="merkList">
                                    <option value="Motorola">
                                    <option value="HYTERA">
                                    <option value="Alinco">
                                    <option value="Barret">
                                    <option value="Icom">
                                </datalist>
                            </div>

                            <div class="col-12">
                                <label for="namaUnitTambah" class="form-label-modern unit-modal-label-row">
                                    <span>Nama Unit / Seri Model <span class="text-danger">*</span></span>
                                </label>
                                <div class="input-group input-group-modern">
                                    <span class="input-group-text"><i class="bi bi-broadcast"></i></span>
                                    <input type="text" name="nama_unit" id="namaUnitTambah" class="form-control" required
                                           placeholder="Contoh: Repeater - Motorola SLR 5300" value="{{ old('nama_unit') }}">
                                </div>
                            </div>

                            <div class="col-12 col-sm-6">
                                <label for="kategoriSelectTambah" class="form-label-modern unit-modal-label-row">
                                    <span>Kategori <span class="text-danger">*</span></span>
                                    <button type="button" class="unit-newcat-trigger" onclick="toggleKategoriBaru('tambah')">
                                        <i class="bi bi-plus-circle-fill"></i><span>Baru</span>
                                    </button>
                                </label>
                                <div class="input-group input-group-modern">
                                    <span class="input-group-text"><i class="bi bi-grid-fill"></i></span>
                                    <select name="kategori" class="form-select" required id="kategoriSelectTambah" onchange="handleKategoriChange('tambah')">
                                        @foreach(($kategoriOptions ?? ['Radio HT', 'Radio Base', 'Repeater', 'Radio HF SSB', 'Adendum']) as $katOpt)
                                            <option value="{{ $katOpt }}" {{ old('kategori') == $katOpt ? 'selected' : '' }}>
                                                {{ $katOpt === 'Adendum' ? 'Adendum (Khusus Admin)' : $katOpt }}
                                            </option>
                                        @endforeach
                                        <option value="__baru__" {{ old('kategori') == '__baru__' ? 'selected' : '' }}>+ Tambah Kategori Baru...</option>
                                    </select>
                                </div>
                            </div>

                            <div class="col-12 col-sm-6">
                                <label for="tipeUnitTambah" class="form-label-modern unit-modal-label-row">
                                    <span>Tipe Operasi <span class="text-danger">*</span></span>
                                </label>
                                <div class="input-group input-group-modern">
                                    <span class="input-group-text"><i class="bi bi-arrow-repeat"></i></span>
                                    <select name="tipe_unit" id="tipeUnitTambah" class="form-select" required onchange="handleTipeUnitChange('tambah')">
                                        <option value="Sewa" {{ old('tipe_unit', 'Sewa') == 'Sewa' ? 'selected' : '' }}>Sewa</option>
                                        <option value="Jual Lepas" {{ old('tipe_unit') == 'Jual Lepas' ? 'selected' : '' }}>Jual Lepas</option>
                                    </select>
                                </div>
                            </div>

                            <!-- Input Kategori Baru (Full-Width Baris Terpisah agar Sejajar) -->
                            <div id="wrapKategoriBaruTambah" class="col-12" style="display: {{ old('kategori') == '__baru__' ? 'block' : 'none' }};">
                                <div class="unit-modal-newcat-box">
                                    <label for="inputKategoriBaruTambah" class="form-label-modern text-primary mb-2" style="font-size: 0.78rem;">
                                        <i class="bi bi-tag-fill me-1"></i>Nama Kategori Baru <span class="text-danger">*</span>
                                    </label>
                                    <div class="input-group input-group-modern">
                                        <span class="input-group-text bg-white text-primary border-primary-subtle"><i class="bi bi-plus-lg"></i></span>
                                        <input type="text" name="kategori_baru" id="inputKategoriBaruTambah" class="form-control border-primary-subtle bg-white"
                                               placeholder="Masukkan nama kategori baru (cth. Antena / Tower / Power Supply)" value="{{ old('kategori_baru') }}" maxlength="50">
                                        <button type="button" class="btn btn-outline-secondary bg-white" onclick="cancelKategoriBaru('tambah')" title="Batalkan Kategori Baru">
                                            <i class="bi bi-x-lg"></i>
                                        </button>
                                    </div>
                                </div>
                            </div>

                            <div class="col-12">
                                <label for="isInternalSelectTambah" class="form-label-modern unit-modal-label-row">
                                    <span>Visibilitas Katalog <span class="text-danger">*</span></span>
                                </label>
                                <div class="input-group input-group-modern">
                                    <span class="input-group-text"><i class="bi bi-eye-fill"></i></span>
                                    <select name="is_internal" class="form-select" id="isInternalSelectTambah" required>
                                        <option value="0" {{ old('is_internal', '0') == '0' ? 'selected' : '' }}>Publik (Tampil di Katalog Klien)</option>
                                        <option value="1" {{ old('is_internal') == '1' ? 'selected' : '' }}>Khusus Admin (Internal / Adendum)</option>
                                    </select>
                                </div>
                            </div>
                        </div>
                    </div>

                    <!-- Section Tarif, Stok & Status (Sejajar 1 Baris Rapi) -->
                    <div class="col-12">
                        <div class="unit-modal-section">
                            <div class="row g-3 align-items-start">
                                <!-- Tarif Sewa (Aktif jika Tipe: Sewa) -->
                                <div class="col-12 col-md-5" id="wrapperHargaSewaTambah">
                                    <label for="hargaSewaTambah" class="form-label-modern unit-modal-label-row">
                                        <span><i class="bi bi-cash-stack text-success me-1"></i>Tarif Sewa Bulanan <span class="text-danger">*</span></span>
                                    </label>
                                    <div class="input-group input-group-modern">
                                        <span class="input-group-text fw-bold text-primary">Rp</span>
                                        <input type="number" name="harga_sewa" id="hargaSewaTambah" class="form-control font-monospace fw-semibold" min="0" step="1000" value="{{ old('harga_sewa', 0) }}">
                                        <span class="input-group-text text-secondary">/ bln</span>
                                    </div>
                                    <div class="d-flex align-items-center justify-content-between mt-2 px-1">
                                        <span class="text-body-secondary small" style="font-size: 0.72rem;">Format Terbaca:</span>
                                        <span class="badge bg-primary-subtle text-primary border border-primary-subtle font-monospace fw-bold" id="formatHargaSewaTambah">Rp 0</span>
                                    </div>
                                </div>

                                <!-- Harga Jual (Aktif jika Tipe: Jual Lepas) -->
                                <div class="col-12 col-md-5" id="wrapperHargaJualTambah" style="display: none;">
                                    <label for="hargaJualTambah" class="form-label-modern unit-modal-label-row">
                                        <span><i class="bi bi-tag-fill text-primary me-1"></i>Harga Jual / Unit <span class="text-danger">*</span></span>
                                    </label>
                                    <div class="input-group input-group-modern">
                                        <span class="input-group-text fw-bold text-secondary">Rp</span>
                                        <input type="number" name="harga_jual" id="hargaJualTambah" class="form-control font-monospace fw-semibold" min="0" step="1000" value="{{ old('harga_jual', 0) }}">
                                        <span class="input-group-text text-secondary">/ unit</span>
                                    </div>
                                    <div class="d-flex align-items-center justify-content-between mt-2 px-1">
                                        <span class="text-body-secondary small" style="font-size: 0.72rem;">Format Terbaca:</span>
                                        <span class="badge bg-secondary-subtle text-secondary border font-monospace fw-bold" id="formatHargaJualTambah">Rp 0</span>
                                    </div>
                                </div>

                                <div class="col-12 col-sm-6 col-md-3">
                                    <label for="stokTambah" class="form-label-modern unit-modal-label-row">
                                        <span><i class="bi bi-boxes text-info me-1"></i>Stok Awal <span class="text-danger">*</span></span>
                                    </label>
                                    <div class="input-group input-group-modern">
                                        <input type="number" name="stok" id="stokTambah" class="form-control font-monospace fw-semibold text-center" required min="0" step="1" value="{{ old('stok', 10) }}">
                                        <span class="input-group-text text-secondary">Unit</span>
                                    </div>
                                </div>

                                <div class="col-12 col-sm-6 col-md-4">
                                    <label for="statusAwalTambah" class="form-label-modern unit-modal-label-row">
                                        <span><i class="bi bi-activity text-warning me-1"></i>Status Awal <span class="text-danger">*</span></span>
                                    </label>
                                    <div class="input-group input-group-modern">
                                        <span class="input-group-text"><i class="bi bi-activity"></i></span>
                                        <select name="status_unit" id="statusAwalTambah" class="form-select" required>
                                            <option value="Tersedia" {{ old('status_unit') == 'Tersedia' ? 'selected' : '' }}>Tersedia</option>
                                            <option value="Disewa" {{ old('status_unit') == 'Disewa' ? 'selected' : '' }}>Disewa</option>
                                            <option value="Terjual" {{ old('status_unit') == 'Terjual' ? 'selected' : '' }}>Terjual</option>
                                            <option value="Terjual Kredit" {{ old('status_unit') == 'Terjual Kredit' ? 'selected' : '' }}>Terjual Kredit</option>
                                            <option value="Lunas Kredit" {{ old('status_unit') == 'Lunas Kredit' ? 'selected' : '' }}>Lunas Kredit</option>
                                        </select>
                                    </div>
                                </div>
                            </div>
                        </div>
                    </div>

                    <div class="col-12">
                        <label for="deskripsiTambah" class="form-label-modern unit-modal-label-row">
                            <span><i class="bi bi-card-text text-secondary me-1"></i>Deskripsi &amp; Spesifikasi Teknis Frekuensi</span>
                        </label>
                        <textarea name="deskripsi" id="deskripsiTambah" class="form-control" rows="3"
                                  placeholder="Contoh: Frekuensi UHF 350-400 MHz, power 25W, sertifikasi IP67 anti-air &amp; debu, kelengkapan antena helical + baterai 2200mAh...">{{ old('deskripsi') }}</textarea>
                    </div>
                </div>
            </div>

            <div class="modal-footer d-flex justify-content-end gap-2">
                <button type="button" class="btn btn-light border px-4 rounded-3 fw-medium" data-bs-dismiss="modal">Batal</button>
                <button type="submit" class="btn btn-primary px-4 rounded-3 fw-semibold shadow-sm">
                    <i class="bi bi-check-circle-fill" style="margin-right: 6px;"></i>Simpan Unit Baru
                </button>
            </div>
        </form>
    </div>
</div>

<!-- MODAL: EDIT DATA UNIT -->
<div class="modal fade modal-modern" id="editUnitModal" tabindex="-1" aria-labelledby="editUnitModalLabel" aria-hidden="true">
    <div class="modal-dialog modal-dialog-centered modal-dialog-scrollable" style="max-width: 780px; width: 100%;">
        <form id="formEditUnit" method="POST" enctype="multipart/form-data" class="modal-content">
            @csrf
            @method('PUT')
            <div class="modal-header d-flex align-items-center justify-content-between">
                <div class="d-flex align-items-center gap-3">
                    <div class="modal-header-icon bg-warning-subtle text-warning-emphasis border border-warning-subtle">
                        <i class="bi bi-pencil-square fs-5"></i>
                    </div>
                    <div>
                        <h2 class="h5 fw-bold text-dark mb-0" id="editUnitModalLabel">Edit Data Unit</h2>
                        <p class="text-body-secondary small mb-0">Perbarui spesifikasi perangkat, penyesuaian tarif sewa, stok, atau pergantian foto.</p>
                    </div>
                </div>
                <button type="button" class="btn-close shadow-none" data-bs-dismiss="modal" aria-label="Tutup"></button>
            </div>

            <div class="modal-body p-4" style="overflow-y: auto; max-height: calc(86vh - 140px);">
                <div class="row g-4 align-items-start">
                    <!-- Foto Perangkat -->
                    <div class="col-12 col-md-4">
                        <label class="form-label-modern unit-modal-label-row">
                            <span><i class="bi bi-image text-warning me-1"></i>Foto Perangkat</span>
                        </label>
                        <div class="upload-zone-modern d-flex flex-column align-items-center justify-content-center p-3 text-center mx-auto"
                             style="height: 224px; width: 100%; max-width: 240px;"
                             onclick="document.getElementById('gambarInputEdit').click()">
                            <img id="previewGambarEdit" src="" alt="Pratinjau Foto" class="rounded-2 bg-white">
                            <div id="placeholderGambarEdit" class="text-center p-2 text-body-secondary" style="display:none;">
                                <div class="modal-header-icon bg-white text-warning border border-warning-subtle rounded-circle shadow-xs mx-auto mb-2" style="width: 48px; height: 48px;">
                                    <i class="bi bi-cloud-arrow-up-fill fs-4 text-warning"></i>
                                </div>
                                <span class="small fw-bold text-dark d-block">Pilih Foto Perangkat</span>
                                <span class="text-secondary d-block mt-1" style="font-size: 0.73rem;">Ganti foto unit</span>
                                <span class="badge bg-light text-warning border border-warning-subtle rounded-pill mt-2 px-3 py-1" style="font-size: 0.72rem;">
                                    <i class="bi bi-folder2-open me-1"></i>Jelajahi File
                                </span>
                            </div>
                        </div>
                        <input type="file" name="gambar" id="gambarInputEdit" class="d-none" accept="image/*"
                               onchange="previewImage(this, 'previewGambarEdit', 'placeholderGambarEdit')">
                    </div>

                    <!-- Data Utama Unit -->
                    <div class="col-12 col-md-8">
                        <div class="row g-3 align-items-start">
                            <div class="col-12 col-sm-7">
                                <label for="editKodeUnit" class="form-label-modern unit-modal-label-row">
                                    <span>Kode Unit <span class="text-danger">*</span></span>
                                </label>
                                <div class="input-group input-group-modern">
                                    <span class="input-group-text"><i class="bi bi-qr-code"></i></span>
                                    <input type="text" name="kode_unit" id="editKodeUnit" class="form-control font-monospace fw-semibold" required>
                                </div>
                            </div>

                            <div class="col-12 col-sm-5">
                                <label for="editMerk" class="form-label-modern unit-modal-label-row">
                                    <span>Merk Perangkat <span class="text-danger">*</span></span>
                                </label>
                                <div class="input-group input-group-modern">
                                    <span class="input-group-text"><i class="bi bi-tag-fill"></i></span>
                                    <input type="text" name="merk" id="editMerk" class="form-control" required list="merkList">
                                </div>
                            </div>

                            <div class="col-12">
                                <label for="editNamaUnit" class="form-label-modern unit-modal-label-row">
                                    <span>Nama Unit / Seri Model <span class="text-danger">*</span></span>
                                </label>
                                <div class="input-group input-group-modern">
                                    <span class="input-group-text"><i class="bi bi-broadcast"></i></span>
                                    <input type="text" name="nama_unit" id="editNamaUnit" class="form-control" required>
                                </div>
                            </div>

                            <div class="col-12 col-sm-6">
                                <label for="editKategori" class="form-label-modern unit-modal-label-row">
                                    <span>Kategori <span class="text-danger">*</span></span>
                                    <button type="button" class="unit-newcat-trigger" onclick="toggleKategoriBaru('edit')">
                                        <i class="bi bi-plus-circle-fill"></i><span>Baru</span>
                                    </button>
                                </label>
                                <div class="input-group input-group-modern">
                                    <span class="input-group-text"><i class="bi bi-grid-fill"></i></span>
                                    <select name="kategori" id="editKategori" class="form-select" required onchange="handleKategoriChange('edit')">
                                        @foreach(($kategoriOptions ?? ['Radio HT', 'Radio Base', 'Repeater', 'Radio HF SSB', 'Adendum']) as $katOpt)
                                            <option value="{{ $katOpt }}">
                                                {{ $katOpt === 'Adendum' ? 'Adendum (Khusus Admin)' : $katOpt }}
                                            </option>
                                        @endforeach
                                        <option value="__baru__">+ Tambah Kategori Baru...</option>
                                    </select>
                                </div>
                            </div>

                            <div class="col-12 col-sm-6">
                                <label for="editTipeUnit" class="form-label-modern unit-modal-label-row">
                                    <span>Tipe Operasi <span class="text-danger">*</span></span>
                                </label>
                                <div class="input-group input-group-modern">
                                    <span class="input-group-text"><i class="bi bi-arrow-repeat"></i></span>
                                    <select name="tipe_unit" id="editTipeUnit" class="form-select" required onchange="handleTipeUnitChange('edit')">
                                        <option value="Sewa">Sewa</option>
                                        <option value="Jual Lepas">Jual Lepas</option>
                                    </select>
                                </div>
                            </div>

                            <!-- Input Kategori Baru (Full-Width Baris Terpisah agar Sejajar) -->
                            <div id="wrapKategoriBaruEdit" class="col-12" style="display: none;">
                                <div class="unit-modal-newcat-box">
                                    <label for="inputKategoriBaruEdit" class="form-label-modern text-primary mb-2" style="font-size: 0.78rem;">
                                        <i class="bi bi-tag-fill me-1"></i>Nama Kategori Baru <span class="text-danger">*</span>
                                    </label>
                                    <div class="input-group input-group-modern">
                                        <span class="input-group-text bg-white text-primary border-primary-subtle"><i class="bi bi-plus-lg"></i></span>
                                        <input type="text" name="kategori_baru" id="inputKategoriBaruEdit" class="form-control border-primary-subtle bg-white"
                                               placeholder="Masukkan nama kategori baru..." maxlength="50">
                                        <button type="button" class="btn btn-outline-secondary bg-white" onclick="cancelKategoriBaru('edit')" title="Batalkan Kategori Baru">
                                            <i class="bi bi-x-lg"></i>
                                        </button>
                                    </div>
                                </div>
                            </div>

                            <div class="col-12">
                                <label for="editIsInternal" class="form-label-modern unit-modal-label-row">
                                    <span>Visibilitas Katalog <span class="text-danger">*</span></span>
                                </label>
                                <div class="input-group input-group-modern">
                                    <span class="input-group-text"><i class="bi bi-eye-fill"></i></span>
                                    <select name="is_internal" id="editIsInternal" class="form-select" required>
                                        <option value="0">Publik (Tampil di Katalog Klien)</option>
                                        <option value="1">Khusus Admin (Internal / Adendum)</option>
                                    </select>
                                </div>
                            </div>
                        </div>
                    </div>

                    <!-- Section Tarif, Stok & Status (Sejajar 1 Baris Rapi) -->
                    <div class="col-12">
                        <div class="unit-modal-section">
                            <div class="row g-3 align-items-start">
                                <!-- Tarif Sewa (Aktif jika Tipe: Sewa) -->
                                <div class="col-12 col-md-5" id="wrapperHargaSewaEdit">
                                    <label for="editHargaSewa" class="form-label-modern unit-modal-label-row">
                                        <span><i class="bi bi-cash-stack text-success me-1"></i>Tarif Sewa Bulanan <span class="text-danger">*</span></span>
                                    </label>
                                    <div class="input-group input-group-modern">
                                        <span class="input-group-text fw-bold text-primary">Rp</span>
                                        <input type="number" name="harga_sewa" id="editHargaSewa" class="form-control font-monospace fw-semibold" min="0" step="1000">
                                        <span class="input-group-text text-secondary">/ bln</span>
                                    </div>
                                    <div class="d-flex align-items-center justify-content-between mt-2 px-1">
                                        <span class="text-body-secondary small" style="font-size: 0.72rem;">Format Terbaca:</span>
                                        <span class="badge bg-primary-subtle text-primary border border-primary-subtle font-monospace fw-bold" id="formatHargaSewaEdit">Rp 0</span>
                                    </div>
                                </div>

                                <!-- Harga Jual (Aktif jika Tipe: Jual Lepas) -->
                                <div class="col-12 col-md-5" id="wrapperHargaJualEdit" style="display: none;">
                                    <label for="editHargaJual" class="form-label-modern unit-modal-label-row">
                                        <span><i class="bi bi-tag-fill text-primary me-1"></i>Harga Jual / Unit <span class="text-danger">*</span></span>
                                    </label>
                                    <div class="input-group input-group-modern">
                                        <span class="input-group-text fw-bold text-secondary">Rp</span>
                                        <input type="number" name="harga_jual" id="editHargaJual" class="form-control font-monospace fw-semibold" min="0" step="1000">
                                        <span class="input-group-text text-secondary">/ unit</span>
                                    </div>
                                    <div class="d-flex align-items-center justify-content-between mt-2 px-1">
                                        <span class="text-body-secondary small" style="font-size: 0.72rem;">Format Terbaca:</span>
                                        <span class="badge bg-secondary-subtle text-secondary border font-monospace fw-bold" id="formatHargaJualEdit">Rp 0</span>
                                    </div>
                                </div>

                                <div class="col-12 col-sm-6 col-md-3">
                                    <label for="editStok" class="form-label-modern unit-modal-label-row">
                                        <span><i class="bi bi-boxes text-info me-1"></i>Stok Tersedia <span class="text-danger">*</span></span>
                                    </label>
                                    <div class="input-group input-group-modern">
                                        <input type="number" name="stok" id="editStok" class="form-control font-monospace fw-semibold text-center" required min="0" step="1">
                                        <span class="input-group-text text-secondary">Unit</span>
                                    </div>
                                </div>

                                <div class="col-12 col-sm-6 col-md-4">
                                    <label for="editStatusUnit" class="form-label-modern unit-modal-label-row">
                                        <span><i class="bi bi-activity text-warning me-1"></i>Status Unit <span class="text-danger">*</span></span>
                                    </label>
                                    <div class="input-group input-group-modern">
                                        <span class="input-group-text"><i class="bi bi-activity"></i></span>
                                        <select name="status_unit" id="editStatusUnit" class="form-select" required>
                                            <option value="Tersedia">Tersedia</option>
                                            <option value="Disewa">Disewa</option>
                                            <option value="Terjual">Terjual</option>
                                            <option value="Terjual Kredit">Terjual Kredit</option>
                                            <option value="Lunas Kredit">Lunas Kredit</option>
                                        </select>
                                    </div>
                                </div>
                            </div>
                        </div>
                    </div>

                    <div class="col-12">
                        <label for="editDeskripsi" class="form-label-modern unit-modal-label-row">
                            <span><i class="bi bi-card-text text-secondary me-1"></i>Deskripsi &amp; Spesifikasi Teknis</span>
                        </label>
                        <textarea name="deskripsi" id="editDeskripsi" class="form-control" rows="3"></textarea>
                    </div>

                    <div class="col-12">
                        <label for="editKeteranganStatus" class="form-label-modern unit-modal-label-row">
                            <span><i class="bi bi-journal-text text-secondary me-1"></i>Catatan Log Perubahan (Opsional)</span>
                        </label>
                        <div class="input-group input-group-modern">
                            <span class="input-group-text"><i class="bi bi-journal-text"></i></span>
                            <input type="text" name="keterangan_status" id="editKeteranganStatus" class="form-control"
                                   placeholder="Contoh: Penyesuaian tarif kontrak Q2 2026 atau penambahan stok fisik">
                        </div>
                    </div>
                </div>
            </div>

            <div class="modal-footer d-flex justify-content-end gap-2">
                <button type="button" class="btn btn-light border px-4 rounded-3 fw-medium" data-bs-dismiss="modal">Batal</button>
                <button type="submit" class="btn btn-primary px-4 rounded-3 fw-semibold shadow-sm">
                    <i class="bi bi-check-circle-fill" style="margin-right: 6px;"></i>Perbarui Data Unit
                </button>
            </div>
        </form>
    </div>
</div>

<!-- MODAL: DETAIL & RIWAYAT STATUS UNIT -->
<div class="modal fade modal-modern" id="detailUnitModal" tabindex="-1" aria-labelledby="detailUnitModalLabel" aria-hidden="true">
    <div class="modal-dialog modal-dialog-centered modal-dialog-scrollable" style="max-width: 820px; width: 100%;">
        <div class="modal-content border-0 shadow-lg rounded-4 overflow-hidden">
            <!-- Modal Header (High Contrast, Clean & Sharp) -->
            <div class="modal-header bg-white border-bottom p-3 px-4 d-flex align-items-center justify-content-between">
                <div class="d-flex align-items-center gap-3">
                    <div class="rounded-3 d-flex align-items-center justify-content-center flex-shrink-0 shadow-sm"
                         style="width: 44px; height: 44px; font-size: 1.25rem; background-color: #2563eb; color: #ffffff;">
                        <i class="bi bi-broadcast"></i>
                    </div>
                    <div>
                        <div class="d-flex align-items-center flex-wrap gap-2">
                            <h2 class="h5 fw-bold text-dark mb-0" id="detailUnitModalLabel">Detail &amp; Riwayat Unit</h2>
                            <span class="badge bg-primary-subtle text-primary border border-primary-subtle rounded-pill px-2.5 py-1 fw-bold d-inline-flex align-items-center" id="detailHeaderBadge" style="font-size: 0.72rem;">
                                <i class="bi bi-box-seam" style="margin-right: 6px;"></i>Inventaris TERA
                            </span>
                        </div>
                        <p class="text-secondary small mb-0 mt-0.5" id="detailSubtitle" style="font-size: 0.82rem;">Memuat rincian perangkat telekomunikasi...</p>
                    </div>
                </div>
                <button type="button" class="btn-close shadow-none" data-bs-dismiss="modal" aria-label="Tutup"></button>
            </div>

            <!-- Modal Body (Scrollable with Premium Eyecatching Design) -->
            <div class="modal-body p-3 p-md-4" style="background-color: #f8fafc; overflow-y: auto; max-height: calc(85vh - 130px);">
                <!-- ROW 1: Foto Perangkat & Spesifikasi Unit -->
                <div class="row g-3 g-md-4 mb-3">
                    <!-- Sisi Kiri: Foto Perangkat Showcase & Tarif Sewa Bulanan -->
                    <div class="col-12 col-md-5">
                        <div class="d-flex flex-column gap-3">
                            <!-- Card Foto Unit (Anti-Crop Showcase) -->
                            <div class="card border p-3 bg-white shadow-xs text-center position-relative">
                                <div class="position-relative overflow-hidden rounded-3 border bg-white d-flex align-items-center justify-content-center"
                                     style="height: 256px; width: 100%; padding: 2.65rem 1.15rem 1rem;">
                                    <img id="detailUnitFoto" src="" alt="Foto Unit"
                                         class="bg-white transition-all"
                                         style="width: 100%; height: 100%; max-width: 100%; max-height: 100%; object-fit: contain; object-position: center; display: block;">
                                    <div class="position-absolute top-0 end-0 p-2.5" id="detailStatusBadge" style="z-index: 2;">
                                        <!-- Live Status Badge populated by JS -->
                                    </div>
                                </div>
                            </div>

                            <!-- Card Tarif Sewa (Solid Clean) -->
                            <div class="card rounded-3 p-3 text-center shadow-xs"
                                 style="background-color: #eff6ff; border: 1px solid #bfdbfe !important;">
                                <div class="d-flex align-items-center justify-content-center text-primary fw-bold text-uppercase"
                                     style="font-size: 0.74rem; letter-spacing: 0.05em; gap: 8px;">
                                    <i class="bi bi-cash-stack" style="font-size: 0.95rem;"></i>
                                    <span>Tarif Sewa Bulanan</span>
                                </div>
                                <div class="h3 fw-bold text-primary mb-0 mt-1.5" id="detailHargaSewa">Rp 0</div>
                                <span class="text-secondary small mt-1 d-block" style="font-size: 0.74rem;">per unit / komitmen operasional</span>
                            </div>
                        </div>
                    </div>

                    <!-- Sisi Kanan: 4 Metrik Stok & Spesifikasi Konfigurasi -->
                    <div class="col-12 col-md-7">
                        <div class="d-flex flex-column gap-3">
                            <!-- 4 Mini Metrik Stok (Eye-Catching Grid) -->
                            <div class="row g-2">
                                <div class="col-6 col-sm-3">
                                    <div class="card border border-success-subtle rounded-3 p-2.5 text-center bg-white shadow-2xs h-100">
                                        <span class="text-secondary small d-flex align-items-center justify-content-center mb-1.5" style="font-size: 0.72rem;">
                                            <i class="bi bi-check-circle-fill text-success" style="margin-right: 6px;"></i><span>Tersedia</span>
                                        </span>
                                        <span class="fw-bold text-success fs-5" id="detailStokTersedia">0</span>
                                    </div>
                                </div>
                                <div class="col-6 col-sm-3">
                                    <div class="card border border-primary-subtle rounded-3 p-2.5 text-center bg-white shadow-2xs h-100">
                                        <span class="text-secondary small d-flex align-items-center justify-content-center mb-1.5" style="font-size: 0.72rem;">
                                            <i class="bi bi-broadcast text-primary" style="margin-right: 6px;"></i><span>Disewa</span>
                                        </span>
                                        <span class="fw-bold text-primary fs-5" id="detailStokDisewa">0</span>
                                    </div>
                                </div>
                                <div class="col-6 col-sm-3">
                                    <div class="card border border-warning-subtle rounded-3 p-2.5 text-center bg-white shadow-2xs h-100">
                                        <span class="text-secondary small d-flex align-items-center justify-content-center mb-1.5" style="font-size: 0.72rem;">
                                            <i class="bi bi-bag-check-fill text-warning" style="margin-right: 6px;"></i><span>Terjual</span>
                                        </span>
                                        <span class="fw-bold text-warning-emphasis fs-5" id="detailStokTerjual">0</span>
                                    </div>
                                </div>
                                <div class="col-6 col-sm-3">
                                    <div class="card border border-secondary-subtle rounded-3 p-2.5 text-center bg-white shadow-2xs h-100">
                                        <span class="text-secondary small d-flex align-items-center justify-content-center mb-1.5" style="font-size: 0.72rem;">
                                            <i class="bi bi-layers text-secondary" style="margin-right: 6px;"></i><span>Total Unit</span>
                                        </span>
                                        <span class="fw-bold text-dark fs-5" id="detailStokTotal">0</span>
                                    </div>
                                </div>
                            </div>

                            <!-- Spesifikasi Perangkat (Eye-Catching Grid) -->
                            <div class="card border rounded-3 p-3 bg-white shadow-xs">
                                <h6 class="fw-bold text-dark mb-2.5 d-flex align-items-center" style="font-size: 0.85rem;">
                                    <i class="bi bi-sliders text-primary" style="margin-right: 8px; font-size: 0.95rem;"></i>Spesifikasi &amp; Konfigurasi
                                </h6>
                                <div class="row g-2" style="font-size: 0.82rem;">
                                    <div class="col-6">
                                        <div class="p-2.5 rounded-3 bg-light border">
                                            <span class="text-secondary small d-block mb-1" style="font-size: 0.7rem;">Kode Unit</span>
                                            <span class="fw-bold font-monospace text-primary text-truncate d-block" id="detailKodeUnit">-</span>
                                        </div>
                                    </div>
                                    <div class="col-6">
                                        <div class="p-2.5 rounded-3 bg-light border">
                                            <span class="text-secondary small d-block mb-1" style="font-size: 0.7rem;">Merk Perangkat</span>
                                            <span class="fw-semibold text-dark text-truncate d-block" id="detailMerk">-</span>
                                        </div>
                                    </div>
                                    <div class="col-6">
                                        <div class="p-2.5 rounded-3 bg-light border">
                                            <span class="text-secondary small d-block mb-1" style="font-size: 0.7rem;">Kategori</span>
                                            <span class="fw-semibold text-dark text-truncate d-block" id="detailKategori">-</span>
                                        </div>
                                    </div>
                                    <div class="col-6">
                                        <div class="p-2.5 rounded-3 bg-light border">
                                            <span class="text-secondary small d-block mb-1" style="font-size: 0.7rem;">Tipe Operasi</span>
                                            <span class="fw-semibold text-dark text-truncate d-block" id="detailTipeUnit">-</span>
                                        </div>
                                    </div>
                                    <div class="col-12 mt-1.5">
                                        <div class="rounded-3 border bg-light d-flex align-items-center justify-content-between" style="padding: 11px 15px;">
                                            <span class="text-secondary fw-semibold small d-inline-flex align-items-center" style="font-size: 0.78rem;">
                                                <i class="bi bi-eye text-primary" style="margin-right: 8px; font-size: 0.92rem;"></i>Visibilitas Katalog:
                                            </span>
                                            <span id="detailVisibilitas">-</span>
                                        </div>
                                    </div>
                                    <div class="col-12 mt-1.5">
                                        <div class="rounded-3 border bg-light" style="padding: 12px 15px;">
                                            <span class="text-secondary fw-semibold small d-inline-flex align-items-center mb-2" style="font-size: 0.78rem;">
                                                <i class="bi bi-card-text text-primary" style="margin-right: 8px; font-size: 0.92rem;"></i>Deskripsi &amp; Spesifikasi Teknis:
                                            </span>
                                            <div class="bg-white rounded-2 border shadow-2xs" style="padding: 10px 14px;">
                                                <p class="mb-0 text-dark" id="detailDeskripsi" style="line-height: 1.6; font-size: 0.83rem; white-space: pre-line;">-</p>
                                            </div>
                                        </div>
                                    </div>
                                </div>
                            </div>
                        </div>
                    </div>
                </div>

                <!-- ROW 2 (FULL WIDTH IN MODAL): Riwayat Status Unit (Interactive Table with Clean Badges) -->
                <div class="card border rounded-3 bg-white shadow-xs overflow-hidden">
                    <div class="card-header bg-white py-2.5 px-3 border-bottom d-flex align-items-center justify-content-between">
                        <h6 class="fw-bold text-dark mb-0 d-inline-flex align-items-center" style="font-size: 0.85rem;">
                            <i class="bi bi-clock-history text-primary" style="margin-right: 8px; font-size: 0.95rem;"></i>Riwayat Status Unit
                        </h6>
                        <span class="badge bg-primary-subtle text-primary border border-primary-subtle rounded-pill px-2.5 py-1 fw-bold" style="font-size: 0.7rem;" id="detailRiwayatCount">
                            <i class="bi bi-activity" style="margin-right: 5px;"></i>Live Log
                        </span>
                    </div>
                    <div class="tera-table-container-sm" style="max-height: 240px; overflow-y: auto; border-radius: 0;">
                        <table class="table tera-floating-table tera-floating-table-sm align-middle mb-0" style="font-size: 0.8rem;">
                            <thead>
                                <tr>
                                    <th class="ps-3" style="width: 175px;">Waktu</th>
                                    <th style="min-width: 200px;">Perubahan Status</th>
                                    <th style="width: 145px;">Admin</th>
                                    <th class="pe-3">Keterangan</th>
                                </tr>
                            </thead>
                            <tbody id="detailRiwayatTbody">
                                <tr>
                                    <td colspan="4" class="text-center py-4 text-body-secondary">Memuat riwayat...</td>
                                </tr>
                            </tbody>
                        </table>
                    </div>
                </div>
            </div>

            <!-- Modal Footer -->
            <div class="modal-footer bg-light p-2.5 px-4 d-flex justify-content-between align-items-center">
                <span class="small text-secondary d-inline-flex align-items-center" style="font-size: 0.78rem;">
                    <i class="bi bi-shield-check text-success" style="margin-right: 6px; font-size: 0.95rem;"></i>Data inventaris tersinkronisasi
                </span>
                <button type="button" class="btn btn-sm btn-secondary px-4 py-1.5 rounded-3 fw-semibold shadow-xs" data-bs-dismiss="modal">
                    Tutup
                </button>
            </div>
        </div>
    </div>
</div>

<!-- MODAL: KONFIRMASI HAPUS UNIT -->
<div class="modal fade modal-modern" id="deleteUnitModal" tabindex="-1" aria-hidden="true">
    <div class="modal-dialog modal-dialog-centered" style="max-width: 420px;">
        <div class="modal-content">
            <form id="formDeleteUnit" method="POST">
                @csrf
                @method('DELETE')
                <div class="modal-header border-0 pb-0 pt-4 px-4 text-center d-flex flex-column align-items-center position-relative">
                    <button type="button" class="btn-close position-absolute shadow-none" style="top: 1.25rem; right: 1.25rem;" data-bs-dismiss="modal" aria-label="Tutup"></button>
                    <div class="modal-header-icon bg-danger-subtle text-danger border border-danger-subtle rounded-circle shadow-xs d-flex align-items-center justify-content-center mb-3" style="width: 58px; height: 58px;">
                        <i class="bi bi-trash3-fill fs-3 text-danger"></i>
                    </div>
                    <h2 class="h5 fw-bold text-dark mb-1">Hapus Unit Inventaris?</h2>
                    <p class="text-body-secondary small mb-0 px-2">Tindakan ini permanen. Perangkat akan dihapus dari sistem inventaris TERA.</p>
                </div>

                <div class="modal-body px-4 py-3">
                    <div class="p-3 bg-danger-subtle bg-opacity-25 border border-danger-subtle rounded-3 text-start">
                        <div class="d-flex align-items-center gap-2 mb-1">
                            <span class="badge bg-danger text-white rounded-pill" style="font-size: 0.68rem;">Target Unit</span>
                            <span class="fw-bold text-dark text-truncate" id="deleteUnitNama">-</span>
                        </div>
                        <div class="text-danger small font-monospace" id="deleteUnitKode">-</div>
                    </div>
                </div>

                <div class="modal-footer bg-white border-0 pt-0 pb-4 px-4 d-flex gap-2 justify-content-center">
                    <button type="button" class="btn btn-light border w-50 py-2 rounded-3 fw-medium" data-bs-dismiss="modal">Batal</button>
                    <button type="submit" class="btn btn-danger w-50 py-2 rounded-3 fw-semibold shadow-sm">
                        <i class="bi bi-trash3-fill me-1"></i>Hapus Unit
                    </button>
                </div>
            </form>
        </div>
    </div>
</div>
@endsection

@push('scripts')
<script>
    function formatRupiahLive(val) {
        if (!val || isNaN(val) || Number(val) <= 0) return 'Rp 0';
        return new Intl.NumberFormat('id-ID', { style: 'currency', currency: 'IDR', maximumFractionDigits: 0 }).format(val);
    }

    function handleTipeUnitChange(mode) {
        const isTambah = (mode === 'tambah');
        const selectEl = document.getElementById(isTambah ? 'tipeUnitTambah' : 'editTipeUnit');
        if (!selectEl) return;

        const val = selectEl.value;
        const wrapSewa = document.getElementById(isTambah ? 'wrapperHargaSewaTambah' : 'wrapperHargaSewaEdit');
        const wrapJual = document.getElementById(isTambah ? 'wrapperHargaJualTambah' : 'wrapperHargaJualEdit');
        const inputSewa = document.getElementById(isTambah ? 'hargaSewaTambah' : 'editHargaSewa');
        const inputJual = document.getElementById(isTambah ? 'hargaJualTambah' : 'editHargaJual');

        if (val === 'Jual Lepas') {
            if (wrapSewa) wrapSewa.style.display = 'none';
            if (wrapJual) wrapJual.style.display = 'block';
            if (inputSewa) inputSewa.removeAttribute('required');
            if (inputJual) inputJual.setAttribute('required', 'required');
        } else {
            if (wrapSewa) wrapSewa.style.display = 'block';
            if (wrapJual) wrapJual.style.display = 'none';
            if (inputSewa) inputSewa.setAttribute('required', 'required');
            if (inputJual) inputJual.removeAttribute('required');
        }
    }

    document.addEventListener('DOMContentLoaded', function() {
        handleTipeUnitChange('tambah');

        const katTambah = document.getElementById('kategoriSelectTambah');
        if (katTambah) {
            katTambah.addEventListener('change', function() {
                if (this.value === 'Adendum') {
                    document.getElementById('isInternalSelectTambah').value = '1';
                }
            });
        }
        const katEdit = document.getElementById('editKategori');
        if (katEdit) {
            katEdit.addEventListener('change', function() {
                if (this.value === 'Adendum') {
                    document.getElementById('editIsInternal').value = '1';
                }
            });
        }

        // Live currency format listeners
        const hargaSewaTambah = document.getElementById('hargaSewaTambah');
        if (hargaSewaTambah) {
            hargaSewaTambah.addEventListener('input', function() {
                const el = document.getElementById('formatHargaSewaTambah');
                if (el) el.innerText = formatRupiahLive(this.value);
            });
            const el = document.getElementById('formatHargaSewaTambah');
            if (el) el.innerText = formatRupiahLive(hargaSewaTambah.value);
        }

        const hargaJualTambah = document.getElementById('hargaJualTambah');
        if (hargaJualTambah) {
            hargaJualTambah.addEventListener('input', function() {
                const el = document.getElementById('formatHargaJualTambah');
                if (el) el.innerText = formatRupiahLive(this.value);
            });
            const el = document.getElementById('formatHargaJualTambah');
            if (el) el.innerText = formatRupiahLive(hargaJualTambah.value);
        }

        const editHargaSewa = document.getElementById('editHargaSewa');
        if (editHargaSewa) {
            editHargaSewa.addEventListener('input', function() {
                const el = document.getElementById('formatHargaSewaEdit');
                if (el) el.innerText = formatRupiahLive(this.value);
            });
        }

        const editHargaJual = document.getElementById('editHargaJual');
        if (editHargaJual) {
            editHargaJual.addEventListener('input', function() {
                const el = document.getElementById('formatHargaJualEdit');
                if (el) el.innerText = formatRupiahLive(this.value);
            });
        }
    });

    function previewImage(input, previewImgId, placeholderId) {
        const preview = document.getElementById(previewImgId);
        const placeholder = document.getElementById(placeholderId);
        if (input.files && input.files[0]) {
            const reader = new FileReader();
            reader.onload = function(e) {
                preview.src = e.target.result;
                preview.style.display = 'block';
                if (placeholder) placeholder.style.display = 'none';
            };
            reader.readAsDataURL(input.files[0]);
        }
    }

    function toggleKategoriBaru(mode) {
        const sel = document.getElementById(mode === 'tambah' ? 'kategoriSelectTambah' : 'editKategori');
        if (!sel) return;
        sel.value = '__baru__';
        handleKategoriChange(mode);
        const inp = document.getElementById(mode === 'tambah' ? 'inputKategoriBaruTambah' : 'inputKategoriBaruEdit');
        if (inp) inp.focus();
    }

    function cancelKategoriBaru(mode) {
        const sel = document.getElementById(mode === 'tambah' ? 'kategoriSelectTambah' : 'editKategori');
        if (!sel) return;
        if (sel.options.length > 0 && sel.options[0].value !== '__baru__') {
            sel.value = sel.options[0].value;
        }
        handleKategoriChange(mode);
    }

    function handleKategoriChange(mode) {
        const isTambah = (mode === 'tambah');
        const sel = document.getElementById(isTambah ? 'kategoriSelectTambah' : 'editKategori');
        const wrap = document.getElementById(isTambah ? 'wrapKategoriBaruTambah' : 'wrapKategoriBaruEdit');
        const inp = document.getElementById(isTambah ? 'inputKategoriBaruTambah' : 'inputKategoriBaruEdit');
        const visSel = document.getElementById(isTambah ? 'isInternalSelectTambah' : 'editIsInternal');
        if (!sel || !wrap || !inp) return;

        const isNew = (sel.value === '__baru__');
        wrap.style.display = isNew ? 'block' : 'none';
        inp.required = isNew;
        if (!isNew) inp.value = '';
        if (sel.value === 'Adendum' && visSel) {
            visSel.value = '1';
        }
    }

    function generateKodeUnit(prefix) {
        const selVal = document.getElementById('kategoriSelectTambah')?.value || '';
        const newVal = document.getElementById('inputKategoriBaruTambah')?.value?.trim() || '';
        const kat = (selVal === '__baru__' && newVal) ? newVal : selVal;
        let katCode = 'UNIT';
        if (kat === 'Radio HT') katCode = 'HT';
        else if (kat === 'Repeater') katCode = 'REP';
        else if (kat === 'Radio Base') katCode = 'CR';
        else if (kat === 'Radio HF SSB') katCode = 'BZ';
        else if (kat && kat !== '__baru__') {
            katCode = kat.replace(/[^A-Za-z0-9]/g, '').toUpperCase().substring(0, 4) || 'UNIT';
        }

        const rand = Math.floor(100 + Math.random() * 900);
        document.getElementById('kodeUnitTambah').value = `TERA-${katCode}-${rand}`;
    }

    function openEditModal(unit) {
        const form = document.getElementById('formEditUnit');
        form.action = "{{ url('admin/units') }}/" + unit.id_unit;

        document.getElementById('editKodeUnit').value = unit.kode_unit;
        document.getElementById('editNamaUnit').value = unit.nama_unit;
        document.getElementById('editMerk').value = unit.merk;
        const editKatSel = document.getElementById('editKategori');
        const unitKat = unit.kategori || 'Radio HT';
        if (editKatSel) {
            const hasOpt = Array.from(editKatSel.options).some(o => o.value === unitKat);
            if (!hasOpt && unitKat) {
                const newOpt = new Option(unitKat, unitKat);
                editKatSel.insertBefore(newOpt, editKatSel.options[editKatSel.options.length - 1]);
            }
            editKatSel.value = unitKat;
            handleKategoriChange('edit');
        }
        const tipe = (unit.tipe_unit === 'Jual Lepas') ? 'Jual Lepas' : 'Sewa';
        document.getElementById('editTipeUnit').value = tipe;
        handleTipeUnitChange('edit');

        document.getElementById('editIsInternal').value = (unit.is_internal == 1 || unit.is_internal === true || (unit.kategori && unit.kategori.toLowerCase().indexOf('adendum') !== -1)) ? '1' : '0';
        document.getElementById('editHargaSewa').value = unit.harga_sewa;
        document.getElementById('editHargaJual').value = unit.harga_jual;
        document.getElementById('editStok').value = unit.stok ?? unit.stok_total ?? 0;
        document.getElementById('editStatusUnit').value = unit.status_unit;
        document.getElementById('editDeskripsi').value = unit.deskripsi || '';

        const fmtSewa = document.getElementById('formatHargaSewaEdit');
        if (fmtSewa) fmtSewa.innerText = formatRupiahLive(unit.harga_sewa);
        const fmtJual = document.getElementById('formatHargaJualEdit');
        if (fmtJual) fmtJual.innerText = formatRupiahLive(unit.harga_jual);

        const preview = document.getElementById('previewGambarEdit');
        const placeholder = document.getElementById('placeholderGambarEdit');
        if (unit.gambar) {
            preview.src = "{{ asset('storage') }}/" + unit.gambar;
            preview.style.display = 'block';
            placeholder.style.display = 'none';
        } else {
            preview.src = "https://ui-avatars.com/api/?name=" + encodeURIComponent(unit.nama_unit.substring(0, 2)) + "&background=e2e8f0&color=475569&size=200";
            preview.style.display = 'block';
            placeholder.style.display = 'none';
        }

        new bootstrap.Modal(document.getElementById('editUnitModal')).show();
    }

    function openDetailModal(id) {
        const modal = new bootstrap.Modal(document.getElementById('detailUnitModal'));
        modal.show();

        document.getElementById('detailSubtitle').innerText = 'Memuat rincian unit...';
        const countBadge = document.getElementById('detailRiwayatCount');
        if (countBadge) countBadge.innerHTML = '<i class="bi bi-activity" style="margin-right: 5px;"></i>Memuat...';
        document.getElementById('detailRiwayatTbody').innerHTML = '<tr><td colspan="4" class="text-center py-4 text-body-secondary"><div class="spinner-border spinner-border-sm text-primary me-2" role="status"></div>Memuat riwayat status unit...</td></tr>';

        fetch("{{ url('admin/units') }}/" + id)
            .then(res => res.json())
            .then(data => {
                const u = data.unit;
                document.getElementById('detailSubtitle').innerText = u.nama_unit + ' (' + u.kode_unit + ')';
                document.getElementById('detailKodeUnit').innerText = u.kode_unit;
                document.getElementById('detailMerk').innerText = u.merk;
                document.getElementById('detailKategori').innerText = u.kategori || '-';
                document.getElementById('detailTipeUnit').innerText = u.tipe_unit || 'Sewa';
                const isInternal = u.is_internal == 1 || u.is_internal === true || (u.kategori && u.kategori.toLowerCase().indexOf('adendum') !== -1);
                document.getElementById('detailVisibilitas').innerHTML = isInternal
                    ? '<span class="badge bg-dark text-white px-3 py-1.5 rounded-pill d-inline-flex align-items-center shadow-xs" style="font-size: 0.74rem;"><i class="bi bi-lock-fill" style="margin-right: 6px;"></i>Khusus Admin</span>'
                    : '<span class="badge bg-success-subtle text-success-emphasis border border-success-subtle px-3 py-1.5 rounded-pill d-inline-flex align-items-center shadow-xs" style="font-size: 0.74rem;"><i class="bi bi-globe" style="margin-right: 6px;"></i>Publik (Katalog Klien)</span>';
                document.getElementById('detailDeskripsi').innerText = u.deskripsi || 'Tidak ada deskripsi spesifikasi khusus.';
                document.getElementById('detailHargaSewa').innerText = data.harga_sewa_fmt;
                document.getElementById('detailUnitFoto').src = data.gambar_url;

                document.getElementById('detailStokTersedia').innerText = u.stok ?? 0;
                document.getElementById('detailStokDisewa').innerText = u.stok_disewa ?? 0;
                document.getElementById('detailStokTerjual').innerText = u.stok_terjual ?? 0;
                document.getElementById('detailStokTotal').innerText = u.stok_total ?? ((u.stok ?? 0) + (u.stok_disewa ?? 0) + (u.stok_terjual ?? 0));

                let statusBadge = '';
                if (u.status_unit === 'Tersedia') {
                    statusBadge = '<span class="badge bg-success text-white shadow-xs rounded-pill px-3 py-1.5 fw-semibold d-inline-flex align-items-center"><i class="bi bi-check-circle-fill" style="margin-right: 6px; font-size: 0.72rem;"></i>Tersedia</span>';
                } else if (u.status_unit === 'Disewa') {
                    statusBadge = '<span class="badge bg-danger text-white shadow-xs rounded-pill px-3 py-1.5 fw-semibold d-inline-flex align-items-center"><i class="bi bi-broadcast" style="margin-right: 6px; font-size: 0.72rem;"></i>Disewa</span>';
                } else {
                    statusBadge = `<span class="badge bg-secondary text-white shadow-xs rounded-pill px-3 py-1.5 fw-semibold d-inline-flex align-items-center"><i class="bi bi-tag-fill" style="margin-right: 6px; font-size: 0.72rem;"></i>${u.status_unit}</span>`;
                }
                document.getElementById('detailStatusBadge').innerHTML = statusBadge;

                const countBadge = document.getElementById('detailRiwayatCount');
                if (data.riwayat && data.riwayat.length > 0) {
                    if (countBadge) {
                        countBadge.innerHTML = `<i class="bi bi-activity" style="margin-right: 5px;"></i>${data.riwayat.length} Log Aktivitas`;
                    }
                    const renderBadge = (st) => {
                        if (!st || st === '-' || st === 'Awal') {
                            return '<span class="badge bg-light text-secondary border px-2.5 py-1" style="font-size: 0.72rem;">Awal</span>';
                        }
                        if (st === 'Tersedia') {
                            return '<span class="badge bg-success-subtle text-success-emphasis border border-success-subtle px-2.5 py-1 fw-semibold d-inline-flex align-items-center" style="font-size: 0.72rem;"><i class="bi bi-check-circle-fill text-success" style="margin-right: 5px; font-size: 0.68rem;"></i>Tersedia</span>';
                        }
                        if (st === 'Disewa') {
                            return '<span class="badge bg-danger-subtle text-danger-emphasis border border-danger-subtle px-2.5 py-1 fw-semibold d-inline-flex align-items-center" style="font-size: 0.72rem;"><i class="bi bi-broadcast text-danger" style="margin-right: 5px; font-size: 0.68rem;"></i>Disewa</span>';
                        }
                        if (st === 'Terjual') {
                            return '<span class="badge bg-secondary-subtle text-secondary-emphasis border border-secondary-subtle px-2.5 py-1 fw-semibold" style="font-size: 0.72rem;">Terjual</span>';
                        }
                        return `<span class="badge bg-primary-subtle text-primary border border-primary-subtle px-2.5 py-1 fw-semibold" style="font-size: 0.72rem;">${st}</span>`;
                    };

                    let html = '';
                    data.riwayat.forEach(r => {
                        html += `
                            <tr>
                                <td class="ps-3 py-2.5 text-nowrap">
                                    <div class="d-flex align-items-center gap-2">
                                        <i class="bi bi-calendar3 text-secondary" style="font-size: 0.76rem;"></i>
                                        <span class="fw-semibold text-dark" style="font-size: 0.8rem;">${r.tanggal}</span>
                                    </div>
                                </td>
                                <td class="py-2.5">
                                    <div class="d-inline-flex align-items-center" style="gap: 8px;">
                                        ${renderBadge(r.status_lama)}
                                        <i class="bi bi-arrow-right text-primary" style="font-size: 0.75rem;"></i>
                                        ${renderBadge(r.status_baru)}
                                    </div>
                                </td>
                                <td class="py-2.5 text-nowrap">
                                    <div class="d-inline-flex align-items-center px-2.5 py-1 rounded-pill bg-light border text-dark fw-medium" style="font-size: 0.74rem;">
                                        <i class="bi bi-person-fill text-primary" style="margin-right: 6px; font-size: 0.8rem;"></i>
                                        <span>${r.admin || 'Admin'}</span>
                                    </div>
                                </td>
                                <td class="pe-3 py-2.5 text-secondary" style="font-size: 0.8rem; line-height: 1.45;">
                                    ${r.keterangan || '-'}
                                </td>
                            </tr>
                        `;
                    });
                    document.getElementById('detailRiwayatTbody').innerHTML = html;
                } else {
                    if (countBadge) {
                        countBadge.innerHTML = '<i class="bi bi-info-circle" style="margin-right: 5px;"></i>0 Log';
                    }
                    document.getElementById('detailRiwayatTbody').innerHTML = `
                        <tr>
                            <td colspan="4" class="text-center py-4 text-body-secondary">
                                <i class="bi bi-inbox fs-3 d-block mb-1 text-secondary opacity-50"></i>
                                <span class="small">Belum ada riwayat perubahan status untuk unit ini.</span>
                            </td>
                        </tr>
                    `;
                }
            })
            .catch(() => {
                document.getElementById('detailRiwayatTbody').innerHTML = '<tr><td colspan="4" class="text-center py-2 text-danger">Gagal memuat data detail.</td></tr>';
            });
    }

    function confirmDelete(id, nama, kode) {
        const form = document.getElementById('formDeleteUnit');
        form.action = "{{ url('admin/units') }}/" + id;
        document.getElementById('deleteUnitNama').innerText = nama;
        document.getElementById('deleteUnitKode').innerText = 'Kode Unit: ' + kode;
        new bootstrap.Modal(document.getElementById('deleteUnitModal')).show();
    }
</script>
@endpush
