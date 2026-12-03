@extends('layouts.admin')

@section('title', 'Kelola Transaksi Penyewaan')

@push('styles')
<link rel="stylesheet" href="{{ asset('css/admin/transaksi.css') }}?v={{ file_exists(public_path('css/admin/transaksi.css')) ? substr(md5_file(public_path('css/admin/transaksi.css')), 0, 10) : time() }}">

<style>
    /* Styling halaman transaksi — hanya presentasi, tidak mengubah alur/backend. */
    .transaksi-page {
        --trx-primary: #2563eb;
        --trx-text: #172033;
        --trx-muted: #64748b;
        --trx-border: #e8edf4;
        color: var(--trx-text);
    }

    .transaksi-page .page-header {
        display: flex;
        align-items: center;
        justify-content: space-between;
        gap: 1.25rem;
        margin-bottom: 1.5rem;
    }

    .transaksi-page .page-title {
        margin: 0 0 .4rem;
        color: var(--trx-text);
        font-size: clamp(1.35rem, 2vw, 1.8rem);
        font-weight: 750;
        letter-spacing: -.035em;
    }

    .transaksi-page .page-subtitle {
        max-width: 760px;
        margin: 0;
        color: var(--trx-muted);
        font-size: .9rem;
        line-height: 1.65;
    }

    .transaksi-page .btn-create {
        flex-shrink: 0;
        border-radius: 11px;
        padding: .75rem 1.1rem;
        font-weight: 650;
        box-shadow: 0 5px 14px rgba(37, 99, 235, .16);
    }

    .transaksi-tabs {
        display: flex;
        flex-wrap: nowrap;
        gap: .45rem;
        padding: .5rem;
        margin-bottom: 1.5rem;
        overflow-x: auto;
        border: 1px solid var(--trx-border);
        border-radius: 14px;
        background: #fff;
        box-shadow: 0 4px 18px rgba(15, 23, 42, .035);
    }

    .transaksi-tabs .nav-item {
        flex: 0 0 auto;
    }

    .transaksi-tabs .nav-link {
        display: flex;
        align-items: center;
        min-height: 46px;
        gap: .45rem;
        padding: .7rem 1rem;
        border: 0 !important;
        border-radius: 10px;
        color: #64748b;
        font-size: .86rem;
        font-weight: 650;
        white-space: nowrap;
        transition: background .2s ease, color .2s ease;
    }

    .transaksi-tabs .nav-link:hover {
        color: var(--trx-primary);
        background: #f5f8ff;
    }

    .transaksi-tabs .nav-link.active {
        color: #1d4ed8 !important;
        background: #eff6ff;
    }

    .transaksi-tabs .nav-link .badge {
        font-size: .66rem;
        font-weight: 700;
    }

    .transaksi-page .kpi-card {
        position: relative;
        height: 100%;
        padding: 1.25rem;
        overflow: hidden;
        border: 1px solid var(--trx-border);
        border-radius: 15px;
        background: #fff;
        box-shadow: 0 4px 16px rgba(15, 23, 42, .035);
        transition: transform .2s ease, box-shadow .2s ease;
    }

    .transaksi-page .kpi-card:hover {
        transform: translateY(-3px);
        box-shadow: 0 10px 24px rgba(15, 23, 42, .075);
    }

    .transaksi-page .kpi-icon-box {
        display: inline-flex;
        width: 43px;
        height: 43px;
        align-items: center;
        justify-content: center;
        border-radius: 12px;
        font-size: 1.15rem;
    }

    .transaksi-page .kpi-label {
        margin-bottom: .45rem;
        color: #64748b;
        font-size: .7rem;
        font-weight: 750;
        letter-spacing: .065em;
    }

    .transaksi-page .kpi-value {
        color: var(--trx-text);
        font-size: clamp(1.55rem, 2vw, 1.9rem);
        font-weight: 780;
        letter-spacing: -.045em;
        line-height: 1.2;
    }

    .transaksi-page .kpi-sub {
        color: #94a3b8;
        font-size: .78rem;
    }

    .transaksi-page .module-card {
        padding: clamp(1.5rem, 4vw, 3rem);
        border: 1px solid var(--trx-border);
        border-radius: 18px;
        background: #fff;
        box-shadow: 0 5px 22px rgba(15, 23, 42, .045);
    }

    .transaksi-page .module-icon {
        display: inline-flex;
        width: 68px;
        height: 68px;
        align-items: center;
        justify-content: center;
        border-radius: 20px;
        font-size: 1.8rem;
    }

    .transaksi-page .module-description {
        max-width: 650px;
        margin: 0 auto 1.5rem;
        color: var(--trx-muted);
        font-size: .92rem;
        line-height: 1.75;
    }

    .transaksi-page .module-actions {
        display: flex;
        flex-wrap: wrap;
        justify-content: center;
        gap: .65rem;
    }

    .transaksi-page .module-actions .btn {
        padding: .7rem 1rem;
        border-radius: 10px;
        font-weight: 650;
    }

    .transaksi-page .table thead th {
        border-bottom: 1px solid #e2e8f0;
        color: #64748b;
        font-size: .72rem;
        font-weight: 700;
        letter-spacing: .5px;
        text-transform: uppercase;
    }

    .transaksi-page .badge-sumber-admin {
        border: 1px solid #bfdbfe;
        background: #eff6ff;
        color: #1d4ed8;
        font-size: .68rem;
        font-weight: 600;
    }

    .transaksi-page .badge-sumber-pelanggan {
        border: 1px solid #e9d5ff;
        background: #faf5ff;
        color: #7e22ce;
        font-size: .68rem;
        font-weight: 600;
    }

    /* ── Anti-Overflow & Containment Safeguards ── */
    .tera-card {
        background: #ffffff;
        border: 1px solid var(--trx-border, #e8edf4);
        border-radius: 16px;
        box-shadow: 0 4px 20px rgba(15, 23, 42, 0.04);
        overflow: hidden;
        max-width: 100%;
        min-width: 0;
    }

    .table-responsive {
        width: 100%;
        max-width: 100%;
        overflow-x: auto !important;
        -webkit-overflow-scrolling: touch;
        scrollbar-width: thin;
        scrollbar-color: #cbd5e1 #f8fafc;
    }

    .table-responsive::-webkit-scrollbar {
        height: 6px;
    }

    .table-responsive::-webkit-scrollbar-track {
        background: #f8fafc;
    }

    .table-responsive::-webkit-scrollbar-thumb {
        background: #cbd5e1;
        border-radius: 4px;
    }

    .table-responsive::-webkit-scrollbar-thumb:hover {
        background: #94a3b8;
    }

    .transaksi-page table.table {
        width: 100%;
        margin-bottom: 0;
    }

    .transaksi-page table.table th,
    .transaksi-page table.table td {
        vertical-align: middle;
    }

    .cell-truncate {
        white-space: nowrap;
        overflow: hidden;
        text-overflow: ellipsis;
    }

    .cell-break {
        overflow-wrap: break-word;
        word-break: break-word;
        word-wrap: break-word;
    }

    @media (max-width: 767.98px) {
        .transaksi-page .page-header {
            align-items: stretch;
            flex-direction: column;
        }

        .transaksi-page .btn-create {
            width: 100%;
            justify-content: center;
        }

        .transaksi-tabs .nav-link {
            padding: .65rem .8rem;
            font-size: .8rem;
        }

        .transaksi-page .module-actions {
            flex-direction: column;
        }

        .transaksi-page .module-actions .btn {
            width: 100%;
        }
    }
</style>
@endpush

@section('content')
@php
    $currentFilter = $statusFilter ?? ($currentFilter ?? 'Semua');
    $currentTab = $currentTab ?? 'sewa';
@endphp

<div class="container-fluid px-0 transaksi-page">

    <div class="d-flex flex-column flex-md-row justify-content-between align-items-start align-items-md-center gap-3 mb-4">
        <div class="min-w-0">
            <h1 class="h3 fw-bold text-dark mb-1 d-flex align-items-center flex-wrap gap-2">
                <span>Transaksi PT Utama Telekomindo</span>
                <span class="badge bg-primary-subtle text-primary border border-primary-subtle rounded-pill fs-6 px-3 py-1">B2B Portal</span>
            </h1>
            <p class="text-secondary small mb-0">
                Pusat kendali transaksi komersial B2B: Sewa Perangkat (Rental 1–5 thn), Penjualan Lepas, dan Skema Kredit Korporat.
            </p>
        </div>

        <a href="{{ route('admin.transaksi.create') }}"
           class="btn btn-primary fw-semibold px-3 py-2 rounded-3 shadow-sm d-inline-flex align-items-center gap-2 transaksi-create-btn flex-shrink-0"
           style="font-size: 0.875rem;">
            <i class="bi bi-plus-circle-fill"></i>
            <span>Buat Transaksi Baru</span>
        </a>
    </div>

    <!-- Main Navigation Segmented Tabs (Full-Width Desktop, Swipeable Slider Mobile) -->
    <div class="mb-4 transaksi-nav-section" id="transaksiNavSection">
        <div class="transaksi-nav-wrapper shadow-xs" id="transaksiNavWrapper">
            <div class="transaksi-main-nav" id="transaksiMainNav" role="tablist" aria-label="Kategori Modul Transaksi">
                <a href="{{ route('admin.transaksi.index', ['tab' => 'sewa', 'status' => $currentFilter, 'search' => $search]) }}"
                   class="nav-tab-pill {{ $currentTab === 'sewa' ? 'active' : '' }}"
                   draggable="false"
                   aria-current="{{ $currentTab === 'sewa' ? 'page' : 'false' }}">
                    <span class="nav-tab-main">
                        <i class="bi bi-arrow-repeat fs-6"></i>
                        <span class="nav-tab-label">Sewa (Rental B2B)</span>
                    </span>
                    <span class="nav-tab-badges">
                        <span class="badge {{ $currentTab === 'sewa' ? 'bg-white text-primary' : 'bg-primary text-white' }} rounded-pill">
                            {{ $totalKontrak }} Kontrak
                        </span>
                        @if(($permintaanBaru ?? 0) > 0)
                            <span class="badge bg-danger rounded-pill">{{ $permintaanBaru }} Baru</span>
                        @endif
                    </span>
                </a>

                <a href="{{ route('admin.transaksi.index', ['tab' => 'jual_lepas', 'status' => $currentFilter, 'search' => $search]) }}"
                   class="nav-tab-pill {{ $currentTab === 'jual_lepas' ? 'active' : '' }}"
                   draggable="false"
                   aria-current="{{ $currentTab === 'jual_lepas' ? 'page' : 'false' }}">
                    <span class="nav-tab-main">
                        <i class="bi bi-bag-check-fill fs-6"></i>
                        <span class="nav-tab-label">Jual Lepas (Outright)</span>
                    </span>
                    <span class="nav-tab-badges">
                        <span class="badge {{ $currentTab === 'jual_lepas' ? 'bg-white text-primary' : 'bg-secondary text-white' }} rounded-pill">
                            {{ $totalJualLepas }} Unit
                        </span>
                    </span>
                </a>

                <a href="{{ route('admin.transaksi.index', ['tab' => 'sla']) }}"
                   class="nav-tab-pill {{ $currentTab === 'sla' ? 'active' : '' }}"
                   draggable="false"
                   aria-current="{{ $currentTab === 'sla' ? 'page' : 'false' }}">
                    <span class="nav-tab-main">
                        <i class="bi bi-shield-check fs-6"></i>
                        <span class="nav-tab-label">Monitoring SLA</span>
                    </span>
                    <span class="nav-tab-badges">
                        <span class="badge {{ $currentTab === 'sla' ? 'bg-white text-primary' : 'bg-primary text-white' }} rounded-pill">
                            SLA {{ $slaMetrics['compliance_persen'] ?? 100 }}%
                        </span>
                        @if(($slaMetrics['aktif'] ?? 0) > 0)
                            <span class="badge bg-danger rounded-pill">{{ $slaMetrics['aktif'] }} Aktif</span>
                        @endif
                    </span>
                </a>
            </div>
        </div>
        <div class="transaksi-nav-hint" aria-hidden="true">
            <i class="bi bi-arrow-left-right"></i>
            <span>Geser untuk melihat semua tab</span>
        </div>
    </div>

    @if($currentTab === 'jual_lepas')
        {{-- ── 4 KPI Metrik Jual Lepas (Harmonisasi Dashboard/Kelola Unit) ── --}}
        <section aria-label="Metrik Jual Lepas" class="row g-3 mb-4">
            <div class="col-12 col-sm-6 col-xl-3">
                <a href="{{ route('admin.transaksi.index', ['tab' => 'jual_lepas', 'status' => 'Semua']) }}#sectionDaftarJualLepas" class="card h-100 kpi-card-blue-solid shadow-sm text-decoration-none">
                    <div class="card-body p-4 d-flex flex-column justify-content-between">
                        <div class="d-flex justify-content-between align-items-start mb-3">
                            <span class="kpi-icon-blue-solid">
                                <i class="bi bi-bag-check-fill"></i>
                            </span>
                            <span class="kpi-badge-blue-solid">
                                Total
                            </span>
                        </div>
                        <div>
                            <h2 class="small text-body-secondary fw-semibold mb-1">Total Transaksi</h2>
                            <p class="h3 fw-bold text-dark mb-1">{{ number_format($totalJualLepas) }}</p>
                            <small class="text-secondary fw-medium d-inline-flex align-items-center" style="font-size: 0.75rem;">
                                <i class="bi bi-box-seam me-1"></i>Seluruh penjualan outright
                            </small>
                        </div>
                    </div>
                </a>
            </div>

            <div class="col-12 col-sm-6 col-xl-3">
                <a href="{{ route('admin.transaksi.index', ['tab' => 'jual_lepas', 'status' => 'Aktif']) }}#sectionDaftarJualLepas" class="card h-100 kpi-card-blue-solid shadow-sm text-decoration-none">
                    <div class="card-body p-4 d-flex flex-column justify-content-between">
                        <div class="d-flex justify-content-between align-items-start mb-3">
                            <span class="kpi-icon-blue-solid">
                                <i class="bi bi-check-circle-fill"></i>
                            </span>
                            <span class="kpi-badge-blue-solid">
                                Lunas
                            </span>
                        </div>
                        <div>
                            <h2 class="small text-body-secondary fw-semibold mb-1">Transaksi Lunas</h2>
                            <p class="h3 fw-bold text-dark mb-1">{{ number_format($jualLunas) }}</p>
                            <small class="text-secondary fw-medium d-inline-flex align-items-center" style="font-size: 0.75rem;">
                                <i class="bi bi-check2-all me-1"></i>Pembayaran diterima penuh
                            </small>
                        </div>
                    </div>
                </a>
            </div>

            <div class="col-12 col-sm-6 col-xl-3">
                <a href="{{ route('admin.transaksi.index', ['tab' => 'jual_lepas', 'status' => 'Menunggu']) }}#sectionDaftarJualLepas" class="card h-100 kpi-card-blue-solid shadow-sm text-decoration-none">
                    <div class="card-body p-4 d-flex flex-column justify-content-between">
                        <div class="d-flex justify-content-between align-items-start mb-3">
                            <span class="kpi-icon-blue-solid">
                                <i class="bi bi-hourglass-split"></i>
                            </span>
                            <span class="kpi-badge-blue-solid">
                                Pending
                            </span>
                        </div>
                        <div>
                            <h2 class="small text-body-secondary fw-semibold mb-1">Menunggu Pembayaran</h2>
                            <p class="h3 fw-bold text-dark mb-1">{{ number_format($jualMenunggu) }}</p>
                            <small class="text-secondary fw-medium d-inline-flex align-items-center" style="font-size: 0.75rem;">
                                <i class="bi bi-clock-history me-1"></i>Perlu konfirmasi transfer
                            </small>
                        </div>
                    </div>
                </a>
            </div>

            <div class="col-12 col-sm-6 col-xl-3">
                <a href="#sectionDaftarJualLepas" class="card h-100 kpi-card-blue-solid shadow-sm text-decoration-none">
                    <div class="card-body p-4 d-flex flex-column justify-content-between">
                        <div class="d-flex justify-content-between align-items-start mb-3">
                            <span class="kpi-icon-blue-solid">
                                <i class="bi bi-cash-stack"></i>
                            </span>
                            <span class="kpi-badge-blue-solid">
                                Total Nilai
                            </span>
                        </div>
                        <div>
                            <h2 class="small text-body-secondary fw-semibold mb-1">Total Nilai Jual Lepas</h2>
                            <p class="h3 fw-bold text-dark mb-1" title="Rp {{ number_format($totalNilaiJualLepas ?? 0, 0, ',', '.') }}">
                                {{ \App\Helpers\CurrencyHelper::formatRingkas($totalNilaiJualLepas ?? 0) }}
                            </p>
                            <small class="text-secondary fw-medium d-inline-flex align-items-center" style="font-size: 0.75rem;">
                                <i class="bi bi-graph-up-arrow me-1"></i>Rp {{ number_format($totalNilaiJualLepas ?? 0, 0, ',', '.') }}
                            </small>
                        </div>
                    </div>
                </a>
            </div>
        </section>

        {{-- ── Tabel Jual Lepas (Spaced Floating Card Rows) ── --}}
        <div id="sectionDaftarJualLepas" class="card border-0 bg-white rounded-4 shadow-sm overflow-hidden mb-4">
            <div class="p-3 p-md-4 border-bottom d-flex flex-column flex-lg-row justify-content-between align-items-lg-center gap-3">
                <div class="d-flex align-items-center gap-2 flex-wrap">
                    <h5 class="fw-bold text-dark mb-0 d-flex align-items-center flex-wrap gap-2">
                        <i class="bi bi-bag-check-fill text-primary"></i>
                        <span>Daftar Transaksi Jual Lepas (Outright Sale)</span>
                        <span class="badge bg-primary rounded-pill px-2">{{ $transaksi->total() }}</span>
                    </h5>
                </div>
            </div>

            <!-- Toolbar Filter Status & Search -->
            <div class="p-3 border-bottom d-flex flex-column flex-lg-row justify-content-between align-items-lg-center gap-2 bg-body-tertiary">
                <div class="d-flex align-items-center gap-2 flex-wrap">
                    <span class="fw-semibold text-muted small me-2 d-none d-sm-inline">Filter Status:</span>
                    @foreach(['Semua', 'Aktif', 'Menunggu', 'Berakhir', 'Dibatalkan'] as $st)
                        <a href="{{ route('admin.transaksi.index', ['tab' => 'jual_lepas', 'status' => $st, 'search' => $search]) }}"
                           class="category-tab-btn {{ $currentFilter === $st ? 'active' : '' }}">
                            <span>{{ $st }}</span>
                        </a>
                    @endforeach
                </div>
                <form action="{{ route('admin.transaksi.index') }}" method="GET" class="transaksi-search-form">
                    <input type="hidden" name="tab" value="jual_lepas">
                    @if($currentFilter !== 'Semua')<input type="hidden" name="status" value="{{ $currentFilter }}">@endif
                    <div class="transaksi-search-input-wrap">
                        <i class="bi bi-search position-absolute top-50 start-0 translate-middle-y ms-3 text-secondary" style="font-size: 0.85rem;"></i>
                        <input type="text" name="search" class="form-control rounded-3 ps-5 transaksi-search-input" placeholder="Cari No Transaksi, PT..." value="{{ $search }}">
                    </div>
                    <button type="submit" class="btn btn-primary rounded-3 px-3 fw-semibold flex-shrink-0" style="height: 38px; font-size: 0.84rem;">Cari</button>
                    @if($search)
                        <a href="{{ route('admin.transaksi.index', ['tab' => 'jual_lepas', 'status' => $currentFilter]) }}" class="btn btn-light border rounded-3 px-3 d-flex align-items-center flex-shrink-0" style="height: 38px;" title="Reset Pencarian">
                            <i class="bi bi-x fs-5"></i>
                        </a>
                    @endif
                </form>
            </div>

            <!-- Spaced Floating Rows Table Container -->
            <div class="pelanggan-table-container">
                <table class="pelanggan-table">
                    <thead>
                        <tr>
                            <th style="min-width: 140px;">No. Transaksi</th>
                            <th style="min-width: 220px; max-width: 280px;">Klien / Mitra PT</th>
                            <th style="min-width: 220px; max-width: 280px;">Judul Proyek</th>
                            <th style="min-width: 110px;" class="text-nowrap">Tgl. Transaksi</th>
                            <th style="min-width: 110px;" class="text-nowrap">Skema Bayar</th>
                            <th style="min-width: 130px;" class="text-end text-nowrap">Nilai Transaksi</th>
                            <th style="min-width: 90px;" class="text-nowrap">Status</th>
                            <th class="text-end text-nowrap" style="min-width: 160px;">Aksi</th>
                        </tr>
                    </thead>
                    <tbody>
                        @php
                            $avatarThemes = [
                                ['bg' => '#eff6ff', 'text' => '#1d4ed8'],
                                ['bg' => '#f0fdf4', 'text' => '#15803d'],
                                ['bg' => '#fefce8', 'text' => '#a16207'],
                                ['bg' => '#fdf2f8', 'text' => '#be185d'],
                                ['bg' => '#f5f3ff', 'text' => '#6d28d9'],
                                ['bg' => '#ecfeff', 'text' => '#0e7490'],
                            ];
                        @endphp
                        @forelse($transaksi as $index => $k)
                            @php
                                $p = $k->pelanggan;
                                $inisial = '';
                                if ($p) {
                                    $words = preg_split('/\s+/', trim($p->nama_perusahaan));
                                    $inisial = strtoupper(substr($words[0] ?? 'K', 0, 1) . substr($words[1] ?? '', 0, 1));
                                } else {
                                    $inisial = 'PT';
                                }
                                $theme = $avatarThemes[$index % count($avatarThemes)];
                            @endphp
                            <tr>
                                <td class="text-nowrap">
                                    <div class="fw-bold font-monospace text-primary" style="font-size: 0.88rem;">{{ $k->nomor_kontrak }}</div>
                                    <small class="text-muted">{{ $k->created_at->format('d/m/Y') }}</small>
                                </td>
                                <td style="min-width: 220px; max-width: 280px;">
                                    <div class="d-flex align-items-center gap-2">
                                        <div class="rounded-3 d-flex align-items-center justify-content-center fw-bold flex-shrink-0 shadow-xs" 
                                             style="width: 38px; height: 38px; background-color: {{ $theme['bg'] }}; color: {{ $theme['text'] }}; font-size: 0.85rem; border: 1px solid rgba(0,0,0,0.05);">
                                            {{ $inisial }}
                                        </div>
                                        <div style="min-width: 0; overflow: hidden;" class="flex-grow-1">
                                            <div class="fw-semibold text-dark text-truncate" title="{{ $p->nama_perusahaan ?? '—' }}">
                                                {{ $p->nama_perusahaan ?? '—' }}
                                            </div>
                                            <small class="text-muted d-block text-truncate" style="max-width: 220px;" title="PIC: {{ $p->pic_nama ?? '—' }}">
                                                <i class="bi bi-person me-1"></i>PIC: {{ $p->pic_nama ?? '—' }}
                                            </small>
                                        </div>
                                    </div>
                                </td>
                                <td style="min-width: 220px; max-width: 280px;">
                                    <div class="fw-semibold text-dark text-truncate" style="font-size: 0.84rem;" title="{{ $k->judul_proyek }}">
                                        {{ Str::limit($k->judul_proyek, 40) }}
                                    </div>
                                    @if($k->lokasi_site)
                                        <small class="text-muted d-block text-truncate mt-1" style="max-width: 250px;" title="{{ $k->lokasi_site }}">
                                            <i class="bi bi-geo-alt-fill text-danger me-1 flex-shrink-0"></i>{{ Str::limit($k->lokasi_site, 35) }}
                                        </small>
                                    @endif
                                </td>
                                <td class="text-nowrap">
                                    <span class="text-dark fw-medium">{{ $k->tgl_mulai ? \Carbon\Carbon::parse($k->tgl_mulai)->format('d/m/Y') : '—' }}</span>
                                </td>
                                <td class="text-nowrap">
                                    <span class="badge rounded-pill border text-secondary bg-light px-2 py-1" style="font-size: 0.72rem;">
                                        {{ $k->skema_pembayaran ?: 'Cash 100%' }}
                                    </span>
                                </td>
                                <td class="text-end text-nowrap">
                                    <div class="nilai-kontrak-cell">Rp {{ number_format($k->nilai_kontrak, 0, ',', '.') }}</div>
                                    <small class="text-muted">{{ $k->unit_terpasang }} Unit</small>
                                </td>
                                <td class="text-nowrap">
                                    @php
                                        $stCls = match($k->status_kontrak) {
                                            'Aktif'      => 'badge-kontrak-aktif',
                                            'Menunggu'   => 'badge-kontrak-menunggu',
                                            'Berakhir'   => 'badge-kontrak-berakhir',
                                            'Dibatalkan' => 'badge-kontrak-dibatalkan',
                                            default      => 'badge-kontrak-berakhir'
                                        };
                                    @endphp
                                    <span class="{{ $stCls }}">{{ $k->status_kontrak }}</span>
                                </td>
                                <td class="text-end text-nowrap" style="min-width: 160px;">
                                    <div class="d-inline-flex gap-1 justify-content-end align-items-center">
                                        <!-- Kelola Proyek 8 Tab -->
                                        <a href="{{ route('admin.proyek.detail', $k->id_request ?: $k->id_kontrak) }}" 
                                           class="action-btn action-btn-project" 
                                           title="Kelola Alur Proyek Lengkap (8 Tab)">
                                            <i class="bi bi-kanban-fill"></i>
                                        </a>
                                        <!-- Detail Modal -->
                                        <button type="button" class="action-btn action-btn-detail" 
                                                title="Buka Ringkasan Transaksi"
                                                onclick="openDetailModal({{ $k->id_kontrak }})">
                                            <i class="bi bi-eye-fill"></i>
                                        </button>
                                        <!-- Kelola Invoice -->
                                        <button type="button" class="action-btn action-btn-invoice" 
                                                title="Kelola Tagihan & Invoice"
                                                onclick="openInvoiceModal({{ $k->id_kontrak }})">
                                            <i class="bi bi-receipt"></i>
                                        </button>
                                        <!-- Edit Transaksi -->
                                        <button type="button" class="action-btn action-btn-edit" 
                                                title="Ubah Rincian Transaksi"
                                                onclick="openEditKontrak({{ json_encode($k) }})">
                                            <i class="bi bi-pencil-fill"></i>
                                        </button>
                                        <!-- Hapus Transaksi -->
                                        <button type="button" class="action-btn action-btn-delete" 
                                                title="Hapus Transaksi"
                                                onclick="confirmDeleteKontrak({{ $k->id_kontrak }}, '{{ $k->nomor_kontrak }}')">
                                            <i class="bi bi-trash3-fill"></i>
                                        </button>
                                    </div>
                                </td>
                            </tr>
                        @empty
                            <tr>
                                <td colspan="8" class="text-center py-5 text-muted bg-white" style="border-radius: 12px; border: 1px dashed #cbd5e1 !important;">
                                    <i class="bi bi-bag-x fs-1 d-block mb-2 text-secondary opacity-50"></i>
                                    <div class="fw-bold fs-6 text-dark mb-1">Belum ada transaksi jual lepas</div>
                                    <p class="small text-secondary mb-0">Gunakan tombol Buat Transaksi Baru di atas untuk membuat transaksi baru.</p>
                                </td>
                            </tr>
                        @endforelse
                    </tbody>
                </table>
            </div>

            <!-- Footer Pagination Jual Lepas -->
            <div class="card-footer bg-white border-top border-light-subtle p-3 px-4">
                {{ $transaksi->links('partials.admin-pagination', ['label' => 'transaksi jual lepas', 'perPageParam' => 'per_page_kontrak']) }}
            </div>
        </div>

    @elseif($currentTab === 'sla')
        {{-- ── Monitoring SLA (Terintegrasi di Transaksi Sewa) ── --}}
        <div class="d-flex flex-column flex-md-row justify-content-between align-items-start align-items-md-center gap-3 mb-4">
            <div class="min-w-0">
                <h2 class="h5 fw-bold text-dark mb-1">Monitoring SLA</h2>
                <p class="text-body-secondary small mb-0">
                    Service Level Agreement yang terhubung antara Portal Klien, kontrak sewa, dan Tim Teknis PT Utama Telekomindo.
                </p>
            </div>
            <div class="d-flex flex-row align-items-center gap-2 flex-wrap flex-md-nowrap flex-shrink-0 sla-header-actions">
                <form action="{{ route('admin.sla.sync') }}" method="POST" class="m-0 flex-shrink-0">
                    @csrf
                    <button type="submit" class="btn btn-outline-primary btn-sm rounded-3 px-3 py-2 fw-semibold d-inline-flex align-items-center justify-content-center gap-2 text-nowrap">
                        <i class="bi bi-arrow-repeat"></i>
                        <span>Sinkronisasi SLA</span>
                    </button>
                </form>
                <button type="button" class="btn btn-primary btn-sm rounded-3 px-3 py-2 fw-semibold shadow-sm d-inline-flex align-items-center justify-content-center gap-2 text-nowrap flex-shrink-0" data-bs-toggle="modal" data-bs-target="#modalBuatSlaAdmin">
                    <i class="bi bi-plus-circle-fill"></i>
                    <span>Catat Tiket SLA</span>
                </button>
            </div>
        </div>

        <!-- 4 KPI Cards SLA -->
        <section class="row g-3 mb-4" aria-label="Ringkasan SLA">
            <div class="col-12 col-sm-6 col-xl-3">
                <a href="#sectionDaftarTiketSla" class="card h-100 kpi-card-blue-solid shadow-sm text-decoration-none">
                    <div class="card-body p-4 d-flex flex-column justify-content-between">
                        <div class="d-flex justify-content-between align-items-start mb-3">
                            <span class="kpi-icon-blue-solid"><i class="bi bi-headset"></i></span>
                            <span class="kpi-badge-blue-solid">{{ $slaMetrics['aktif'] }} Aktif</span>
                        </div>
                        <div>
                            <h2 class="small text-body-secondary fw-semibold mb-1">Total Tiket SLA</h2>
                            <p class="h3 fw-bold text-dark mb-1">{{ number_format($slaMetrics['total']) }}</p>
                            <small class="text-secondary fw-medium d-inline-flex align-items-center" style="font-size: 0.75rem;">
                                <i class="bi bi-check2-circle me-1"></i>{{ $slaMetrics['selesai'] }} tiket terselesaikan
                            </small>
                        </div>
                    </div>
                </a>
            </div>

            <div class="col-12 col-sm-6 col-xl-3">
                <a href="#sectionDaftarTiketSla" class="card h-100 kpi-card-blue-solid shadow-sm text-decoration-none">
                    <div class="card-body p-4 d-flex flex-column justify-content-between">
                        <div class="d-flex justify-content-between align-items-start mb-3">
                            <span class="kpi-icon-blue-solid"><i class="bi bi-shield-check"></i></span>
                            <span class="kpi-badge-blue-solid">Uptime {{ $slaMetrics['uptime_persen'] }}%</span>
                        </div>
                        <div>
                            <h2 class="small text-body-secondary fw-semibold mb-1">Kepatuhan SLA</h2>
                            <p class="h3 fw-bold text-dark mb-1">{{ $slaMetrics['compliance_persen'] }}%</p>
                            <small class="text-secondary fw-medium d-inline-flex align-items-center" style="font-size: 0.75rem;">
                                <i class="bi bi-graph-up me-1"></i>Rasio penanganan tepat waktu
                            </small>
                        </div>
                    </div>
                </a>
            </div>

            <div class="col-12 col-sm-6 col-xl-3">
                <a href="{{ route('admin.transaksi.index', ['tab' => 'sla', 'sla_status' => 'Breach']) }}#sectionDaftarTiketSla" class="card h-100 kpi-card-blue-solid shadow-sm text-decoration-none">
                    <div class="card-body p-4 d-flex flex-column justify-content-between">
                        <div class="d-flex justify-content-between align-items-start mb-3">
                            <span class="kpi-icon-blue-solid" style="background-color: {{ $slaMetrics['terlewat'] > 0 ? '#dc2626' : '#2563eb' }} !important;">
                                <i class="bi bi-exclamation-circle-fill"></i>
                            </span>
                            <span class="kpi-badge-blue-solid">{{ $slaMetrics['mendekati_batas'] }} Waspada</span>
                        </div>
                        <div>
                            <h2 class="small text-body-secondary fw-semibold mb-1">Eskalasi / Breach</h2>
                            <p class="h3 fw-bold text-dark mb-1">{{ number_format($slaMetrics['terlewat']) }}</p>
                            <small class="text-secondary fw-medium d-inline-flex align-items-center" style="font-size: 0.75rem;">
                                <i class="bi bi-lightning-charge me-1"></i>Pemantauan eskalasi kontrak
                            </small>
                        </div>
                    </div>
                </a>
            </div>

            <div class="col-12 col-sm-6 col-xl-3">
                <a href="#sectionBiayaSlaKontrak" class="card h-100 kpi-card-blue-solid shadow-sm text-decoration-none">
                    <div class="card-body p-4 d-flex flex-column justify-content-between">
                        <div class="d-flex justify-content-between align-items-start mb-3">
                            <span class="kpi-icon-blue-solid" style="background-color: {{ ($totalPotonganSlaBulanan ?? 0) > 0 ? '#dc2626' : '#2563eb' }} !important;">
                                <i class="bi bi-cash-coin"></i>
                            </span>
                            <span class="kpi-badge-blue-solid">{{ $slaKontrakList->count() }} Kontrak</span>
                        </div>
                        <div>
                            <h2 class="small text-body-secondary fw-semibold mb-1">Potongan Biaya SLA / Bln</h2>
                            <p class="h3 fw-bold text-dark mb-1" title="Rp {{ number_format($totalPotonganSlaBulanan ?? 0, 0, ',', '.') }}">
                                {{ ($totalPotonganSlaBulanan ?? 0) > 0 ? '-' . \App\Helpers\CurrencyHelper::formatRingkas($totalPotonganSlaBulanan) : 'Rp 0' }}
                            </p>
                            <small class="text-secondary fw-medium d-inline-flex align-items-center" style="font-size: 0.75rem;">
                                <i class="bi bi-calculator me-1"></i>Total kontrak: {{ ($totalPotonganSlaKontrak ?? 0) > 0 ? '-Rp ' . number_format($totalPotonganSlaKontrak, 0, ',', '.') : 'Rp 0 (100%)' }}
                            </small>
                        </div>
                    </div>
                </a>
            </div>
        </section>

        <!-- Perhitungan Biaya & Penalti SLA per Kontrak Aktif -->
        <section id="sectionBiayaSlaKontrak" class="card shadow-sm border rounded-3 overflow-hidden mb-4">
            <header class="card-header bg-white p-3 px-4 border-bottom d-flex flex-column flex-md-row justify-content-between align-items-md-center gap-2">
                <div>
                    <div class="d-flex align-items-center flex-wrap gap-2">
                        <h2 class="h6 fw-bold text-dark mb-0">Biaya &amp; Penalti SLA per Kontrak Aktif</h2>
                        <span class="badge bg-primary text-white rounded-pill px-2 py-1 fw-semibold" style="font-size: 0.72rem;">
                            {{ $slaKontrakList->count() }} Kontrak
                        </span>
                    </div>
                    <p class="text-body-secondary small mb-0 mt-1">
                        Sesuai ketentuan kontrak sewa PT Utama Telekomindo: batas toleransi downtime maksimal <strong>3%</strong> (standar kontrak default <strong>&ge; 97%</strong>). Nilai SLA &ge; standar kontrak (mis. 97,6%) <strong>tidak dikenakan denda</strong>; nilai di bawah standar kontrak (mis. 96% atau 95%) otomatis memotong biaya sewa sebesar <strong>(100% &minus; SLA)</strong> dan dapat dinilai langsung dari sisi klien.
                    </p>
                </div>
            </header>

            <div class="tera-table-container">
                <table class="table tera-floating-table align-middle mb-0">
                    <thead>
                        <tr>
                            <th class="ps-3">Kontrak &amp; Mitra</th>
                            <th>Sewa Dasar / Bln</th>
                            <th class="text-center">Persentase SLA</th>
                            <th>Potongan Biaya SLA</th>
                            <th>Sewa Efektif</th>
                            <th class="text-end pe-3">Aksi</th>
                        </tr>
                    </thead>
                    <tbody>
                        @forelse($slaKontrakList as $sk)
                            @php
                                $fin = $contractSlaFinancials[$sk->id_kontrak] ?? \App\Services\SlaAutomationService::getContractSlaFinancials($sk);
                                $slaBadgeCls = $fin['sla_persen'] < 95 ? 'bg-danger-subtle' : ($fin['sla_persen'] < 100 ? 'bg-warning-subtle' : 'bg-success-subtle');
                            @endphp
                            <tr>
                                <td class="ps-3">
                                    <div class="fw-bold font-monospace text-primary small">{{ $sk->nomor_kontrak }}</div>
                                    <div class="fw-semibold text-dark small mt-1">{{ $sk->pelanggan->nama_perusahaan ?? 'Mitra' }}</div>
                                    <div class="text-body-secondary" style="font-size: 0.72rem;">
                                        Durasi {{ $fin['durasi_bulan'] }} Bulan
                                    </div>
                                </td>
                                <td class="text-nowrap">
                                    <div class="fw-semibold text-dark small">Rp {{ number_format($fin['sewa_bulanan_dasar'], 0, ',', '.') }}</div>
                                    <div class="text-body-secondary" style="font-size: 0.72rem;">
                                        Kontrak: Rp {{ number_format($fin['nilai_kontrak_dasar'], 0, ',', '.') }}
                                    </div>
                                </td>
                                <td class="text-center text-nowrap">
                                    <span class="badge {{ !empty($fin['kena_denda']) ? 'bg-danger-subtle' : ($fin['sla_persen'] < 100 ? 'bg-info-subtle' : 'bg-success-subtle') }} rounded-pill fw-bold" style="font-size: 0.73rem;">
                                        SLA {{ number_format($fin['sla_persen'], 1) }}%
                                    </span>
                                    <div class="{{ !empty($fin['kena_denda']) ? 'text-danger fw-semibold' : 'text-body-secondary' }} mt-1" style="font-size: 0.71rem;">
                                        Target &ge; {{ number_format($fin['sla_target_persen'] ?? 97, 1) }}% &bull; {{ !empty($fin['kena_denda']) ? 'Denda -' . number_format($fin['penalti_persen'], 1) . '%' : 'Aman (0%)' }}
                                    </div>
                                    @if($sk->sla_evaluasi_klien_at)
                                        <div class="text-primary mt-0.5" style="font-size: 0.68rem;">
                                            <i class="bi bi-person-check me-0.5"></i>Dinilai klien {{ $sk->sla_evaluasi_klien_at->format('d/m H:i') }}
                                        </div>
                                    @endif
                                </td>
                                <td class="text-nowrap">
                                    @if($fin['potongan_bulanan'] > 0)
                                        <div class="fw-bold text-danger small">-Rp {{ number_format($fin['potongan_bulanan'], 0, ',', '.') }} / bln</div>
                                        <div class="text-danger" style="font-size: 0.72rem;">
                                            Total: -Rp {{ number_format($fin['potongan_total'], 0, ',', '.') }}
                                        </div>
                                    @else
                                        <div class="fw-semibold text-success small">Rp 0 / bln</div>
                                        <div class="text-body-secondary" style="font-size: 0.72rem;">Tidak ada penalti</div>
                                    @endif
                                </td>
                                <td class="text-nowrap">
                                    <div class="fw-bold text-primary small">Rp {{ number_format($fin['sewa_bulanan_efektif'], 0, ',', '.') }} / bln</div>
                                    <div class="text-body-secondary" style="font-size: 0.72rem;">
                                        Total: Rp {{ number_format($fin['nilai_kontrak_efektif'], 0, ',', '.') }}
                                    </div>
                                </td>
                                <td class="text-end pe-3 text-nowrap">
                                    <button type="button"
                                            class="btn btn-sm btn-outline-primary rounded-pill px-3 py-1 fw-semibold d-inline-flex align-items-center gap-1"
                                            style="font-size: 0.74rem;"
                                            data-bs-toggle="modal"
                                            data-bs-target="#modalAturSlaKontrak{{ $sk->id_kontrak }}">
                                        <i class="bi bi-sliders"></i>
                                        <span>Atur SLA %</span>
                                    </button>
                                </td>
                            </tr>
                        @empty
                            <tr>
                                <td colspan="6" class="text-center py-4 text-body-secondary small">
                                    Belum ada kontrak sewa aktif yang terhubung dengan perhitungan SLA.
                                </td>
                            </tr>
                        @endforelse
                    </tbody>
                </table>
            </div>
        </section>

        <!-- SLA Policies Grid -->
        <section id="sectionKebijakanSla" class="card shadow-sm border rounded-3 overflow-hidden mb-4">
            <header class="card-header bg-white p-3 px-4 border-bottom d-flex flex-column flex-md-row justify-content-between align-items-md-center gap-2">
                <div>
                    <h2 class="h6 fw-bold text-dark mb-0">Kebijakan &amp; Target SLA</h2>
                    <p class="text-body-secondary small mb-0 mt-1">
                        Perubahan target respon, batas waktu penyelesaian, dan jaminan tukar unit diterapkan ke perhitungan tenggat &amp; Portal Klien.
                    </p>
                </div>
            </header>
            <div class="card-body p-3 px-4 bg-light bg-opacity-50">
                <div class="row g-3">
                    @foreach($slaPolicies as $pol)
                        @php
                            $pBadge = match($pol->prioritas) {
                                'Kritis' => 'bg-danger-subtle',
                                'Tinggi' => 'bg-warning-subtle',
                                'Normal' => 'bg-primary-subtle',
                                default  => 'bg-secondary-subtle',
                            };
                        @endphp
                        <div class="col-12 col-md-6 col-xl-3">
                            <div class="bg-white border rounded-3 p-3 h-100 d-flex flex-column justify-content-between shadow-xs">
                                <div>
                                    <div class="d-flex justify-content-between align-items-center gap-2 mb-2">
                                        <span class="badge {{ $pBadge }} rounded-pill px-2 py-1 fw-bold" style="font-size: 0.72rem;">
                                            Prioritas {{ $pol->prioritas }}
                                        </span>
                                        <button type="button" class="btn btn-sm btn-light border rounded-2 px-2 py-1"
                                                style="font-size: 0.72rem;"
                                                data-bs-toggle="modal"
                                                data-bs-target="#modalEditPolicy{{ $pol->id_policy }}"
                                                title="Ubah Target SLA">
                                            <i class="bi bi-pencil-square text-primary"></i> Edit
                                        </button>
                                    </div>
                                    <div class="fw-bold text-dark small mb-1">{{ $pol->label_layanan }}</div>
                                    <p class="text-body-secondary mb-3" style="font-size: 0.74rem; line-height: 1.45;">
                                        {{ $pol->deskripsi }}
                                    </p>
                                </div>
                                <div class="border-top pt-2 d-flex flex-column gap-1" style="font-size: 0.75rem;">
                                    <div class="d-flex justify-content-between">
                                        <span class="text-body-secondary">Target Respon</span>
                                        <strong class="text-dark">&le; {{ $pol->target_respon_label }}</strong>
                                    </div>
                                    <div class="d-flex justify-content-between">
                                        <span class="text-body-secondary">Target Selesai</span>
                                        <strong class="text-primary">&le; {{ $pol->target_selesai_jam }} Jam</strong>
                                    </div>
                                    <div class="d-flex justify-content-between">
                                        <span class="text-body-secondary">Garansi Tukar Unit</span>
                                        <strong class="{{ $pol->auto_tukar_unit ? 'text-success' : 'text-secondary' }}">
                                            {{ $pol->auto_tukar_unit ? 'Otomatis 1x24 Jam' : 'Opsional' }}
                                        </strong>
                                    </div>
                                </div>
                            </div>
                        </div>
                    @endforeach
                </div>
            </div>
        </section>

        <!-- Live SLA Tickets Table -->
        <section id="sectionDaftarTiketSla" class="card shadow-sm border rounded-3 overflow-hidden mb-4">
            <header class="card-header bg-white p-3 px-4 border-bottom">
                <div class="d-flex flex-column flex-lg-row justify-content-between align-items-lg-center gap-3">
                    <div>
                        <div class="d-flex align-items-center flex-wrap gap-2">
                            <h2 class="h6 fw-bold text-dark mb-0">Daftar Tiket &amp; Monitoring SLA</h2>
                            <span class="badge bg-primary text-white rounded-pill px-2 py-1 fw-semibold" style="font-size: 0.72rem;">
                                {{ $slaTickets->count() }} Tiket
                            </span>
                        </div>
                        <p class="text-body-secondary small mb-0 mt-1">
                            Laporan gangguan klien &amp; permintaan tukar unit 1&times;24 jam dengan eskalasi dan countdown SLA otomatis.
                        </p>
                    </div>

                    <form action="{{ route('admin.transaksi.index') }}" method="GET" class="d-flex flex-wrap align-items-center gap-2 m-0 sla-filter-form">
                        <input type="hidden" name="tab" value="sla">
                        <select name="sla_status" class="form-select form-select-sm rounded-3" style="width: auto; min-width: 150px;" onchange="this.form.submit()">
                            @foreach(['Semua' => 'Semua Status', 'Aktif' => 'Tiket Aktif', 'Terbuka' => 'Terbuka', 'Direspon' => 'Direspon', 'Dalam Penanganan' => 'Dalam Penanganan', 'Penggantian Unit' => 'Penggantian Unit', 'Breach' => 'Lewat SLA / Breach', 'Selesai' => 'Selesai', 'Ditutup' => 'Ditutup'] as $val => $lbl)
                                <option value="{{ $val }}" {{ $slaStatusFilter === $val ? 'selected' : '' }}>{{ $lbl }}</option>
                            @endforeach
                        </select>
                        <select name="sla_prioritas" class="form-select form-select-sm rounded-3" style="width: auto; min-width: 135px;" onchange="this.form.submit()">
                            @foreach(['Semua' => 'Semua Prioritas', 'Kritis' => 'Kritis', 'Tinggi' => 'Tinggi', 'Normal' => 'Normal', 'Rendah' => 'Rendah'] as $val => $lbl)
                                <option value="{{ $val }}" {{ $slaPriorityFilter === $val ? 'selected' : '' }}>{{ $lbl }}</option>
                            @endforeach
                        </select>
                        <div class="input-group input-group-sm" style="width: 220px;">
                            <input type="text" name="search" value="{{ $slaSearch }}" class="form-control" placeholder="Cari tiket, mitra, kontrak...">
                            <button class="btn btn-primary" type="submit"><i class="bi bi-search"></i></button>
                        </div>
                        @if($slaStatusFilter !== 'Semua' || $slaPriorityFilter !== 'Semua' || $slaSearch !== '')
                            <a href="{{ route('admin.transaksi.index', ['tab' => 'sla']) }}" class="btn btn-sm btn-outline-danger rounded-3">Reset</a>
                        @endif
                    </form>
                </div>
            </header>

            <div class="tera-table-container">
                <table class="table tera-floating-table align-middle mb-0">
                    <thead>
                        <tr>
                            <th class="ps-3">No. Tiket &amp; Mitra</th>
                            <th>Gangguan &amp; Perangkat</th>
                            <th class="text-center">Prioritas</th>
                            <th>Target &amp; Status SLA</th>
                            <th>Biaya Penalti SLA</th>
                            <th class="text-center">Status</th>
                            <th class="text-end pe-3">Aksi</th>
                        </tr>
                    </thead>
                    <tbody>
                        @forelse($slaTickets as $t)
                            @php
                                $prioClass = match($t->prioritas) {
                                    'Kritis' => 'bg-danger-subtle',
                                    'Tinggi' => 'bg-warning-subtle',
                                    'Normal' => 'bg-primary-subtle',
                                    default  => 'bg-secondary-subtle',
                                };
                                $statClass = match($t->status) {
                                    'Selesai', 'Ditutup' => 'bg-success-subtle',
                                    'Penggantian Unit', 'Dalam Penanganan' => 'bg-primary-subtle',
                                    'Direspon' => 'bg-info-subtle',
                                    default => 'bg-warning-subtle',
                                };
                                $slaBadgeClass = $t->is_breached
                                    ? 'bg-danger-subtle'
                                    : ($t->is_at_risk ? 'bg-warning-subtle' : ($t->is_open ? 'bg-primary-subtle' : 'bg-success-subtle'));
                            @endphp
                            <tr>
                                <td class="ps-3">
                                    <div class="fw-bold font-monospace text-primary small">{{ $t->nomor_tiket }}</div>
                                    <div class="fw-semibold text-dark small mt-1">{{ $t->pelanggan->nama_perusahaan ?? 'Mitra' }}</div>
                                    <div class="text-body-secondary" style="font-size: 0.72rem;">
                                        {{ $t->kontrak ? 'Kontrak: ' . $t->kontrak->nomor_kontrak : 'Layanan Umum' }}
                                    </div>
                                </td>
                                <td>
                                    <div class="fw-bold text-dark small">{{ $t->judul }}</div>
                                    <div class="text-body-secondary mt-1" style="font-size: 0.74rem;">
                                        <span>{{ $t->kategori_gangguan }}</span>
                                        @if($t->unit)
                                            &bull; <strong>{{ $t->unit->nama_unit }}</strong> ({{ $t->jumlah_unit_terdampak }} unit)
                                        @endif
                                    </div>
                                    <div class="text-body-secondary" style="font-size: 0.72rem;">
                                        <i class="bi bi-geo-alt-fill me-1"></i>{{ $t->lokasi_site ?: 'Site Operasional' }}
                                        @if($t->butuh_tukar_unit)
                                            <span class="badge bg-warning-subtle rounded-pill ms-1" style="font-size: 0.65rem;">Tukar Unit</span>
                                        @endif
                                    </div>
                                </td>
                                <td class="text-center">
                                    <span class="badge {{ $prioClass }} rounded-pill" style="font-size: 0.72rem;">{{ $t->prioritas }}</span>
                                </td>
                                <td>
                                    <span class="badge {{ $slaBadgeClass }} rounded-pill mb-1" style="font-size: 0.71rem;">
                                        <i class="bi {{ $t->is_breached ? 'bi-exclamation-circle-fill' : ($t->is_open ? 'bi-clock-history' : 'bi-check-circle-fill') }}"></i>
                                        <span>{{ $t->sisa_waktu_label }}</span>
                                    </span>
                                    <div class="text-body-secondary" style="font-size: 0.72rem;">
                                        Batas: {{ $t->batas_selesai_at ? $t->batas_selesai_at->format('d M Y H:i') : '-' }}
                                    </div>
                                    @if($t->eskalasi_level > 0)
                                        <div class="text-danger fw-semibold" style="font-size: 0.7rem;">
                                            Eskalasi Level {{ $t->eskalasi_level }}
                                        </div>
                                    @endif
                                </td>
                                <td class="text-nowrap">
                                    @php
                                        $tCost = \App\Services\SlaAutomationService::getTicketSlaCostImpact($t);
                                    @endphp
                                    @if($tCost['applied'] && $tCost['potongan_bulanan'] > 0)
                                        <div class="fw-bold text-danger small">-Rp {{ number_format($tCost['potongan_bulanan'], 0, ',', '.') }}/bln</div>
                                        <div class="text-danger" style="font-size: 0.7rem;">Aktif (-{{ $tCost['bobot_persen'] }}% SLA)</div>
                                    @elseif($t->is_open && $tCost['potongan_bulanan'] > 0)
                                        <div class="fw-semibold text-dark small">Rp {{ number_format($tCost['potongan_bulanan'], 0, ',', '.') }}/bln</div>
                                        <div class="text-body-secondary" style="font-size: 0.7rem;">Potensi -{{ $tCost['bobot_persen'] }}% jika lewat</div>
                                    @else
                                        <div class="fw-semibold text-success small">Rp 0</div>
                                        <div class="text-body-secondary" style="font-size: 0.7rem;">Tepat waktu</div>
                                    @endif
                                </td>
                                <td class="text-center">
                                    <span class="badge {{ $statClass }} rounded-pill" style="font-size: 0.72rem;">{{ $t->status }}</span>
                                    @if($t->rating_klien)
                                        <div class="mt-1 fw-semibold" style="font-size: 0.7rem; color: #a16207;">
                                            <i class="bi bi-star-fill"></i> {{ $t->rating_klien }}/5
                                        </div>
                                    @endif
                                </td>
                                <td class="text-end pe-3">
                                    <div class="d-inline-flex align-items-center justify-content-end gap-2">
                                        <button type="button" class="action-btn action-btn-detail" data-bs-toggle="modal" data-bs-target="#modalKelolaSla{{ $t->id_sla }}" title="Tindak Lanjut & Log SLA">
                                            <i class="bi bi-tools"></i>
                                        </button>
                                        <form action="{{ route('admin.sla.destroy', $t->id_sla) }}" method="POST" class="m-0" onsubmit="return confirm('Hapus tiket SLA {{ $t->nomor_tiket }}?');">
                                            @csrf
                                            @method('DELETE')
                                            <button type="submit" class="action-btn action-btn-delete" title="Hapus Tiket">
                                                <i class="bi bi-trash-fill"></i>
                                            </button>
                                        </form>
                                    </div>
                                </td>
                            </tr>
                        @empty
                            <tr>
                                <td colspan="7" class="text-center py-5 text-body-secondary">
                                    <i class="bi bi-shield-check fs-2 d-block mb-2 opacity-50"></i>
                                    Belum ada tiket SLA. Laporan gangguan dari Klien atau Admin akan muncul otomatis di sini.
                                </td>
                            </tr>
                        @endforelse
                    </tbody>
                </table>
            </div>
        </section>

        @push('modals')
            {{-- ── Modal Atur Persentase & Biaya SLA per Kontrak (Rendered langsung di <body> agar bebas foster-parenting <table>) ── --}}
            @foreach($slaKontrakList as $sk)
                @php
                    $fin = $contractSlaFinancials[$sk->id_kontrak] ?? \App\Services\SlaAutomationService::getContractSlaFinancials($sk);
                @endphp
                <div class="modal fade" id="modalAturSlaKontrak{{ $sk->id_kontrak }}" tabindex="-1" aria-labelledby="modalAturSlaLabel{{ $sk->id_kontrak }}" aria-hidden="true">
                    <div class="modal-dialog modal-dialog-centered modal-dialog-scrollable">
                        <form action="{{ route('admin.sla.kontrak.update', $sk->id_kontrak) }}" method="POST" class="modal-content border-0 shadow-lg rounded-4 overflow-hidden">
                            @csrf
                            @method('PUT')
                            <div class="modal-header bg-white border-bottom px-4 py-3">
                                <div class="min-w-0">
                                    <h5 class="modal-title h6 fw-bold text-dark mb-0" id="modalAturSlaLabel{{ $sk->id_kontrak }}">Atur Persentase &amp; Biaya SLA Kontrak</h5>
                                    <small class="text-body-secondary font-monospace d-block text-truncate">{{ $sk->nomor_kontrak }} &bull; {{ $sk->pelanggan->nama_perusahaan ?? 'Mitra' }}</small>
                                </div>
                                <button type="button" class="btn-close shadow-none flex-shrink-0" data-bs-dismiss="modal" aria-label="Tutup"></button>
                            </div>
                            <div class="modal-body p-4">
                                <div class="row g-2 mb-3">
                                    <div class="col-6">
                                        <label class="form-label fw-semibold small" for="inputSlaTarget{{ $sk->id_kontrak }}">Standar Kontrak Min. (%)</label>
                                        <div class="input-group input-group-sm">
                                            <input type="number" id="inputSlaTarget{{ $sk->id_kontrak }}" name="sla_target_persen" step="0.1" min="80" max="100"
                                                   value="{{ number_format($fin['sla_target_persen'] ?? 97.0, 1, '.', '') }}"
                                                   class="form-control fw-bold"
                                                   oninput="previewSlaKontrak({{ $sk->id_kontrak }}, document.getElementById('inputSlaPersen{{ $sk->id_kontrak }}').value, {{ $fin['sewa_bulanan_dasar'] }}, {{ $fin['nilai_kontrak_dasar'] }}, this.value)">
                                            <span class="input-group-text bg-light fw-bold">%</span>
                                        </div>
                                        <div class="text-body-secondary mt-1" style="font-size: 0.69rem;">Default 97% (toleransi 3%).</div>
                                    </div>
                                    <div class="col-6">
                                        <label class="form-label fw-semibold small" for="inputSlaPersen{{ $sk->id_kontrak }}">SLA Aktual Kontrak (%) <span class="text-danger">*</span></label>
                                        <div class="input-group input-group-sm">
                                            <input type="number" id="inputSlaPersen{{ $sk->id_kontrak }}" name="sla_persen" step="0.1" min="50" max="100"
                                                   value="{{ $fin['sla_persen'] }}"
                                                   class="form-control fw-bold text-primary"
                                                   oninput="previewSlaKontrak({{ $sk->id_kontrak }}, this.value, {{ $fin['sewa_bulanan_dasar'] }}, {{ $fin['nilai_kontrak_dasar'] }}, document.getElementById('inputSlaTarget{{ $sk->id_kontrak }}').value)"
                                                   required>
                                            <span class="input-group-text bg-light fw-bold">%</span>
                                        </div>
                                        <div class="text-body-secondary mt-1" style="font-size: 0.69rem;">Kena denda bila &lt; standar kontrak.</div>
                                    </div>
                                </div>

                                <div class="p-3 rounded-3 bg-light border small mb-3">
                                    <div class="d-flex justify-content-between align-items-center gap-2 mb-1">
                                        <span class="text-secondary">Tarif Sewa Dasar / Bln:</span>
                                        <strong class="text-dark text-nowrap">Rp {{ number_format($fin['sewa_bulanan_dasar'], 0, ',', '.') }}</strong>
                                    </div>
                                    <div class="d-flex justify-content-between align-items-center gap-2 mb-1 text-danger">
                                        <span>Potongan Penalti SLA (<span id="prevPenaltiPct{{ $sk->id_kontrak }}">-{{ number_format($fin['penalti_persen'], 1) }}%</span>):</span>
                                        <strong class="text-nowrap" id="prevPotonganBln{{ $sk->id_kontrak }}">-Rp {{ number_format($fin['potongan_bulanan'], 0, ',', '.') }} / bln</strong>
                                    </div>
                                    <div class="d-flex justify-content-between align-items-center gap-2 pt-2 mt-2 border-top">
                                        <span class="fw-bold text-dark">Sewa Efektif / Bln:</span>
                                        <strong class="text-primary text-nowrap" id="prevEfektifBln{{ $sk->id_kontrak }}">Rp {{ number_format($fin['sewa_bulanan_efektif'], 0, ',', '.') }} / bln</strong>
                                    </div>
                                    <div class="d-flex justify-content-between align-items-center gap-2 mt-1">
                                        <span class="text-secondary">Total Nilai Kontrak Efektif:</span>
                                        <strong class="text-dark text-nowrap" id="prevEfektifTot{{ $sk->id_kontrak }}">Rp {{ number_format($fin['nilai_kontrak_efektif'], 0, ',', '.') }}</strong>
                                    </div>
                                </div>

                                <div class="mb-0">
                                    <label class="form-label fw-semibold small" for="inputSlaCatatan{{ $sk->id_kontrak }}">Catatan Evaluasi SLA (Opsional)</label>
                                    <input type="text" id="inputSlaCatatan{{ $sk->id_kontrak }}" name="catatan" class="form-control form-control-sm" maxlength="300" placeholder="Contoh: Laporan uptime site bulan ini 95%">
                                </div>
                            </div>
                            <div class="modal-footer bg-light border-top px-4 py-3 d-flex flex-wrap {{ $fin['is_manual'] ? 'justify-content-between' : 'justify-content-end' }} align-items-center gap-2">
                                @if($fin['is_manual'])
                                    <button type="submit" name="reset_auto" value="1" formnovalidate class="btn btn-sm btn-outline-secondary rounded-pill px-3 fw-semibold">
                                        Reset ke Tiket
                                    </button>
                                @endif
                                <div class="d-flex flex-wrap align-items-center justify-content-end gap-2">
                                    <button type="button" class="btn btn-sm btn-light border rounded-pill px-3" data-bs-dismiss="modal">Batal</button>
                                    <button type="submit" class="btn btn-sm btn-primary rounded-pill px-4 fw-semibold">Simpan &amp; Terapkan Biaya SLA</button>
                                </div>
                            </div>
                        </form>
                    </div>
                </div>
            @endforeach

            {{-- ── Modal Ubah Kebijakan SLA ── --}}
            @foreach($slaPolicies as $pol)
                <div class="modal fade" id="modalEditPolicy{{ $pol->id_policy }}" tabindex="-1" aria-hidden="true">
                    <div class="modal-dialog modal-dialog-centered modal-dialog-scrollable">
                        <form action="{{ route('admin.sla.policies.update', $pol->id_policy) }}" method="POST" class="modal-content rounded-4 overflow-hidden">
                            @csrf
                            @method('PUT')
                            <div class="modal-header bg-white border-bottom px-4 py-3">
                                <h5 class="modal-title h6 fw-bold text-dark mb-0">Ubah Kebijakan SLA — {{ $pol->prioritas }}</h5>
                                <button type="button" class="btn-close shadow-none" data-bs-dismiss="modal"></button>
                            </div>
                            <div class="modal-body p-4">
                                <div class="mb-3">
                                    <label class="form-label">Label Layanan SLA</label>
                                    <input type="text" name="label_layanan" class="form-control" value="{{ $pol->label_layanan }}" required maxlength="120">
                                </div>
                                <div class="row g-3 mb-3">
                                    <div class="col-12 col-sm-4">
                                        <label class="form-label">Respon (Menit)</label>
                                        <input type="number" name="target_respon_menit" class="form-control" value="{{ $pol->target_respon_menit }}" min="5" max="2880" required>
                                    </div>
                                    <div class="col-12 col-sm-4">
                                        <label class="form-label">Selesai (Jam)</label>
                                        <input type="number" name="target_selesai_jam" class="form-control" value="{{ $pol->target_selesai_jam }}" min="1" max="720" required>
                                    </div>
                                    <div class="col-12 col-sm-4">
                                        <label class="form-label">Uptime (%)</label>
                                        <input type="number" step="0.1" name="target_uptime_persen" class="form-control" value="{{ $pol->target_uptime_persen }}" min="80" max="100" required>
                                    </div>
                                </div>
                                <div class="form-check form-switch mb-3">
                                    <input class="form-check-input" type="checkbox" name="auto_tukar_unit" value="1" id="autoTukar{{ $pol->id_policy }}" {{ $pol->auto_tukar_unit ? 'checked' : '' }}>
                                    <label class="form-check-label small fw-semibold text-dark" for="autoTukar{{ $pol->id_policy }}">
                                        Aktifkan Garansi Tukar Unit Otomatis
                                    </label>
                                </div>
                                <div>
                                    <label class="form-label">Deskripsi Cakupan</label>
                                    <textarea name="deskripsi" class="form-control" rows="2" maxlength="500">{{ $pol->deskripsi }}</textarea>
                                </div>
                            </div>
                            <div class="modal-footer bg-light border-top px-4 py-3">
                                <button type="button" class="btn btn-sm btn-light border px-3" data-bs-dismiss="modal">Batal</button>
                                <button type="submit" class="btn btn-sm btn-primary px-4 fw-semibold">Simpan Kebijakan</button>
                            </div>
                        </form>
                    </div>
                </div>
            @endforeach

            {{-- ── Modal Tindak Lanjut & Timeline SLA ── --}}
            @foreach($slaTickets as $t)
                <div class="modal fade" id="modalKelolaSla{{ $t->id_sla }}" tabindex="-1" aria-hidden="true">
                    <div class="modal-dialog modal-lg modal-dialog-centered modal-dialog-scrollable">
                        <form action="{{ route('admin.sla.update', $t->id_sla) }}" method="POST" class="modal-content rounded-4 overflow-hidden">
                            @csrf
                            @method('PATCH')
                            <div class="modal-header bg-white border-bottom px-4 py-3">
                                <div class="min-w-0">
                                    <h5 class="modal-title h6 fw-bold text-dark mb-0">Tindak Lanjut Tiket {{ $t->nomor_tiket }}</h5>
                                    <small class="text-body-secondary d-block text-truncate">{{ $t->pelanggan->nama_perusahaan ?? 'Mitra' }} &bull; {{ $t->judul }}</small>
                                </div>
                                <button type="button" class="btn-close shadow-none flex-shrink-0" data-bs-dismiss="modal"></button>
                            </div>
                            <div class="modal-body p-4">
                                <div class="p-3 rounded-3 bg-light border mb-3 small">
                                    <div class="fw-bold text-dark mb-1">Deskripsi Laporan</div>
                                    <div class="text-secondary">{{ $t->deskripsi }}</div>
                                    <div class="d-flex flex-wrap gap-3 mt-2 pt-2 border-top text-body-secondary" style="font-size: 0.75rem;">
                                        <span><strong>Batas Respon:</strong> {{ $t->batas_respon_at?->format('d M Y H:i') ?: '-' }} ({{ $t->sla_respon_status }})</span>
                                        <span><strong>Batas Selesai:</strong> {{ $t->batas_selesai_at?->format('d M Y H:i') ?: '-' }} ({{ $t->sla_selesai_status }})</span>
                                    </div>
                                </div>

                                <div class="row g-3 mb-3">
                                    <div class="col-md-4">
                                        <label class="form-label">Status Penanganan</label>
                                        <select name="status" class="form-select" required>
                                            @foreach(['Terbuka', 'Direspon', 'Dalam Penanganan', 'Penggantian Unit', 'Selesai', 'Ditutup'] as $st)
                                                <option value="{{ $st }}" {{ $t->status === $st ? 'selected' : '' }}>{{ $st }}</option>
                                            @endforeach
                                        </select>
                                    </div>
                                    <div class="col-md-4">
                                        <label class="form-label">Prioritas SLA</label>
                                        <select name="prioritas" class="form-select">
                                            @foreach(['Kritis', 'Tinggi', 'Normal', 'Rendah'] as $pr)
                                                <option value="{{ $pr }}" {{ $t->prioritas === $pr ? 'selected' : '' }}>{{ $pr }}</option>
                                            @endforeach
                                        </select>
                                    </div>
                                    <div class="col-md-4">
                                        <label class="form-label">Evaluasi Kepatuhan SLA</label>
                                        <select name="sla_selesai_status" class="form-select">
                                            <option value="Otomatis" {{ $t->sla_selesai_status === 'Berjalan' || $t->sla_selesai_status === 'Mendekati Batas' ? 'selected' : '' }}>Sesuai Tenggat</option>
                                            <option value="Tepat Waktu" {{ $t->sla_selesai_status === 'Tepat Waktu' ? 'selected' : '' }}>Tepat Waktu (100%)</option>
                                            <option value="Terlewat" {{ $t->sla_selesai_status === 'Terlewat' ? 'selected' : '' }}>Terlewat / Breach (Potong Sewa)</option>
                                        </select>
                                    </div>
                                </div>
                                <div class="small text-body-secondary mb-3 px-2">
                                    <i class="bi bi-info-circle text-primary me-1"></i>
                                    Jika status SLA <strong>Terlewat (Breach)</strong>, persentase SLA kontrak berkurang sesuai bobot prioritas (Kritis -10%, Tinggi -5%, Normal -3%, Rendah -2%) dan harga sewa serta tagihan belum lunas otomatis disesuaikan.
                                </div>

                                <div class="mb-3">
                                    <label class="form-label">Tindakan Teknisi / Progres Lapangan</label>
                                    <textarea name="tindakan_teknisi" class="form-control" rows="2" placeholder="Contoh: Teknisi RF menuju site, uji daya TX/RX repeater...">{{ $t->tindakan_teknisi }}</textarea>
                                </div>

                                <div class="mb-3">
                                    <label class="form-label">Info Unit Pengganti (Jika Tukar Unit 1&times;24 Jam)</label>
                                    <input type="text" name="unit_pengganti_info" class="form-control" value="{{ $t->unit_pengganti_info }}" placeholder="Contoh: Motorola XiR P6620i SN-998821 terkalibrasi">
                                </div>

                                <div class="mb-4">
                                    <label class="form-label">Catatan Penyelesaian (Tampil ke Klien)</label>
                                    <textarea name="catatan_penyelesaian" class="form-control" rows="2" placeholder="Ringkasan akar masalah &amp; hasil uji komunikasi...">{{ $t->catatan_penyelesaian }}</textarea>
                                </div>

                                <div class="border-top pt-3">
                                    <div class="fw-bold text-dark small mb-2">Timeline &amp; Riwayat Penanganan</div>
                                    <div class="d-flex flex-column gap-2">
                                        @foreach($t->logs as $log)
                                            <div class="p-2 rounded-3 border bg-white" style="font-size: 0.76rem;">
                                                <div class="d-flex justify-content-between align-items-center flex-wrap gap-1 mb-1">
                                                    <span class="fw-bold text-dark">{{ $log->aksi }} <span class="text-body-secondary fw-normal">({{ $log->aktor_role }}: {{ $log->aktor_nama }})</span></span>
                                                    <span class="text-body-secondary">{{ $log->created_at?->format('d M Y H:i') }}</span>
                                                </div>
                                                <div class="text-secondary">{{ $log->keterangan }}</div>
                                            </div>
                                        @endforeach
                                    </div>
                                </div>
                            </div>
                            <div class="modal-footer bg-light border-top px-4 py-3">
                                <button type="button" class="btn btn-sm btn-light border px-3" data-bs-dismiss="modal">Tutup</button>
                                <button type="submit" class="btn btn-sm btn-primary px-4 fw-semibold">Simpan &amp; Sinkronkan ke Klien</button>
                            </div>
                        </form>
                    </div>
                </div>
            @endforeach

            {{-- ── Modal Catat Tiket SLA Baru (Admin) ── --}}
            <div class="modal fade" id="modalBuatSlaAdmin" tabindex="-1" aria-hidden="true">
                <div class="modal-dialog modal-lg modal-dialog-centered modal-dialog-scrollable">
                    <form action="{{ route('admin.sla.store') }}" method="POST" class="modal-content rounded-4 overflow-hidden">
                        @csrf
                        <div class="modal-header bg-white border-bottom px-4 py-3">
                            <h5 class="modal-title h6 fw-bold text-dark mb-0">Catat Tiket SLA Baru</h5>
                            <button type="button" class="btn-close shadow-none" data-bs-dismiss="modal"></button>
                        </div>
                        <div class="modal-body p-4">
                            <div class="row g-3 mb-3">
                                <div class="col-md-6">
                                    <label class="form-label">Mitra Perusahaan <span class="text-danger">*</span></label>
                                    <select name="id_pelanggan" class="form-select" required>
                                        <option value="">-- Pilih Mitra --</option>
                                        @foreach($availablePelanggan as $pl)
                                            <option value="{{ $pl->id_pelanggan }}">{{ $pl->nama_perusahaan }}</option>
                                        @endforeach
                                    </select>
                                </div>
                                <div class="col-md-6">
                                    <label class="form-label">Kontrak Sewa Terkait</label>
                                    <select name="id_kontrak" class="form-select">
                                        <option value="">-- Opsional / Umum --</option>
                                        @foreach($slaKontrakList as $k)
                                            <option value="{{ $k->id_kontrak }}">{{ $k->nomor_kontrak }} — {{ $k->pelanggan->nama_perusahaan ?? '' }}</option>
                                        @endforeach
                                    </select>
                                </div>
                            </div>

                            <div class="row g-3 mb-3">
                                <div class="col-md-6">
                                    <label class="form-label">Kategori Gangguan <span class="text-danger">*</span></label>
                                    <select name="kategori_gangguan" class="form-select" required>
                                        @foreach($slaKategoriList as $kat => $defPrio)
                                            <option value="{{ $kat }}">{{ $kat }} ({{ $defPrio }})</option>
                                        @endforeach
                                    </select>
                                </div>
                                <div class="col-md-3">
                                    <label class="form-label">Prioritas SLA <span class="text-danger">*</span></label>
                                    <select name="prioritas" class="form-select" required>
                                        <option value="Kritis">Kritis</option>
                                        <option value="Tinggi">Tinggi</option>
                                        <option value="Normal" selected>Normal</option>
                                        <option value="Rendah">Rendah</option>
                                    </select>
                                </div>
                                <div class="col-md-3">
                                    <label class="form-label">Jumlah Unit</label>
                                    <input type="number" name="jumlah_unit_terdampak" class="form-control" value="1" min="1">
                                </div>
                            </div>

                            <div class="row g-3 mb-3">
                                <div class="col-md-6">
                                    <label class="form-label">Perangkat Terdampak</label>
                                    <select name="id_unit" class="form-select">
                                        <option value="">-- Pilih Perangkat (Opsional) --</option>
                                        @foreach($availableUnits as $u)
                                            <option value="{{ $u->id_unit }}">[{{ $u->kode_unit }}] {{ $u->nama_unit }}</option>
                                        @endforeach
                                    </select>
                                </div>
                                <div class="col-md-6">
                                    <label class="form-label">Lokasi Site</label>
                                    <input type="text" name="lokasi_site" class="form-control" placeholder="Contoh: Site Mengoepeh / Bekasi">
                                </div>
                            </div>

                            <div class="mb-3">
                                <label class="form-label">Judul Laporan <span class="text-danger">*</span></label>
                                <input type="text" name="judul" class="form-control" required maxlength="160" placeholder="Contoh: Radio HT tidak menerima sinyal TX/RX">
                            </div>

                            <div class="mb-3">
                                <label class="form-label">Deskripsi Kronologi <span class="text-danger">*</span></label>
                                <textarea name="deskripsi" class="form-control" rows="3" required placeholder="Jelaskan detail gangguan dan kondisi perangkat..."></textarea>
                            </div>

                            <div class="form-check form-switch">
                                <input class="form-check-input" type="checkbox" name="butuh_tukar_unit" value="1" id="adminButuhTukar">
                                <label class="form-check-label small fw-semibold text-dark" for="adminButuhTukar">
                                    Membutuhkan Garansi Tukar Unit 1&times;24 Jam
                                </label>
                            </div>
                        </div>
                        <div class="modal-footer bg-light border-top px-4 py-3">
                            <button type="button" class="btn btn-sm btn-light border px-3" data-bs-dismiss="modal">Batal</button>
                            <button type="submit" class="btn btn-sm btn-primary px-4 fw-semibold">Simpan Tiket SLA</button>
                        </div>
                    </form>
                </div>
            </div>
        @endpush

    @else
        {{-- ── 4 KPI Metrik Sewa (Harmonisasi Dashboard/Kelola Unit) ── --}}
        <section aria-label="Metrik Kontrak Sewa" class="row g-3 mb-4">
            <div class="col-12 col-sm-6 col-xl-3">
                <a href="{{ route('admin.transaksi.index', ['tab' => 'sewa', 'status' => 'Semua']) }}#sectionDaftarKontrak" class="card h-100 kpi-card-blue-solid shadow-sm text-decoration-none">
                    <div class="card-body p-4 d-flex flex-column justify-content-between">
                        <div class="d-flex justify-content-between align-items-start mb-3">
                            <span class="kpi-icon-blue-solid">
                                <i class="bi bi-file-earmark-text-fill"></i>
                            </span>
                            <span class="kpi-badge-blue-solid">
                                Semua
                            </span>
                        </div>
                        <div>
                            <h2 class="small text-body-secondary fw-semibold mb-1">Total Kontrak Sewa</h2>
                            <p class="h3 fw-bold text-dark mb-1">{{ number_format($totalKontrak) }}</p>
                            <small class="text-secondary fw-medium d-inline-flex align-items-center" style="font-size: 0.75rem;">
                                <i class="bi bi-file-text me-1"></i>Seluruh perjanjian sewa
                            </small>
                        </div>
                    </div>
                </a>
            </div>

            <div class="col-12 col-sm-6 col-xl-3">
                <a href="{{ route('admin.transaksi.index', ['tab' => 'sewa', 'status' => 'Aktif']) }}#sectionDaftarKontrak" class="card h-100 kpi-card-blue-solid shadow-sm text-decoration-none">
                    <div class="card-body p-4 d-flex flex-column justify-content-between">
                        <div class="d-flex justify-content-between align-items-start mb-3">
                            <span class="kpi-icon-blue-solid">
                                <i class="bi bi-broadcast-pin"></i>
                            </span>
                            <span class="kpi-badge-blue-solid">
                                Operasional
                            </span>
                        </div>
                        <div>
                            <h2 class="small text-body-secondary fw-semibold mb-1">Kontrak Aktif</h2>
                            <p class="h3 fw-bold text-dark mb-1">{{ number_format($kontrakAktif) }}</p>
                            <small class="text-secondary fw-medium d-inline-flex align-items-center" style="font-size: 0.75rem;">
                                <i class="bi bi-shield-check me-1 text-primary"></i>SLA {{ $slaMetrics['compliance_persen'] ?? 100 }}% &bull; Uptime {{ $slaMetrics['uptime_persen'] ?? 100 }}%
                            </small>
                        </div>
                    </div>
                </a>
            </div>

            <div class="col-12 col-sm-6 col-xl-3">
                <a href="{{ (isset($rentalRequests) && $rentalRequests->count() > 0) ? '#sectionPermintaanLeads' : '#sectionDaftarKontrak' }}" class="card h-100 kpi-card-blue-solid shadow-sm text-decoration-none">
                    <div class="card-body p-4 d-flex flex-column justify-content-between">
                        <div class="d-flex justify-content-between align-items-start mb-3">
                            <span class="kpi-icon-blue-solid">
                                <i class="bi bi-inbox-fill"></i>
                            </span>
                            <span class="kpi-badge-blue-solid">
                                Leads Online
                            </span>
                        </div>
                        <div>
                            <h2 class="small text-body-secondary fw-semibold mb-1">Permintaan Sewa (Leads)</h2>
                            <p class="h3 fw-bold text-dark mb-1">{{ number_format($totalPermintaan ?? 0) }}</p>
                            <small class="text-secondary fw-medium d-inline-flex align-items-center" style="font-size: 0.75rem;">
                                <i class="bi bi-bell-fill me-1"></i>{{ $permintaanBaru ?? 0 }} perlu ditinjau admin
                            </small>
                        </div>
                    </div>
                </a>
            </div>

            <div class="col-12 col-sm-6 col-xl-3">
                <a href="#sectionDaftarKontrak" class="card h-100 kpi-card-blue-solid shadow-sm text-decoration-none">
                    <div class="card-body p-4 d-flex flex-column justify-content-between">
                        <div class="d-flex justify-content-between align-items-start mb-3">
                            <span class="kpi-icon-blue-solid">
                                <i class="bi bi-cash-stack"></i>
                            </span>
                            <span class="kpi-badge-blue-solid">
                                Nilai Aktif
                            </span>
                        </div>
                        <div>
                            <h2 class="small text-body-secondary fw-semibold mb-1">Total Nilai Kontrak</h2>
                            <p class="h3 fw-bold text-dark mb-1" title="Rp {{ number_format($totalNilaiKontrak ?? 0, 0, ',', '.') }}">
                                {{ \App\Helpers\CurrencyHelper::formatRingkas($totalNilaiKontrak ?? 0) }}
                            </p>
                            <small class="text-secondary fw-medium d-inline-flex align-items-center" style="font-size: 0.75rem;">
                                <i class="bi bi-shield-check me-1"></i>Rp {{ number_format($totalNilaiKontrak ?? 0, 0, ',', '.') }}
                            </small>
                        </div>
                    </div>
                </a>
            </div>
        </section>

        @if(isset($rentalRequests) && $rentalRequests->count() > 0)
            <!-- SEKSI TABEL PERMOHONAN SEWA BARU / LEADS (Spaced Floating Card Rows) -->
            <div id="sectionPermintaanLeads" class="card border-0 bg-white rounded-4 shadow-sm overflow-hidden mb-4">
                <div class="p-3 p-md-4 border-bottom d-flex justify-content-between align-items-center flex-wrap gap-2">
                    <div>
                        <h5 class="fw-bold text-dark mb-1 d-flex align-items-center flex-wrap gap-2">
                            <i class="bi bi-inbox-fill text-primary"></i>
                            <span>Permohonan Sewa Masuk (Penentuan Pemenang Tender)</span>
                            <span class="badge bg-primary rounded-pill px-2">{{ $rentalRequests->total() }}</span>
                        </h5>
                        <small class="text-secondary">Daftar permohonan sewa dari Portal Klien maupun pengajuan Admin untuk evaluasi penawaran dan penentuan pemenang tender.</small>
                    </div>
                </div>

                <div class="pelanggan-table-container">
                    <table class="pelanggan-table">
                        <thead>
                            <tr>
                                <th style="min-width: 140px;">No. Permohonan</th>
                                <th style="min-width: 220px; max-width: 280px;">Klien / Mitra PT</th>
                                <th style="min-width: 200px; max-width: 280px;">Lokasi Site</th>
                                <th style="min-width: 90px;" class="text-nowrap">Durasi</th>
                                <th style="min-width: 140px;" class="text-nowrap">Unit Snapshot</th>
                                <th style="min-width: 130px;" class="text-nowrap">Estimasi Nilai</th>
                                <th style="min-width: 160px; max-width: 200px;">Status &amp; Tahapan</th>
                                <th class="text-end text-nowrap" style="min-width: 160px;">Aksi Proyek</th>
                            </tr>
                        </thead>
                        <tbody>
                            @php
                                $leadThemes = [
                                    ['bg' => '#eff6ff', 'text' => '#1d4ed8'],
                                    ['bg' => '#f0fdf4', 'text' => '#15803d'],
                                    ['bg' => '#fefce8', 'text' => '#a16207'],
                                    ['bg' => '#f5f3ff', 'text' => '#6d28d9'],
                                ];
                            @endphp
                            @foreach($rentalRequests as $lIdx => $req)
                                @php
                                    $klienWords = preg_split('/\s+/', trim($req->nama_klien));
                                    $lInisial = strtoupper(substr($klienWords[0] ?? 'P', 0, 1) . substr($klienWords[1] ?? '', 0, 1));
                                    $lTheme = $leadThemes[$lIdx % count($leadThemes)];
                                @endphp
                                <tr>
                                    <td class="text-nowrap">
                                        <div class="fw-bold font-monospace text-primary" style="font-size: 0.88rem;">{{ $req->nomor_request }}</div>
                                        <small class="text-muted">{{ $req->created_at->format('d/m/Y H:i') }}</small>
                                    </td>
                                    <td style="min-width: 220px; max-width: 280px;">
                                        <div class="d-flex align-items-center gap-2">
                                            <div class="rounded-3 d-flex align-items-center justify-content-center fw-bold flex-shrink-0 shadow-xs" 
                                                 style="width: 38px; height: 38px; background-color: {{ $lTheme['bg'] }}; color: {{ $lTheme['text'] }}; font-size: 0.85rem; border: 1px solid rgba(0,0,0,0.05);">
                                                {{ $lInisial }}
                                            </div>
                                            <div style="min-width: 0; overflow: hidden;" class="flex-grow-1">
                                                <div class="fw-semibold text-dark text-truncate" title="{{ $req->nama_klien }}">{{ $req->nama_klien }}</div>
                                                <small class="text-muted d-block text-truncate" style="max-width: 220px;" title="PIC: {{ $req->pelanggan->pic_nama ?? ($req->user->displayName ?? '—') }}">
                                                    <i class="bi bi-person me-1"></i>PIC: {{ $req->pelanggan->pic_nama ?? ($req->user->displayName ?? '—') }}
                                                </small>
                                            </div>
                                        </div>
                                    </td>
                                    <td style="min-width: 200px; max-width: 280px;">
                                        <div class="fw-semibold text-dark text-truncate" style="font-size: 0.84rem;" title="{{ $req->lokasi_site ?: 'Site Pelanggan' }}">
                                            <i class="bi bi-geo-alt-fill text-danger me-1 flex-shrink-0"></i>{{ Str::limit($req->lokasi_site ?: 'Site Pelanggan', 38) }}
                                        </div>
                                    </td>
                                    <td class="text-nowrap">
                                        <span class="badge bg-light text-dark border px-2 py-1 rounded-pill" style="font-size: 0.72rem;">{{ $req->durasi_sewa_bulan }} Bulan</span>
                                    </td>
                                    <td class="text-nowrap">
                                        <span class="badge bg-light text-secondary border px-2 py-1 rounded-pill" style="font-size: 0.72rem;">
                                            {{ $req->items->count() }} Tipe ({{ $req->items->sum('jumlah') }} Unit)
                                        </span>
                                    </td>
                                    <td class="text-nowrap">
                                        <div class="nilai-kontrak-cell">Rp {{ number_format($req->estimasi_total, 0, ',', '.') }}</div>
                                        <small class="text-muted">Rp {{ number_format($req->estimasi_nilai_bulanan, 0, ',', '.') }}/bln</small>
                                    </td>
                                    <td style="min-width: 160px; max-width: 200px;">
                                        <div class="d-flex flex-column align-items-start gap-1">
                                            <span class="badge {{ $req->status_badge }} px-2 py-1 rounded-pill text-nowrap fw-semibold" style="font-size: 0.72rem;">
                                                {{ $req->status }}
                                            </span>
                                            <div class="d-flex align-items-center gap-1 text-muted text-truncate" style="max-width: 180px; font-size: 0.72rem;" title="{{ $req->tahap_proses }}">
                                                <i class="bi bi-clock-history text-secondary flex-shrink-0"></i>
                                                <span>{{ $req->tahap_proses }}</span>
                                            </div>
                                        </div>
                                    </td>
                                    <td class="text-end text-nowrap" style="min-width: 170px;">
                                        <div class="d-inline-flex align-items-center gap-1 justify-content-end">
                                            <!-- Jadikan Pemenang (Pindahkan ke Sewa Berjalan) -->
                                            <button type="button" class="action-btn action-btn-pemenang" 
                                                    title="Jadikan Pemenang & Pindahkan ke Sewa Berjalan"
                                                    onclick="openMenangModal({{ $req->id_request }}, '{{ $req->nomor_request }}', '{{ addslashes($req->nama_klien) }}')">
                                                <i class="bi bi-trophy-fill"></i>
                                            </button>

                                            <!-- Tolak Permohonan Sewa -->
                                            <button type="button" class="action-btn action-btn-tolak" 
                                                    title="Tolak Permohonan Sewa Ini"
                                                    onclick="openTolakModal({{ $req->id_request }}, '{{ $req->nomor_request }}', '{{ addslashes($req->nama_klien) }}')">
                                                <i class="bi bi-x-circle-fill"></i>
                                            </button>

                                            <!-- Kelola Proyek 8 Tab -->
                                            <a href="{{ route('admin.proyek.detail', $req->id_request) }}" 
                                               class="action-btn action-btn-project" 
                                               title="Kelola Alur Proyek Lengkap (8 Tab)">
                                                <i class="bi bi-kanban-fill"></i>
                                            </a>

                                            <!-- Hapus Permohonan -->
                                            @if(!$req->kontrak)
                                                <form action="{{ route('admin.transaksi.request.destroy', $req->id_request) }}" method="POST" class="d-inline" onsubmit="return confirm('Apakah Anda yakin ingin menghapus permohonan sewa {{ $req->nomor_request }} ini?')">
                                                    @csrf
                                                    @method('DELETE')
                                                    <button type="submit" class="action-btn action-btn-delete" title="Hapus Permohonan Sewa">
                                                        <i class="bi bi-trash3-fill"></i>
                                                    </button>
                                                </form>
                                            @endif
                                        </div>
                                    </td>
                                </tr>
                            @endforeach
                        </tbody>
                    </table>
                </div>

                <!-- Footer Pagination Permohonan Sewa -->
                <div class="card-footer bg-white border-top border-light-subtle p-3 px-4">
                    {{ $rentalRequests->links('partials.admin-pagination', ['label' => 'permohonan', 'perPageParam' => 'per_page_request']) }}
                </div>
            </div>
        @endif

        <!-- SEKSI TABEL DAFTAR KONTRAK SEWA BERJALAN (Spaced Floating Card Rows) -->
        <div id="sectionDaftarKontrak" class="card border-0 bg-white rounded-4 shadow-sm overflow-hidden mb-4">
            <!-- Header Judul Tabel -->
            <div class="p-3 p-md-4 border-bottom d-flex flex-column flex-lg-row justify-content-between align-items-lg-center gap-3">
                <div class="d-flex align-items-center gap-2 flex-wrap">
                    <h5 class="fw-bold text-dark mb-0 d-flex align-items-center flex-wrap gap-2">
                        <i class="bi bi-file-earmark-check-fill text-primary"></i>
                        <span>Daftar Kontrak Sewa Berjalan</span>
                        <span class="badge bg-primary rounded-pill px-2">{{ $transaksi->total() }}</span>
                    </h5>
                </div>
            </div>

            <!-- Toolbar Filter Status & Form Pencarian -->
            <div class="p-3 border-bottom d-flex flex-column flex-lg-row justify-content-between align-items-lg-center gap-2 bg-body-tertiary">
                <div class="d-flex align-items-center gap-2 flex-wrap">
                    <span class="fw-semibold text-muted small me-2 d-none d-sm-inline">Filter Status:</span>
                    @foreach(['Semua', 'Aktif', 'Menunggu', 'Berakhir', 'Dibatalkan'] as $st)
                        <a href="{{ route('admin.transaksi.index', ['tab' => 'sewa', 'status' => $st, 'search' => $search]) }}"
                           class="category-tab-btn {{ $currentFilter === $st ? 'active' : '' }}">
                            <span>{{ $st }}</span>
                        </a>
                    @endforeach
                </div>

                <div class="transaksi-search-box">
                    <form action="{{ route('admin.transaksi.index') }}" method="GET" class="transaksi-search-form">
                        <input type="hidden" name="tab" value="sewa">
                        @if($currentFilter !== 'Semua')
                            <input type="hidden" name="status" value="{{ $currentFilter }}">
                        @endif
                        <div class="transaksi-search-input-wrap">
                            <i class="bi bi-search position-absolute top-50 start-0 translate-middle-y ms-3 text-secondary" style="font-size: 0.85rem;"></i>
                            <input type="text" name="search" class="form-control rounded-3 ps-5 transaksi-search-input"
                                   placeholder="Cari No Kontrak, PT, Proyek..." value="{{ $search }}">
                        </div>
                        <button type="submit" class="btn btn-primary rounded-3 px-3 fw-semibold flex-shrink-0" style="height: 38px; font-size: 0.84rem;">Cari</button>
                        @if($search)
                            <a href="{{ route('admin.transaksi.index', ['tab' => 'sewa', 'status' => $currentFilter]) }}" class="btn btn-light border rounded-3 px-3 d-flex align-items-center flex-shrink-0" style="height: 38px;" title="Reset Pencarian">
                                <i class="bi bi-x fs-5"></i>
                            </a>
                        @endif
                    </form>
                </div>
            </div>

            <!-- Spaced Floating Rows Table Container -->
            <div class="pelanggan-table-container">
                <table class="pelanggan-table" id="tableKontrak">
                    <thead>
                        <tr>
                            <th style="min-width: 150px;">Nomor Kontrak &amp; Sumber</th>
                            <th style="min-width: 220px; max-width: 280px;">Mitra Pelanggan (PT/CV)</th>
                            <th style="min-width: 220px; max-width: 300px;">Proyek &amp; Lokasi Site</th>
                            <th style="min-width: 160px;" class="text-nowrap">Periode &amp; Durasi</th>
                            <th style="min-width: 140px;" class="text-nowrap">Nilai Kontrak</th>
                            <th style="min-width: 100px;" class="text-nowrap">Status</th>
                            <th class="text-end text-nowrap" style="min-width: 160px;">Aksi</th>
                        </tr>
                    </thead>
                    <tbody>
                        @php
                            $sewaThemes = [
                                ['bg' => '#eff6ff', 'text' => '#1d4ed8'],
                                ['bg' => '#f0fdf4', 'text' => '#15803d'],
                                ['bg' => '#fefce8', 'text' => '#a16207'],
                                ['bg' => '#fdf2f8', 'text' => '#be185d'],
                                ['bg' => '#f5f3ff', 'text' => '#6d28d9'],
                                ['bg' => '#ecfeff', 'text' => '#0e7490'],
                            ];
                        @endphp
                        @forelse($transaksi as $tIdx => $t)
                            @php
                                $p = $t->pelanggan;
                                $inisial = '';
                                if ($p) {
                                    $words = preg_split('/\s+/', trim($p->nama_perusahaan));
                                    $inisial = strtoupper(substr($words[0] ?? 'K', 0, 1) . substr($words[1] ?? '', 0, 1));
                                } else {
                                    $inisial = 'PT';
                                }
                                $sTheme = $sewaThemes[$tIdx % count($sewaThemes)];
                            @endphp
                            <tr>
                                <!-- NOMOR KONTRAK & SUMBER -->
                                <td class="text-nowrap">
                                    <div class="fw-bold font-monospace text-primary" style="font-size: 0.88rem;">
                                        {{ $t->nomor_kontrak }}
                                    </div>
                                    <div class="d-flex align-items-center gap-2 mt-1 flex-wrap">
                                        @if(($t->sumber_transaksi ?? 'Admin') === 'Pelanggan')
                                            <span class="badge rounded-pill bg-info-subtle text-info-emphasis border border-info-subtle px-2 py-0 text-nowrap" style="font-size: 0.7rem;">
                                                <i class="bi bi-person me-1"></i>Pelanggan
                                            </span>
                                        @else
                                            <span class="badge rounded-pill bg-primary-subtle text-primary border border-primary-subtle px-2 py-0 text-nowrap" style="font-size: 0.7rem;">
                                                <i class="bi bi-shield-check me-1"></i>Admin
                                            </span>
                                        @endif
                                        <span class="text-muted text-nowrap" style="font-size: 0.72rem;">&bull; {{ $t->unit_terpasang }} Unit</span>
                                    </div>
                                </td>

                                <!-- MITRA PELANGGAN -->
                                <td style="min-width: 220px; max-width: 280px;">
                                    <div class="d-flex align-items-center gap-2">
                                        <div class="rounded-3 d-flex align-items-center justify-content-center fw-bold flex-shrink-0 shadow-xs" 
                                             style="width: 38px; height: 38px; background-color: {{ $sTheme['bg'] }}; color: {{ $sTheme['text'] }}; font-size: 0.85rem; border: 1px solid rgba(0,0,0,0.05);">
                                            {{ $inisial }}
                                        </div>
                                        <div style="min-width: 0; overflow: hidden;" class="flex-grow-1">
                                            <div class="fw-semibold text-dark text-truncate" title="{{ $p ? $p->nama_perusahaan : 'Mitra Terhapus' }}">
                                                {{ $p ? $p->nama_perusahaan : 'Mitra Terhapus' }}
                                            </div>
                                            <small class="text-muted d-block text-truncate" style="max-width: 220px;" title="PIC: {{ $p ? $p->pic_nama : '-' }}">
                                                <i class="bi bi-person me-1"></i>PIC: {{ $p ? $p->pic_nama : '-' }}
                                            </small>
                                        </div>
                                    </div>
                                </td>

                                <!-- PROYEK & LOKASI -->
                                <td style="min-width: 220px; max-width: 300px;">
                                    <div class="fw-semibold text-dark text-truncate" style="font-size: 0.84rem;" title="{{ $t->judul_proyek }}">
                                        {{ Str::limit($t->judul_proyek, 38) }}
                                    </div>
                                    <div class="mt-1 text-truncate" style="font-size: 0.73rem; color: #64748b;" title="{{ $t->lokasi_site ?: 'Site Lapangan' }}">
                                        <i class="bi bi-geo-alt-fill text-danger me-1 flex-shrink-0"></i><span>{{ Str::limit($t->lokasi_site ?: 'Site Lapangan', 36) }}</span>
                                    </div>
                                </td>

                                <!-- PERIODE & DURASI -->
                                <td class="text-nowrap">
                                    <div class="text-dark fw-medium" style="font-size: 0.82rem;">
                                        {{ $t->tgl_mulai ? $t->tgl_mulai->format('d/m/Y') : '-' }} &rarr; {{ $t->tgl_selesai ? $t->tgl_selesai->format('d/m/Y') : '-' }}
                                    </div>
                                    <span class="badge rounded-pill border bg-light text-secondary mt-1 text-nowrap px-2 py-1" style="font-size: 0.7rem;">
                                        {{ $t->durasi_tahun }} Tahun ({{ $t->durasi_tahun * 12 }} Bulan)
                                    </span>
                                </td>

                                <!-- NILAI KONTRAK -->
                                <td class="text-nowrap">
                                    @php
                                        $hasSlaDiscount = ($t->sla_persen_aktual ?? 100) < 100 && ($t->potongan_sla_nominal ?? 0) > 0;
                                    @endphp
                                    @if($hasSlaDiscount && ($t->nilai_kontrak_dasar ?? 0) > 0)
                                        <div class="text-muted text-decoration-line-through" style="font-size: 0.72rem;">
                                            Rp {{ number_format($t->nilai_kontrak_dasar, 0, ',', '.') }}
                                        </div>
                                    @endif
                                    <div class="nilai-kontrak-cell">
                                        Rp {{ number_format($t->nilai_kontrak, 0, ',', '.') }}
                                    </div>
                                    @if($hasSlaDiscount)
                                        <div class="text-danger fw-semibold" style="font-size: 0.7rem;">
                                            Potongan SLA ({{ number_format($t->sla_persen_aktual, 1) }}%): -Rp {{ number_format($t->potongan_sla_nominal, 0, ',', '.') }}
                                        </div>
                                    @endif
                                    @if($t->biaya_otc > 0)
                                        <div style="font-size: 0.72rem; color: #854d0e;" class="fw-medium">
                                            + OTC: Rp {{ number_format($t->biaya_otc, 0, ',', '.') }}
                                        </div>
                                    @endif
                                </td>

                                <!-- STATUS KONTRAK & PERSENTASE SLA -->
                                <td class="text-nowrap">
                                    @php
                                        $isKalahTender = $t->status_kontrak === 'Dibatalkan'
                                            && $t->rentalRequest
                                            && $t->rentalRequest->status === 'Kalah';
                                        $stLabel = $isKalahTender ? 'Dibatalkan / Kalah' : $t->status_kontrak;
                                        $stCls = match($t->status_kontrak) {
                                            'Aktif'      => 'badge-kontrak-aktif',
                                            'Menunggu'   => 'badge-kontrak-menunggu',
                                            'Berakhir'   => 'badge-kontrak-berakhir',
                                            'Dibatalkan' => 'badge-kontrak-dibatalkan',
                                            default      => 'badge-kontrak-berakhir'
                                        };
                                        $isContractSlaActive = in_array($t->status_kontrak, ['Aktif', 'Berakhir'], true);
                                        $cSla = $contractSlaMap[$t->id_kontrak] ?? null;
                                        $cFin = $contractSlaFinancials[$t->id_kontrak] ?? null;
                                        $cSlaPct = $cFin ? $cFin['sla_persen'] : (float) ($t->sla_persen_aktual ?? 100.0);
                                        $cSlaOpen = $cSla ? $cSla['aktif'] : 0;
                                        $cSlaBreach = $cSla ? $cSla['terlewat'] : 0;
                                        $cSlaCls = ($cSlaBreach > 0 || $cSlaPct < 100)
                                            ? 'bg-danger-subtle'
                                            : ($cSlaOpen > 0 ? 'bg-warning-subtle' : 'bg-success-subtle');
                                    @endphp
                                    <div class="d-flex flex-column align-items-start gap-1">
                                        <span class="{{ $stCls }}">{{ $stLabel }}</span>
                                        @if($isContractSlaActive)
                                            <a href="{{ route('admin.transaksi.index', ['tab' => 'sla', 'search' => $t->nomor_kontrak]) }}"
                                               class="badge {{ $cSlaCls }} rounded-pill text-decoration-none d-inline-flex align-items-center gap-1"
                                               style="font-size: 0.68rem;"
                                               title="Lihat detail & tiket SLA kontrak {{ $t->nomor_kontrak }}">
                                                <i class="bi bi-shield-check"></i>
                                                <span>SLA {{ $cSlaPct }}%{{ $cSlaOpen > 0 ? ' · ' . $cSlaOpen . ' tiket' : '' }}</span>
                                            </a>
                                        @endif
                                    </div>
                                </td>

                                <!-- AKSI -->
                                <td class="text-end text-nowrap" style="min-width: 160px;">
                                    <div class="d-inline-flex gap-1 justify-content-end align-items-center">
                                        <!-- Kelola Proyek 8 Tab -->
                                        <a href="{{ route('admin.proyek.detail', $t->id_request ?: $t->id_kontrak) }}" 
                                           class="action-btn action-btn-project" 
                                           title="Kelola Alur Proyek Lengkap (8 Tab)">
                                            <i class="bi bi-kanban-fill"></i>
                                        </a>
                                        <!-- Detail Modal -->
                                        <button type="button" class="action-btn action-btn-detail" 
                                                title="Buka Ringkasan Kontrak"
                                                onclick="openDetailModal({{ $t->id_kontrak }})">
                                            <i class="bi bi-eye-fill"></i>
                                        </button>
                                        <!-- Kelola Invoice -->
                                        <button type="button" class="action-btn action-btn-invoice" 
                                                title="Kelola Tagihan & Invoice"
                                                onclick="openInvoiceModal({{ $t->id_kontrak }})">
                                            <i class="bi bi-receipt"></i>
                                        </button>
                                        <!-- Edit Kontrak -->
                                        <button type="button" class="action-btn action-btn-edit" 
                                                title="Ubah Rincian Kontrak"
                                                onclick="openEditKontrak({{ json_encode($t) }})">
                                            <i class="bi bi-pencil-fill"></i>
                                        </button>
                                        <!-- Hapus Kontrak -->
                                        <button type="button" class="action-btn action-btn-delete" 
                                                title="Hapus Kontrak"
                                                onclick="confirmDeleteKontrak({{ $t->id_kontrak }}, '{{ $t->nomor_kontrak }}')">
                                            <i class="bi bi-trash3-fill"></i>
                                        </button>
                                    </div>
                                </td>
                            </tr>
                        @empty
                            <tr>
                                <td colspan="7" class="text-center py-5 text-muted bg-white" style="border-radius: 12px; border: 1px dashed #cbd5e1 !important;">
                                    <i class="bi bi-file-earmark-x fs-1 d-block mb-2 text-secondary opacity-50"></i>
                                    <div class="fw-bold fs-6 text-dark mb-1">Belum ada data transaksi kontrak sewa yang sesuai</div>
                                    <p class="small text-secondary mb-0">Gunakan tombol Buat Transaksi Baru di atas atau sesuaikan filter pencarian Anda.</p>
                                </td>
                            </tr>
                        @endforelse
                    </tbody>
                </table>
            </div>

            <!-- Footer Pagination Kontrak Sewa -->
            <div class="card-footer bg-white border-top border-light-subtle p-3 px-4">
                {{ $transaksi->links('partials.admin-pagination', ['label' => 'kontrak sewa', 'perPageParam' => 'per_page_kontrak']) }}
            </div>
        </div>
    @endif
</div>

<!-- ══════════════════════════════════════════════════════
     MODAL: TOLAK PERMOHONAN SEWA MASUK
══════════════════════════════════════════════════════ -->
<div class="modal fade" id="modalTolakPermohonan" tabindex="-1" aria-hidden="true">
    <div class="modal-dialog modal-dialog-centered">
        <div class="modal-content rounded-4 border-0 shadow-lg">
            <form id="formTolakPermohonan" method="POST">
                @csrf
                <div class="modal-header border-0 px-4 pt-4 pb-2">
                    <div class="d-flex align-items-center gap-3">
                        <div class="rounded-3 d-flex align-items-center justify-content-center text-danger" style="width: 44px; height: 44px; background: #fee2e2;">
                            <i class="bi bi-slash-circle-fill fs-4"></i>
                        </div>
                        <div>
                            <h5 class="modal-title fw-bold text-dark mb-0">Tolak Permohonan Sewa</h5>
                            <span class="badge bg-danger-subtle text-danger border border-danger-subtle font-monospace" id="tolakModalNomor">REQ/...</span>
                        </div>
                    </div>
                    <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Tutup"></button>
                </div>
                <div class="modal-body px-4 py-3">
                    <p class="small text-secondary mb-3">
                        Apakah Anda yakin ingin menolak permohonan sewa dari <strong class="text-dark" id="tolakModalKlien">Nama Klien</strong>? Status akan diubah menjadi <strong>Dibatalkan</strong> dan dikeluarkan dari antrean masuk.
                    </p>
                    <div class="mb-2">
                        <label class="form-label fw-semibold small text-dark">
                            Alasan Penolakan <span class="text-danger">*</span>
                        </label>
                        <textarea name="alasan_penolakan" id="tolakModalAlasan" class="form-control rounded-3" rows="3" 
                                  placeholder="Contoh: Unit perangkat frekuensi UHF sedang full booked untuk periode yang diajukan, kendala teknis cakupan lokasi..." required></textarea>
                        <small class="text-muted mt-1 d-block" style="font-size: 0.75rem;">
                            Alasan ini akan tercatat dalam log aktivitas dan riwayat tracking klien.
                        </small>
                    </div>
                </div>
                <div class="modal-footer border-0 px-4 pb-4 pt-0 gap-2">
                    <button type="button" class="btn btn-light border rounded-3 px-3 fw-semibold" data-bs-dismiss="modal">Batal</button>
                    <button type="submit" class="btn btn-danger rounded-3 px-4 fw-semibold shadow-sm">
                        <i class="bi bi-x-circle me-1"></i> Ya, Tolak Permohonan
                    </button>
                </div>
            </form>
        </div>
    </div>
</div>

<!-- ══════════════════════════════════════════════════════
     MODAL: JADIKAN PEMENANG & PINDAHKAN KE SEWA BERJALAN
══════════════════════════════════════════════════════ -->
<div class="modal fade" id="modalMenangPermohonan" tabindex="-1" aria-hidden="true">
    <div class="modal-dialog modal-dialog-centered">
        <div class="modal-content rounded-4 border-0 shadow-lg">
            <form id="formMenangPermohonan" method="POST">
                @csrf
                <div class="modal-header border-0 px-4 pt-4 pb-2">
                    <div class="d-flex align-items-center gap-3">
                        <div class="rounded-3 d-flex align-items-center justify-content-center text-success" style="width: 44px; height: 44px; background: #dcfce7;">
                            <i class="bi bi-trophy-fill fs-4"></i>
                        </div>
                        <div>
                            <h5 class="modal-title fw-bold text-dark mb-0">Setujui Permohonan Sewa &amp; Terbitkan Kontrak</h5>
                            <span class="badge bg-success-subtle text-success border border-success-subtle font-monospace" id="menangModalNomor">REQ/...</span>
                        </div>
                    </div>
                    <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Tutup"></button>
                </div>
                <div class="modal-body px-4 py-3">
                    <p class="small text-secondary mb-3">
                        Anda akan menyetujui permohonan sewa dari <strong class="text-dark" id="menangModalKlien">Nama Klien</strong> dan mengaktifkan kontrak sewa resmi.
                    </p>

                    <!-- Charge Biaya Pemasangan Awal / OTC oleh Admin -->
                    <div class="p-3 rounded-3 border bg-white mb-3">
                        <label for="menangModalOtc" class="form-label small fw-bold text-dark mb-1 d-flex justify-content-between align-items-center">
                            <span><i class="bi bi-tools text-primary me-1"></i>Biaya Pemasangan Awal / OTC (One-Time Charge)</span>
                            <span class="badge bg-primary-subtle rounded-pill fw-semibold" style="font-size: 0.66rem;">Sekali di Awal Kontrak</span>
                        </label>
                        <div class="input-group input-group-sm mb-1">
                            <span class="input-group-text bg-light fw-bold text-secondary">Rp</span>
                            <input type="number" name="biaya_otc" id="menangModalOtc" class="form-control py-2 fw-bold text-dark" value="0" min="0" step="50000" placeholder="0">
                        </div>
                        <div class="text-body-secondary" style="font-size: 0.72rem; line-height: 1.4;">
                            Jika ada biaya pemasangan awal (&gt; Rp 0), Admin langsung menagihkan <strong>Invoice OTC</strong> di awal kontrak sekaligus mengubah status kontrak menjadi <strong>Aktif</strong>. Isi <strong>0</strong> jika bebas biaya OTC.
                        </div>
                    </div>

                    <div class="p-3 bg-light rounded-3 border mb-1">
                        <ul class="mb-0 ps-3 small text-secondary">
                            <li>Otomatis membuat &amp; mengaktifkan <strong>Kontrak Sewa resmi (Status: Aktif)</strong> di tabel Sewa Berjalan.</li>
                            <li>Jika biaya OTC &gt; Rp 0, otomatis menerbitkan <strong>Tagihan OTC</strong> di awal kontrak beserta tagihan sewa Bulan Ke-1.</li>
                            <li>Mengubah status perangkat menjadi <strong>Disewa</strong> dan mengeluarkan permohonan dari antrean masuk.</li>
                        </ul>
                    </div>
                </div>
                <div class="modal-footer border-0 px-4 pb-4 pt-0 gap-2">
                    <button type="button" class="btn btn-light border rounded-3 px-3 fw-semibold" data-bs-dismiss="modal">Batal</button>
                    <button type="submit" class="btn btn-success rounded-3 px-4 fw-semibold text-white shadow-sm" style="background-color: #059669; border-color: #059669;">
                        <i class="bi bi-check2-circle me-1"></i> Setujui &amp; Aktifkan Kontrak
                    </button>
                </div>
            </form>
        </div>
    </div>
</div>

<!-- ══════════════════════════════════════════════════════
     MODAL: DETAIL TRANSAKSI LENGKAP (B2B Contract Sheet)
══════════════════════════════════════════════════════ -->
<div class="modal fade modal-modern" id="detailTransaksiModal" tabindex="-1" aria-hidden="true">
    <div class="modal-dialog modal-dialog-centered modal-xl modal-dialog-scrollable">
        <div class="modal-content">
            <div class="modal-header d-flex align-items-center justify-content-between">
                <div class="d-flex align-items-center gap-3">
                    <div class="modal-kpi-icon icon-primary flex-shrink-0" style="width: 46px; height: 46px; font-size: 1.35rem; border-radius: 12px;">
                        <i class="bi bi-file-earmark-text-fill"></i>
                    </div>
                    <div>
                        <div class="d-flex align-items-center gap-2 mb-1 flex-wrap">
                            <span class="status-dot-pill status-aktif" id="modalDetailStatusBadge">
                                <span class="status-dot"></span>
                                <span>Aktif</span>
                            </span>
                            <span class="badge rounded-pill bg-light border text-secondary px-3 py-1.5 fw-semibold d-inline-flex align-items-center gap-2" id="modalDetailSumberBadge">
                                <i class="bi bi-person-badge text-primary me-1.5"></i>
                                <span>Sumber: Input Admin</span>
                            </span>
                        </div>
                        <h4 class="modal-title fw-bold text-dark font-monospace mb-0" id="modalDetailNomorKontrak">TERA/KONT/...</h4>
                    </div>
                </div>
                <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Tutup"></button>
            </div>
            <div class="modal-body" id="modalDetailContentBody">
                <div class="text-center py-5">
                    <div class="spinner-border text-primary mb-2" role="status"></div>
                    <div class="text-muted small">Memuat detail transaksi...</div>
                </div>
            </div>
            <div class="modal-footer d-flex align-items-center justify-content-between flex-wrap gap-3">
                <small class="text-muted d-inline-flex align-items-center gap-2" style="font-size: 0.8rem;">
                    <i class="bi bi-shield-check text-success me-1.5"></i>
                    <span>Data terintegrasi penuh dengan Modul Manajemen Proyek</span>
                </small>
                <div class="d-flex align-items-center gap-2">
                    <a href="#" id="modalDetailProyekLink" class="btn btn-primary rounded-3 px-3.5 py-2 fw-semibold d-inline-flex align-items-center gap-2 shadow-sm" style="font-size: 0.85rem;">
                        <i class="bi bi-kanban"></i>
                        <span>Buka Manajemen Proyek (8 Tab)</span>
                    </a>
                    <button type="button" class="btn btn-light border rounded-3 px-4 py-2 fw-semibold text-secondary" style="font-size: 0.85rem;" data-bs-dismiss="modal">Tutup</button>
                </div>
            </div>
        </div>
    </div>
</div>

<!-- ══════════════════════════════════════════════════════
     MODAL: EDIT TRANSAKSI KONTRAK SEWA
══════════════════════════════════════════════════════ -->
<div class="modal fade" id="editTransaksiModal" tabindex="-1" aria-hidden="true">
    <div class="modal-dialog modal-dialog-centered modal-lg modal-dialog-scrollable">
        <div class="modal-content rounded-4 border-0 shadow-lg">
            <form id="editTransaksiForm" method="POST">
                @csrf
                @method('PUT')
                <div class="modal-header border-0 px-4 pt-4 pb-2">
                    <div>
                        <h5 class="modal-title fw-bold text-dark mb-0">
                            <i class="bi bi-pencil-square text-primary me-2"></i>Edit Kontrak Sewa
                        </h5>
                        <p class="text-muted small mb-0">Perbarui parameter komersial atau status kontrak sewa.</p>
                    </div>
                    <button type="button" class="btn-close" data-bs-dismiss="modal"></button>
                </div>
                <div class="modal-body px-4 py-2">
                    <div class="row g-3">
                        <div class="col-12 col-md-6">
                            <label class="form-label fw-semibold small">Mitra Pelanggan (PT/CV) <span class="text-danger">*</span></label>
                            <select id="editPelanggan" name="id_pelanggan" class="form-select rounded-3" required>
                                @foreach($availablePelanggan as $plg)
                                    <option value="{{ $plg->id_pelanggan }}">{{ $plg->nama_perusahaan }}</option>
                                @endforeach
                            </select>
                        </div>
                        <div class="col-12 col-md-6">
                            <label class="form-label fw-semibold small">Nomor Kontrak</label>
                            <input type="text" id="editNomorKontrak" class="form-control rounded-3 bg-light font-monospace" readonly>
                        </div>

                        <div class="col-12 col-md-6">
                            <label class="form-label fw-semibold small">Judul Proyek / Kebutuhan <span class="text-danger">*</span></label>
                            <input type="text" id="editJudulProyek" name="judul_proyek" class="form-control rounded-3" required>
                        </div>
                        <div class="col-12 col-md-6">
                            <label class="form-label fw-semibold small">Titik Lokasi Site</label>
                            <input type="text" id="editLokasiSite" name="lokasi_site" class="form-control rounded-3">
                        </div>

                        <div class="col-12 col-md-4">
                            <label class="form-label fw-semibold small">Durasi Sewa</label>
                            <select id="editDurasiTahun" name="durasi_tahun" class="form-select rounded-3" required onchange="updateEditTglSelesai()">
                                <option value="0.5">6 Bulan (Semester)</option>
                                <option value="1">1 Tahun (12 Bulan)</option>
                                <option value="2">2 Tahun (24 Bulan)</option>
                                <option value="3">3 Tahun (36 Bulan)</option>
                                <option value="5">5 Tahun (60 Bulan)</option>
                            </select>
                        </div>
                        <div class="col-12 col-md-4">
                            <label class="form-label fw-semibold small">Tanggal Mulai</label>
                            <input type="date" id="editTglMulai" name="tgl_mulai" class="form-control rounded-3" required onchange="updateEditTglSelesai()">
                        </div>
                        <div class="col-12 col-md-4">
                            <label class="form-label fw-semibold small d-flex justify-content-between align-items-center">
                                <span>Tanggal Selesai</span>
                                <span class="badge bg-primary-subtle text-primary border border-primary-subtle" style="font-size:0.68rem;">Auto Sync</span>
                            </label>
                            <input type="date" id="editTglSelesai" name="tgl_selesai" class="form-control rounded-3" required onchange="updateEditDurasiByTglSelesai()">
                        </div>

                        <div class="col-12">
                            <div class="p-2 bg-light rounded-3 border d-flex justify-content-between align-items-center flex-wrap gap-2" style="font-size: 0.8rem;">
                                <span class="text-secondary">
                                    <i class="bi bi-clock-history text-primary me-1"></i>Durasi Sewa Terhitung: 
                                    <strong id="editDurasiDisplayBadge" class="text-dark">3 Tahun (36 Bulan)</strong>
                                </span>
                                <span class="text-muted" id="editEstimasiBulananText">
                                    Estimasi Nilai Bulanan: <strong class="text-success" id="editEstimasiBulananVal">Rp 0 / bln</strong>
                                </span>
                            </div>
                        </div>

                        <div class="col-12 col-md-4">
                            <label class="form-label fw-semibold small">Unit Terpasang</label>
                            <input type="number" id="editUnitTerpasang" name="unit_terpasang" class="form-control rounded-3" required min="1">
                        </div>
                        <div class="col-12 col-md-4">
                            <label class="form-label fw-semibold small">Nilai Kontrak Total (Rp)</label>
                            <input type="number" id="editNilaiKontrak" name="nilai_kontrak" class="form-control rounded-3" required min="0" oninput="syncEditDurasiBadge()">
                        </div>
                        <div class="col-12 col-md-4">
                            <label class="form-label fw-semibold small">Biaya OTC (Rp)</label>
                            <input type="number" id="editBiayaOtc" name="biaya_otc" class="form-control rounded-3" min="0">
                        </div>

                        <div class="col-12 col-md-6">
                            <label class="form-label fw-semibold small">Status Kontrak</label>
                            <select id="editStatusKontrak" name="status_kontrak" class="form-select rounded-3" required>
                                <option value="Aktif">Aktif</option>
                                <option value="Menunggu">Menunggu</option>
                                <option value="Berakhir">Berakhir</option>
                                <option value="Dibatalkan">Dibatalkan</option>
                            </select>
                        </div>
                        <div class="col-12 col-md-6">
                            <label class="form-label fw-semibold small">Catatan</label>
                            <input type="text" id="editCatatan" name="catatan" class="form-control rounded-3">
                        </div>
                    </div>
                </div>
                <div class="modal-footer border-0 px-4 pb-4 pt-2 gap-2">
                    <button type="button" class="btn btn-light border rounded-3 px-4 fw-semibold" data-bs-dismiss="modal">Batal</button>
                    <button type="submit" class="btn btn-primary rounded-3 px-4 fw-semibold shadow-sm">
                        <i class="bi bi-check-lg me-1"></i> Simpan Perubahan
                    </button>
                </div>
            </form>
        </div>
    </div>
</div>

<!-- ══════════════════════════════════════════════════════
     MODAL: KELOLA TAGIHAN & INVOICE
══════════════════════════════════════════════════════ -->
<div class="modal fade modal-modern" id="kelolaInvoiceModal" tabindex="-1" aria-hidden="true">
    <div class="modal-dialog modal-dialog-centered modal-xl modal-dialog-scrollable">
        <div class="modal-content">
            <div class="modal-header d-flex align-items-center justify-content-between">
                <div class="d-flex align-items-center gap-3">
                    <div class="modal-kpi-icon icon-success flex-shrink-0" style="width: 44px; height: 44px; font-size: 1.25rem; border-radius: 12px;">
                        <i class="bi bi-receipt-cutoff"></i>
                    </div>
                    <div>
                        <h5 class="modal-title fw-bold text-dark mb-0">Kelola Tagihan &amp; Faktur Invoice</h5>
                        <p class="text-muted small mb-0" id="invoiceModalSubHeader">Memuat data kontrak...</p>
                    </div>
                </div>
                <button type="button" class="btn-close" data-bs-dismiss="modal"></button>
            </div>
            <div class="modal-body" id="invoiceModalBody">
                <div class="text-center py-5">
                    <div class="spinner-border text-success mb-2" role="status"></div>
                    <div class="text-muted small">Memuat daftar tagihan invoice...</div>
                </div>
            </div>
            <div class="modal-footer">
                <button type="button" class="btn btn-light border rounded-3 px-4 py-2 fw-semibold text-secondary" style="font-size: 0.85rem;" data-bs-dismiss="modal">Tutup</button>
            </div>
        </div>
    </div>
</div>

@push('scripts')
<script>
// 1. Buka Modal Detail Transaksi via AJAX
function openDetailModal(id) {
    const modalEl = document.getElementById('detailTransaksiModal');
    const modal = new bootstrap.Modal(modalEl);
    const body = document.getElementById('modalDetailContentBody');

    body.innerHTML = `
        <div class="text-center py-5">
            <div class="spinner-border text-primary mb-2" role="status"></div>
            <div class="text-muted small">Memuat data kontrak #${id}...</div>
        </div>
    `;
    modal.show();

    fetch(`/admin/transaksi/${id}`, {
        headers: { 'Accept': 'application/json', 'X-Requested-With': 'XMLHttpRequest' }
    })
    .then(r => r.json())
    .then(data => {
        if (!data.success) return;
        const k = data.kontrak;
        const p = data.pelanggan;
        const invs = data.invoices;

        document.getElementById('modalDetailNomorKontrak').textContent = k.nomor_kontrak;
        
        const badgeSt = document.getElementById('modalDetailStatusBadge');
        let statusDotClass = 'status-aktif';
        if (k.status_kontrak === 'Menunggu') statusDotClass = 'status-menunggu';
        else if (k.status_kontrak === 'Berakhir') statusDotClass = 'status-berakhir';
        else if (k.status_kontrak === 'Dibatalkan') statusDotClass = 'status-batal';
        badgeSt.className = `status-dot-pill ${statusDotClass}`;
        badgeSt.innerHTML = `<span class="status-dot"></span><span>${k.status_kontrak}</span>`;

        const badgeSm = document.getElementById('modalDetailSumberBadge');
        const isPelanggan = (k.sumber_transaksi === 'Pelanggan');
        badgeSm.innerHTML = `<i class="bi bi-person-badge text-primary me-1.5"></i><span>${isPelanggan ? 'Sumber: Portal Pelanggan' : `Sumber: Input Admin (${k.pembuat_nama || 'Admin'})`}</span>`;

        const proyekLink = document.getElementById('modalDetailProyekLink');
        if (proyekLink) {
            proyekLink.href = `/admin/proyek/${k.id_request || k.id_kontrak}`;
        }

        // Hitung inisial nama perusahaan untuk avatar chip
        const rawCo = (p.nama_perusahaan || 'PT').replace(/^(PT|CV|UD|PO)\.?\s+/i, '').trim();
        const companyInitials = (rawCo.substring(0, 2) || 'TR').toUpperCase();

        // Format nomor telepon untuk WhatsApp
        const rawPhone = p.pic_telepon || '';
        const cleanPhone = rawPhone.replace(/[^0-9]/g, '');
        const waPhone = cleanPhone.startsWith('0') ? '62' + cleanPhone.substring(1) : (cleanPhone.startsWith('62') ? cleanPhone : '62' + cleanPhone);

        let invoiceRows = '';
        if (invs && invs.length > 0) {
            invs.forEach(inv => {
                let stPillClass = 'status-lunas';
                const statusLower = (inv.status_bayar || '').toLowerCase();
                if (statusLower.includes('tunggu') || statusLower.includes('pending')) {
                    stPillClass = 'status-menunggu';
                } else if (statusLower.includes('lambat') || statusLower.includes('overdue')) {
                    stPillClass = 'status-terlambat';
                }

                let tipeClass = 'badge-tipe-bulanan';
                let tipeIcon = 'bi-calendar3';
                const tipeLower = (inv.tipe || '').toLowerCase();
                if (tipeLower.includes('instalasi') || tipeLower.includes('otc')) {
                    tipeClass = 'badge-tipe-otc';
                    tipeIcon = 'bi-tools';
                } else if (tipeLower.includes('lunas')) {
                    tipeClass = 'badge-tipe-pelunasan';
                    tipeIcon = 'bi-check-all';
                } else if (tipeLower.includes('termin')) {
                    tipeClass = 'badge-tipe-termin';
                    tipeIcon = 'bi-layers';
                }

                invoiceRows += `
                    <tr>
                        <td class="font-monospace fw-bold text-dark py-2.5 ps-3.5">${inv.nomor_invoice}</td>
                        <td class="py-2.5">
                            <span class="badge-tipe-modal ${tipeClass}">
                                <i class="bi ${tipeIcon} me-1.5"></i>
                                <span>${inv.tipe}</span>
                            </span>
                        </td>
                        <td class="py-2.5 text-secondary small">${inv.periode_tagihan}</td>
                        <td class="py-2.5 text-secondary small">
                            <span class="d-inline-flex align-items-center">
                                <i class="bi bi-calendar-event text-muted me-1.5" style="font-size: 0.8rem;"></i>
                                <span>${inv.tgl_jatuh_tempo}</span>
                            </span>
                        </td>
                        <td class="py-2.5 fw-bold text-dark">Rp ${inv.total_tagihan}</td>
                        <td class="py-2.5">
                            <span class="status-dot-pill ${stPillClass}">
                                <span class="status-dot"></span>
                                <span>${inv.status_bayar}</span>
                            </span>
                        </td>
                        <td class="py-2.5 pe-3.5 text-secondary small">
                            ${inv.verifikator ? `<span class="d-inline-flex align-items-center text-dark fw-medium"><i class="bi bi-person-check-fill text-success me-1.5"></i><span>${inv.verifikator}</span></span>` : '<span class="text-muted">—</span>'}
                        </td>
                    </tr>
                `;
            });
        } else {
            invoiceRows = `
                <tr>
                    <td colspan="7" class="text-center py-4 text-muted">
                        <div class="d-flex flex-column align-items-center justify-content-center py-2">
                            <i class="bi bi-receipt text-muted opacity-50 mb-2" style="font-size: 2rem;"></i>
                            <span class="small">Belum ada invoice tagihan yang diterbitkan untuk kontrak ini.</span>
                        </div>
                    </td>
                </tr>
            `;
        }

        body.innerHTML = `
            <!-- Top Row: Mitra Pelanggan & Spesifikasi Proyek (Modern Minimalist Eye-Catching) -->
            <div class="row g-4 mb-4">
                <!-- Mitra Pelanggan Card -->
                <div class="col-12 col-lg-6">
                    <div class="modal-sheet-card">
                        <div class="d-flex flex-column flex-grow-1">
                            <!-- Header: Title & Category Pill -->
                            <div class="d-flex align-items-center justify-content-between flex-wrap gap-3 mb-3 pb-3 border-bottom">
                                <span class="modal-sheet-title">
                                    <i class="bi bi-buildings text-primary fs-6"></i>
                                    <span>Data Mitra Pelanggan</span>
                                </span>
                                <span class="badge bg-primary-subtle text-primary border border-primary-subtle rounded-pill px-3 py-1.5 fw-semibold" style="font-size: 0.75rem;">
                                    Mitra Korporat
                                </span>
                            </div>

                            <!-- Hero: Avatar & Company Info -->
                            <div class="d-flex align-items-center mb-4">
                                <div class="sheet-avatar me-3.5 me-md-4">
                                    ${companyInitials}
                                </div>
                                <div class="min-w-0 flex-grow-1">
                                    <h5 class="fw-bold text-dark mb-1 text-truncate" title="${p.nama_perusahaan}">${p.nama_perusahaan}</h5>
                                    <div class="small text-muted font-monospace d-flex align-items-center mt-1">
                                        <i class="bi bi-card-heading text-secondary me-2 fs-6"></i>
                                        <span>NPWP: ${p.npwp || '—'}</span>
                                    </div>
                                </div>
                            </div>

                            <!-- Person In Charge (PIC) & Action Contacts (Jarak Auto Flex) -->
                            <div class="d-flex flex-column justify-content-between flex-grow-1 mb-3">
                                <div class="d-flex align-items-center gap-2">
                                    <i class="bi bi-person-circle text-primary fs-5"></i>
                                    <div>
                                        <span class="fw-bold text-dark fs-6">${p.pic_nama || '—'}</span>
                                        <span class="text-muted small ms-1.5 fw-medium">(${p.pic_jabatan || 'General Manager'})</span>
                                    </div>
                                </div>
                                <div class="d-flex flex-wrap align-items-center gap-4 mt-auto pt-3" style="font-size: 0.88rem;">
                                    ${p.pic_telepon && p.pic_telepon !== '—' ? `
                                        <a href="https://wa.me/${waPhone}" target="_blank" class="text-decoration-none text-dark fw-medium d-inline-flex align-items-center">
                                            <i class="bi bi-whatsapp text-success fs-5 me-2"></i>
                                            <span>${p.pic_telepon}</span>
                                        </a>
                                    ` : ''}
                                    ${p.pic_email && p.pic_email !== '—' ? `
                                        <a href="mailto:${p.pic_email}" class="text-decoration-none text-primary fw-medium d-inline-flex align-items-center">
                                            <i class="bi bi-envelope-fill text-primary fs-5 me-2"></i>
                                            <span class="text-truncate" style="max-width: 240px;">${p.pic_email}</span>
                                        </a>
                                    ` : ''}
                                </div>
                            </div>
                        </div>

                        <!-- Alamat Domisili -->
                        <div class="pt-3 border-top d-flex align-items-start text-secondary">
                            <i class="bi bi-geo-alt-fill text-danger fs-5 flex-shrink-0 mt-0.5"></i>
                            <div class="small lh-base text-dark-emphasis" style="font-size: 0.85rem;">
                                ${p.alamat_kantor || 'Alamat kantor operasional belum dicatat.'}
                            </div>
                        </div>
                    </div>
                </div>

                <!-- Parameter Proyek & Site Card -->
                <div class="col-12 col-lg-6">
                    <div class="modal-sheet-card">
                        <div class="d-flex flex-column flex-grow-1">
                            <!-- Header: Title & Category Pill -->
                            <div class="d-flex align-items-center justify-content-between flex-wrap gap-3 mb-3 pb-3 border-bottom">
                                <span class="modal-sheet-title">
                                    <i class="bi bi-broadcast-pin text-primary fs-6"></i>
                                    <span>Informasi Proyek &amp; Site</span>
                                </span>
                                <span class="badge bg-info-subtle text-info-emphasis border border-info-subtle rounded-pill px-3 py-1.5 fw-semibold" style="font-size: 0.75rem;">
                                    Sewa Perangkat B2B
                                </span>
                            </div>

                            <!-- Hero: Project Name & Site Location -->
                            <div class="d-flex align-items-start mb-4">
                                <div class="sheet-icon-box me-3.5 me-md-4">
                                    <i class="bi bi-hdd-network"></i>
                                </div>
                                <div class="min-w-0 flex-grow-1">
                                    <h5 class="fw-bold text-dark mb-1.5 lh-sm" title="${k.judul_proyek}">${k.judul_proyek}</h5>
                                    <div class="small text-secondary d-flex align-items-start mt-1">
                                        <i class="bi bi-pin-map-fill text-danger flex-shrink-0 mt-0.5 me-2"></i>
                                        <span class="lh-sm">${k.lokasi_site || 'Site Operasional'}</span>
                                    </div>
                                </div>
                            </div>

                            <!-- 2 Clean Metric Cards (Durasi & Unit) -->
                            <div class="row g-3 mt-auto mb-3">
                                <div class="col-6">
                                    <div class="spec-metric-box">
                                        <div class="spec-metric-label">
                                            <i class="bi bi-clock-history text-primary"></i>
                                            <span>Durasi Sewa</span>
                                        </div>
                                        <div class="spec-metric-val">
                                            ${k.durasi_tahun} Tahun <span class="text-muted fw-normal small">(${k.durasi_tahun * 12} Bulan)</span>
                                        </div>
                                    </div>
                                </div>
                                <div class="col-6">
                                    <div class="spec-metric-box">
                                        <div class="spec-metric-label">
                                            <i class="bi bi-broadcast" style="color: #059669;"></i>
                                            <span>Unit Terpasang</span>
                                        </div>
                                        <div class="spec-metric-val text-primary">
                                            ${k.unit_terpasang} Perangkat
                                        </div>
                                    </div>
                                </div>
                            </div>
                        </div>

                        <!-- Masa Berlaku Kontrak (Full-width clean single line) -->
                        <div class="pt-3 border-top d-flex align-items-center justify-content-between flex-wrap gap-3">
                            <span class="small text-muted fw-semibold d-inline-flex align-items-center">
                                <i class="bi bi-calendar4-week text-primary"></i>
                                <span>Masa Berlaku Kontrak</span>
                            </span>
                            <span class="badge bg-light text-dark border px-3 py-1.5 rounded-pill font-monospace fw-bold" style="font-size: 0.82rem;">
                                ${k.tgl_mulai}&nbsp;&nbsp;&rarr;&nbsp;&nbsp;${k.tgl_selesai}
                            </span>
                        </div>
                    </div>
                </div>
            </div>

            <!-- Row 2: 3 Struktur Finansial KPI Metric Cards -->
            <div class="row g-4 mb-4">
                <!-- Total Nilai Kontrak -->
                <div class="col-12 col-md-4">
                    <div class="modal-kpi-card kpi-accent-success">
                        <div class="d-flex align-items-center justify-content-between mb-2">
                            <span class="text-uppercase fw-bold text-muted" style="font-size: 0.72rem; letter-spacing: 0.04em;">Total Nilai Kontrak</span>
                            <div class="modal-kpi-icon icon-success">
                                <i class="bi bi-cash-stack"></i>
                            </div>
                        </div>
                        <div class="h4 fw-bold text-dark mb-1">Rp ${k.nilai_kontrak}</div>
                        <div class="small text-muted d-flex align-items-center" style="font-size: 0.75rem;">
                            <i class="bi bi-shield-check me-1.5"></i>
                            <span>Akumulasi nilai sewa masa kontrak</span>
                        </div>
                    </div>
                </div>

                <!-- Biaya Instalasi OTC -->
                <div class="col-12 col-md-4">
                    <div class="modal-kpi-card kpi-accent-warning">
                        <div class="d-flex align-items-center justify-content-between mb-2">
                            <span class="text-uppercase fw-bold text-muted" style="font-size: 0.72rem; letter-spacing: 0.04em;">Biaya Instalasi (OTC)</span>
                            <div class="modal-kpi-icon icon-warning">
                                <i class="bi bi-tools"></i>
                            </div>
                        </div>
                        <div class="h4 fw-bold text-dark mb-1">Rp ${k.biaya_otc}</div>
                        <div class="small text-muted d-flex align-items-center" style="font-size: 0.75rem;">
                            <i class="bi bi-lightning-charge me-1.5"></i>
                            <span>One-time setup &amp; commissioning fee</span>
                        </div>
                    </div>
                </div>

                <!-- Dibuat Tanggal -->
                <div class="col-12 col-md-4">
                    <div class="modal-kpi-card kpi-accent-primary">
                        <div class="d-flex align-items-center justify-content-between mb-2">
                            <span class="text-uppercase fw-bold text-muted" style="font-size: 0.72rem; letter-spacing: 0.04em;">Dibuat Tanggal</span>
                            <div class="modal-kpi-icon icon-primary">
                                <i class="bi bi-calendar-check"></i>
                            </div>
                        </div>
                        <div class="h5 fw-bold text-dark mb-1">${k.created_at}</div>
                        <div class="small text-muted d-flex align-items-center" style="font-size: 0.75rem;">
                            <i class="bi bi-clock-history me-1.5"></i>
                            <span>Tercatat resmi di database sistem</span>
                        </div>
                    </div>
                </div>
            </div>

            <!-- Row 3: Catatan Transaksi & Ketentuan Alur -->
            <div class="card border rounded-4 shadow-xs mb-4 bg-white">
                <div class="card-body p-4">
                    <div class="d-flex align-items-center gap-2 fw-bold text-dark mb-2.5" style="font-size: 0.85rem;">
                        <i class="bi bi-chat-left-text-fill text-primary me-1.5"></i>
                        <span>Catatan Transaksi &amp; Ketentuan Alur:</span>
                    </div>
                    <div class="text-secondary small lh-base p-3 rounded-3 bg-light border" style="white-space: pre-line; font-size: 0.84rem; line-height: 1.65;">${k.catatan || 'Tidak ada catatan tambahan untuk kontrak transaksi ini.'}</div>
                </div>
            </div>

            <!-- Row 4: Daftar Tagihan & Pembayaran Invoice Terkait -->
            <div class="card border rounded-4 shadow-xs overflow-hidden bg-white mb-2">
                <div class="card-header bg-white border-bottom py-3 px-4 d-flex align-items-center justify-content-between">
                    <div class="d-flex align-items-center gap-3">
                        <div class="kpi-icon-blue-solid me-1" style="width: 32px; height: 32px; border-radius: 8px; font-size: 0.95rem;">
                            <i class="bi bi-receipt-cutoff"></i>
                        </div>
                        <div>
                            <h6 class="fw-bold text-dark mb-0" style="font-size: 0.92rem;">Daftar Tagihan &amp; Pembayaran Invoice Terkait</h6>
                            <small class="text-muted" style="font-size: 0.78rem;">Riwayat invoice bulanan &amp; termin pembayaran kontrak ini</small>
                        </div>
                    </div>
                    <span class="badge bg-secondary-subtle text-secondary border rounded-pill px-3 py-1.5 fw-semibold" style="font-size: 0.75rem;">
                        ${invs ? invs.length : 0} Invoice
                    </span>
                </div>
                <div class="table-responsive">
                    <table class="table table-hover align-middle text-nowrap mb-0" style="font-size: 0.82rem;">
                        <thead class="bg-light">
                            <tr>
                                <th class="py-2.5 ps-3.5 text-uppercase text-secondary fw-bold" style="font-size: 0.72rem; letter-spacing: 0.04em; min-width: 170px;">No. Invoice</th>
                                <th class="py-2.5 text-uppercase text-secondary fw-bold" style="font-size: 0.72rem; letter-spacing: 0.04em; min-width: 130px;">Tipe</th>
                                <th class="py-2.5 text-uppercase text-secondary fw-bold" style="font-size: 0.72rem; letter-spacing: 0.04em; min-width: 190px;">Periode Tagihan</th>
                                <th class="py-2.5 text-uppercase text-secondary fw-bold" style="font-size: 0.72rem; letter-spacing: 0.04em; min-width: 125px;">Jatuh Tempo</th>
                                <th class="py-2.5 text-uppercase text-secondary fw-bold" style="font-size: 0.72rem; letter-spacing: 0.04em; min-width: 140px;">Total Tagihan</th>
                                <th class="py-2.5 text-uppercase text-secondary fw-bold" style="font-size: 0.72rem; letter-spacing: 0.04em; min-width: 140px;">Status Bayar</th>
                                <th class="py-2.5 pe-3.5 text-uppercase text-secondary fw-bold" style="font-size: 0.72rem; letter-spacing: 0.04em; min-width: 150px;">Admin Verifikator</th>
                            </tr>
                        </thead>
                        <tbody>
                            ${invoiceRows}
                        </tbody>
                    </table>
                </div>
            </div>
        `;
    })
    .catch(() => {
        body.innerHTML = `<div class="alert alert-danger rounded-3">Gagal memuat detail transaksi.</div>`;
    });
}

// 2. Buka Modal Kelola Invoice via AJAX
function openInvoiceModal(id) {
    const modalEl = document.getElementById('kelolaInvoiceModal');
    const modal = new bootstrap.Modal(modalEl);
    const body = document.getElementById('invoiceModalBody');
    const subHeader = document.getElementById('invoiceModalSubHeader');

    subHeader.textContent = `Memuat data kontrak #${id}...`;
    body.innerHTML = `
        <div class="text-center py-5">
            <div class="spinner-border text-success mb-2" role="status"></div>
            <div class="text-muted small">Memuat daftar tagihan invoice...</div>
        </div>
    `;
    modal.show();

    fetch(`/admin/transaksi/${id}`, {
        headers: { 'Accept': 'application/json', 'X-Requested-With': 'XMLHttpRequest' }
    })
    .then(r => r.json())
    .then(data => {
        if (!data.success) return;
        const k = data.kontrak;
        const p = data.pelanggan;
        const invs = data.invoices;

        subHeader.innerHTML = `<span class="font-monospace fw-semibold">${k.nomor_kontrak}</span> &bull; <strong>${p.nama_perusahaan}</strong> (Total Kontrak: <span class="text-success fw-bold">Rp ${k.nilai_kontrak}</span>)`;

        let rowsHtml = '';
        if (invs && invs.length > 0) {
            invs.forEach(inv => {
                let stPillClass = 'status-lunas';
                const statusLower = (inv.status_bayar || '').toLowerCase();
                if (statusLower.includes('tunggu') || statusLower.includes('pending')) {
                    stPillClass = 'status-menunggu';
                } else if (statusLower.includes('lambat') || statusLower.includes('overdue')) {
                    stPillClass = 'status-terlambat';
                }

                let tipeClass = 'badge-tipe-bulanan';
                let tipeIcon = 'bi-calendar3';
                const tipeLower = (inv.tipe || '').toLowerCase();
                if (tipeLower.includes('instalasi') || tipeLower.includes('otc')) {
                    tipeClass = 'badge-tipe-otc';
                    tipeIcon = 'bi-tools';
                } else if (tipeLower.includes('lunas')) {
                    tipeClass = 'badge-tipe-pelunasan';
                    tipeIcon = 'bi-check-all';
                } else if (tipeLower.includes('termin')) {
                    tipeClass = 'badge-tipe-termin';
                    tipeIcon = 'bi-layers';
                }

                let verifyBtn = '';
                if (inv.status_bayar !== 'Lunas') {
                    verifyBtn = `
                        <form method="POST" action="/admin/transaksi/${k.id_kontrak}/invoice/${inv.id_pembayaran}/verify" class="d-inline">
                            <input type="hidden" name="_token" value="${document.querySelector('meta[name="csrf-token"]').content}">
                            <input type="hidden" name="_method" value="PATCH">
                            <button type="submit" class="btn btn-xs btn-success rounded-pill px-3 py-1 fw-semibold d-inline-flex align-items-center" style="font-size:0.75rem;" onclick="return confirm('Verifikasi pelunasan invoice ini?')">
                                <i class="bi bi-check2-circle me-1.5"></i><span>Verifikasi Lunas</span>
                            </button>
                        </form>
                    `;
                } else {
                    verifyBtn = `<span class="text-success small fw-semibold d-inline-flex align-items-center"><i class="bi bi-check-circle-fill me-1.5"></i><span>Lunas (${inv.verifikator || 'Admin'})</span></span>`;
                }

                rowsHtml += `
                    <tr>
                        <td class="font-monospace fw-bold text-dark py-2.5 ps-3.5">${inv.nomor_invoice}</td>
                        <td class="py-2.5">
                            <span class="badge-tipe-modal ${tipeClass}">
                                <i class="bi ${tipeIcon} me-1.5"></i>
                                <span>${inv.tipe}</span>
                            </span>
                        </td>
                        <td class="py-2.5 text-secondary small">${inv.periode_tagihan}</td>
                        <td class="py-2.5 text-secondary small">
                            <span class="d-inline-flex align-items-center">
                                <i class="bi bi-calendar-event text-muted me-1.5" style="font-size: 0.8rem;"></i>
                                <span>${inv.tgl_jatuh_tempo}</span>
                            </span>
                        </td>
                        <td class="py-2.5 fw-bold text-dark">Rp ${inv.total_tagihan}</td>
                        <td class="py-2.5">
                            <span class="status-dot-pill ${stPillClass}">
                                <span class="status-dot"></span>
                                <span>${inv.status_bayar}</span>
                            </span>
                        </td>
                        <td class="py-2.5 pe-3.5 text-end">${verifyBtn}</td>
                    </tr>
                `;
            });
        } else {
            rowsHtml = `
                <tr>
                    <td colspan="7" class="text-center py-4 text-muted">
                        <div class="d-flex flex-column align-items-center justify-content-center py-2">
                            <i class="bi bi-receipt text-muted opacity-50 mb-2" style="font-size: 2rem;"></i>
                            <span class="small">Belum ada invoice tagihan yang diterbitkan untuk kontrak ini.</span>
                        </div>
                    </td>
                </tr>
            `;
        }

        body.innerHTML = `
            <div class="table-responsive rounded-3 border mb-4 bg-white">
                <table class="table table-hover align-middle text-nowrap mb-0" style="font-size:0.83rem;">
                    <thead class="bg-light">
                        <tr>
                            <th class="py-2.5 ps-3.5 text-uppercase text-secondary fw-bold" style="font-size: 0.72rem; letter-spacing: 0.04em; min-width: 170px;">No. Invoice</th>
                            <th class="py-2.5 text-uppercase text-secondary fw-bold" style="font-size: 0.72rem; letter-spacing: 0.04em; min-width: 130px;">Tipe</th>
                            <th class="py-2.5 text-uppercase text-secondary fw-bold" style="font-size: 0.72rem; letter-spacing: 0.04em; min-width: 190px;">Periode</th>
                            <th class="py-2.5 text-uppercase text-secondary fw-bold" style="font-size: 0.72rem; letter-spacing: 0.04em; min-width: 125px;">Jatuh Tempo</th>
                            <th class="py-2.5 text-uppercase text-secondary fw-bold" style="font-size: 0.72rem; letter-spacing: 0.04em; min-width: 140px;">Total Tagihan</th>
                            <th class="py-2.5 text-uppercase text-secondary fw-bold" style="font-size: 0.72rem; letter-spacing: 0.04em; min-width: 140px;">Status</th>
                            <th class="py-2.5 pe-3.5 text-end text-uppercase text-secondary fw-bold" style="font-size: 0.72rem; letter-spacing: 0.04em; min-width: 160px;">Aksi Verifikasi</th>
                        </tr>
                    </thead>
                    <tbody>${rowsHtml}</tbody>
                </table>
            </div>

            <!-- Form Terbitkan Invoice Baru -->
            <div class="p-3.5 rounded-4 border bg-white shadow-sm">
                <div class="fw-bold text-dark small mb-3 d-inline-flex align-items-center">
                    <div class="kpi-icon-blue-solid me-2" style="width: 28px; height: 28px; border-radius: 7px; font-size: 0.85rem;">
                        <i class="bi bi-plus-lg"></i>
                    </div>
                    <span>Terbitkan Invoice Tagihan Baru:</span>
                </div>
                <form method="POST" action="/admin/transaksi/${k.id_kontrak}/invoice">
                    <input type="hidden" name="_token" value="${document.querySelector('meta[name="csrf-token"]').content}">
                    <div class="row g-2.5 align-items-end">
                        <div class="col-sm-3">
                            <label class="form-label small text-secondary fw-semibold mb-1">Tipe Tagihan</label>
                            <select name="tipe" class="form-select form-select-sm rounded-3" required>
                                <option value="Bulanan">Bulanan (Recurring)</option>
                                <option value="Pelunasan">Pelunasan (Pengadaan Jual Lepas)</option>
                                <option value="Termin">Termin (Pembayaran Bertahap)</option>
                                <option value="OTC">OTC (One-Time Charge)</option>
                            </select>
                        </div>
                        <div class="col-sm-3">
                            <label class="form-label small text-secondary fw-semibold mb-1">Keterangan Periode</label>
                            <input type="text" name="periode_tagihan" class="form-control form-control-sm rounded-3" placeholder="Contoh: Bulan Ke-2 (Desember 2026)">
                        </div>
                        <div class="col-sm-3">
                            <label class="form-label small text-secondary fw-semibold mb-1">Tanggal Jatuh Tempo</label>
                            <input type="date" name="tgl_jatuh_tempo" class="form-control form-control-sm rounded-3" required value="${new Date(Date.now() + 14*864e5).toISOString().split('T')[0]}">
                        </div>
                        <div class="col-sm-3">
                            <label class="form-label small text-secondary fw-semibold mb-1">Total Tagihan (Rp)</label>
                            <input type="number" name="total_tagihan" class="form-control form-control-sm rounded-3" placeholder="0" required min="0">
                        </div>
                        <div class="col-12 text-end mt-2 pt-1">
                            <button type="submit" class="btn btn-sm btn-primary rounded-3 px-4 py-1.5 fw-semibold d-inline-flex align-items-center shadow-sm">
                                <i class="bi bi-send me-1.5"></i>
                                <span>Terbitkan Invoice Baru</span>
                            </button>
                        </div>
                    </div>
                </form>
            </div>
        `;
    })
    .catch(() => {
        body.innerHTML = `<div class="alert alert-danger rounded-3">Gagal memuat daftar tagihan invoice.</div>`;
    });
}

// 3. Edit Modal Populator & Otomasi Durasi
function openEditKontrak(t) {
    document.getElementById('editPelanggan').value = t.id_pelanggan;
    document.getElementById('editNomorKontrak').value = t.nomor_kontrak;
    document.getElementById('editJudulProyek').value = t.judul_proyek;
    document.getElementById('editLokasiSite').value = t.lokasi_site || '';
    document.getElementById('editDurasiTahun').value = t.durasi_tahun || 1;
    document.getElementById('editTglMulai').value = t.tgl_mulai ? t.tgl_mulai.substring(0, 10) : '';
    document.getElementById('editTglSelesai').value = t.tgl_selesai ? t.tgl_selesai.substring(0, 10) : '';
    document.getElementById('editUnitTerpasang').value = t.unit_terpasang;
    document.getElementById('editNilaiKontrak').value = t.nilai_kontrak;
    document.getElementById('editBiayaOtc').value = t.biaya_otc || 0;
    document.getElementById('editStatusKontrak').value = t.status_kontrak;
    document.getElementById('editCatatan').value = t.catatan || '';

    const form = document.getElementById('editTransaksiForm');
    form.action = `/admin/transaksi/${t.id_kontrak}`;

    syncEditDurasiBadge();

    new bootstrap.Modal(document.getElementById('editTransaksiModal')).show();
}

function updateEditTglSelesai() {
    const durasi = parseFloat(document.getElementById('editDurasiTahun').value) || 1;
    const durasiBulan = Math.max(1, Math.round(durasi * 12));
    const tglMulai = document.getElementById('editTglMulai').value;
    if (!tglMulai) return;

    const parts = tglMulai.split('-');
    if (parts.length < 3) return;
    let y = parseInt(parts[0], 10);
    let m = parseInt(parts[1], 10) - 1;
    let d = parseInt(parts[2], 10);

    let targetMonth = m + durasiBulan;
    let targetYear = y + Math.floor(targetMonth / 12);
    let finalMonth = (targetMonth % 12);

    let daysInMonth = new Date(Date.UTC(targetYear, finalMonth + 1, 0)).getUTCDate();
    let finalDay = Math.min(d, daysInMonth);

    let endStr = `${targetYear}-${String(finalMonth + 1).padStart(2, '0')}-${String(finalDay).padStart(2, '0')}`;
    document.getElementById('editTglSelesai').value = endStr;

    syncEditDurasiBadge();
}

function updateEditDurasiByTglSelesai() {
    const tglMulai = document.getElementById('editTglMulai').value;
    const tglSelesai = document.getElementById('editTglSelesai').value;
    if (!tglMulai || !tglSelesai) return;

    const start = new Date(tglMulai + 'T00:00:00');
    const end = new Date(tglSelesai + 'T00:00:00');
    if (end < start) {
        alert('Tanggal selesai sewa tidak boleh sebelum tanggal mulai!');
        updateEditTglSelesai();
        return;
    }

    let months = (end.getFullYear() - start.getFullYear()) * 12 + (end.getMonth() - start.getMonth());
    const dayDiff = (end.getDate() - start.getDate()) + 1;
    if (dayDiff >= 20 || (end.getDate() >= 28 && start.getDate() === 1)) {
        months += 1;
    }
    months = Math.max(1, months);
    const years = Math.max(1, Math.round(months / 12));

    const select = document.getElementById('editDurasiTahun');
    if (select.querySelector(`option[value="${years}"]`)) {
        select.value = years;
    }

    syncEditDurasiBadge(months, years);
}

function syncEditDurasiBadge(customMonths, customYears) {
    const durasi = parseFloat(document.getElementById('editDurasiTahun').value) || 1;
    const durasiBulan = customMonths || Math.max(1, Math.round(durasi * 12));
    const durasiTahun = customYears || Math.max(1, Math.round(durasiBulan / 12));

    const badge = document.getElementById('editDurasiDisplayBadge');
    if (badge) {
        badge.textContent = durasiBulan < 12 ? `${durasiBulan} Bulan` : `${durasiTahun} Tahun (${durasiBulan} Bulan)`;
    }

    const nilaiTotal = parseFloat(document.getElementById('editNilaiKontrak').value) || 0;
    const estBulanan = durasiBulan > 0 ? Math.round(nilaiTotal / durasiBulan) : 0;
    const estEl = document.getElementById('editEstimasiBulananVal');
    if (estEl) {
        estEl.textContent = 'Rp ' + estBulanan.toLocaleString('id-ID') + ' / bln';
    }
}

// 4. Konfirmasi Hapus Transaksi
function confirmDeleteKontrak(id, nomor) {
    if (confirm(`Apakah Anda yakin ingin menghapus transaksi kontrak sewa "${nomor}" beserta tagihannya? Tindakan ini tidak dapat dibatalkan.`)) {
        const form = document.createElement('form');
        form.method = 'POST';
        form.action = `/admin/transaksi/${id}`;

        const csrfInput = document.createElement('input');
        csrfInput.type = 'hidden';
        csrfInput.name = '_token';
        csrfInput.value = document.querySelector('meta[name="csrf-token"]').getAttribute('content');
        form.appendChild(csrfInput);

        const methodInput = document.createElement('input');
        methodInput.type = 'hidden';
        methodInput.name = '_method';
        methodInput.value = 'DELETE';
        form.appendChild(methodInput);

        document.body.appendChild(form);
        form.submit();
    }
}
// 5. Modal Tolak Permohonan Sewa
function openTolakModal(id, nomor, klien) {
    const form = document.getElementById('formTolakPermohonan');
    form.action = `/admin/transaksi/request/${id}/tolak`;
    document.getElementById('tolakModalNomor').textContent = nomor;
    document.getElementById('tolakModalKlien').textContent = klien;
    document.getElementById('tolakModalAlasan').value = '';
    const modal = new bootstrap.Modal(document.getElementById('modalTolakPermohonan'));
    modal.show();
}

// 6. Modal Jadikan Pemenang Permohonan Sewa
function openMenangModal(id, nomor, klien) {
    const form = document.getElementById('formMenangPermohonan');
    form.action = `/admin/transaksi/request/${id}/menang`;
    document.getElementById('menangModalNomor').textContent = nomor;
    document.getElementById('menangModalKlien').textContent = klien;
    const otcInput = document.getElementById('menangModalOtc');
    if (otcInput) otcInput.value = 0;
    const modal = new bootstrap.Modal(document.getElementById('modalMenangPermohonan'));
    modal.show();
}

// 7. Preview Live Perhitungan Biaya & Penalti SLA per Kontrak (Batas Toleransi 3% / Target Kontrak)
function previewSlaKontrak(id, val, baseBulanan, baseTotal, targetVal = 97) {
    const raw = parseFloat(val);
    const pct = Number.isFinite(raw) ? Math.max(50, Math.min(100, raw)) : 100;
    const rawTarget = parseFloat(targetVal);
    const target = Number.isFinite(rawTarget) ? Math.max(80, Math.min(100, rawTarget)) : 97;
    const kenaDenda = pct < target;
    const penalti = kenaDenda ? Math.max(0, Math.round((100 - pct) * 10) / 10) : 0;
    const factor = kenaDenda ? (pct / 100) : 1;
    const efektifBln = Math.round(baseBulanan * factor);
    const potonganBln = Math.max(0, Math.round(baseBulanan - efektifBln));
    const efektifTot = Math.round(baseTotal * factor);

    const elPen = document.getElementById('prevPenaltiPct' + id);
    const elPot = document.getElementById('prevPotonganBln' + id);
    const elEfBln = document.getElementById('prevEfektifBln' + id);
    const elEfTot = document.getElementById('prevEfektifTot' + id);
    if (elPen) elPen.textContent = kenaDenda ? ('-' + penalti.toFixed(1) + '%') : '0.0% (Aman <= Toleransi)';
    if (elPot) elPot.textContent = '-Rp ' + potonganBln.toLocaleString('id-ID') + ' / bln';
    if (elEfBln) elEfBln.textContent = 'Rp ' + efektifBln.toLocaleString('id-ID') + ' / bln';
    if (elEfTot) elEfTot.textContent = 'Rp ' + efektifTot.toLocaleString('id-ID');
}

// 8. Penggantian Jumlah Baris Per Halaman (Pagination)
function changePerPage(param, value) {
    const url = new URL(window.location.href);
    url.searchParams.set(param, value);
    if (param === 'per_page_kontrak') url.searchParams.delete('page_kontrak');
    if (param === 'per_page_request') url.searchParams.delete('page_request');
    window.location.href = url.toString();
}

// 9. Swipe/Slide Navigation Bar Helper (Edge Fade, Auto-Center Active Tab, Mouse/Touch Drag & Wheel)
(function initTransaksiSwipeNav() {
    const section = document.getElementById('transaksiNavSection');
    const wrapper = document.getElementById('transaksiNavWrapper');
    const track = document.getElementById('transaksiMainNav');
    if (!section || !wrapper || !track) return;

    const updateNavScrollState = () => {
        const maxScroll = Math.max(0, track.scrollWidth - track.clientWidth);
        const isScrollable = maxScroll > 4;
        section.classList.toggle('is-scrollable', isScrollable);
        wrapper.classList.toggle('can-scroll-left', isScrollable && track.scrollLeft > 6);
        wrapper.classList.toggle('can-scroll-right', isScrollable && track.scrollLeft < maxScroll - 6);
    };

    const centerActiveTab = () => {
        const active = track.querySelector('.nav-tab-pill.active');
        if (active && track.scrollWidth > track.clientWidth + 4) {
            const targetLeft = active.offsetLeft - (track.clientWidth - active.offsetWidth) / 2;
            track.scrollLeft = Math.max(0, Math.min(targetLeft, track.scrollWidth - track.clientWidth));
        }
        updateNavScrollState();
    };

    // Mouse wheel horizontal slide when hovering over tab bar
    track.addEventListener('wheel', (e) => {
        if (track.scrollWidth <= track.clientWidth + 4) return;
        if (Math.abs(e.deltaY) > Math.abs(e.deltaX)) {
            track.scrollLeft += e.deltaY;
            e.preventDefault();
        }
    }, { passive: false });

    // Smooth mouse click-and-drag support (for desktop DevTools / mouse testing) without breaking link clicks
    let isPointerDown = false;
    let startX = 0;
    let startScrollLeft = 0;
    let hasDragged = false;

    track.addEventListener('mousedown', (e) => {
        if (track.scrollWidth <= track.clientWidth + 4) return;
        isPointerDown = true;
        hasDragged = false;
        startX = e.pageX;
        startScrollLeft = track.scrollLeft;
    });

    window.addEventListener('mousemove', (e) => {
        if (!isPointerDown) return;
        const dx = e.pageX - startX;
        if (Math.abs(dx) > 6) {
            hasDragged = true;
            track.scrollLeft = startScrollLeft - dx;
        }
    });

    window.addEventListener('mouseup', () => {
        isPointerDown = false;
        setTimeout(() => { hasDragged = false; }, 60);
    });

    track.addEventListener('click', (e) => {
        if (hasDragged) {
            e.preventDefault();
        }
    }, true);

    track.addEventListener('scroll', updateNavScrollState, { passive: true });
    window.addEventListener('resize', updateNavScrollState, { passive: true });

    if (document.readyState === 'loading') {
        document.addEventListener('DOMContentLoaded', centerActiveTab);
    } else {
        requestAnimationFrame(centerActiveTab);
    }
})();
</script>
@endpush

@endsection
