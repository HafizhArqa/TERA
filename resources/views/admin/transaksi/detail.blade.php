@extends('layouts.admin')

@section('title', 'Detail Proyek Transaksi: ' . $proyek->nomor_request)

@push('styles')
<style>
    /* ── Eye-Catching Modern Admin Project Detail (Stages 1-8) ── */
    .proyek-hero-header {
        background-color: #ffffff;
        border: 1px solid #e2e8f0;
        border-radius: 0.875rem;
        padding: 1.2rem 1.4rem;
        box-shadow: 0 2px 10px -4px rgba(15, 23, 42, 0.06);
    }

    .proyek-hero-icon {
        width: 48px;
        height: 48px;
        border-radius: 12px;
        background-color: #2563eb;
        color: #ffffff;
        display: inline-flex;
        align-items: center;
        justify-content: center;
        font-size: 1.35rem;
        box-shadow: 0 6px 14px -4px rgba(37, 99, 235, 0.35);
        flex-shrink: 0;
    }

    /* Connected 8-Stage Visual Stepper */
    .proyek-stepper-card {
        position: relative;
        background: #ffffff;
        border: 1px solid #e2e8f0;
        border-radius: 0.875rem;
        box-shadow: 0 2px 10px -4px rgba(15, 23, 42, 0.06);
        overflow: hidden;
    }

    .proyek-stepper-scroll {
        overflow-x: auto;
        -webkit-overflow-scrolling: touch;
        padding-bottom: 0.25rem;
    }

    .proyek-stepper-track {
        position: relative;
        display: grid;
        grid-template-columns: repeat(8, minmax(96px, 1fr));
        gap: 0.35rem;
        min-width: 780px;
        padding-top: 0.35rem;
    }

    .proyek-stepper-rail {
        position: absolute;
        top: 22px;
        left: 6%;
        right: 6%;
        height: 3px;
        background: #e2e8f0;
        border-radius: 99px;
        z-index: 1;
    }

    .proyek-stepper-rail-fill {
        height: 100%;
        background-color: #2563eb;
        border-radius: 99px;
        transition: width 0.35s ease;
    }

    .proyek-step-node {
        position: relative;
        z-index: 2;
        display: flex;
        flex-direction: column;
        align-items: center;
        text-align: center;
        gap: 0.45rem;
    }

    .proyek-step-circle {
        width: 34px;
        height: 34px;
        border-radius: 999px;
        display: inline-flex;
        align-items: center;
        justify-content: center;
        font-size: 0.78rem;
        font-weight: 700;
        background: #ffffff;
        color: #94a3b8;
        border: 2px solid #cbd5e1;
        transition: all 0.2s ease;
    }

    .proyek-step-node.done .proyek-step-circle {
        background: #10b981;
        border-color: #10b981;
        color: #ffffff;
        box-shadow: 0 4px 10px -2px rgba(16, 185, 129, 0.35);
    }

    .proyek-step-node.current .proyek-step-circle {
        background: #2563eb;
        border-color: #2563eb;
        color: #ffffff;
        box-shadow: 0 0 0 5px rgba(37, 99, 235, 0.16), 0 4px 12px -2px rgba(37, 99, 235, 0.4);
    }

    .proyek-step-label {
        font-size: 0.72rem;
        font-weight: 600;
        color: #64748b;
        line-height: 1.25;
    }

    .proyek-step-node.done .proyek-step-label {
        color: #059669;
    }

    .proyek-step-node.current .proyek-step-label {
        color: #1d4ed8;
        font-weight: 700;
    }

    /* Modern 8-Tab Pill Bar */
    .proyek-tabs-shell {
        background: #ffffff;
        border: 1px solid #e2e8f0;
        border-radius: 0.875rem;
        padding: 0.45rem;
        box-shadow: 0 2px 8px -4px rgba(15, 23, 42, 0.05);
        overflow-x: auto;
        -webkit-overflow-scrolling: touch;
    }

    .proyek-tabs-nav {
        display: flex;
        flex-wrap: nowrap;
        gap: 0.35rem;
        border: none !important;
        margin: 0 !important;
    }

    .proyek-tabs-nav .nav-link {
        border: none !important;
        border-radius: 0.6rem !important;
        padding: 0.52rem 0.9rem !important;
        font-size: 0.8rem;
        font-weight: 600;
        color: #475569 !important;
        background: transparent;
        display: inline-flex;
        align-items: center;
        gap: 0.45rem;
        white-space: nowrap;
        transition: all 0.16s ease;
    }

    .proyek-tabs-nav .nav-link:hover {
        background: #f1f5f9;
        color: #0f172a !important;
    }

    .proyek-tabs-nav .nav-link.active {
        background: #2563eb !important;
        color: #ffffff !important;
        box-shadow: 0 4px 12px -4px rgba(37, 99, 235, 0.45);
    }

    .proyek-tabs-nav .nav-link.active .badge {
        background: rgba(255, 255, 255, 0.22) !important;
        color: #ffffff !important;
    }

    /* Unified Section Cards & Info Tiles */
    .proyek-section-card {
        background: #ffffff;
        border: 1px solid #e2e8f0 !important;
        border-radius: 0.875rem !important;
        box-shadow: 0 2px 10px -4px rgba(15, 23, 42, 0.06) !important;
        overflow: hidden;
    }

    .proyek-card-head {
        background: #ffffff;
        padding: 0.95rem 1.25rem;
        border-bottom: 1px solid #e2e8f0;
        display: flex;
        flex-wrap: wrap;
        align-items: center;
        justify-content: space-between;
        gap: 0.75rem;
    }

    .proyek-card-head-left {
        display: flex;
        align-items: center;
        gap: 0.8rem;
        min-width: 0;
    }

    .proyek-head-icon {
        width: 38px;
        height: 38px;
        border-radius: 10px;
        background: #2563eb;
        color: #ffffff;
        display: inline-flex;
        align-items: center;
        justify-content: center;
        font-size: 1.05rem;
        flex-shrink: 0;
    }

    .proyek-kv-tile {
        background: #f8fafc;
        border: 1px solid #e2e8f0;
        border-radius: 10px;
        padding: 0.65rem 0.85rem;
        height: 100%;
    }

    .proyek-kv-label {
        font-size: 0.7rem;
        font-weight: 600;
        text-transform: uppercase;
        letter-spacing: 0.04em;
        color: #64748b;
        margin-bottom: 0.2rem;
    }

    .proyek-kv-value {
        font-size: 0.84rem;
        font-weight: 600;
        color: #0f172a;
        line-height: 1.4;
        word-break: break-word;
    }

    .proyek-sub-banner {
        display: flex;
        flex-wrap: wrap;
        align-items: center;
        justify-content: space-between;
        gap: 0.6rem;
        padding: 0.65rem 1rem;
        border-radius: 10px;
        margin-bottom: 0.75rem;
    }

    .proyek-sub-banner.primary {
        background-color: #eff6ff;
        border: 1px solid #bfdbfe;
    }

    .proyek-sub-banner.amber {
        background-color: #fffbeb;
        border: 1px solid #fde68a;
    }

    .proyek-check-item {
        display: flex;
        align-items: center;
        gap: 0.65rem;
        padding: 0.6rem 0.8rem;
        border-radius: 10px;
        background: #f8fafc;
        border: 1px solid #e2e8f0;
        font-size: 0.82rem;
        color: #1e293b;
    }

    .proyek-form-card .form-label {
        font-size: 0.78rem;
        font-weight: 600;
        color: #475569;
        margin-bottom: 0.35rem;
    }

    .proyek-form-card .form-control,
    .proyek-form-card .form-select {
        border-color: #e2e8f0;
        border-radius: 0.5rem;
        font-size: 0.84rem;
    }

    .proyek-form-card .form-control:focus,
    .proyek-form-card .form-select:focus {
        border-color: #2563eb;
        box-shadow: 0 0 0 3px rgba(37, 99, 235, 0.12);
    }
</style>
@endpush

@section('content')
<div class="container-fluid px-0">

    <!-- 1. Modern Eye-Catching Project Header -->
    <header class="proyek-hero-header d-flex flex-column flex-lg-row justify-content-between align-items-lg-center gap-3 mb-4">
        <div class="d-flex align-items-start gap-3 min-w-0">
            <span class="proyek-hero-icon mt-0.5">
                <i class="bi bi-broadcast-pin"></i>
            </span>
            <div class="min-w-0">
                <nav aria-label="breadcrumb">
                    <ol class="breadcrumb mb-1" style="font-size: 0.75rem;">
                        <li class="breadcrumb-item"><a href="{{ route('admin.dashboard') }}" class="text-decoration-none text-secondary">Dashboard</a></li>
                        <li class="breadcrumb-item"><a href="{{ route('admin.transaksi.index') }}" class="text-decoration-none text-secondary">Transaksi Sewa</a></li>
                        <li class="breadcrumb-item active font-monospace fw-semibold text-primary" aria-current="page">{{ $proyek->nomor_request }}</li>
                    </ol>
                </nav>
                <div class="d-flex align-items-center flex-wrap gap-2">
                    <h1 class="h5 fw-bold text-dark mb-0" style="letter-spacing: -0.015em;">
                        {{ $proyek->kontrak ? $proyek->kontrak->judul_proyek : ($proyek->nama_klien . ' - ' . ($proyek->lokasi_site ?: 'Site Operasional')) }}
                    </h1>
                    <span class="badge {{ $proyek->status_badge }} rounded-pill px-2.5 py-1 fw-semibold">{{ $proyek->status }}</span>
                </div>
                <div class="text-body-secondary small mt-1 d-flex flex-wrap align-items-center gap-2" style="font-size: 0.78rem;">
                    <span><i class="bi bi-building text-secondary me-1"></i>{{ $proyek->nama_klien }}</span>
                    <span class="opacity-50">&bull;</span>
                    <span><i class="bi bi-geo-alt text-secondary me-1"></i>{{ $proyek->lokasi_site ?: 'Site Operasional' }}</span>
                </div>
            </div>
        </div>

        <div class="d-flex align-items-center gap-2 flex-shrink-0 flex-wrap">
            <a href="{{ route('admin.transaksi.index') }}" class="btn btn-sm btn-light border rounded-3 px-3 py-1.5 fw-semibold text-dark">
                <i class="bi bi-arrow-left me-1"></i>Kembali
            </a>
            @if(!$proyek->id_kontrak && in_array($proyek->status, ['Baru', 'Ditinjau', 'Penawaran']))
                <form action="{{ route('admin.transaksi.request.menang', $proyek->id_request) }}" method="POST" class="d-inline" onsubmit="return confirm('Setujui Permohonan Sewa ini dan terbitkan Kontrak Sewa berjalan?');">
                    @csrf
                    <button type="submit" class="btn btn-sm btn-success rounded-3 px-3 py-1.5 fw-semibold shadow-sm">
                        <i class="bi bi-check2-circle me-1"></i>Setujui Permohonan Sewa
                    </button>
                </form>
            @endif
            <button type="button" class="btn btn-sm btn-primary rounded-3 px-3 py-1.5 fw-semibold shadow-sm" data-bs-toggle="modal" data-bs-target="#modalUbahStatus">
                <i class="bi bi-arrow-repeat me-1"></i>Ubah Status
            </button>
        </div>
    </header>

    <!-- 2. Connected 8-Stage Visual Progress Stepper -->
    @php
        $activeStep = $proyek->step_index;
        $steps = [
            1 => 'Permintaan',
            2 => 'Penawaran',
            3 => 'Pemenang',
            4 => 'Instalasi',
            5 => 'Kontrak Aktif',
            6 => 'Penagihan',
            7 => 'Pembayaran',
            8 => 'Selesai',
        ];
        $stepProgressPct = min(100, max(0, (($activeStep - 1) / 7) * 100));
    @endphp
    <section aria-label="Progres Tahapan Proyek" class="proyek-stepper-card mb-4">
        <div class="p-3 px-4 border-bottom d-flex justify-content-between align-items-center flex-wrap gap-2 bg-white">
            <div class="d-flex align-items-center gap-2">
                <span class="rounded-3 bg-primary-subtle text-primary d-inline-flex align-items-center justify-content-center" style="width: 30px; height: 30px; font-size: 0.9rem;">
                    <i class="bi bi-diagram-3-fill"></i>
                </span>
                <div>
                    <div class="fw-bold text-dark small">Alur Tahapan Proyek</div>
                    <div class="text-body-secondary" style="font-size: 0.72rem;">Tahap {{ $activeStep }} dari 8 tahapan operasional</div>
                </div>
            </div>
            <span class="kpi-badge-blue-solid">
                {{ $proyek->tahap_proses }}
            </span>
        </div>

        <div class="p-3 px-4">
            <div class="proyek-stepper-scroll">
                <div class="proyek-stepper-track">
                    <div class="proyek-stepper-rail">
                        <div class="proyek-stepper-rail-fill" style="width: {{ $stepProgressPct }}%;"></div>
                    </div>
                    @foreach($steps as $idx => $label)
                        @php
                            $nodeState = $activeStep > $idx ? 'done' : ($activeStep === $idx ? 'current' : 'pending');
                        @endphp
                        <div class="proyek-step-node {{ $nodeState }}">
                            <span class="proyek-step-circle">
                                @if($activeStep > $idx)
                                    <i class="bi bi-check-lg"></i>
                                @else
                                    {{ $idx }}
                                @endif
                            </span>
                            <span class="proyek-step-label">{{ $label }}</span>
                        </div>
                    @endforeach
                </div>
            </div>
        </div>
    </section>

    @php
        $activeTab = request()->input('tab', 'ringkasan');
    @endphp

    <!-- 3. Modern 8-Tab Pill Navigation Bar -->
    <div id="sectionProyekTabs" class="proyek-tabs-shell mb-4">
        <ul class="nav proyek-tabs-nav" id="proyekTab" role="tablist">
            <li class="nav-item" role="presentation">
                <button class="nav-link {{ $activeTab === 'ringkasan' ? 'active' : '' }}" id="ringkasan-tab" data-bs-toggle="tab" data-bs-target="#ringkasan" type="button" role="tab">
                    <i class="bi bi-grid-1x2-fill"></i><span>1. Ringkasan</span>
                </button>
            </li>
            <li class="nav-item" role="presentation">
                <button class="nav-link {{ $activeTab === 'penawaran' ? 'active' : '' }}" id="penawaran-tab" data-bs-toggle="tab" data-bs-target="#penawaran" type="button" role="tab">
                    <i class="bi bi-file-earmark-text-fill"></i><span>2. Penawaran</span>
                </button>
            </li>
            <li class="nav-item" role="presentation">
                <button class="nav-link {{ $activeTab === 'instalasi' ? 'active' : '' }}" id="instalasi-tab" data-bs-toggle="tab" data-bs-target="#instalasi" type="button" role="tab">
                    <i class="bi bi-tools"></i><span>3. Instalasi</span>
                </button>
            </li>
            <li class="nav-item" role="presentation">
                <button class="nav-link {{ $activeTab === 'kontrak' ? 'active' : '' }}" id="kontrak-tab" data-bs-toggle="tab" data-bs-target="#kontrak" type="button" role="tab">
                    <i class="bi bi-file-earmark-check-fill"></i><span>4. Kontrak &amp; Unit</span>
                </button>
            </li>
            <li class="nav-item" role="presentation">
                <button class="nav-link {{ $activeTab === 'tagihan' ? 'active' : '' }}" id="tagihan-tab" data-bs-toggle="tab" data-bs-target="#tagihan" type="button" role="tab">
                    <i class="bi bi-receipt-cutoff"></i><span>5. Tagihan</span>
                    <span class="badge bg-primary-subtle text-primary rounded-pill">{{ isset($invoices) ? $invoices->count() : 0 }}</span>
                </button>
            </li>
            <li class="nav-item" role="presentation">
                <button class="nav-link {{ $activeTab === 'pembayaran' ? 'active' : '' }}" id="pembayaran-tab" data-bs-toggle="tab" data-bs-target="#pembayaran" type="button" role="tab">
                    <i class="bi bi-cash-coin"></i><span>6. Pembayaran</span>
                </button>
            </li>
            <li class="nav-item" role="presentation">
                <button class="nav-link {{ $activeTab === 'dokumen' ? 'active' : '' }}" id="dokumen-tab" data-bs-toggle="tab" data-bs-target="#dokumen" type="button" role="tab">
                    <i class="bi bi-folder2-open"></i><span>7. Dokumen</span>
                    <span class="badge bg-primary-subtle text-primary rounded-pill">{{ isset($dokumenList) ? $dokumenList->count() : 0 }}</span>
                </button>
            </li>
            <li class="nav-item" role="presentation">
                <button class="nav-link {{ $activeTab === 'akhir-kontrak' ? 'active' : '' }}" id="akhir-tab" data-bs-toggle="tab" data-bs-target="#akhir-kontrak" type="button" role="tab">
                    <i class="bi bi-flag-fill"></i><span>8. Akhir Kontrak</span>
                </button>
            </li>
        </ul>
    </div>

    <!-- 8 Tabs Content -->
    <div class="tab-content" id="proyekTabContent">

        <!-- TAB 1: RINGKASAN -->
        <div class="tab-pane fade {{ $activeTab === 'ringkasan' ? 'show active' : '' }}" id="ringkasan" role="tabpanel">
            @php
                $totalNilaiProyek = $totalNilaiProyek ?? ($proyek->kontrak ? $proyek->kontrak->nilai_kontrak : ($proyek->estimasi_total ?: 0));
                $totalTerbayar = $totalTerbayar ?? 0;
                $totalTagihanDiterbitkan = $totalTagihanDiterbitkan ?? 0;
                $sisaTagihan = $sisaTagihan ?? 0;
                $sisaNilaiKontrak = $sisaNilaiKontrak ?? max(0, $totalNilaiProyek - $totalTerbayar);
                $sisaKomitmen = $sisaNilaiKontrak ?? max(0, $totalNilaiProyek - $totalTerbayar);
            @endphp

            <!-- 4 Unified Blue Solid KPI Cards -->
            <div class="row g-3 mb-4">
                <div class="col-12 col-sm-6 col-xl-3">
                    <article class="card h-100 kpi-card-blue-solid shadow-sm" style="cursor: pointer;" onclick="document.getElementById('kontrak-tab')?.click(); document.getElementById('sectionProyekTabs')?.scrollIntoView({ behavior: 'smooth', block: 'start' });">
                        <div class="card-body p-4 d-flex flex-column justify-content-between">
                            <div class="d-flex justify-content-between align-items-start mb-3">
                                <span class="kpi-icon-blue-solid"><i class="bi bi-file-earmark-text-fill"></i></span>
                                <span class="kpi-badge-blue-solid">{{ $proyek->durasi_sewa_bulan }} Bulan</span>
                            </div>
                            <div>
                                <h2 class="small text-body-secondary fw-semibold mb-1">Nilai Kontrak</h2>
                                <p class="h4 fw-bold text-dark mb-1" title="Rp {{ number_format($totalNilaiProyek, 0, ',', '.') }}">
                                    {{ \App\Helpers\CurrencyHelper::formatRingkas($totalNilaiProyek) }}
                                </p>
                                <small class="text-secondary fw-medium" style="font-size: 0.74rem;">
                                    Rp {{ number_format($totalNilaiProyek, 0, ',', '.') }}
                                </small>
                            </div>
                        </div>
                    </article>
                </div>

                <div class="col-12 col-sm-6 col-xl-3">
                    <article class="card h-100 kpi-card-blue-solid shadow-sm" style="cursor: pointer;" onclick="document.getElementById('tagihan-tab')?.click(); document.getElementById('sectionProyekTabs')?.scrollIntoView({ behavior: 'smooth', block: 'start' });">
                        <div class="card-body p-4 d-flex flex-column justify-content-between">
                            <div class="d-flex justify-content-between align-items-start mb-3">
                                <span class="kpi-icon-blue-solid"><i class="bi bi-receipt-cutoff"></i></span>
                                <span class="kpi-badge-blue-solid">{{ $invoices->count() }} Faktur</span>
                            </div>
                            <div>
                                <h2 class="small text-body-secondary fw-semibold mb-1">Tagihan Diterbitkan</h2>
                                <p class="h4 fw-bold text-dark mb-1" title="Rp {{ number_format($totalTagihanDiterbitkan, 0, ',', '.') }}">
                                    {{ \App\Helpers\CurrencyHelper::formatRingkas($totalTagihanDiterbitkan) }}
                                </p>
                                <small class="text-secondary fw-medium" style="font-size: 0.74rem;">
                                    Rp {{ number_format($totalTagihanDiterbitkan, 0, ',', '.') }}
                                </small>
                            </div>
                        </div>
                    </article>
                </div>

                <div class="col-12 col-sm-6 col-xl-3">
                    <article class="card h-100 kpi-card-blue-solid shadow-sm" style="cursor: pointer;" onclick="document.getElementById('pembayaran-tab')?.click(); document.getElementById('sectionProyekTabs')?.scrollIntoView({ behavior: 'smooth', block: 'start' });">
                        <div class="card-body p-4 d-flex flex-column justify-content-between">
                            <div class="d-flex justify-content-between align-items-start mb-3">
                                <span class="kpi-icon-blue-solid"><i class="bi bi-check-circle-fill"></i></span>
                                <span class="kpi-badge-blue-solid">Terverifikasi</span>
                            </div>
                            <div>
                                <h2 class="small text-body-secondary fw-semibold mb-1">Terbayar</h2>
                                <p class="h4 fw-bold text-dark mb-1" title="Rp {{ number_format($totalTerbayar, 0, ',', '.') }}">
                                    {{ \App\Helpers\CurrencyHelper::formatRingkas($totalTerbayar) }}
                                </p>
                                <small class="text-secondary fw-medium" style="font-size: 0.74rem;">
                                    Rp {{ number_format($totalTerbayar, 0, ',', '.') }}
                                </small>
                            </div>
                        </div>
                    </article>
                </div>

                <div class="col-12 col-sm-6 col-xl-3">
                    <article class="card h-100 kpi-card-blue-solid shadow-sm" style="cursor: pointer;" onclick="document.getElementById('tagihan-tab')?.click(); document.getElementById('sectionProyekTabs')?.scrollIntoView({ behavior: 'smooth', block: 'start' });">
                        <div class="card-body p-4 d-flex flex-column justify-content-between">
                            <div class="d-flex justify-content-between align-items-start mb-3">
                                <span class="kpi-icon-blue-solid"><i class="bi bi-wallet2"></i></span>
                                <span class="kpi-badge-blue-solid">{{ $sisaKomitmen <= 0 ? 'Lunas' : 'Berjalan' }}</span>
                            </div>
                            <div>
                                <h2 class="small text-body-secondary fw-semibold mb-1">Sisa Komitmen</h2>
                                <p class="h4 fw-bold text-dark mb-1" title="Rp {{ number_format($sisaKomitmen, 0, ',', '.') }}">
                                    {{ \App\Helpers\CurrencyHelper::formatRingkas($sisaKomitmen) }}
                                </p>
                                <small class="text-secondary fw-medium" style="font-size: 0.74rem;">
                                    {{ $sisaKomitmen <= 0 ? 'Komitmen terpenuhi' : 'Rp ' . number_format($sisaKomitmen, 0, ',', '.') }}
                                </small>
                            </div>
                        </div>
                    </article>
                </div>
            </div>

            @if($sisaKomitmen <= 0 || ($proyek->kontrak && $proyek->kontrak->status_kontrak === 'Berakhir'))
                <div class="alert rounded-4 d-flex flex-column flex-md-row align-items-md-center justify-content-between gap-3 p-3 px-4 mb-4" role="alert"
                     style="background-color: #fffbeb; border: 1px solid #fde68a; box-shadow: 0 4px 12px -6px rgba(217, 119, 6, 0.16);">
                    <div>
                        <div class="fw-bold text-dark small"><i class="bi bi-patch-check-fill text-warning me-1"></i>Komitmen Kontrak Terpenuhi</div>
                        <small class="text-secondary">Pembayaran telah lunas. Anda dapat memperpanjang masa sewa dengan Kontrak Ulang atau menyelesaikan proyek.</small>
                    </div>
                    <button type="button" class="btn btn-sm btn-primary rounded-pill px-3.5 fw-semibold flex-shrink-0" data-bs-toggle="modal" data-bs-target="#modalKontrakUlang">
                        <i class="bi bi-arrow-repeat me-1"></i>Kontrak Ulang
                    </button>
                </div>
            @endif

            <!-- 2 Structured Info Cards -->
            <div class="row g-3 mb-4">
                <div class="col-lg-6">
                    <article class="card proyek-section-card h-100">
                        <header class="proyek-card-head">
                            <div class="proyek-card-head-left">
                                <span class="proyek-head-icon"><i class="bi bi-building-fill"></i></span>
                                <div>
                                    <h2 class="h6 fw-bold text-dark mb-0">Informasi Pelanggan &amp; Site</h2>
                                    <div class="text-body-secondary" style="font-size: 0.74rem;">Identitas mitra &amp; lokasi operasional lapangan</div>
                                </div>
                            </div>
                        </header>
                        <div class="card-body p-3 px-4">
                            <div class="row g-2">
                                <div class="col-sm-7">
                                    <div class="proyek-kv-tile">
                                        <div class="proyek-kv-label">Perusahaan</div>
                                        <div class="proyek-kv-value">{{ $proyek->nama_klien }}</div>
                                    </div>
                                </div>
                                <div class="col-sm-5">
                                    <div class="proyek-kv-tile">
                                        <div class="proyek-kv-label">NPWP</div>
                                        <div class="proyek-kv-value font-monospace">{{ $proyek->pelanggan->npwp ?? '—' }}</div>
                                    </div>
                                </div>
                                <div class="col-sm-5">
                                    <div class="proyek-kv-tile">
                                        <div class="proyek-kv-label">PIC Lapangan</div>
                                        <div class="proyek-kv-value">{{ $proyek->pelanggan->pic_nama ?? ($proyek->user->displayName ?? '—') }}</div>
                                    </div>
                                </div>
                                <div class="col-sm-7">
                                    <div class="proyek-kv-tile">
                                        <div class="proyek-kv-label">Kontak Resmi</div>
                                        <div class="proyek-kv-value small fw-medium">
                                            {{ $proyek->pelanggan->pic_telepon ?? '—' }} &bull; {{ $proyek->pelanggan->pic_email ?? ($proyek->user->email ?? '—') }}
                                        </div>
                                    </div>
                                </div>
                                <div class="col-12">
                                    <div class="proyek-kv-tile">
                                        <div class="proyek-kv-label">Lokasi Site</div>
                                        <div class="proyek-kv-value text-primary"><i class="bi bi-geo-alt-fill text-danger me-1"></i>{{ $proyek->lokasi_site ?: '—' }}</div>
                                    </div>
                                </div>
                                <div class="col-12">
                                    <div class="proyek-kv-tile">
                                        <div class="proyek-kv-label">Catatan Klien</div>
                                        <div class="proyek-kv-value fw-normal text-secondary">{{ $proyek->catatan_pelanggan ?: '-' }}</div>
                                    </div>
                                </div>
                            </div>
                        </div>
                    </article>
                </div>

                <div class="col-lg-6">
                    <article class="card proyek-section-card h-100">
                        <header class="proyek-card-head">
                            <div class="proyek-card-head-left">
                                <span class="proyek-head-icon"><i class="bi bi-file-earmark-check-fill"></i></span>
                                <div>
                                    <h2 class="h6 fw-bold text-dark mb-0">Status Kontrak &amp; Operasional</h2>
                                    <div class="text-body-secondary" style="font-size: 0.74rem;">Detail perjanjian, periode sewa, dan unit terpasang</div>
                                </div>
                            </div>
                            @if($proyek->kontrak)
                                <span class="badge bg-success-subtle text-success-emphasis border border-success-subtle rounded-pill px-2.5 py-1 fw-semibold">
                                    <i class="bi bi-check-circle-fill text-success me-1"></i>{{ $proyek->kontrak->status_kontrak }}
                                </span>
                            @endif
                        </header>
                        <div class="card-body p-3 px-4">
                            @if($proyek->kontrak)
                                <div class="row g-2">
                                    <div class="col-sm-6">
                                        <div class="proyek-kv-tile">
                                            <div class="proyek-kv-label">Nomor Kontrak</div>
                                            <div class="proyek-kv-value font-monospace text-primary">{{ $proyek->kontrak->nomor_kontrak }}</div>
                                        </div>
                                    </div>
                                    <div class="col-sm-6">
                                        <div class="proyek-kv-tile">
                                            <div class="proyek-kv-label">Unit Terpasang</div>
                                            <div class="proyek-kv-value">{{ $proyek->kontrak->unit_terpasang }} Unit</div>
                                        </div>
                                    </div>
                                    <div class="col-12">
                                        <div class="proyek-kv-tile">
                                            <div class="proyek-kv-label">Judul Proyek</div>
                                            <div class="proyek-kv-value">{{ $proyek->kontrak->judul_proyek }}</div>
                                        </div>
                                    </div>
                                    <div class="col-sm-7">
                                        <div class="proyek-kv-tile">
                                            <div class="proyek-kv-label">Periode Kontrak</div>
                                            <div class="proyek-kv-value">
                                                {{ $proyek->kontrak->tgl_mulai ? $proyek->kontrak->tgl_mulai->format('d M Y') : '—' }} s/d
                                                {{ $proyek->kontrak->tgl_selesai ? $proyek->kontrak->tgl_selesai->format('d M Y') : '—' }}
                                                <span class="text-secondary fw-normal">({{ $proyek->kontrak->durasi_tahun }} Thn)</span>
                                            </div>
                                        </div>
                                    </div>
                                    <div class="col-sm-5">
                                        <div class="proyek-kv-tile">
                                            <div class="proyek-kv-label">Biaya OTC</div>
                                            <div class="proyek-kv-value">Rp {{ number_format($proyek->kontrak->biaya_otc, 0, ',', '.') }}</div>
                                        </div>
                                    </div>
                                    @if(!empty($contractSlaFinancial))
                                        <div class="col-12">
                                            <div class="proyek-kv-tile d-flex justify-content-between align-items-center flex-wrap gap-2">
                                                <div>
                                                    <div class="proyek-kv-label">SLA Kontrak &amp; Potongan Biaya SLA</div>
                                                    <div class="proyek-kv-value d-flex align-items-center gap-2 flex-wrap">
                                                        <span class="badge {{ $contractSlaFinancial['sla_persen'] < 100 ? 'bg-danger-subtle' : 'bg-success-subtle' }} rounded-pill" style="font-size: 0.72rem;">
                                                            SLA {{ number_format($contractSlaFinancial['sla_persen'], 1) }}%
                                                        </span>
                                                        @if($contractSlaFinancial['potongan_bulanan'] > 0)
                                                            <span class="text-danger fw-bold small">
                                                                Penalti -{{ number_format($contractSlaFinancial['penalti_persen'], 1) }}% (-Rp {{ number_format($contractSlaFinancial['potongan_bulanan'], 0, ',', '.') }}/bln)
                                                            </span>
                                                        @else
                                                            <span class="text-success small fw-semibold">Potongan: Rp 0 (100% Optimal)</span>
                                                        @endif
                                                    </div>
                                                </div>
                                                <a href="{{ route('admin.transaksi.index', ['tab' => 'sla', 'search' => $proyek->kontrak->nomor_kontrak]) }}#sectionBiayaSlaKontrak"
                                                   class="btn btn-sm btn-outline-primary rounded-pill px-3 py-1 fw-semibold" style="font-size: 0.72rem;">
                                                    Atur SLA Kontrak
                                                </a>
                                            </div>
                                        </div>
                                    @endif
                                </div>
                            @else
                                <div class="text-center py-5 bg-light rounded-3 border">
                                    <i class="bi bi-file-earmark-plus fs-2 text-primary opacity-75 d-block mb-2"></i>
                                    <div class="fw-bold text-dark mb-1">Kontrak Resmi Belum Diterbitkan</div>
                                    <small class="text-body-secondary d-block mb-3">Terbitkan kontrak resmi melalui tab Kontrak &amp; Unit.</small>
                                    <button type="button" class="btn btn-sm btn-primary rounded-pill px-3.5 fw-semibold" onclick="document.getElementById('kontrak-tab').click()">
                                        Buka Tab Kontrak <i class="bi bi-arrow-right ms-1"></i>
                                    </button>
                                </div>
                            @endif
                        </div>
                    </article>
                </div>
            </div>

            <!-- Daftar Perangkat Proyek & Adendum -->
            <article class="card proyek-section-card">
                <header class="proyek-card-head">
                    <div class="proyek-card-head-left">
                        <span class="proyek-head-icon"><i class="bi bi-cpu-fill"></i></span>
                        <div>
                            <div class="d-flex align-items-center gap-2">
                                <h2 class="h6 fw-bold text-dark mb-0">Daftar Perangkat Proyek</h2>
                                <span class="badge bg-primary text-white rounded-pill px-2.5 py-0.5 fw-semibold" style="font-size: 0.72rem;">
                                    {{ $proyek->items->count() }} Jenis
                                </span>
                            </div>
                            <div class="text-body-secondary" style="font-size: 0.74rem;">Perangkat kontrak utama dan adendum berjalan</div>
                        </div>
                    </div>
                    <button type="button" class="btn btn-sm btn-outline-primary rounded-3 px-3 fw-semibold" onclick="document.getElementById('kontrak-tab').click()">
                        <i class="bi bi-sliders me-1"></i>Kelola Unit &amp; Adendum
                    </button>
                </header>
                <div class="card-body p-3 px-4">
                    <div class="proyek-sub-banner primary">
                        <div class="d-flex align-items-center gap-2">
                            <span class="badge bg-primary text-white rounded-pill px-2.5 py-1 fw-semibold">Kontrak Utama</span>
                            <span class="fw-semibold text-dark small">{{ $proyek->items->whereNull('id_addendum')->sum('jumlah') }} Unit Terpasang</span>
                        </div>
                        <span class="small text-primary fw-semibold font-monospace">{{ $proyek->kontrak->nomor_kontrak ?? '—' }}</span>
                    </div>
                    <div class="tera-table-container-sm">
                        <table class="table tera-floating-table tera-floating-table-sm align-middle mb-0">
                            <thead>
                                <tr>
                                    <th class="ps-3">Nama Unit</th>
                                    <th>Kode Unit</th>
                                    <th class="text-end">Sewa / Bulan</th>
                                    <th class="text-center">Jumlah</th>
                                    <th class="pe-3 text-end">Subtotal / Bln</th>
                                </tr>
                            </thead>
                            <tbody>
                                @forelse($proyek->items->whereNull('id_addendum') as $it)
                                    <tr>
                                        <td class="ps-3 fw-semibold text-dark">{{ $it->nama_unit_snapshot }}</td>
                                        <td><span class="badge bg-light text-secondary border font-monospace">{{ $it->kode_unit_snapshot ?: 'TERA-UNIT' }}</span></td>
                                        <td class="text-end text-nowrap">Rp {{ number_format($it->harga_sewa_snapshot, 0, ',', '.') }}</td>
                                        <td class="text-center fw-bold">{{ $it->jumlah }}</td>
                                        <td class="pe-3 text-end fw-bold text-primary text-nowrap">Rp {{ number_format($it->subtotal_per_bulan, 0, ',', '.') }}</td>
                                    </tr>
                                @empty
                                    <tr><td colspan="5" class="text-center text-body-secondary py-3">Belum ada unit pada kontrak utama.</td></tr>
                                @endforelse
                            </tbody>
                        </table>
                    </div>

                    @if($proyek->items->whereNotNull('id_addendum')->count() > 0)
                        @foreach($proyek->addenda as $add)
                            <div class="mt-4 pt-3 border-top">
                                <div class="proyek-sub-banner amber">
                                    <div class="d-flex align-items-center flex-wrap gap-2">
                                        <span class="badge bg-warning text-dark rounded-pill px-2.5 py-1 fw-semibold">Adendum: {{ $add->nomor_addendum }}</span>
                                        <span class="fw-semibold text-dark small">{{ $add->judul_addendum }}</span>
                                    </div>
                                    <small class="text-secondary fw-semibold">Efektif: {{ $add->tanggal_efektif->format('d/m/Y') }} &bull; <span class="text-success">+{{ $add->total_unit }} Unit</span></small>
                                </div>
                                <div class="tera-table-container-sm">
                                    <table class="table tera-floating-table tera-floating-table-sm align-middle mb-0">
                                        <thead>
                                            <tr>
                                                <th class="ps-3">Perangkat Adendum</th>
                                                <th>Kode Unit</th>
                                                <th class="text-end">Sewa / Bulan</th>
                                                <th class="text-center">Jumlah</th>
                                                <th class="pe-3 text-end">Subtotal / Bln</th>
                                            </tr>
                                        </thead>
                                        <tbody>
                                            @forelse($add->items as $it)
                                                <tr>
                                                    <td class="ps-3 fw-semibold text-dark">{{ $it->nama_unit_snapshot }}</td>
                                                    <td><span class="badge bg-light text-secondary border font-monospace">{{ $it->kode_unit_snapshot ?: 'ADD-UNIT' }}</span></td>
                                                    <td class="text-end text-nowrap">Rp {{ number_format($it->harga_sewa_snapshot, 0, ',', '.') }}</td>
                                                    <td class="text-center fw-bold text-success">+{{ $it->jumlah }}</td>
                                                    <td class="pe-3 text-end fw-bold text-success text-nowrap">+Rp {{ number_format($it->subtotal_per_bulan, 0, ',', '.') }}</td>
                                                </tr>
                                            @empty
                                                <tr><td colspan="5" class="text-center text-body-secondary py-2">Tidak ada item.</td></tr>
                                            @endforelse
                                        </tbody>
                                    </table>
                                </div>
                            </div>
                        @endforeach
                    @endif
                </div>
            </article>
        </div>

        <!-- TAB 2: PENAWARAN & LELANG -->
        <div class="tab-pane fade {{ $activeTab === 'penawaran' ? 'show active' : '' }}" id="penawaran" role="tabpanel">
            <form action="{{ route('admin.proyek.penawaran.store', $proyek->id_request) }}" method="POST" enctype="multipart/form-data" class="proyek-form-card">
                @csrf
                <div class="row g-3">
                    <div class="col-lg-6">
                        <article class="card proyek-section-card h-100">
                            <header class="proyek-card-head">
                                <div class="proyek-card-head-left">
                                    <span class="proyek-head-icon"><i class="bi bi-file-earmark-text-fill"></i></span>
                                    <div>
                                        <h2 class="h6 fw-bold text-dark mb-0">1. Penawaran Harga Komersial</h2>
                                        <div class="text-body-secondary" style="font-size: 0.74rem;">Nomor surat, masa berlaku, dan nilai penawaran</div>
                                    </div>
                                </div>
                            </header>
                            <div class="card-body p-4">
                                <div class="mb-3">
                                    <label class="form-label">Nomor Surat Penawaran <span class="text-danger">*</span></label>
                                    <input type="text" name="nomor_penawaran" class="form-control form-control-sm font-monospace" value="{{ $proyek->penawaran->nomor_penawaran ?? ('QUO/' . date('Ym') . '/' . str_pad($proyek->id_request, 4, '0', STR_PAD_LEFT)) }}" required>
                                </div>
                                <div class="row g-2 mb-3">
                                    <div class="col-6">
                                        <label class="form-label">Tanggal Penawaran <span class="text-danger">*</span></label>
                                        <input type="date" name="tanggal_penawaran" class="form-control form-control-sm" value="{{ $proyek->penawaran && $proyek->penawaran->tanggal_penawaran ? $proyek->penawaran->tanggal_penawaran->format('Y-m-d') : date('Y-m-d') }}" required>
                                    </div>
                                    <div class="col-6">
                                        <label class="form-label">Masa Berlaku</label>
                                        <input type="date" name="masa_berlaku" class="form-control form-control-sm" value="{{ $proyek->penawaran && $proyek->penawaran->masa_berlaku ? $proyek->penawaran->masa_berlaku->format('Y-m-d') : date('Y-m-d', strtotime('+30 days')) }}">
                                    </div>
                                </div>
                                <div class="mb-3">
                                    <label class="form-label">Nilai Penawaran (Rp) <span class="text-danger">*</span></label>
                                    <input type="number" step="0.01" name="nilai_penawaran" class="form-control form-control-sm fw-semibold" value="{{ $proyek->penawaran->nilai_penawaran ?? $proyek->estimasi_total }}" required>
                                </div>
                                <div class="mb-3">
                                    <label class="form-label">Lampiran Penawaran</label>
                                    <input type="file" name="file_penawaran" class="form-control form-control-sm">
                                    @if($proyek->penawaran && $proyek->penawaran->file_penawaran)
                                        <div class="mt-1 small">
                                            <a href="{{ $proyek->penawaran->file_penawaran_url }}" target="_blank" class="text-primary fw-semibold"><i class="bi bi-paperclip me-1"></i>Lihat File Tersimpan</a>
                                        </div>
                                    @endif
                                </div>
                                <div>
                                    <label class="form-label">Catatan Komersial</label>
                                    <textarea name="catatan_penawaran" rows="3" class="form-control form-control-sm">{{ $proyek->penawaran->catatan_penawaran ?? '' }}</textarea>
                                </div>
                            </div>
                        </article>
                    </div>

                    <div class="col-lg-6">
                        <article class="card proyek-section-card h-100">
                            <header class="proyek-card-head">
                                <div class="proyek-card-head-left">
                                    <span class="proyek-head-icon"><i class="bi bi-trophy-fill"></i></span>
                                    <div>
                                        <h2 class="h6 fw-bold text-dark mb-0">2. Status Tender &amp; Pemenang</h2>
                                        <div class="text-body-secondary" style="font-size: 0.74rem;">Hasil evaluasi lelang dan dokumen penawaran final</div>
                                    </div>
                                </div>
                            </header>
                            <div class="card-body p-4">
                                <div class="mb-3">
                                    <label class="form-label">Status Hasil Lelang <span class="text-danger">*</span></label>
                                    <select name="status_lelang" class="form-select form-select-sm fw-semibold" required>
                                        <option value="Menunggu" {{ ($proyek->penawaran->status_lelang ?? '') === 'Menunggu' ? 'selected' : '' }}>Menunggu Hasil Evaluasi</option>
                                        <option value="Menang" {{ ($proyek->penawaran->status_lelang ?? '') === 'Menang' ? 'selected' : '' }}>Menang Tender</option>
                                        <option value="Kalah" {{ ($proyek->penawaran->status_lelang ?? '') === 'Kalah' ? 'selected' : '' }}>Kalah Tender</option>
                                    </select>
                                </div>
                                <div class="mb-3">
                                    <label class="form-label">Nomor Penawaran Resmi</label>
                                    <input type="text" name="nomor_penawaran_resmi" class="form-control form-control-sm font-monospace" placeholder="042/UT/QUO/X/2026" value="{{ $proyek->penawaran->nomor_penawaran_resmi ?? '' }}">
                                </div>
                                <div class="row g-2 mb-3">
                                    <div class="col-6">
                                        <label class="form-label">Tanggal Resmi</label>
                                        <input type="date" name="tanggal_penawaran_resmi" class="form-control form-control-sm" value="{{ $proyek->penawaran && $proyek->penawaran->tanggal_penawaran_resmi ? $proyek->penawaran->tanggal_penawaran_resmi->format('Y-m-d') : '' }}">
                                    </div>
                                    <div class="col-6">
                                        <label class="form-label">Nilai Final (Rp)</label>
                                        <input type="number" step="0.01" name="nilai_penawaran_resmi" class="form-control form-control-sm fw-semibold" value="{{ $proyek->penawaran->nilai_penawaran_resmi ?? '' }}">
                                    </div>
                                </div>
                                <div class="mb-3">
                                    <label class="form-label d-flex justify-content-between align-items-center">
                                        <span>Biaya Pemasangan Awal / OTC (Rp)</span>
                                        <span class="text-muted fw-normal" style="font-size: 0.7rem;">Ditagihkan di awal kontrak</span>
                                    </label>
                                    <input type="number" step="0.01" min="0" name="biaya_otc" class="form-control form-control-sm fw-semibold" value="{{ $proyek->kontrak->biaya_otc ?? ($proyek->biaya_otc ?? 0) }}" placeholder="0">
                                </div>
                                <div class="mb-3">
                                    <label class="form-label">Dokumen Penawaran Resmi (PDF)</label>
                                    <input type="file" name="file_penawaran_resmi" class="form-control form-control-sm">
                                    @if($proyek->penawaran && $proyek->penawaran->file_penawaran_resmi)
                                        <div class="mt-1 small">
                                            <a href="{{ $proyek->penawaran->file_penawaran_resmi_url }}" target="_blank" class="text-primary fw-semibold"><i class="bi bi-paperclip me-1"></i>Buka Dokumen Resmi</a>
                                        </div>
                                    @endif
                                </div>
                                <div class="row g-2 mb-3">
                                    <div class="col-6">
                                        <label class="form-label">Tanggal Hasil Lelang</label>
                                        <input type="date" name="tanggal_hasil_lelang" class="form-control form-control-sm" value="{{ $proyek->penawaran && $proyek->penawaran->tanggal_hasil_lelang ? $proyek->penawaran->tanggal_hasil_lelang->format('Y-m-d') : '' }}">
                                    </div>
                                    <div class="col-6">
                                        <label class="form-label">Berita Acara Pemenang</label>
                                        <input type="file" name="file_hasil_lelang" class="form-control form-control-sm">
                                    </div>
                                </div>
                                <div>
                                    <label class="form-label">Catatan Hasil Lelang</label>
                                    <textarea name="catatan_lelang" rows="2" class="form-control form-control-sm">{{ $proyek->penawaran->catatan_lelang ?? '' }}</textarea>
                                </div>
                            </div>
                        </article>
                    </div>

                    <div class="col-12 text-end">
                        <button type="submit" class="btn btn-primary rounded-3 px-4 py-2 fw-semibold shadow-sm">
                            <i class="bi bi-check2-circle me-1"></i>Simpan Data Penawaran
                        </button>
                    </div>
                </div>
            </form>
        </div>

        <!-- TAB 3: INSTALASI LAPANGAN -->
        <div class="tab-pane fade {{ $activeTab === 'instalasi' ? 'show active' : '' }}" id="instalasi" role="tabpanel">
            <form action="{{ route('admin.proyek.instalasi.store', $proyek->id_request) }}" method="POST" enctype="multipart/form-data" class="proyek-form-card">
                @csrf
                <div class="row g-3">
                    <div class="col-lg-7">
                        <article class="card proyek-section-card">
                            <header class="proyek-card-head">
                                <div class="proyek-card-head-left">
                                    <span class="proyek-head-icon"><i class="bi bi-tools"></i></span>
                                    <div>
                                        <h2 class="h6 fw-bold text-dark mb-0">Jadwal &amp; Catatan Instalasi</h2>
                                        <div class="text-body-secondary" style="font-size: 0.74rem;">Pelaksanaan pengiriman, pemasangan site, dan unggah BAST</div>
                                    </div>
                                </div>
                            </header>
                            <div class="card-body p-4">
                                <div class="mb-3">
                                    <label class="form-label">Status Instalasi <span class="text-danger">*</span></label>
                                    <select name="status_instalasi" class="form-select form-select-sm fw-semibold" required>
                                        <option value="Belum Dimulai" {{ ($proyek->instalasi->status_instalasi ?? '') === 'Belum Dimulai' ? 'selected' : '' }}>Belum Dimulai</option>
                                        <option value="Sedang Berlangsung" {{ ($proyek->instalasi->status_instalasi ?? '') === 'Sedang Berlangsung' ? 'selected' : '' }}>Sedang Berlangsung</option>
                                        <option value="Selesai" {{ ($proyek->instalasi->status_instalasi ?? '') === 'Selesai' ? 'selected' : '' }}>Selesai (Commissioning Berhasil)</option>
                                    </select>
                                </div>
                                <div class="mb-3">
                                    <label class="form-label">Lokasi Instalasi Site</label>
                                    <input type="text" name="lokasi_instalasi" class="form-control form-control-sm" value="{{ $proyek->instalasi->lokasi_instalasi ?? $proyek->lokasi_site }}">
                                </div>
                                <div class="row g-2 mb-3">
                                    <div class="col-md-4">
                                        <label class="form-label">Rencana Mulai</label>
                                        <input type="date" name="tanggal_mulai_rencana" class="form-control form-control-sm" value="{{ $proyek->instalasi && $proyek->instalasi->tanggal_mulai_rencana ? $proyek->instalasi->tanggal_mulai_rencana->format('Y-m-d') : '' }}">
                                    </div>
                                    <div class="col-md-4">
                                        <label class="form-label">Rencana Selesai</label>
                                        <input type="date" name="tanggal_selesai_rencana" class="form-control form-control-sm" value="{{ $proyek->instalasi && $proyek->instalasi->tanggal_selesai_rencana ? $proyek->instalasi->tanggal_selesai_rencana->format('Y-m-d') : '' }}">
                                    </div>
                                    <div class="col-md-4">
                                        <label class="form-label">Selesai Aktual</label>
                                        <input type="date" name="tanggal_selesai_aktual" class="form-control form-control-sm" value="{{ $proyek->instalasi && $proyek->instalasi->tanggal_selesai_aktual ? $proyek->instalasi->tanggal_selesai_aktual->format('Y-m-d') : '' }}">
                                    </div>
                                </div>
                                <div class="mb-3">
                                    <label class="form-label">Unggah BAST / Berita Acara Instalasi</label>
                                    <input type="file" name="file_ba_instalasi" class="form-control form-control-sm">
                                </div>
                                <div class="mb-4">
                                    <label class="form-label">Laporan Teknis Lapangan</label>
                                    <textarea name="catatan_pekerjaan" rows="3" class="form-control form-control-sm">{{ $proyek->instalasi->catatan_pekerjaan ?? '' }}</textarea>
                                </div>
                                <div class="text-end">
                                    <button type="submit" class="btn btn-primary rounded-3 px-4 py-2 fw-semibold shadow-sm">
                                        <i class="bi bi-check2-circle me-1"></i>Simpan Instalasi
                                    </button>
                                </div>
                            </div>
                        </article>
                    </div>

                    <div class="col-lg-5">
                        <article class="card proyek-section-card h-100">
                            <header class="proyek-card-head">
                                <div class="proyek-card-head-left">
                                    <span class="proyek-head-icon"><i class="bi bi-list-check"></i></span>
                                    <div>
                                        <h2 class="h6 fw-bold text-dark mb-0">Checklist Commissioning</h2>
                                        <div class="text-body-secondary" style="font-size: 0.74rem;">Standar uji terima teknis (ATP) di lokasi site</div>
                                    </div>
                                </div>
                            </header>
                            <div class="card-body p-4 d-flex flex-column gap-2">
                                <div class="proyek-check-item"><i class="bi bi-check-circle-fill text-success"></i><span>Pemeriksaan fisik transceiver &amp; power</span></div>
                                <div class="proyek-check-item"><i class="bi bi-check-circle-fill text-success"></i><span>Pengukuran VSWR feeder &amp; grounding</span></div>
                                <div class="proyek-check-item"><i class="bi bi-check-circle-fill text-success"></i><span>Programming frekuensi sesuai alokasi</span></div>
                                <div class="proyek-check-item"><i class="bi bi-check-circle-fill text-success"></i><span>Test call kualitas audio lokasi site</span></div>
                                <div class="proyek-check-item"><i class="bi bi-check-circle-fill text-success"></i><span>Penandatanganan BAST bersama PIC Klien</span></div>
                                <div class="mt-2 p-3 rounded-3 small text-secondary" style="background: #eff6ff; border: 1px solid #bfdbfe;">
                                    <i class="bi bi-info-circle-fill text-primary me-1"></i>
                                    Saat status instalasi diset <strong>Selesai</strong> dan kontrak aktif, status proyek otomatis diperbarui menjadi <strong>Aktif</strong>.
                                </div>
                            </div>
                        </article>
                    </div>
                </div>
            </form>
        </div>

        <!-- TAB 4: KONTRAK SEWA & UNIT TERPASANG -->
        <div class="tab-pane fade {{ $activeTab === 'kontrak' ? 'show active' : '' }}" id="kontrak" role="tabpanel">
            <div class="row g-3">
                <div class="col-lg-5">
                    <article class="card proyek-section-card proyek-form-card h-100">
                        <header class="proyek-card-head">
                            <div class="proyek-card-head-left">
                                <span class="proyek-head-icon"><i class="bi bi-file-earmark-check-fill"></i></span>
                                <div>
                                    <h2 class="h6 fw-bold text-dark mb-0">Penerbitan Kontrak Resmi</h2>
                                    <div class="text-body-secondary" style="font-size: 0.74rem;">Kelola periode, durasi, dan nilai kontrak berjalan</div>
                                </div>
                            </div>
                        </header>
                        <div class="card-body p-4">
                            @if($proyek->kontrak)
                                <div class="proyek-sub-banner primary flex-column align-items-stretch mb-3">
                                    <div class="d-flex justify-content-between align-items-center mb-1">
                                        <span class="font-monospace fw-bold text-primary small">{{ $proyek->kontrak->nomor_kontrak }}</span>
                                        <span class="badge bg-success-subtle text-success-emphasis border border-success-subtle rounded-pill">{{ $proyek->kontrak->status_kontrak }}</span>
                                    </div>
                                    <div class="fw-bold text-dark small mb-1">{{ $proyek->kontrak->judul_proyek }}</div>
                                    <div class="text-body-secondary" style="font-size: 0.74rem;">{{ $proyek->kontrak->tgl_mulai ? $proyek->kontrak->tgl_mulai->format('d/m/Y') : '' }} – {{ $proyek->kontrak->tgl_selesai ? $proyek->kontrak->tgl_selesai->format('d/m/Y') : '' }}</div>
                                    <div class="fw-bold text-primary small mt-1">Total: Rp {{ number_format($proyek->kontrak->nilai_kontrak, 0, ',', '.') }}</div>
                                </div>
                            @endif

                            @php
                                $defaultJudulProyek = $proyek->kontrak 
                                    ? $proyek->kontrak->judul_proyek 
                                    : ('Sewa Perangkat Radio - ' . ($proyek->pelanggan->nama_perusahaan ?? ($proyek->nama_klien ?: 'Klien')));
                                
                                $defaultLokasiSite = $proyek->kontrak 
                                    ? $proyek->kontrak->lokasi_site 
                                    : ($proyek->lokasi_site ?: ($proyek->pelanggan->alamat_kantor ?? ''));

                                $defaultDurasiBulan = $proyek->kontrak && $proyek->kontrak->durasi_bulan 
                                    ? $proyek->kontrak->durasi_bulan 
                                    : ($proyek->durasi_sewa_bulan ?: (($proyek->kontrak->durasi_tahun ?? 1) * 12));
                                if ($defaultDurasiBulan <= 0) $defaultDurasiBulan = 12;

                                $defaultTglMulai = $proyek->kontrak && $proyek->kontrak->tgl_mulai 
                                    ? $proyek->kontrak->tgl_mulai->format('Y-m-d') 
                                    : ($proyek->tgl_mulai_sewa ? \Carbon\Carbon::parse($proyek->tgl_mulai_sewa)->format('Y-m-d') : date('Y-m-d'));

                                $defaultTglSelesai = $proyek->kontrak && $proyek->kontrak->tgl_selesai 
                                    ? $proyek->kontrak->tgl_selesai->format('Y-m-d') 
                                    : \Carbon\Carbon::parse($defaultTglMulai)->addMonths($defaultDurasiBulan)->format('Y-m-d');

                                $defaultNilaiKontrak = $proyek->kontrak 
                                    ? $proyek->kontrak->nilai_kontrak 
                                    : ($proyek->penawaran->nilai_penawaran_resmi ?? ($proyek->estimasi_total ?: 0));

                                $defaultCatatan = $proyek->kontrak 
                                    ? $proyek->kontrak->catatan 
                                    : ($proyek->catatan_pelanggan ?: ('Diterbitkan resmi sesuai permohonan sewa ' . $proyek->nomor_request . ' oleh ' . ($proyek->pelanggan->nama_perusahaan ?? $proyek->nama_klien)));
                            @endphp

                            <form action="{{ route('admin.proyek.kontrak.terbitkan', $proyek->id_request) }}" method="POST">
                                @csrf
                                <input type="hidden" id="tab4RateBulanan" value="{{ $proyek->estimasi_nilai_bulanan ?: ($defaultDurasiBulan > 0 ? round($defaultNilaiKontrak / $defaultDurasiBulan) : 0) }}">

                                <div class="mb-3">
                                    <label class="form-label">Judul Proyek <span class="text-danger">*</span></label>
                                    <input type="text" name="judul_proyek" class="form-control form-control-sm" value="{{ $defaultJudulProyek }}" required>
                                </div>

                                <div class="mb-3">
                                    <label class="form-label">Lokasi Site</label>
                                    <input type="text" name="lokasi_site" class="form-control form-control-sm" value="{{ $defaultLokasiSite }}">
                                </div>

                                <div class="row g-2 mb-3">
                                    <div class="col-6">
                                        <label class="form-label">Tanggal Mulai <span class="text-danger">*</span></label>
                                        <input type="date" name="tgl_mulai" id="tab4TglMulai" class="form-control form-control-sm" value="{{ $defaultTglMulai }}" onchange="syncTab4DatesFromDurasi()" required>
                                    </div>
                                    <div class="col-6">
                                        <label class="form-label">Tanggal Selesai <span class="text-danger">*</span></label>
                                        <input type="date" name="tgl_selesai" id="tab4TglSelesai" class="form-control form-control-sm" value="{{ $defaultTglSelesai }}" onchange="syncTab4DurasiFromDates()" required>
                                    </div>
                                </div>

                                <div class="row g-2 mb-3">
                                    <div class="col-6">
                                        <label class="form-label">Durasi <span class="text-danger">*</span></label>
                                        <select name="durasi_bulan" id="tab4DurasiBulan" class="form-select form-select-sm" onchange="syncTab4DatesFromDurasi()" required>
                                            <option value="6" {{ $defaultDurasiBulan == 6 ? 'selected' : '' }}>6 Bulan (Semester)</option>
                                            <option value="12" {{ $defaultDurasiBulan == 12 ? 'selected' : '' }}>12 Bulan (1 Tahun)</option>
                                            <option value="24" {{ $defaultDurasiBulan == 24 ? 'selected' : '' }}>24 Bulan (2 Tahun)</option>
                                            <option value="36" {{ $defaultDurasiBulan == 36 ? 'selected' : '' }}>36 Bulan (3 Tahun)</option>
                                            <option value="60" {{ $defaultDurasiBulan == 60 ? 'selected' : '' }}>60 Bulan (5 Tahun)</option>
                                        </select>
                                        <input type="hidden" name="durasi_tahun" id="tab4DurasiTahun" value="{{ max(1, round($defaultDurasiBulan / 12)) }}">
                                    </div>
                                    <div class="col-6">
                                        <label class="form-label">Status Kontrak <span class="text-danger">*</span></label>
                                        <select name="status_kontrak" class="form-select form-select-sm" required>
                                            @foreach(['Aktif', 'Menunggu', 'Berakhir', 'Dibatalkan'] as $stOpt)
                                                <option value="{{ $stOpt }}" {{ ($proyek->kontrak->status_kontrak ?? 'Aktif') === $stOpt ? 'selected' : '' }}>{{ $stOpt }}</option>
                                            @endforeach
                                        </select>
                                    </div>
                                </div>

                                <div class="row g-2 mb-3">
                                    <div class="col-6">
                                        <label class="form-label">Biaya OTC (Rp)</label>
                                        <input type="number" step="0.01" name="biaya_otc" class="form-control form-control-sm" value="{{ $proyek->kontrak->biaya_otc ?? 0 }}">
                                    </div>
                                    <div class="col-6">
                                        <label class="form-label">Nilai Total (Rp) <span class="text-danger">*</span></label>
                                        <input type="number" step="0.01" name="nilai_kontrak" id="tab4NilaiKontrak" class="form-control form-control-sm fw-semibold" value="{{ $defaultNilaiKontrak }}" required>
                                    </div>
                                </div>

                                <div class="mb-3">
                                    <label class="form-label">Catatan Kontrak</label>
                                    <textarea name="catatan" rows="2" class="form-control form-control-sm">{{ $defaultCatatan }}</textarea>
                                </div>

                                <button type="submit" class="btn btn-primary rounded-3 py-2 fw-semibold shadow-sm w-100">
                                    <i class="bi bi-check2-circle me-1"></i>{{ $proyek->kontrak ? 'Perbarui Kontrak Sewa' : 'Terbitkan Kontrak Baru' }}
                                </button>
                            </form>
                        </div>
                    </article>
                </div>

                <div class="col-lg-7 d-flex flex-column gap-3">
                    <!-- Kontrak Utama -->
                    <article class="card proyek-section-card">
                        <header class="proyek-card-head">
                            <div class="proyek-card-head-left">
                                <span class="proyek-head-icon"><i class="bi bi-broadcast"></i></span>
                                <div>
                                    <h2 class="h6 fw-bold text-dark mb-0">Perangkat Kontrak Utama</h2>
                                    <div class="text-body-secondary font-monospace" style="font-size: 0.74rem;">{{ $proyek->kontrak->nomor_kontrak ?? '—' }} &bull; {{ $proyek->items->whereNull('id_addendum')->sum('jumlah') }} Unit</div>
                                </div>
                            </div>
                            <div class="d-flex align-items-center gap-2 flex-wrap">
                                <button type="button" class="btn btn-sm btn-primary rounded-3 fw-semibold" data-bs-toggle="modal" data-bs-target="#modalAddendumUnit">
                                    <i class="bi bi-plus-lg me-1"></i>Adendum Unit
                                </button>
                                <button type="button" class="btn btn-sm btn-outline-secondary rounded-3 fw-semibold" data-bs-toggle="modal" data-bs-target="#modalKontrakUlang">
                                    Kontrak Ulang
                                </button>
                            </div>
                        </header>

                        <div class="tera-table-container-sm" style="border-radius: 0;">
                            <table class="table tera-floating-table tera-floating-table-sm align-middle mb-0">
                                <thead>
                                    <tr>
                                        <th class="ps-3">Perangkat</th>
                                        <th>Kode</th>
                                        <th>Status</th>
                                        <th class="text-center">Qty</th>
                                        <th class="pe-3 text-end">Subtotal / Bln</th>
                                    </tr>
                                </thead>
                                <tbody>
                                    @forelse($proyek->items->whereNull('id_addendum') as $it)
                                        <tr>
                                            <td class="ps-3">
                                                <div class="fw-semibold text-dark">{{ $it->nama_unit_snapshot }}</div>
                                                <small class="text-body-secondary">{{ $it->catatan ?: ($it->unit ? $it->unit->merk : 'Standard') }}</small>
                                            </td>
                                            <td><span class="badge bg-light text-secondary border font-monospace">{{ $it->kode_unit_snapshot ?: 'TERA-UNIT' }}</span></td>
                                            <td>
                                                @if($it->unit)
                                                    <span class="badge bg-primary-subtle text-primary border border-primary-subtle rounded-pill">{{ $it->unit->status_unit }}</span>
                                                @else
                                                    <span class="badge bg-secondary-subtle text-secondary-emphasis rounded-pill">Snapshot</span>
                                                @endif
                                            </td>
                                            <td class="text-center fw-bold">{{ $it->jumlah }}</td>
                                            <td class="pe-3 text-end fw-bold text-primary text-nowrap">Rp {{ number_format($it->subtotal_per_bulan, 0, ',', '.') }}</td>
                                        </tr>
                                    @empty
                                        <tr><td colspan="5" class="text-center text-body-secondary py-3">Belum ada unit terdaftar.</td></tr>
                                    @endforelse
                                </tbody>
                            </table>
                        </div>
                    </article>

                    <!-- Adendum Kontrak Berjalan -->
                    <article class="card proyek-section-card">
                        <header class="proyek-card-head">
                            <div class="proyek-card-head-left">
                                <span class="proyek-head-icon"><i class="bi bi-file-earmark-plus-fill"></i></span>
                                <div>
                                    <h2 class="h6 fw-bold text-dark mb-0">Adendum Kontrak Berjalan</h2>
                                    <div class="text-body-secondary" style="font-size: 0.74rem;">Penambahan unit di tengah kontrak aktif tanpa membuat kontrak baru</div>
                                </div>
                            </div>
                        </header>
                        <div class="card-body p-3 px-4">
                            @php
                                $pendingAddenda = $proyek->addenda->whereIn('status_addendum', ['Menunggu Review', 'Diajukan Klien']);
                            @endphp
                            @if($pendingAddenda->count() > 0)
                                <div class="alert alert-warning small rounded-3 mb-3" role="alert">
                                    <i class="bi bi-exclamation-triangle-fill me-1"></i><strong>{{ $pendingAddenda->count() }} Permohonan Adendum Klien Menunggu Review</strong>
                                </div>
                            @endif

                            @if($proyek->addenda->count() > 0)
                                <div class="d-flex flex-column gap-3">
                                    @foreach($proyek->addenda as $idx => $add)
                                        <div class="border rounded-3 p-3 bg-light">
                                            <div class="d-flex justify-content-between align-items-start flex-wrap gap-2 mb-2 pb-2 border-bottom">
                                                <div>
                                                    <div class="d-flex align-items-center gap-2 flex-wrap mb-1">
                                                        <span class="badge bg-warning text-dark rounded-pill">Adendum #{{ $idx + 1 }}</span>
                                                        <span class="fw-bold font-monospace text-primary small">{{ $add->nomor_addendum }}</span>
                                                        @if(in_array($add->status_addendum, ['Menunggu Review', 'Diajukan Klien']))
                                                            <span class="badge bg-warning-subtle text-warning-emphasis border border-warning-subtle rounded-pill">Menunggu Review</span>
                                                        @elseif($add->status_addendum === 'Ditolak')
                                                            <span class="badge bg-danger rounded-pill">Ditolak</span>
                                                        @else
                                                            <span class="badge bg-success-subtle text-success-emphasis border border-success-subtle rounded-pill">{{ $add->status_addendum }}</span>
                                                        @endif
                                                    </div>
                                                    <div class="fw-bold text-dark small">{{ $add->judul_addendum }}</div>
                                                    <small class="text-body-secondary">Efektif: {{ $add->tanggal_efektif ? $add->tanggal_efektif->format('d/m/Y') : '—' }} ({{ $add->durasi_bulan }} Bln)</small>
                                                </div>

                                                @if(in_array($add->status_addendum, ['Menunggu Review', 'Diajukan Klien']))
                                                    <div class="d-flex gap-1">
                                                        <button type="button" class="btn btn-sm btn-success rounded-3 fw-semibold" data-bs-toggle="modal" data-bs-target="#modalSetujuiAddendum_{{ $add->id_addendum }}">Setujui</button>
                                                        <button type="button" class="btn btn-sm btn-outline-danger rounded-3 fw-semibold" data-bs-toggle="modal" data-bs-target="#modalTolakAddendum_{{ $add->id_addendum }}">Tolak</button>
                                                    </div>
                                                @endif
                                            </div>

                                            @if(in_array($add->status_addendum, ['Menunggu Review', 'Diajukan Klien']) && $add->file_dokumen)
                                                <div class="mb-2 small">
                                                    <a href="{{ $add->file_url }}" target="_blank" download class="btn btn-sm btn-outline-primary rounded-3">
                                                        <i class="bi bi-download me-1"></i>Unduh Surat Permohonan Klien
                                                    </a>
                                                </div>
                                            @endif

                                            <div class="tera-table-container-sm mb-2">
                                                <table class="table tera-floating-table tera-floating-table-sm align-middle mb-0">
                                                    <thead>
                                                        <tr>
                                                            <th class="ps-3">Perangkat</th>
                                                            <th>Kode</th>
                                                            <th class="text-center">Qty</th>
                                                            <th class="text-end">Tarif / Bln</th>
                                                            <th class="pe-3 text-end">Subtotal / Bln</th>
                                                        </tr>
                                                    </thead>
                                                    <tbody>
                                                        @forelse($add->items as $it)
                                                            <tr>
                                                                <td class="ps-3 fw-semibold text-dark">{{ $it->nama_unit_snapshot }}</td>
                                                                <td><span class="badge bg-light text-secondary border font-monospace">{{ $it->kode_unit_snapshot ?: 'ADD-UNIT' }}</span></td>
                                                                <td class="text-center fw-bold text-success">+{{ $it->jumlah }}</td>
                                                                <td class="text-end text-nowrap">Rp {{ number_format($it->harga_sewa_snapshot, 0, ',', '.') }}</td>
                                                                <td class="pe-3 text-end fw-bold text-success text-nowrap">+Rp {{ number_format($it->subtotal_per_bulan, 0, ',', '.') }}</td>
                                                            </tr>
                                                        @empty
                                                            <tr><td colspan="5" class="text-center text-body-secondary py-2">Tidak ada item.</td></tr>
                                                        @endforelse
                                                    </tbody>
                                                </table>
                                            </div>

                                            <div class="d-flex justify-content-between align-items-center small flex-wrap gap-2 pt-1">
                                                <span class="text-body-secondary">+{{ $add->total_unit }} Unit &bull; {{ $add->catatan ?: '-' }}</span>
                                                <span class="fw-bold text-primary">Total Adendum: Rp {{ number_format($add->total_nilai_addendum, 0, ',', '.') }}</span>
                                            </div>
                                        </div>
                                    @endforeach
                                </div>
                            @else
                                <div class="text-center py-4 text-body-secondary small">
                                    Belum ada adendum pada kontrak ini.
                                </div>
                            @endif
                        </div>
                    </article>
                </div>
            </div>
        </div>

        <!-- TAB 5: TAGIHAN & INVOICES -->
        <div class="tab-pane fade {{ $activeTab === 'tagihan' ? 'show active' : '' }}" id="tagihan" role="tabpanel">
            <div class="collapse mb-4" id="collapseBuatInvoice">
                <article class="card proyek-section-card proyek-form-card">
                    <header class="proyek-card-head">
                        <div class="proyek-card-head-left">
                            <span class="proyek-head-icon"><i class="bi bi-plus-circle-fill"></i></span>
                            <div>
                                <h3 class="h6 fw-bold text-dark mb-0">Formulir Draft Invoice Baru</h3>
                                <div class="text-body-secondary" style="font-size: 0.74rem;">Buat tagihan bulanan, termin, OTC, atau pelunasan</div>
                            </div>
                        </div>
                    </header>
                    <div class="card-body p-4">
                        <form action="{{ route('admin.proyek.invoice.buat', $proyek->id_request) }}" method="POST">
                            @csrf
                            <div class="row g-3">
                                <div class="col-md-3">
                                    <label class="form-label">Tipe <span class="text-danger">*</span></label>
                                    <select name="tipe" id="draftInvTipe" class="form-select form-select-sm" onchange="autoPresetDraftTax()" required>
                                        <option value="Bulanan">Bulanan (Sewa Barang)</option>
                                        <option value="Pelunasan">Pelunasan (Jual / Sewa)</option>
                                        <option value="Termin">Termin</option>
                                        <option value="OTC">OTC (Jasa Instalasi)</option>
                                        <option value="Ganti Rugi">Ganti Rugi (Rusak/Hilang)</option>
                                    </select>
                                </div>
                                <div class="col-md-3">
                                    <label class="form-label">Periode <span class="text-danger">*</span></label>
                                    <input type="text" name="periode_tagihan" class="form-control form-control-sm" placeholder="Bulan Ke-2 (Desember 2026)" required>
                                </div>
                                <div class="col-md-3">
                                    <label class="form-label">Jatuh Tempo <span class="text-danger">*</span></label>
                                    <input type="date" name="tgl_jatuh_tempo" class="form-control form-control-sm" value="{{ date('Y-m-d', strtotime('+14 days')) }}" required>
                                </div>
                                <div class="col-md-3">
                                    <label class="form-label">Nominal Dasar / DPP (Rp) <span class="text-danger">*</span></label>
                                    <input type="number" step="0.01" name="nominal_dasar" id="draftInvDpp" class="form-control form-control-sm fw-semibold" placeholder="0" oninput="previewDraftInvoiceTax()" required>
                                    <input type="hidden" name="total_tagihan" id="draftInvTotalHidden" value="0">
                                </div>
                                <div class="col-md-6">
                                    <label class="form-label">Skema Pajak (Pilih Otomatis — Tanpa Input Manual)</label>
                                    <select name="jenis_pajak" id="draftInvJenisPajak" class="form-select form-select-sm" onchange="previewDraftInvoiceTax()">
                                        <option value="none">Tanpa Pajak (0%)</option>
                                        <option value="ppn_11" selected>PPN 11% (Penjualan &amp; Sewa Barang)</option>
                                        <option value="pph23_2">Potongan PPh 23 2% (Jasa Instalasi / Jasa Barang)</option>
                                        <option value="ppn_11_pph23_2">PPN 11% + Potongan PPh 23 2% (Sewa &amp; Jasa Lengkap)</option>
                                    </select>
                                </div>
                                <div class="col-md-6">
                                    <label class="form-label">Ringkasan Tagihan Setelah Pajak</label>
                                    <div class="p-2 rounded-3 bg-light border d-flex flex-wrap justify-content-between align-items-center gap-2 small" style="font-size: 0.76rem;">
                                        <span id="draftTaxBreakdownText" class="text-secondary">PPN +Rp 0 &bull; PPh23 -Rp 0</span>
                                        <strong class="text-primary" id="draftTaxTotalText">Total: Rp 0</strong>
                                    </div>
                                </div>
                                <div class="col-12">
                                    <label class="form-label">Catatan</label>
                                    <input type="text" name="catatan" class="form-control form-control-sm" placeholder="Keterangan invoice...">
                                </div>
                                <div class="col-12 text-end">
                                    <button type="button" class="btn btn-sm btn-light border rounded-3 px-3" data-bs-toggle="collapse" data-bs-target="#collapseBuatInvoice">Batal</button>
                                    <button type="submit" class="btn btn-sm btn-primary rounded-3 px-4 fw-semibold">Simpan Draft</button>
                                </div>
                            </div>
                        </form>
                    </div>
                </article>
            </div>

            <article class="card proyek-section-card">
                <header class="proyek-card-head">
                    <div class="proyek-card-head-left">
                        <span class="proyek-head-icon"><i class="bi bi-receipt-cutoff"></i></span>
                        <div>
                            <div class="d-flex align-items-center gap-2">
                                <h2 class="h6 fw-bold text-dark mb-0">Daftar Faktur Tagihan</h2>
                                <span class="badge bg-primary text-white rounded-pill px-2.5 py-0.5 fw-semibold" style="font-size: 0.72rem;">{{ $invoices->count() }} Faktur</span>
                            </div>
                            <div class="text-body-secondary" style="font-size: 0.74rem;">Kelola penerbitan invoice, notifikasi tempo, dan pencatatan pembayaran</div>
                        </div>
                    </div>
                    <button type="button" class="btn btn-sm btn-primary rounded-3 px-3 py-1.5 fw-semibold shadow-sm" data-bs-toggle="collapse" data-bs-target="#collapseBuatInvoice">
                        <i class="bi bi-plus-circle-fill me-1"></i>Buat Draft Tagihan
                    </button>
                </header>

                <div class="tera-table-container">
                    <table class="table tera-floating-table align-middle mb-0">
                        <thead>
                            <tr>
                                <th class="ps-3">No. Invoice</th>
                                <th>Tipe &amp; Periode</th>
                                <th>Jatuh Tempo</th>
                                <th class="text-end">Total</th>
                                <th class="text-end">Terbayar</th>
                                <th class="text-end">Sisa</th>
                                <th>Status</th>
                                <th class="pe-3 text-end">Aksi</th>
                            </tr>
                        </thead>
                        <tbody>
                            @forelse($invoices ?? [] as $inv)
                                @php
                                    $isOverdue = ($inv->status_bayar !== 'Lunas' && $inv->tgl_jatuh_tempo && $inv->tgl_jatuh_tempo->isPast());
                                    $hariTerlambat = $isOverdue ? (int) $inv->tgl_jatuh_tempo->copy()->startOfDay()->diffInDays(now()->startOfDay()) : 0;
                                @endphp
                                <tr>
                                    <td class="ps-3">
                                        <div class="fw-bold font-monospace text-primary">{{ $inv->nomor_invoice }}</div>
                                        <small class="text-body-secondary">{{ $inv->created_at ? $inv->created_at->format('d/m/Y') : '—' }}</small>
                                    </td>
                                    <td>
                                        <span class="badge bg-light text-secondary border mb-1">{{ $inv->tipe }}</span>
                                        <div class="small fw-medium text-dark">{{ $inv->periode_tagihan ?: '—' }}</div>
                                    </td>
                                    <td>
                                        <div class="{{ $isOverdue ? 'text-danger fw-bold' : 'fw-semibold text-dark' }}">{{ $inv->tgl_jatuh_tempo ? $inv->tgl_jatuh_tempo->format('d M Y') : '—' }}</div>
                                        @if($isOverdue)
                                            <span class="badge {{ $hariTerlambat > 0 ? 'bg-danger text-white' : 'bg-warning text-dark' }} rounded-pill mt-1.5 text-nowrap" style="font-size: 0.78rem; padding: 0.32rem 0.7rem;">
                                                {{ $hariTerlambat > 0 ? 'Lewat ' . $hariTerlambat . ' Hari' : 'Hari Ini' }}
                                            </span>
                                        @endif
                                    </td>
                                    <td class="text-end text-nowrap">
                                        <div class="fw-bold text-dark">Rp {{ number_format($inv->total_tagihan, 0, ',', '.') }}</div>
                                        @if((float) ($inv->ppn_persen ?? 0) > 0 || (float) ($inv->pph23_persen ?? 0) > 0)
                                            <div class="d-flex justify-content-end gap-1 flex-wrap mt-0.5">
                                                @if((float) ($inv->ppn_persen ?? 0) > 0)
                                                    <span class="badge bg-info-subtle text-info-emphasis border border-info-subtle" style="font-size: 0.65rem;">+PPN 11%</span>
                                                @endif
                                                @if((float) ($inv->pph23_persen ?? 0) > 0)
                                                    <span class="badge bg-warning-subtle text-warning-emphasis border border-warning-subtle" style="font-size: 0.65rem;">-PPh23 2%</span>
                                                @endif
                                            </div>
                                        @endif
                                    </td>
                                    <td class="text-end fw-semibold text-success text-nowrap">Rp {{ number_format($inv->total_terbayar, 0, ',', '.') }}</td>
                                    <td class="text-end fw-bold text-danger text-nowrap">Rp {{ number_format($inv->sisa_tagihan, 0, ',', '.') }}</td>
                                    <td><span class="badge {{ $inv->status_badge }} rounded-pill">{{ $inv->status_bayar }}</span></td>
                                    <td class="pe-3 text-end text-nowrap">
                                        <div class="btn-group btn-group-sm">
                                            @if($inv->status_bayar === 'Draft')
                                                <form action="{{ route('admin.proyek.invoice.terbitkan', ['id' => $proyek->id_request, 'inv' => $inv->id_pembayaran]) }}" method="POST" class="d-inline" onsubmit="return confirm('Terbitkan invoice ini?');">
                                                    @csrf
                                                    @method('PATCH')
                                                    <button type="submit" class="btn btn-sm btn-success fw-semibold">Terbitkan</button>
                                                </form>
                                            @else
                                                <button type="button" class="btn btn-outline-primary fw-semibold" onclick="bukaModalBayar({{ $inv->id_pembayaran }}, '{{ $inv->nomor_invoice }}', {{ $inv->sisa_tagihan }})">
                                                    Catat Bayar
                                                </button>
                                            @endif
                                            <button type="button" class="btn btn-outline-secondary dropdown-toggle dropdown-toggle-split" data-bs-toggle="dropdown" data-bs-popper-config='{"strategy":"fixed"}' aria-expanded="false" aria-label="Opsi Invoice">
                                                <span class="visually-hidden">Opsi</span>
                                            </button>
                                            <ul class="dropdown-menu dropdown-menu-end shadow-sm">
                                                @if($inv->status_bayar !== 'Lunas' && $inv->status_bayar !== 'Draft' && $inv->status_bayar !== 'Dibatalkan')
                                                    <li>
                                                        <form action="{{ route('admin.invoice.notifikasi.kirim', $inv->id_pembayaran) }}" method="POST" onsubmit="return confirm('Kirim notifikasi tempo ke Email & WA mitra?');">
                                                            @csrf
                                                            <input type="hidden" name="email_klien" value="{{ $proyek->pelanggan && $proyek->pelanggan->pic_email ? $proyek->pelanggan->pic_email : '' }}">
                                                            <input type="hidden" name="wa_klien" value="{{ $proyek->pelanggan && $proyek->pelanggan->pic_telepon ? $proyek->pelanggan->pic_telepon : '' }}">
                                                            <input type="hidden" name="channel" value="all">
                                                            <button type="submit" class="dropdown-item"><i class="bi bi-bell me-2 text-danger"></i>Kirim Notifikasi</button>
                                                        </form>
                                                    </li>
                                                @endif
                                                @if($inv->status_bayar === 'Draft')
                                                    <li>
                                                        <button type="button" class="dropdown-item" onclick="bukaModalBayar({{ $inv->id_pembayaran }}, '{{ $inv->nomor_invoice }}', {{ $inv->sisa_tagihan }})">
                                                            <i class="bi bi-cash me-2 text-success"></i>Catat Bayar
                                                        </button>
                                                    </li>
                                                @endif
                                                <li>
                                                    <button type="button" class="dropdown-item" onclick='openEditInvoiceModal(@json($inv))'>
                                                        <i class="bi bi-pencil me-2 text-primary"></i>Edit Tagihan
                                                    </button>
                                                </li>
                                                <li><hr class="dropdown-divider"></li>
                                                <li>
                                                    <button type="button" class="dropdown-item text-danger" onclick="openHapusInvoiceModal({{ $inv->id_pembayaran }}, '{{ $inv->nomor_invoice }}', 'Rp {{ number_format($inv->total_tagihan, 0, ',', '.') }}')">
                                                        <i class="bi bi-trash me-2"></i>Hapus Tagihan
                                                    </button>
                                                </li>
                                            </ul>
                                        </div>
                                    </td>
                                </tr>
                            @empty
                                <tr><td colspan="8" class="text-center text-body-secondary py-4">Belum ada invoice diterbitkan.</td></tr>
                            @endforelse
                        </tbody>
                    </table>
                </div>
            </article>
        </div>

        <!-- TAB 6: PEMBAYARAN -->
        <div class="tab-pane fade {{ $activeTab === 'pembayaran' ? 'show active' : '' }}" id="pembayaran" role="tabpanel">
            <div class="row g-3">
                <div class="col-lg-5">
                    <article class="card proyek-section-card proyek-form-card h-100">
                        <header class="proyek-card-head">
                            <div class="proyek-card-head-left">
                                <span class="proyek-head-icon"><i class="bi bi-cash-coin"></i></span>
                                <div>
                                    <h2 class="h6 fw-bold text-dark mb-0">Catat Penerimaan Pembayaran</h2>
                                    <div class="text-body-secondary" style="font-size: 0.74rem;">Verifikasi transfer &amp; pelunasan invoice mitra</div>
                                </div>
                            </div>
                        </header>
                        <div class="card-body p-4">
                            <form action="{{ route('admin.proyek.pembayaran.store', $proyek->id_request) }}" method="POST" enctype="multipart/form-data">
                                @csrf
                                <div class="mb-3">
                                    <label class="form-label">Pilih Invoice <span class="text-danger">*</span></label>
                                    <select name="id_pembayaran" id="pembayaranSelectInvoice" class="form-select form-select-sm" onchange="syncAdminPaymentTaxHint()" required>
                                        <option value="">-- Pilih Faktur Tagihan --</option>
                                        @foreach($invoices as $inv)
                                            <option value="{{ $inv->id_pembayaran }}"
                                                    data-sisa="{{ (float) $inv->sisa_tagihan }}"
                                                    data-dpp="{{ (float) $inv->dpp_amount }}"
                                                    data-has-pph23="{{ (float) ($inv->pph23_persen ?? 0) > 0 ? '1' : '0' }}">
                                                {{ $inv->nomor_invoice }} ({{ $inv->periode_tagihan }}) - Sisa: Rp {{ number_format($inv->sisa_tagihan, 0, ',', '.') }}
                                            </option>
                                        @endforeach
                                    </select>
                                </div>

                                <div class="mb-3 p-2.5 rounded-3 bg-light border">
                                    <div class="form-check mb-0">
                                        <input class="form-check-input" type="checkbox" name="potong_pph23" value="1" id="adminPayPotongPph23" onchange="syncAdminPaymentTaxHint()">
                                        <label class="form-check-label small fw-semibold text-dark" for="adminPayPotongPph23">
                                            Potong Pajak PPh 23 (2% dari DPP) saat pembayaran
                                        </label>
                                    </div>
                                    <div id="adminPayTaxHint" class="text-body-secondary mt-1" style="font-size: 0.72rem;">
                                        Centang bila klien memotong PPh 23 sebesar 2% saat transfer.
                                    </div>
                                </div>

                                <div class="row g-2 mb-3">
                                    <div class="col-6">
                                        <label class="form-label">Tanggal Transfer <span class="text-danger">*</span></label>
                                        <input type="date" name="tanggal_bayar" class="form-control form-control-sm" value="{{ date('Y-m-d') }}" required>
                                    </div>
                                    <div class="col-6">
                                        <label class="form-label">Nominal (Rp) <span class="text-danger">*</span></label>
                                        <input type="number" step="0.01" name="nominal_diterima" id="inputNominalBayar" class="form-control form-control-sm fw-semibold" placeholder="0" required>
                                    </div>
                                </div>

                                <div class="row g-2 mb-3">
                                    <div class="col-6">
                                        <label class="form-label">Nama Pengirim <span class="text-danger">*</span></label>
                                        <input type="text" name="nama_pengirim" class="form-control form-control-sm" value="{{ $proyek->nama_klien }}" required>
                                    </div>
                                    <div class="col-6">
                                        <label class="form-label">Bank Pengirim</label>
                                        <input type="text" name="bank_pengirim" class="form-control form-control-sm" placeholder="Mandiri / BCA">
                                    </div>
                                </div>

                                <div class="mb-3">
                                    <label class="form-label">Nomor Referensi Transfer</label>
                                    <input type="text" name="referensi_transfer" class="form-control form-control-sm font-monospace" placeholder="TRF-YYYYMMDD-XXXX">
                                </div>

                                <div class="mb-3">
                                    <label class="form-label">Bukti Transfer <span class="text-muted fw-normal">(JPG, PNG, PDF — Maks. 2 MB)</span></label>
                                    <input type="file" name="file_bukti_transfer" class="form-control form-control-sm" accept=".jpg,.jpeg,.png,.pdf" data-max-mb="2">
                                </div>

                                <div class="mb-3">
                                    <label class="form-label">Catatan Verifikasi</label>
                                    <textarea name="catatan_admin" rows="2" class="form-control form-control-sm"></textarea>
                                </div>

                                <button type="submit" class="btn btn-success rounded-3 py-2 fw-semibold shadow-sm w-100">
                                    <i class="bi bi-check2-circle me-1"></i>Catat &amp; Verifikasi
                                </button>
                            </form>
                        </div>
                    </article>
                </div>

                <div class="col-lg-7">
                    <article class="card proyek-section-card h-100">
                        <header class="proyek-card-head">
                            <div class="proyek-card-head-left">
                                <span class="proyek-head-icon"><i class="bi bi-journal-check"></i></span>
                                <div>
                                    <h2 class="h6 fw-bold text-dark mb-0">Histori Pembayaran Diterima</h2>
                                    <div class="text-body-secondary" style="font-size: 0.74rem;">Riwayat bukti transfer masuk &amp; status verifikasi</div>
                                </div>
                            </div>
                        </header>
                        <div class="card-body p-0">
                            @php
                                $allDetails = collect();
                                foreach($invoices as $inv) {
                                    foreach($inv->detailPembayaran as $det) { $allDetails->push($det); }
                                }
                            @endphp
                            @if($allDetails->isEmpty())
                                <div class="p-5 text-center text-body-secondary small">
                                    <i class="bi bi-cash-stack fs-2 d-block mb-2 opacity-50"></i>
                                    Belum ada transaksi pembayaran tercatat.
                                </div>
                            @else
                                <div class="tera-table-container">
                                    <table class="table tera-floating-table align-middle mb-0">
                                        <thead>
                                            <tr>
                                                <th class="ps-3">Invoice</th>
                                                <th>Tanggal</th>
                                                <th>Nominal</th>
                                                <th>Pengirim</th>
                                                <th>Lampiran</th>
                                                <th>Status</th>
                                                <th class="pe-3 text-end">Aksi</th>
                                            </tr>
                                        </thead>
                                        <tbody>
                                            @foreach($allDetails as $det)
                                                <tr>
                                                    <td class="ps-3 font-monospace small fw-bold text-primary">{{ $det->pembayaran->nomor_invoice ?? '—' }}</td>
                                                    <td class="small text-nowrap">{{ $det->tanggal_bayar ? $det->tanggal_bayar->format('d/m/Y') : '—' }}</td>
                                                    <td class="fw-bold text-dark text-nowrap">Rp {{ number_format($det->nominal_diterima, 0, ',', '.') }}</td>
                                                    <td>
                                                        <div class="small fw-semibold text-dark">{{ $det->nama_pengirim }}</div>
                                                        <small class="text-body-secondary">{{ $det->bank_pengirim }}</small>
                                                    </td>
                                                    <td>
                                                        <div class="d-flex gap-1 align-items-center">
                                                            @if($det->file_bukti_transfer)
                                                                <a href="{{ $det->file_bukti_transfer_url }}" target="_blank" class="badge bg-primary text-decoration-none" title="Bukti Transfer"><i class="bi bi-image me-1"></i>Bukti</a>
                                                            @else
                                                                <span class="text-muted small">—</span>
                                                            @endif
                                                        </div>
                                                    </td>
                                                    <td><span class="badge {{ $det->status_badge }} rounded-pill">{{ $det->status_verifikasi }}</span></td>
                                                    <td class="pe-3 text-end">
                                                        @if($det->status_verifikasi === 'Menunggu Verifikasi')
                                                            <div class="d-inline-flex gap-1">
                                                                <form action="{{ route('admin.proyek.pembayaran.verifikasi', ['id' => $proyek->id_request, 'det' => $det->id_detail]) }}" method="POST" class="d-inline">
                                                                    @csrf @method('PATCH')
                                                                    <input type="hidden" name="aksi" value="terima">
                                                                    <button type="submit" class="btn btn-sm btn-success rounded-3" title="Terima"><i class="bi bi-check-lg"></i></button>
                                                                </form>
                                                                <form action="{{ route('admin.proyek.pembayaran.verifikasi', ['id' => $proyek->id_request, 'det' => $det->id_detail]) }}" method="POST" class="d-inline">
                                                                    @csrf @method('PATCH')
                                                                    <input type="hidden" name="aksi" value="tolak">
                                                                    <button type="submit" class="btn btn-sm btn-outline-danger rounded-3" title="Tolak"><i class="bi bi-x-lg"></i></button>
                                                                </form>
                                                            </div>
                                                        @else
                                                            <span class="text-body-secondary small">Selesai</span>
                                                        @endif
                                                    </td>
                                                </tr>
                                            @endforeach
                                        </tbody>
                                    </table>
                                </div>
                            @endif
                        </div>
                    </article>
                </div>
            </div>
        </div>

        <!-- TAB 7: DOKUMEN & AUDIT LOG -->
        <div class="tab-pane fade {{ $activeTab === 'dokumen' ? 'show active' : '' }}" id="dokumen" role="tabpanel">
            <div class="row g-3">
                <div class="col-lg-7">
                    <article class="card proyek-section-card proyek-form-card h-100">
                        <header class="proyek-card-head">
                            <div class="proyek-card-head-left">
                                <span class="proyek-head-icon"><i class="bi bi-folder2-open"></i></span>
                                <div>
                                    <h2 class="h6 fw-bold text-dark mb-0">Repository Dokumen Proyek</h2>
                                    <div class="text-body-secondary" style="font-size: 0.74rem;">Arsip surat penawaran, kontrak bertandatangan, PO, BAST, dan bukti bayar</div>
                                </div>
                            </div>
                            <button type="button" class="btn btn-sm btn-primary rounded-3 px-3 fw-semibold" data-bs-toggle="collapse" data-bs-target="#collapseUploadDok">
                                <i class="bi bi-cloud-arrow-up me-1"></i>Unggah
                            </button>
                        </header>
                        <div class="card-body p-3 px-4">
                            <div class="collapse mb-3" id="collapseUploadDok">
                                <div class="p-3 bg-light rounded-3 border">
                                    <form action="{{ route('admin.proyek.dokumen.store', $proyek->id_request) }}" method="POST" enctype="multipart/form-data">
                                        @csrf
                                        <div class="row g-2 mb-2">
                                            <div class="col-md-6">
                                                <label class="form-label">Jenis Dokumen <span class="text-danger">*</span></label>
                                                <select name="jenis_dokumen" class="form-select form-select-sm" required>
                                                    <option value="Penawaran">Surat Penawaran</option>
                                                    <option value="Lelang">Dokumen Lelang / Tender</option>
                                                    <option value="Instalasi">BAST Instalasi</option>
                                                    <option value="Kontrak">Kontrak Sewa Bertandatangan</option>
                                                    <option value="PO">Purchase Order (PO)</option>
                                                    <option value="Invoice OTC">Faktur Tagihan OTC</option>
                                                    <option value="Invoice Sewa">Faktur Tagihan Sewa Bulanan</option>
                                                    <option value="Bukti Kirim Invoice">Bukti Kirim Invoice</option>
                                                    <option value="Bukti Terima Invoice">Bukti Terima Invoice</option>
                                                    <option value="Bukti Transfer">Bukti Transfer Pembayaran</option>
                                                    <option value="Pembongkaran">Berita Acara Pembongkaran</option>
                                                    <option value="Lainnya">Dokumen Lainnya</option>
                                                </select>
                                            </div>
                                            <div class="col-md-6">
                                                <label class="form-label">Pilih File <span class="text-danger">*</span></label>
                                                <input type="file" name="file_dokumen" class="form-control form-control-sm" required>
                                            </div>
                                        </div>
                                        <div class="mb-2">
                                            <input type="text" name="keterangan" class="form-control form-control-sm" placeholder="Keterangan dokumen...">
                                        </div>
                                        <div class="text-end">
                                            <button type="button" class="btn btn-sm btn-light border rounded-3" data-bs-toggle="collapse" data-bs-target="#collapseUploadDok">Batal</button>
                                            <button type="submit" class="btn btn-sm btn-primary rounded-3 fw-semibold">Unggah</button>
                                        </div>
                                    </form>
                                </div>
                            </div>

                            <div class="tera-table-container-sm">
                                <table class="table tera-floating-table tera-floating-table-sm align-middle mb-0">
                                    <thead>
                                        <tr>
                                            <th class="ps-3">Nama File</th>
                                            <th>Kategori</th>
                                            <th>Ukuran</th>
                                            <th>Pengunggah</th>
                                            <th class="pe-3 text-end">Unduh</th>
                                        </tr>
                                    </thead>
                                    <tbody>
                                        @forelse($dokumenList ?? [] as $dok)
                                            <tr>
                                                <td class="ps-3">
                                                    <div class="d-flex align-items-center gap-2">
                                                        <i class="bi {{ $dok->icon_class }} fs-5 text-primary"></i>
                                                        <div>
                                                            <div class="fw-semibold text-dark text-truncate" style="max-width: 210px;" title="{{ $dok->nama_file }}">{{ $dok->nama_file }}</div>
                                                            <small class="text-body-secondary">{{ $dok->keterangan ?: '—' }}</small>
                                                        </div>
                                                    </div>
                                                </td>
                                                <td><span class="badge bg-light text-secondary border">{{ $dok->jenis_dokumen }}</span></td>
                                                <td class="small">{{ $dok->ukuran_formatted }}</td>
                                                <td class="small text-body-secondary">{{ $dok->uploader->displayName ?? 'System' }}</td>
                                                <td class="pe-3 text-end">
                                                    <a href="{{ route('admin.proyek.dokumen.download', ['id' => $proyek->id_request, 'dok' => $dok->id_dokumen]) }}" class="btn btn-sm btn-outline-primary rounded-3" title="Unduh">
                                                        <i class="bi bi-download"></i>
                                                    </a>
                                                </td>
                                            </tr>
                                        @empty
                                            <tr><td colspan="5" class="text-center text-body-secondary py-4">Belum ada dokumen tersimpan.</td></tr>
                                        @endforelse
                                    </tbody>
                                </table>
                            </div>
                        </div>
                    </article>
                </div>

                <div class="col-lg-5">
                    <article class="card proyek-section-card h-100">
                        <header class="proyek-card-head">
                            <div class="proyek-card-head-left">
                                <span class="proyek-head-icon"><i class="bi bi-activity"></i></span>
                                <div>
                                    <h2 class="h6 fw-bold text-dark mb-0">Log Aktivitas Proyek</h2>
                                    <div class="text-body-secondary" style="font-size: 0.74rem;">Jejak kronologis seluruh perubahan proyek</div>
                                </div>
                            </div>
                        </header>
                        <div class="list-group list-group-flush" style="max-height: 460px; overflow-y: auto;">
                            @forelse($activityLogs ?? [] as $log)
                                <div class="list-group-item px-4 py-3 small">
                                    <div class="d-flex justify-content-between align-items-center gap-2 mb-1">
                                        <strong class="text-dark">{{ $log->aksi }}</strong>
                                        <span class="badge bg-light text-secondary border rounded-pill" style="font-size: 0.68rem;">{{ $log->created_at->format('d/m/Y H:i') }}</span>
                                    </div>
                                    <div class="text-body-secondary mb-1">{{ $log->deskripsi }}</div>
                                    <div class="text-primary fw-medium" style="font-size: 0.72rem;"><i class="bi bi-person me-1"></i>{{ $log->user->displayName ?? 'Sistem' }}</div>
                                </div>
                            @empty
                                <div class="list-group-item text-center py-4 text-body-secondary small">Belum ada log aktivitas.</div>
                            @endforelse
                        </div>
                    </article>
                </div>
            </div>
        </div>

        <!-- TAB 8: AKHIR KONTRAK -->
        <div class="tab-pane fade {{ $activeTab === 'akhir-kontrak' ? 'show active' : '' }}" id="akhir-kontrak" role="tabpanel">
            <div class="row g-3">
                <div class="col-lg-6">
                    <article class="card proyek-section-card proyek-form-card h-100">
                        <header class="proyek-card-head">
                            <div class="proyek-card-head-left">
                                <span class="proyek-head-icon"><i class="bi bi-flag-fill"></i></span>
                                <div>
                                    <h2 class="h6 fw-bold text-dark mb-0">Penyelesaian Sewa &amp; Pembongkaran</h2>
                                    <div class="text-body-secondary" style="font-size: 0.74rem;">Catat pengembalian perangkat &amp; berita acara pembongkaran</div>
                                </div>
                            </div>
                        </header>
                        <div class="card-body p-4">
                            @if($proyek->status === 'Selesai')
                                <div class="alert alert-success small rounded-3 mb-3">
                                    <i class="bi bi-check-circle-fill me-1"></i>Proyek telah selesai dan seluruh perangkat dikembalikan ke gudang.
                                </div>
                            @else
                                <p class="text-body-secondary small mb-3">
                                    Catat pembongkaran perangkat di lokasi site apabila kontrak tidak diperpanjang.
                                </p>
                            @endif

                            @php
                                $totalUnitBongkar = max(1, (int) ($proyek->items->sum('jumlah') ?: ($proyek->kontrak?->unit_terpasang ?: 1)));
                                $hargaRefBongkar = $proyek->items->map(function ($it) {
                                    if ($it->unit && (float) ($it->unit->harga_jual ?? 0) > 0) return (float) $it->unit->harga_jual;
                                    return max(0, (float) ($it->harga_per_bulan ?? 0) * 12);
                                })->filter(fn ($v) => $v > 0)->avg() ?: 3500000;
                            @endphp
                            @if($proyek->kontrak && (float) ($proyek->kontrak->total_denda_kerusakan ?? 0) > 0)
                                <div class="alert alert-warning small rounded-3 mb-3">
                                    <div class="fw-bold mb-1"><i class="bi bi-exclamation-triangle-fill me-1"></i>Tercatat Kondisi Kontrak: {{ $proyek->kontrak->kondisi_pengembalian }}</div>
                                    <div>Unit Rusak: <strong>{{ $proyek->kontrak->jumlah_unit_rusak }}</strong> (Rp {{ number_format((float) $proyek->kontrak->biaya_ganti_rugi_rusak, 0, ',', '.') }}) &bull; Unit Hilang: <strong>{{ $proyek->kontrak->jumlah_unit_hilang }}</strong> (Rp {{ number_format((float) $proyek->kontrak->biaya_ganti_rugi_hilang, 0, ',', '.') }})</div>
                                    <div class="fw-bold text-danger mt-1">Total Ganti Rugi: Rp {{ number_format((float) $proyek->kontrak->total_denda_kerusakan, 0, ',', '.') }}</div>
                                </div>
                            @endif

                            <form action="{{ route('admin.proyek.bongkar', $proyek->id_request) }}" method="POST" enctype="multipart/form-data">
                                @csrf
                                <div class="mb-3">
                                    <label class="form-label">Tanggal Pembongkaran / Evaluasi Kondisi <span class="text-danger">*</span></label>
                                    <input type="date" name="tanggal_bongkar" class="form-control form-control-sm" value="{{ date('Y-m-d') }}" required>
                                </div>
                                <div class="mb-3">
                                    <label class="form-label">Kondisi Perangkat Kontrak <span class="text-danger">*</span></label>
                                    <select name="kondisi_perangkat" id="bongkarKondisiSelect" class="form-select form-select-sm" onchange="updateBongkarCalc({{ $totalUnitBongkar }})" required>
                                        <option value="Normal & Lengkap">Normal &amp; Komponen Lengkap (Denda 0%)</option>
                                        <option value="Rusak Ringan">Rusak Ringan / Perlu Perawatan (25% nilai unit)</option>
                                        <option value="Rusak Berat">Rusak Berat (50% nilai unit)</option>
                                        <option value="Hilang">Unit Hilang (100% nilai penggantian unit)</option>
                                        <option value="Sebagian Rusak / Hilang">Sebagian Rusak &amp; Hilang (Gabungan)</option>
                                    </select>
                                </div>

                                <div id="bongkarDamageCalcBox" class="p-3 rounded-3 bg-light border mb-3 d-none">
                                    <div class="fw-bold text-dark small mb-2">
                                        <i class="bi bi-calculator me-1 text-danger"></i>Perhitungan Ganti Rugi Kondisi Kontrak (Total {{ $totalUnitBongkar }} Unit)
                                    </div>
                                    <div class="row g-2 mb-2">
                                        <div class="col-6">
                                            <label class="form-label small mb-1">Jumlah Unit Rusak</label>
                                            <input type="number" name="jumlah_unit_rusak" id="bongkarUnitRusak" class="form-control form-control-sm" min="0" max="{{ $totalUnitBongkar }}" value="0" oninput="recalcBongkarPenalty()">
                                        </div>
                                        <div class="col-6">
                                            <label class="form-label small mb-1">Jumlah Unit Hilang</label>
                                            <input type="number" name="jumlah_unit_hilang" id="bongkarUnitHilang" class="form-control form-control-sm" min="0" max="{{ $totalUnitBongkar }}" value="0" oninput="recalcBongkarPenalty()">
                                        </div>
                                        <div class="col-6">
                                            <label class="form-label small mb-1">Nilai Penggantian / Unit (Rp)</label>
                                            <input type="number" name="harga_penggantian_unit" id="bongkarHargaUnit" class="form-control form-control-sm fw-semibold" min="0" value="{{ round($hargaRefBongkar) }}" oninput="recalcBongkarPenalty()">
                                        </div>
                                        <div class="col-6">
                                            <label class="form-label small mb-1">Tarif Kerusakan (%)</label>
                                            <select name="persen_denda_rusak" id="bongkarPersenRusak" class="form-select form-select-sm" onchange="recalcBongkarPenalty()">
                                                <option value="25">25% (Rusak Ringan)</option>
                                                <option value="50">50% (Rusak Berat)</option>
                                                <option value="75">75% (Kerusakan Parah)</option>
                                                <option value="100">100% (Ganti Baru)</option>
                                            </select>
                                        </div>
                                    </div>
                                    <div class="border-top pt-2 mt-2 small" style="font-size: 0.76rem;">
                                        <div class="d-flex justify-content-between"><span>Ganti Rugi Unit Rusak:</span><strong id="prevBiayaRusak">Rp 0</strong></div>
                                        <div class="d-flex justify-content-between"><span>Ganti Rugi Unit Hilang (100%):</span><strong id="prevBiayaHilang">Rp 0</strong></div>
                                        <div class="d-flex justify-content-between pt-1 mt-1 border-top fw-bold text-danger"><span>Total Tagihan Ganti Rugi:</span><strong id="prevTotalDendaKontrak">Rp 0</strong></div>
                                    </div>
                                    <div class="form-check mt-2 mb-0">
                                        <input class="form-check-input" type="checkbox" name="terbitkan_invoice_denda" value="1" id="chkTerbitkanInvDenda" checked>
                                        <label class="form-check-label small fw-semibold text-dark" for="chkTerbitkanInvDenda">
                                            Otomatis terbitkan Invoice Ganti Rugi ke Admin &amp; Portal Klien
                                        </label>
                                    </div>
                                </div>

                                <div class="mb-3">
                                    <label class="form-label">Berita Acara Pembongkaran / Kehilangan (BAP) <span class="text-muted fw-normal">(Maks. 2 MB)</span></label>
                                    <input type="file" name="file_ba_bongkar" class="form-control form-control-sm" accept=".pdf,.jpg,.jpeg,.png" data-max-mb="2">
                                </div>
                                <div class="mb-4">
                                    <label class="form-label">Catatan Kondisi / Pembongkaran</label>
                                    <textarea name="catatan_bongkar" rows="2" class="form-control form-control-sm" placeholder="Jelaskan kronologi kerusakan/kehilangan atau kondisi perangkat..."></textarea>
                                </div>
                                <button type="submit" class="btn btn-danger rounded-3 py-2 fw-semibold shadow-sm w-100" onclick="return confirm('Simpan kondisi kontrak, selesaikan sewa, dan perbarui stok/ganti rugi?');">
                                    <i class="bi bi-box-arrow-in-left me-1"></i>Selesaikan Sewa &amp; Simpan Kondisi Kontrak
                                </button>
                            </form>
                        </div>
                    </article>
                </div>

                <div class="col-lg-6">
                    <article class="card proyek-section-card h-100">
                        <header class="proyek-card-head">
                            <div class="proyek-card-head-left">
                                <span class="proyek-head-icon"><i class="bi bi-arrow-repeat"></i></span>
                                <div>
                                    <h2 class="h6 fw-bold text-dark mb-0">Dampak Penyelesaian &amp; Opsi Renewal</h2>
                                    <div class="text-body-secondary" style="font-size: 0.74rem;">Otomatisasi status aset atau perpanjangan kontrak baru</div>
                                </div>
                            </div>
                        </header>
                        <div class="card-body p-4 d-flex flex-column gap-2">
                            <div class="proyek-check-item"><i class="bi bi-check2-circle text-primary"></i><span>Status proyek otomatis diperbarui menjadi <strong>Selesai</strong>.</span></div>
                            <div class="proyek-check-item"><i class="bi bi-check2-circle text-primary"></i><span>Status kontrak sewa diperbarui menjadi <strong>Berakhir</strong>.</span></div>
                            <div class="proyek-check-item"><i class="bi bi-check2-circle text-primary"></i><span>Unit kembali berstatus <strong>Tersedia</strong> di gudang pusat.</span></div>

                            <div class="mt-auto pt-3">
                                <div class="proyek-sub-banner primary flex-column align-items-start gap-2 mb-0 p-3">
                                    <div class="fw-bold text-dark small"><i class="bi bi-arrow-repeat text-primary me-1"></i>Perpanjangan Kontrak (Renewal)</div>
                                    <p class="text-secondary small mb-1">Gunakan kontrak ulang jika klien melanjutkan masa sewa tanpa pembongkaran perangkat di site.</p>
                                    <button type="button" class="btn btn-sm btn-primary rounded-pill px-3.5 fw-semibold" data-bs-toggle="modal" data-bs-target="#modalKontrakUlang">
                                        <i class="bi bi-plus-circle me-1"></i>Lakukan Kontrak Ulang
                                    </button>
                                </div>
                            </div>
                        </div>
                    </article>
                </div>
            </div>
        </div>
    </div>
</div>

<!-- MODAL: UBAH STATUS PROYEK -->
<div class="modal fade" id="modalUbahStatus" tabindex="-1" aria-hidden="true">
    <div class="modal-dialog modal-dialog-centered">
        <div class="modal-content">
            <form action="{{ route('admin.proyek.status.update', $proyek->id_request) }}" method="POST">
                @csrf @method('PATCH')
                <div class="modal-header">
                    <h2 class="modal-title h5 fw-semibold mb-0">Ubah Status Proyek</h2>
                    <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Tutup"></button>
                </div>
                <div class="modal-body">
                    <div class="mb-3">
                        <label class="form-label">Status Proyek <span class="text-danger">*</span></label>
                        <select name="status" class="form-select form-select-sm" required>
                            @foreach(['Baru', 'Ditinjau', 'Penawaran', 'Menang', 'Kalah', 'Instalasi', 'Aktif', 'Selesai', 'Dibatalkan'] as $stOpt)
                                <option value="{{ $stOpt }}" {{ $proyek->status === $stOpt ? 'selected' : '' }}>{{ $stOpt }}</option>
                            @endforeach
                        </select>
                    </div>
                    <div class="mb-3">
                        <label class="form-label">Tahap Proses</label>
                        <input type="text" name="tahap_proses" class="form-control form-control-sm" value="{{ $proyek->tahap_proses }}">
                    </div>
                    <div>
                        <label class="form-label">Catatan Internal</label>
                        <textarea name="catatan" rows="2" class="form-control form-control-sm">{{ $proyek->catatan_internal }}</textarea>
                    </div>
                </div>
                <div class="modal-footer">
                    <button type="button" class="btn btn-sm btn-outline-secondary" data-bs-dismiss="modal">Batal</button>
                    <button type="submit" class="btn btn-sm btn-primary">Simpan Status</button>
                </div>
            </form>
        </div>
    </div>
</div>

<!-- MODAL: ADDENDUM PENAMBAHAN UNIT -->
<div class="modal fade" id="modalAddendumUnit" tabindex="-1" aria-hidden="true">
    <div class="modal-dialog modal-dialog-centered modal-xl">
        <div class="modal-content">
            <form action="{{ route('admin.proyek.addendum.store', $proyek->id_request) }}" method="POST" id="formAddendumKontrak">
                @csrf
                <input type="hidden" name="items_json" id="inputAddendumItemsJson">
                <div class="modal-header">
                    <div>
                        <h2 class="modal-title h5 fw-semibold mb-0">Adendum Penambahan Unit</h2>
                        <small class="text-body-secondary">Mengacu ke kontrak utama <span class="font-monospace">{{ $proyek->kontrak->nomor_kontrak ?? '—' }}</span></small>
                    </div>
                    <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Tutup"></button>
                </div>
                <div class="modal-body">
                    <div class="row g-2 mb-3">
                        <div class="col-md-4">
                            <label class="form-label">Kontrak Acuan</label>
                            <input type="text" class="form-control form-control-sm bg-body-tertiary font-monospace" value="{{ $proyek->kontrak->nomor_kontrak ?? '—' }}" readonly>
                        </div>
                        <div class="col-md-4">
                            <label class="form-label">Nomor Adendum <span class="text-danger">*</span></label>
                            <input type="text" name="nomor_addendum" id="inputNomorAddendum" class="form-control form-control-sm font-monospace"
                                   value="{{ $proyek->kontrak ? $proyek->kontrak->nomor_kontrak . '/ADD-' . str_pad(($proyek->addenda->count() ?? 0) + 1, 2, '0', STR_PAD_LEFT) : 'ADD-01' }}" required>
                        </div>
                        <div class="col-md-4">
                            <label class="form-label">Tanggal Efektif <span class="text-danger">*</span></label>
                            <input type="date" name="tgl_efektif" id="inputAddendumTglEfektif" class="form-control form-control-sm" value="{{ date('Y-m-d') }}" onchange="kalkulasiAddendumMulti()" required>
                        </div>
                        <div class="col-12">
                            <label class="form-label">Judul Adendum <span class="text-danger">*</span></label>
                            <input type="text" name="judul_addendum" class="form-control form-control-sm"
                                   value="Adendum No. {{ ($proyek->addenda->count() ?? 0) + 1 }} - Penambahan Unit Operasional" required>
                        </div>
                    </div>

                    <div class="p-3 bg-body-tertiary rounded border mb-3">
                        <div class="d-flex justify-content-between align-items-center mb-2">
                            <span class="fw-semibold small">Daftar Perangkat Tambahan</span>
                            <button type="button" class="btn btn-sm btn-outline-primary" onclick="tambahBarisAddendum()">
                                <i class="bi bi-plus-lg me-1"></i>Tambah Baris
                            </button>
                        </div>

                        <div class="table-responsive bg-white rounded border">
                            <table class="table table-sm align-middle mb-0" id="tableAddendumMulti">
                                <thead class="table-light">
                                    <tr>
                                        <th style="min-width: 240px;">Perangkat</th>
                                        <th class="text-center" style="width: 100px;">Qty</th>
                                        <th style="width: 150px;">Tarif / Bln</th>
                                        <th class="text-end" style="width: 150px;">Subtotal / Bln</th>
                                        <th class="text-center" style="width: 45px;">Aksi</th>
                                    </tr>
                                </thead>
                                <tbody id="tbodyAddendumMulti">
                                    <tr id="addendum_row_1" class="addendum-item-row">
                                        <td>
                                            <select name="items[0][id_unit]" class="form-select form-select-sm addendum-row-unit-select" onchange="onAddendumRowUnitChange('addendum_row_1')" required>
                                                <option value="">-- Pilih Perangkat --</option>
                                                @foreach(($availableUnits ?? []) as $u)
                                                    <option value="{{ $u->id_unit }}" data-nama="{{ $u->nama_unit }}" data-kode="{{ $u->kode_unit }}" data-sewa="{{ $u->harga_sewa }}" data-stok="{{ $u->stok }}">
                                                        [{{ $u->kode_unit }}] {{ $u->nama_unit }} (Stok: {{ $u->stok }})
                                                    </option>
                                                @endforeach
                                                <option value="manual">[Input Manual]</option>
                                            </select>
                                            <div class="addendum-row-manual mt-1" style="display: none;">
                                                <input type="text" name="items[0][nama]" class="form-control form-control-sm addendum-row-nama-manual" placeholder="Nama perangkat..." oninput="kalkulasiAddendumMulti()">
                                            </div>
                                        </td>
                                        <td>
                                            <input type="number" name="items[0][qty]" class="form-control form-control-sm text-center addendum-row-qty" value="1" min="1" oninput="kalkulasiAddendumMulti()" required>
                                        </td>
                                        <td>
                                            <input type="number" name="items[0][harga]" class="form-control form-control-sm text-end addendum-row-tarif" value="150000" min="0" step="5000" oninput="kalkulasiAddendumMulti()" required>
                                        </td>
                                        <td class="text-end fw-semibold addendum-row-subtotal">Rp 0</td>
                                        <td class="text-center">
                                            <button type="button" class="btn btn-sm btn-link text-danger p-0" onclick="hapusBarisAddendum('addendum_row_1')" aria-label="Hapus"><i class="bi bi-trash"></i></button>
                                        </td>
                                    </tr>
                                </tbody>
                            </table>
                        </div>
                    </div>

                    <div class="p-3 bg-body-tertiary rounded border mb-3">
                        <div class="row g-2 small">
                            <div class="col-md-3">
                                <span class="text-body-secondary d-block">Sisa Masa Kontrak</span>
                                <strong class="fs-6"><span id="textAddendumSisaBulan">0</span> Bulan</strong>
                            </div>
                            <div class="col-md-3">
                                <span class="text-body-secondary d-block">Total Unit Tambahan</span>
                                <strong class="fs-6 text-primary"><span id="textMultiUnitQty">0</span> Unit</strong>
                            </div>
                            <div class="col-md-3">
                                <span class="text-body-secondary d-block">Tambahan Rutin / Bln</span>
                                <strong class="fs-6 text-success" id="textAddendumTarifBulanan">+Rp 0 / bln</strong>
                            </div>
                            <div class="col-md-3">
                                <span class="text-body-secondary d-block">Total Nilai Adendum</span>
                                <strong class="fs-6 text-primary" id="textAddendumTotalNilai">Rp 0</strong>
                            </div>
                        </div>
                    </div>

                    <div>
                        <label class="form-label">Catatan Adendum</label>
                        <textarea name="catatan" rows="2" class="form-control form-control-sm" placeholder="Keterangan penambahan unit..."></textarea>
                    </div>
                </div>
                <div class="modal-footer">
                    <button type="button" class="btn btn-sm btn-outline-secondary" data-bs-dismiss="modal">Batal</button>
                    <button type="submit" class="btn btn-sm btn-primary">Sahkan Adendum</button>
                </div>
            </form>
        </div>
    </div>
</div>

<!-- MODAL: KONTRAK ULANG / RENEWAL -->
<div class="modal fade" id="modalKontrakUlang" tabindex="-1" aria-hidden="true">
    <div class="modal-dialog modal-dialog-centered modal-lg">
        <div class="modal-content">
            <form action="{{ route('admin.proyek.perpanjang.store', $proyek->id_request) }}" method="POST">
                @csrf
                <div class="modal-header">
                    <div>
                        <h2 class="modal-title h5 fw-semibold mb-0">Kontrak Ulang / Renewal</h2>
                        <small class="text-body-secondary">Perpanjang periode sewa dengan penyesuaian tarif baru.</small>
                    </div>
                    <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Tutup"></button>
                </div>
                <div class="modal-body">
                    <div class="row g-3">
                        <div class="col-md-4">
                            <label class="form-label">Durasi Baru <span class="text-danger">*</span></label>
                            <select name="durasi_tahun" id="selectRenewalDurasi" class="form-select form-select-sm" onchange="kalkulasiRenewal()" required>
                                @for($y = 1; $y <= 5; $y++)
                                    <option value="{{ $y }}" {{ $y === 3 ? 'selected' : '' }}>{{ $y }} Tahun ({{ $y * 12 }} Bln)</option>
                                @endfor
                            </select>
                        </div>
                        <div class="col-md-4">
                            <label class="form-label">Tanggal Mulai Baru <span class="text-danger">*</span></label>
                            <input type="date" name="tgl_mulai" id="inputRenewalTglMulai" class="form-control form-control-sm"
                                   value="{{ $proyek->kontrak && $proyek->kontrak->tgl_selesai ? $proyek->kontrak->tgl_selesai->format('Y-m-d') : date('Y-m-d') }}"
                                   onchange="kalkulasiRenewal()" required>
                        </div>
                        <div class="col-md-4">
                            <label class="form-label">Tanggal Selesai Baru <span class="text-danger">*</span></label>
                            <input type="date" name="tgl_selesai" id="inputRenewalTglSelesai" class="form-control form-control-sm" onchange="syncRenewalDurasiFromSelesai()" required>
                        </div>

                        <div class="col-md-6">
                            <label class="form-label">Tarif Bulanan Baru (Rp) <span class="text-danger">*</span></label>
                            <input type="number" name="tarif_bulanan_baru" id="inputRenewalTarifBulanan" class="form-control form-control-sm"
                                   value="{{ $proyek->kontrak && $proyek->kontrak->durasi_tahun > 0 ? round($proyek->kontrak->nilai_kontrak / ($proyek->kontrak->durasi_tahun * 12)) : 5000000 }}"
                                   min="0" oninput="syncRenewalBulananToTotal()" required>
                        </div>
                        <div class="col-md-6">
                            <label class="form-label">Total Nilai Kontrak Baru (Rp) <span class="text-danger">*</span></label>
                            <input type="number" name="nilai_kontrak_baru" id="inputRenewalNilaiTotal" class="form-control form-control-sm fw-bold text-primary"
                                   min="0" oninput="syncRenewalTotalToBulanan()" required>
                        </div>

                        <div class="col-12">
                            <div class="p-3 bg-body-tertiary rounded border small">
                                <div class="d-flex justify-content-between mb-1">
                                    <span class="text-body-secondary">Periode Baru</span>
                                    <strong id="textRenewalPeriodeSummary">—</strong>
                                </div>
                                <div class="d-flex justify-content-between">
                                    <span class="text-body-secondary">Total Komitmen Baru</span>
                                    <strong class="text-primary" id="textRenewalTotalSummary">Rp 0</strong>
                                </div>
                            </div>
                        </div>

                        <div class="col-12">
                            <label class="form-label">Catatan Perpanjangan</label>
                            <textarea name="catatan" rows="2" class="form-control form-control-sm"></textarea>
                        </div>
                    </div>
                </div>
                <div class="modal-footer">
                    <button type="button" class="btn btn-sm btn-outline-secondary" data-bs-dismiss="modal">Batal</button>
                    <button type="submit" class="btn btn-sm btn-primary">Aktifkan Kontrak Ulang</button>
                </div>
            </form>
        </div>
    </div>
</div>

<!-- MODALS APPROVAL ADDENDUM KLIEN -->
@foreach($proyek->addenda->whereIn('status_addendum', ['Menunggu Review', 'Diajukan Klien']) as $add)
    <div class="modal fade" id="modalSetujuiAddendum_{{ $add->id_addendum }}" tabindex="-1" aria-hidden="true">
        <div class="modal-dialog modal-dialog-centered">
            <div class="modal-content">
                <div class="modal-header">
                    <h2 class="modal-title h5 fw-semibold mb-0">Setujui Adendum Kontrak</h2>
                    <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Tutup"></button>
                </div>
                <form action="{{ route('admin.proyek.addendum.setujui', ['id' => $proyek->id_request, 'add_id' => $add->id_addendum]) }}" method="POST">
                    @csrf
                    <div class="modal-body">
                        <div class="p-3 bg-body-tertiary rounded border small mb-3">
                            <div class="fw-semibold">{{ $add->judul_addendum }}</div>
                            <div class="font-monospace text-primary">{{ $add->nomor_addendum }}</div>
                            <div class="text-body-secondary">+{{ $add->total_unit }} Unit &bull; {{ $add->durasi_bulan }} Bulan</div>
                        </div>
                        <div class="row g-2 mb-3">
                            <div class="col-6">
                                <label class="form-label">Unit Disetujui</label>
                                <input type="number" name="total_unit" class="form-control form-control-sm" value="{{ $add->total_unit }}" min="0" required>
                            </div>
                            <div class="col-6">
                                <label class="form-label">Durasi (Bulan)</label>
                                <input type="number" name="durasi_bulan" class="form-control form-control-sm" value="{{ $add->durasi_bulan }}" min="1" required>
                            </div>
                        </div>
                        <div class="mb-3">
                            <label class="form-label">Tambahan Nilai Bulanan (Rp) <span class="text-danger">*</span></label>
                            <input type="number" step="0.01" name="tambahan_bulanan" class="form-control form-control-sm fw-bold" value="{{ $add->tambahan_bulanan }}" required>
                        </div>
                        <div class="form-check form-switch mb-3">
                            <input class="form-check-input" type="checkbox" name="terbitkan_invoice" value="1" id="switchTerbitkanInv_{{ $add->id_addendum }}" checked>
                            <label class="form-check-label small" for="switchTerbitkanInv_{{ $add->id_addendum }}">Otomatis Terbitkan Invoice Adendum</label>
                        </div>
                        <div>
                            <label class="form-label">Catatan Persetujuan</label>
                            <textarea name="catatan_admin" class="form-control form-control-sm" rows="2"></textarea>
                        </div>
                    </div>
                    <div class="modal-footer">
                        <button type="button" class="btn btn-sm btn-outline-secondary" data-bs-dismiss="modal">Batal</button>
                        <button type="submit" class="btn btn-sm btn-success">Setujui &amp; Berlakukan</button>
                    </div>
                </form>
            </div>
        </div>
    </div>

    <div class="modal fade" id="modalTolakAddendum_{{ $add->id_addendum }}" tabindex="-1" aria-hidden="true">
        <div class="modal-dialog modal-dialog-centered">
            <div class="modal-content">
                <div class="modal-header">
                    <h2 class="modal-title h5 fw-semibold text-danger mb-0">Tolak Pengajuan Adendum</h2>
                    <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Tutup"></button>
                </div>
                <form action="{{ route('admin.proyek.addendum.tolak', ['id' => $proyek->id_request, 'add_id' => $add->id_addendum]) }}" method="POST">
                    @csrf
                    <div class="modal-body">
                        <p class="text-body-secondary small mb-3">Tolak permohonan adendum <strong>{{ $add->nomor_addendum }}</strong>?</p>
                        <div>
                            <label class="form-label">Alasan Penolakan <span class="text-danger">*</span></label>
                            <textarea name="alasan_penolakan" class="form-control form-control-sm" rows="3" required></textarea>
                        </div>
                    </div>
                    <div class="modal-footer">
                        <button type="button" class="btn btn-sm btn-outline-secondary" data-bs-dismiss="modal">Batal</button>
                        <button type="submit" class="btn btn-sm btn-danger">Tolak Adendum</button>
                    </div>
                </form>
            </div>
        </div>
    </div>
@endforeach

<!-- MODAL: EDIT INVOICE -->
<div class="modal fade" id="modalEditInvoice" tabindex="-1" aria-hidden="true">
    <div class="modal-dialog modal-dialog-centered">
        <div class="modal-content">
            <div class="modal-header">
                <div>
                    <h2 class="modal-title h5 fw-semibold mb-0">Edit Data Invoice</h2>
                    <small class="text-body-secondary font-monospace" id="editInvNomor">—</small>
                </div>
                <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Tutup"></button>
            </div>
            <form id="formEditInvoice" action="#" method="POST">
                @csrf @method('PUT')
                <div class="modal-body">
                    <div class="row g-2 mb-3">
                        <div class="col-md-6">
                            <label class="form-label">Tipe <span class="text-danger">*</span></label>
                            <select name="tipe" id="editInvTipe" class="form-select form-select-sm" required>
                                <option value="Bulanan">Bulanan</option>
                                <option value="Pelunasan">Pelunasan</option>
                                <option value="Termin">Termin</option>
                                <option value="OTC">OTC</option>
                                <option value="Ganti Rugi">Ganti Rugi</option>
                            </select>
                        </div>
                        <div class="col-md-6">
                            <label class="form-label">Status Bayar <span class="text-danger">*</span></label>
                            <select name="status_bayar" id="editInvStatus" class="form-select form-select-sm" required>
                                <option value="Draft">Draft</option>
                                <option value="Menunggu Pembayaran">Menunggu Pembayaran</option>
                                <option value="Lunas">Lunas</option>
                                <option value="Terlambat">Terlambat</option>
                                <option value="Dibatalkan">Dibatalkan</option>
                            </select>
                        </div>
                    </div>
                    <div class="mb-3">
                        <label class="form-label">Periode Tagihan <span class="text-danger">*</span></label>
                        <input type="text" name="periode_tagihan" id="editInvPeriode" class="form-control form-control-sm" required>
                    </div>
                    <div class="row g-2 mb-3">
                        <div class="col-md-6">
                            <label class="form-label">Jatuh Tempo <span class="text-danger">*</span></label>
                            <input type="date" name="tgl_jatuh_tempo" id="editInvJatuhTempo" class="form-control form-control-sm" required>
                        </div>
                        <div class="col-md-6">
                            <label class="form-label">Nominal Dasar / DPP (Rp) <span class="text-danger">*</span></label>
                            <input type="number" step="0.01" name="nominal_dasar" id="editInvDpp" class="form-control form-control-sm fw-bold" oninput="previewEditInvoiceTax()" required>
                            <input type="hidden" name="total_tagihan" id="editInvNominal" value="0">
                        </div>
                    </div>
                    <div class="mb-3">
                        <label class="form-label">Skema Pajak (Pilih Otomatis — Tersinkron ke Klien)</label>
                        <select name="jenis_pajak" id="editInvJenisPajak" class="form-select form-select-sm" onchange="previewEditInvoiceTax()">
                            <option value="none">Tanpa Pajak (0%)</option>
                            <option value="ppn_11">PPN 11% (Penjualan &amp; Sewa Barang)</option>
                            <option value="pph23_2">Potongan PPh 23 2% (Jasa Instalasi / Jasa Barang)</option>
                            <option value="ppn_11_pph23_2">PPN 11% + Potongan PPh 23 2% (Sewa &amp; Jasa Lengkap)</option>
                        </select>
                        <div class="p-2 mt-2 rounded-3 bg-light border small" style="font-size: 0.76rem;">
                            <div class="d-flex justify-content-between"><span>+ PPN 11%:</span><strong id="editInvPpnPrev">Rp 0</strong></div>
                            <div class="d-flex justify-content-between text-danger"><span>&minus; Potongan PPh 23 (2%):</span><strong id="editInvPphPrev">-Rp 0</strong></div>
                            <div class="d-flex justify-content-between pt-1 mt-1 border-top fw-bold text-primary"><span>Total Tagihan Neto:</span><strong id="editInvTotalPrev">Rp 0</strong></div>
                        </div>
                    </div>
                    <div>
                        <label class="form-label">Catatan</label>
                        <textarea name="catatan" id="editInvCatatan" class="form-control form-control-sm" rows="2"></textarea>
                    </div>
                </div>
                <div class="modal-footer">
                    <button type="button" class="btn btn-sm btn-outline-secondary" data-bs-dismiss="modal">Batal</button>
                    <button type="submit" class="btn btn-sm btn-primary">Simpan Perubahan</button>
                </div>
            </form>
        </div>
    </div>
</div>

<!-- MODAL: HAPUS INVOICE -->
<div class="modal fade" id="modalHapusInvoice" tabindex="-1" aria-hidden="true">
    <div class="modal-dialog modal-dialog-centered modal-sm">
        <div class="modal-content">
            <div class="modal-header">
                <h2 class="modal-title h6 fw-semibold text-danger mb-0">Hapus Tagihan</h2>
                <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Tutup"></button>
            </div>
            <form id="formHapusInvoice" action="#" method="POST">
                @csrf @method('DELETE')
                <div class="modal-body small">
                    <p class="text-body-secondary mb-2">Hapus tagihan invoice berikut?</p>
                    <div class="p-2 bg-body-tertiary rounded border">
                        <div id="hapusInvNomor" class="font-monospace fw-semibold">—</div>
                        <div id="hapusInvNominal" class="text-danger fw-semibold">—</div>
                    </div>
                </div>
                <div class="modal-footer">
                    <button type="button" class="btn btn-sm btn-outline-secondary" data-bs-dismiss="modal">Batal</button>
                    <button type="submit" class="btn btn-sm btn-danger">Hapus</button>
                </div>
            </form>
        </div>
    </div>
</div>
@endsection

@push('scripts')
<script>
const tglSelesaiKontrakGlobal = "{{ $proyek->kontrak && $proyek->kontrak->tgl_selesai ? $proyek->kontrak->tgl_selesai->format('Y-m-d') : date('Y-m-d', strtotime('+12 months')) }}";

function calcTeraTax(dpp, mode) {
    const base = Math.max(0, parseFloat(dpp) || 0);
    const ppnPct = (mode === 'ppn_11' || mode === 'ppn_11_pph23_2') ? 11 : 0;
    const pphPct = (mode === 'pph23_2' || mode === 'ppn_11_pph23_2') ? 2 : 0;
    const ppn = Math.round(base * ppnPct / 100);
    const pph = Math.round(base * pphPct / 100);
    const total = Math.max(0, base + ppn - pph);
    return { base, ppn, pph, total };
}

function autoPresetDraftTax() {
    const tipe = document.getElementById('draftInvTipe')?.value;
    const sel = document.getElementById('draftInvJenisPajak');
    if (!sel) return;
    if (tipe === 'OTC') {
        sel.value = 'pph23_2';
    } else if (tipe === 'Bulanan' || tipe === 'Pelunasan') {
        sel.value = 'ppn_11';
    } else if (tipe === 'Ganti Rugi') {
        sel.value = 'none';
    }
    previewDraftInvoiceTax();
}

function previewDraftInvoiceTax() {
    const dpp = document.getElementById('draftInvDpp')?.value || 0;
    const mode = document.getElementById('draftInvJenisPajak')?.value || 'none';
    const res = calcTeraTax(dpp, mode);
    const hidden = document.getElementById('draftInvTotalHidden');
    if (hidden) hidden.value = res.total;
    const bEl = document.getElementById('draftTaxBreakdownText');
    const tEl = document.getElementById('draftTaxTotalText');
    if (bEl) bEl.textContent = `PPN +Rp ${res.ppn.toLocaleString('id-ID')} • PPh23 -Rp ${res.pph.toLocaleString('id-ID')}`;
    if (tEl) tEl.textContent = `Total: Rp ${res.total.toLocaleString('id-ID')}`;
}

function previewEditInvoiceTax() {
    const dpp = document.getElementById('editInvDpp')?.value || 0;
    const mode = document.getElementById('editInvJenisPajak')?.value || 'none';
    const res = calcTeraTax(dpp, mode);
    const hidden = document.getElementById('editInvNominal');
    if (hidden) hidden.value = res.total;
    const ppnEl = document.getElementById('editInvPpnPrev');
    const pphEl = document.getElementById('editInvPphPrev');
    const totEl = document.getElementById('editInvTotalPrev');
    if (ppnEl) ppnEl.textContent = 'Rp ' + res.ppn.toLocaleString('id-ID');
    if (pphEl) pphEl.textContent = '-Rp ' + res.pph.toLocaleString('id-ID');
    if (totEl) totEl.textContent = 'Rp ' + res.total.toLocaleString('id-ID');
}

function syncAdminPaymentTaxHint() {
    const sel = document.getElementById('pembayaranSelectInvoice');
    const chk = document.getElementById('adminPayPotongPph23');
    const hint = document.getElementById('adminPayTaxHint');
    const nomInput = document.getElementById('inputNominalBayar');
    if (!sel || !chk || !hint) return;
    const opt = sel.options[sel.selectedIndex];
    if (!opt || !opt.value) return;
    const sisa = parseFloat(opt.dataset.sisa || '0') || 0;
    const dpp = parseFloat(opt.dataset.dpp || '0') || sisa;
    const hasPph = opt.dataset.hasPph23 === '1';
    if (hasPph) {
        chk.checked = true;
        chk.disabled = true;
        hint.textContent = 'Invoice ini sudah menerapkan potongan PPh 23 (2%) pada total tagihannya.';
        if (nomInput) nomInput.value = Math.round(sisa);
    } else {
        chk.disabled = false;
        const pph2 = Math.round(dpp * 0.02);
        if (chk.checked) {
            const net = Math.max(0, Math.round(sisa - pph2));
            hint.textContent = `Potongan PPh 23 (2% dari DPP): -Rp ${pph2.toLocaleString('id-ID')} -> Nominal transfer neto: Rp ${net.toLocaleString('id-ID')}`;
            if (nomInput) nomInput.value = net;
        } else {
            hint.textContent = 'Centang bila klien memotong PPh 23 sebesar 2% saat transfer.';
            if (nomInput) nomInput.value = Math.round(sisa);
        }
    }
}

function bukaModalBayar(idInvoice, nomorInvoice, sisaTagihan) {
    const tabTrigger = document.querySelector('#pembayaran-tab');
    if (tabTrigger) new bootstrap.Tab(tabTrigger).show();
    const select = document.getElementById('pembayaranSelectInvoice');
    if (select) select.value = idInvoice;
    const inputNominal = document.getElementById('inputNominalBayar');
    if (inputNominal && sisaTagihan > 0) inputNominal.value = sisaTagihan;
    syncAdminPaymentTaxHint();
}

function openEditInvoiceModal(inv) {
    document.getElementById('formEditInvoice').action = `/admin/invoice/${inv.id_pembayaran}`;
    document.getElementById('editInvNomor').textContent = inv.nomor_invoice;
    document.getElementById('editInvTipe').value = inv.tipe;
    document.getElementById('editInvPeriode').value = inv.periode_tagihan || '';
    document.getElementById('editInvJatuhTempo').value = inv.tgl_jatuh_tempo ? String(inv.tgl_jatuh_tempo).substring(0, 10) : '';
    const dppVal = (inv.nominal_dasar && parseFloat(inv.nominal_dasar) > 0) ? inv.nominal_dasar : inv.total_tagihan;
    document.getElementById('editInvDpp').value = dppVal;
    document.getElementById('editInvJenisPajak').value = inv.jenis_pajak || 'none';
    document.getElementById('editInvStatus').value = inv.status_bayar;
    document.getElementById('editInvCatatan').value = inv.catatan || '';
    previewEditInvoiceTax();
    new bootstrap.Modal(document.getElementById('modalEditInvoice')).show();
}

function updateBongkarCalc(totalUnit) {
    const sel = document.getElementById('bongkarKondisiSelect');
    const box = document.getElementById('bongkarDamageCalcBox');
    const uRusak = document.getElementById('bongkarUnitRusak');
    const uHilang = document.getElementById('bongkarUnitHilang');
    const pctSel = document.getElementById('bongkarPersenRusak');
    if (!sel || !box) return;
    const val = sel.value;
    if (val === 'Normal & Lengkap') {
        box.classList.add('d-none');
        if (uRusak) uRusak.value = 0;
        if (uHilang) uHilang.value = 0;
    } else {
        box.classList.remove('d-none');
        if (val === 'Rusak Ringan') {
            if (uRusak) uRusak.value = 1;
            if (uHilang) uHilang.value = 0;
            if (pctSel) pctSel.value = '25';
        } else if (val === 'Rusak Berat') {
            if (uRusak) uRusak.value = 1;
            if (uHilang) uHilang.value = 0;
            if (pctSel) pctSel.value = '50';
        } else if (val === 'Hilang') {
            if (uRusak) uRusak.value = 0;
            if (uHilang) uHilang.value = Math.min(totalUnit, 1);
        } else {
            if (uRusak && Number(uRusak.value) === 0) uRusak.value = 1;
            if (uHilang && Number(uHilang.value) === 0) uHilang.value = Math.min(Math.max(0, totalUnit - 1), 1);
        }
    }
    recalcBongkarPenalty();
}

function recalcBongkarPenalty() {
    const rusak = Math.max(0, parseInt(document.getElementById('bongkarUnitRusak')?.value || '0', 10) || 0);
    const hilang = Math.max(0, parseInt(document.getElementById('bongkarUnitHilang')?.value || '0', 10) || 0);
    const harga = Math.max(0, parseFloat(document.getElementById('bongkarHargaUnit')?.value || '0') || 0);
    const pct = Math.max(0, Math.min(100, parseFloat(document.getElementById('bongkarPersenRusak')?.value || '25') || 0));
    const biayaRusak = Math.round(rusak * harga * (pct / 100));
    const biayaHilang = Math.round(hilang * harga);
    const total = biayaRusak + biayaHilang;
    const elR = document.getElementById('prevBiayaRusak');
    const elH = document.getElementById('prevBiayaHilang');
    const elT = document.getElementById('prevTotalDendaKontrak');
    if (elR) elR.textContent = 'Rp ' + biayaRusak.toLocaleString('id-ID');
    if (elH) elH.textContent = 'Rp ' + biayaHilang.toLocaleString('id-ID');
    if (elT) elT.textContent = 'Rp ' + total.toLocaleString('id-ID');
}

function openHapusInvoiceModal(id, noInv, nominal) {
    document.getElementById('formHapusInvoice').action = `/admin/invoice/${id}`;
    document.getElementById('hapusInvNomor').textContent = noInv;
    document.getElementById('hapusInvNominal').textContent = nominal;
    new bootstrap.Modal(document.getElementById('modalHapusInvoice')).show();
}

const availableAddendumUnits = @json($availableUnits ?? []);
let addendumRowCounter = 1;

function getAddendumUnitOptionsHtml(selectedUnitId = '') {
    let html = '<option value="">-- Pilih Perangkat --</option>';
    availableAddendumUnits.forEach(u => {
        const isSel = (selectedUnitId == u.id_unit) ? 'selected' : '';
        const stokBadge = (u.stok !== undefined && u.stok !== null) ? ` (Stok: ${u.stok})` : '';
        html += `<option value="${u.id_unit}" data-nama="${u.nama_unit}" data-kode="${u.kode_unit}" data-sewa="${u.harga_sewa || 150000}" data-stok="${u.stok || 0}" ${isSel}>[${u.kode_unit}] ${u.nama_unit}${stokBadge}</option>`;
    });
    html += '<option value="manual">[Input Manual]</option>';
    return html;
}

function tambahBarisAddendum() {
    const tbody = document.getElementById('tbodyAddendumMulti');
    if (!tbody) return;
    addendumRowCounter++;
    const idx = addendumRowCounter;
    const rowId = 'addendum_row_' + idx;
    const tr = document.createElement('tr');
    tr.id = rowId;
    tr.className = 'addendum-item-row';
    tr.innerHTML = `
        <td>
            <select name="items[${idx}][id_unit]" class="form-select form-select-sm addendum-row-unit-select" onchange="onAddendumRowUnitChange('${rowId}')" required>
                ${getAddendumUnitOptionsHtml()}
            </select>
            <div class="addendum-row-manual mt-1" style="display: none;">
                <input type="text" name="items[${idx}][nama]" class="form-control form-control-sm addendum-row-nama-manual" placeholder="Nama perangkat..." oninput="kalkulasiAddendumMulti()">
            </div>
        </td>
        <td><input type="number" name="items[${idx}][qty]" class="form-control form-control-sm text-center addendum-row-qty" value="1" min="1" oninput="kalkulasiAddendumMulti()" required></td>
        <td><input type="number" name="items[${idx}][harga]" class="form-control form-control-sm text-end addendum-row-tarif" value="150000" min="0" step="5000" oninput="kalkulasiAddendumMulti()" required></td>
        <td class="text-end fw-semibold addendum-row-subtotal">Rp 0</td>
        <td class="text-center"><button type="button" class="btn btn-sm btn-link text-danger p-0" onclick="hapusBarisAddendum('${rowId}')"><i class="bi bi-trash"></i></button></td>
    `;
    tbody.appendChild(tr);
    kalkulasiAddendumMulti();
}

function onAddendumRowUnitChange(rowId) {
    const tr = document.getElementById(rowId);
    if (!tr) return;
    const sel = tr.querySelector('.addendum-row-unit-select');
    const divManual = tr.querySelector('.addendum-row-manual');
    const inputNama = tr.querySelector('.addendum-row-nama-manual');
    const inputTarif = tr.querySelector('.addendum-row-tarif');
    if (sel.value === 'manual') {
        divManual.style.display = 'block';
        if (inputNama) inputNama.focus();
    } else if (sel.value) {
        divManual.style.display = 'none';
        const opt = sel.options[sel.selectedIndex];
        if (inputTarif) inputTarif.value = parseFloat(opt.dataset.sewa) || 150000;
    } else {
        divManual.style.display = 'none';
    }
    kalkulasiAddendumMulti();
}

function hapusBarisAddendum(rowId) {
    const tbody = document.getElementById('tbodyAddendumMulti');
    document.getElementById(rowId)?.remove();
    if (tbody && tbody.querySelectorAll('.addendum-item-row').length === 0) tambahBarisAddendum();
    else kalkulasiAddendumMulti();
}

function kalkulasiAddendumMulti() {
    const tbody = document.getElementById('tbodyAddendumMulti');
    if (!tbody) return;
    const tglEfektifVal = document.getElementById('inputAddendumTglEfektif')?.value;
    let sisaBulan = 1;
    if (tglEfektifVal && tglSelesaiKontrakGlobal) {
        const d1 = new Date(tglEfektifVal), d2 = new Date(tglSelesaiKontrakGlobal);
        sisaBulan = Math.max(1, (d2.getFullYear() - d1.getFullYear()) * 12 + (d2.getMonth() - d1.getMonth()));
    }

    let grandTotalUnit = 0, grandTotalBulanan = 0;
    const itemsJsonArray = [];

    tbody.querySelectorAll('.addendum-item-row').forEach(tr => {
        const sel = tr.querySelector('.addendum-row-unit-select');
        const inputNamaManual = tr.querySelector('.addendum-row-nama-manual');
        const qty = parseInt(tr.querySelector('.addendum-row-qty')?.value || 1) || 0;
        const tarif = parseFloat(tr.querySelector('.addendum-row-tarif')?.value || 0) || 0;
        const subtotal = qty * tarif;

        const elSub = tr.querySelector('.addendum-row-subtotal');
        if (elSub) elSub.textContent = 'Rp ' + subtotal.toLocaleString('id-ID');

        let idUnit = null, namaItem = '', kodeItem = '';
        if (sel && sel.value === 'manual') {
            namaItem = (inputNamaManual?.value.trim()) ? inputNamaManual.value.trim() : 'Perangkat Radio Tambahan';
            kodeItem = 'ADD-CUST-' + Math.floor(100 + Math.random() * 900);
        } else if (sel && sel.value) {
            idUnit = sel.value;
            const opt = sel.options[sel.selectedIndex];
            namaItem = opt ? opt.dataset.nama : '';
            kodeItem = opt ? opt.dataset.kode : '';
        }

        if (qty > 0 && (idUnit || namaItem)) {
            itemsJsonArray.push({ id_unit: idUnit, nama: namaItem, kode: kodeItem, harga: tarif, qty, subtotal, spek: 'Unit tambahan Adendum' });
            grandTotalUnit += qty;
            grandTotalBulanan += subtotal;
        }
    });

    const hiddenJson = document.getElementById('inputAddendumItemsJson');
    if (hiddenJson) hiddenJson.value = JSON.stringify(itemsJsonArray);

    document.getElementById('textAddendumSisaBulan').textContent = sisaBulan;
    document.getElementById('textMultiUnitQty').textContent = grandTotalUnit;
    document.getElementById('textAddendumTarifBulanan').textContent = '+Rp ' + grandTotalBulanan.toLocaleString('id-ID') + ' / bln';
    document.getElementById('textAddendumTotalNilai').textContent = 'Rp ' + (grandTotalBulanan * sisaBulan).toLocaleString('id-ID');
}

function syncTab4DatesFromDurasi() {
    const tglMulai = document.getElementById('tab4TglMulai').value;
    const selBulan = document.getElementById('tab4DurasiBulan');
    const durasiBulan = parseInt(selBulan ? selBulan.value : ((document.getElementById('tab4DurasiTahun')?.value || 1) * 12)) || 12;
    const durasiTahun = Math.max(1, Math.round(durasiBulan / 12));
    const inputTahun = document.getElementById('tab4DurasiTahun');
    if (inputTahun) inputTahun.value = durasiTahun;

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
    document.getElementById('tab4TglSelesai').value = endStr;

    // Auto update Nilai Total jika ada rate bulanan
    const rateBulanan = parseFloat(document.getElementById('tab4RateBulanan')?.value || 0);
    const inputNilai = document.getElementById('tab4NilaiKontrak');
    if (rateBulanan > 0 && inputNilai) {
        inputNilai.value = Math.round(rateBulanan * durasiBulan);
    }
}

function syncTab4DurasiFromDates() {
    const tglMulai = document.getElementById('tab4TglMulai').value, tglSelesai = document.getElementById('tab4TglSelesai').value;
    if (!tglMulai || !tglSelesai) return;
    const start = new Date(tglMulai + 'T00:00:00'), end = new Date(tglSelesai + 'T00:00:00');
    if (end < start) { alert('Tanggal selesai tidak boleh sebelum tanggal mulai!'); syncTab4DatesFromDurasi(); return; }
    let months = (end.getFullYear() - start.getFullYear()) * 12 + (end.getMonth() - start.getMonth());
    if ((end.getDate() - start.getDate()) + 1 >= 20 || (end.getDate() >= 28 && start.getDate() === 1)) months += 1;
    
    const sel = document.getElementById('tab4DurasiBulan');
    if (sel) {
        let options = Array.from(sel.options).map(o => parseInt(o.value));
        let closest = options.reduce((prev, curr) => Math.abs(curr - months) < Math.abs(prev - months) ? curr : prev, 12);
        sel.value = closest;
        const inputTahun = document.getElementById('tab4DurasiTahun');
        if (inputTahun) inputTahun.value = Math.max(1, Math.round(closest / 12));
    }
}

function kalkulasiRenewal() {
    const durasiTahun = parseInt(document.getElementById('selectRenewalDurasi').value) || 1;
    const tglMulaiVal = document.getElementById('inputRenewalTglMulai').value;
    if (tglMulaiVal) {
        const parts = tglMulaiVal.split('-');
        if (parts.length >= 3) {
            let end = new Date(Date.UTC(parseInt(parts[0], 10) + durasiTahun, parseInt(parts[1], 10) - 1, parseInt(parts[2], 10)));
            end.setUTCDate(end.getUTCDate() - 1);
            document.getElementById('inputRenewalTglSelesai').value = `${end.getUTCFullYear()}-${String(end.getUTCMonth() + 1).padStart(2, '0')}-${String(end.getUTCDate()).padStart(2, '0')}`;
        }
    }
    syncRenewalBulananToTotal();
}

function syncRenewalDurasiFromSelesai() {
    const tglMulaiVal = document.getElementById('inputRenewalTglMulai').value, tglSelesaiVal = document.getElementById('inputRenewalTglSelesai').value;
    if (!tglMulaiVal || !tglSelesaiVal) return;
    const start = new Date(tglMulaiVal + 'T00:00:00'), end = new Date(tglSelesaiVal + 'T00:00:00');
    if (end < start) { alert('Tanggal selesai baru tidak boleh sebelum tanggal mulai!'); kalkulasiRenewal(); return; }
    let months = (end.getFullYear() - start.getFullYear()) * 12 + (end.getMonth() - start.getMonth());
    if ((end.getDate() - start.getDate()) + 1 >= 20 || (end.getDate() >= 28 && start.getDate() === 1)) months += 1;
    const years = Math.max(1, Math.round(months / 12));
    const sel = document.getElementById('selectRenewalDurasi');
    if (sel?.querySelector(`option[value="${years}"]`)) sel.value = years;
    syncRenewalBulananToTotal();
}

function syncRenewalBulananToTotal() {
    const durasiTahun = parseInt(document.getElementById('selectRenewalDurasi').value) || 1;
    const total = (parseFloat(document.getElementById('inputRenewalTarifBulanan').value) || 0) * (durasiTahun * 12);
    document.getElementById('inputRenewalNilaiTotal').value = total;
    updateRenewalPreview(durasiTahun, total);
}

function syncRenewalTotalToBulanan() {
    const durasiTahun = parseInt(document.getElementById('selectRenewalDurasi').value) || 1;
    const durasiBulan = durasiTahun * 12;
    const total = parseFloat(document.getElementById('inputRenewalNilaiTotal').value) || 0;
    document.getElementById('inputRenewalTarifBulanan').value = durasiBulan > 0 ? Math.round(total / durasiBulan) : total;
    updateRenewalPreview(durasiTahun, total);
}

function updateRenewalPreview(durasiTahun, total) {
    document.getElementById('textRenewalPeriodeSummary').textContent = `${durasiTahun} Tahun (${document.getElementById('inputRenewalTglMulai').value} s/d ${document.getElementById('inputRenewalTglSelesai').value})`;
    document.getElementById('textRenewalTotalSummary').textContent = 'Rp ' + total.toLocaleString('id-ID');
}

document.addEventListener('DOMContentLoaded', function () {
    if (document.getElementById('tbodyAddendumMulti')) {
        kalkulasiAddendumMulti();
        document.getElementById('modalAddendumUnit')?.addEventListener('show.bs.modal', kalkulasiAddendumMulti);
        document.getElementById('formAddendumKontrak')?.addEventListener('submit', kalkulasiAddendumMulti);
    }
    kalkulasiRenewal();
});
</script>
@endpush
