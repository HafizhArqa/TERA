@extends('layouts.admin')

@section('title', 'Monitoring Angsuran & Tagihan Sewa')

@push('styles')
<link rel="stylesheet" href="{{ asset('css/admin/angsuran.css') }}?v={{ file_exists(public_path('css/admin/angsuran.css')) ? filemtime(public_path('css/admin/angsuran.css')) : time() }}">
@endpush

@section('content')
<div class="container-fluid px-0">

    <!-- Page Header (Identik dengan Pelanggan Korporat & Kelola Unit) -->
    <header class="d-flex flex-column flex-lg-row justify-content-between align-items-start align-items-lg-center gap-3 pb-3 mb-4 border-bottom">
        <div class="flex-grow-1 min-w-0">
            <div class="d-flex align-items-center gap-2 mb-1 flex-wrap">
                <h1 class="h4 fw-semibold mb-0">Monitoring Angsuran &amp; Piutang Sewa</h1>
                <span class="badge bg-primary-subtle text-primary border border-primary-subtle rounded-pill px-2.5 py-0.5" style="font-size: 0.75rem;">Keuangan B2B</span>
            </div>
            <p class="text-body-secondary small mb-0">
                Pusat pengawasan tagihan B2B PT Utama Telekomindo: Invoice Sewa Bulanan, Biaya Instalasi (OTC), dan Pelunasan Kontrak.
            </p>
        </div>
        <div class="d-flex align-items-center justify-content-end gap-2 flex-shrink-0 ms-auto flex-wrap flex-sm-nowrap">
            <a href="{{ route('admin.transaksi.index') }}" class="btn btn-outline-secondary fw-semibold px-3 py-2 rounded-3 shadow-sm d-inline-flex align-items-center gap-2 text-nowrap flex-shrink-0" style="font-size: 0.875rem;">
                <i class="bi bi-arrow-left"></i>
                <span>Ke Daftar Kontrak</span>
            </a>
            <a href="{{ route('admin.laporan-pendapatan.index') }}" class="btn btn-primary fw-semibold px-3 py-2 rounded-3 shadow-sm d-inline-flex align-items-center gap-2 text-nowrap flex-shrink-0" style="font-size: 0.875rem;">
                <i class="bi bi-file-earmark-bar-graph"></i>
                <span>Laporan Keuangan</span>
            </a>
        </div>
    </header>

    <!-- 4 Metric Cards (Identik dengan Desain Dashboard & Kelola Data Unit) -->
    <section aria-label="Ringkasan Monitoring Angsuran" class="row g-3 mb-4">
        <!-- 1. Total Tagihan -->
        <div class="col-12 col-sm-6 col-xl-3">
            <a href="{{ route('admin.angsuran.index', ['status' => 'Semua', 'tipe' => $tipe, 'search' => $search]) }}#sectionDaftarAngsuran" 
               class="card h-100 kpi-card-blue-solid shadow-sm text-decoration-none {{ $status === 'Semua' ? 'border-primary' : '' }}">
                <div class="card-body p-4 d-flex flex-column justify-content-between">
                    <div class="d-flex justify-content-between align-items-start mb-3">
                        <span class="kpi-icon-blue-solid">
                            <i class="bi bi-receipt-cutoff"></i>
                        </span>
                        <span class="kpi-badge-blue-solid">
                            {{ $totalCount ?? 0 }} Faktur
                        </span>
                    </div>
                    <div>
                        <h2 class="small text-body-secondary fw-semibold mb-1">Total Tagihan</h2>
                        <p class="h4 fw-bold text-dark mb-1">Rp {{ number_format($totalTagihan, 0, ',', '.') }}</p>
                        <small class="text-secondary fw-medium d-inline-flex align-items-center" style="font-size: 0.75rem;">
                            <i class="bi bi-layers me-1"></i>Akumulasi seluruh faktur
                        </small>
                    </div>
                </div>
            </a>
        </div>

        <!-- 2. Terbayar Lunas -->
        <div class="col-12 col-sm-6 col-xl-3">
            <a href="{{ route('admin.angsuran.index', ['status' => 'Lunas', 'tipe' => $tipe, 'search' => $search]) }}#sectionDaftarAngsuran" 
               class="card h-100 kpi-card-blue-solid kpi-card-accent-success shadow-sm text-decoration-none {{ $status === 'Lunas' ? 'border-success' : '' }}">
                <div class="card-body p-4 d-flex flex-column justify-content-between">
                    <div class="d-flex justify-content-between align-items-start mb-3">
                        <span class="kpi-icon-blue-solid kpi-icon-success">
                            <i class="bi bi-check2-circle"></i>
                        </span>
                        <span class="kpi-badge-blue-solid kpi-badge-success">
                            {{ $countLunas }} Lunas
                        </span>
                    </div>
                    <div>
                        <h2 class="small text-body-secondary fw-semibold mb-1">Terbayar Lunas</h2>
                        <p class="h4 fw-bold text-dark mb-1">Rp {{ number_format($totalLunas, 0, ',', '.') }}</p>
                        <small class="text-secondary fw-medium d-inline-flex align-items-center" style="font-size: 0.75rem;">
                            <i class="bi bi-cash-stack me-1"></i>Kas masuk terverifikasi
                        </small>
                    </div>
                </div>
            </a>
        </div>

        <!-- 3. Menunggu Pembayaran -->
        <div class="col-12 col-sm-6 col-xl-3">
            <a href="{{ route('admin.angsuran.index', ['status' => 'Menunggu', 'tipe' => $tipe, 'search' => $search]) }}#sectionDaftarAngsuran" 
               class="card h-100 kpi-card-blue-solid kpi-card-accent-warning shadow-sm text-decoration-none {{ $status === 'Menunggu' ? 'border-warning' : '' }}">
                <div class="card-body p-4 d-flex flex-column justify-content-between">
                    <div class="d-flex justify-content-between align-items-start mb-3">
                        <span class="kpi-icon-blue-solid kpi-icon-warning">
                            <i class="bi bi-hourglass-split"></i>
                        </span>
                        <span class="kpi-badge-blue-solid kpi-badge-warning">
                            {{ $countMenunggu }} Pending
                        </span>
                    </div>
                    <div>
                        <h2 class="small text-body-secondary fw-semibold mb-1">Menunggu Bayar</h2>
                        <p class="h4 fw-bold text-dark mb-1">Rp {{ number_format($totalMenunggu, 0, ',', '.') }}</p>
                        <small class="text-secondary fw-medium d-inline-flex align-items-center" style="font-size: 0.75rem;">
                            <i class="bi bi-envelope-paper me-1"></i>Invoice terkirim ke klien
                        </small>
                    </div>
                </div>
            </a>
        </div>

        <!-- 4. Jatuh Tempo / Overdue -->
        <div class="col-12 col-sm-6 col-xl-3">
            <a href="{{ route('admin.angsuran.index', ['status' => 'Terlambat', 'tipe' => $tipe, 'search' => $search]) }}#sectionDaftarAngsuran" 
               class="card h-100 kpi-card-blue-solid kpi-card-accent-danger shadow-sm text-decoration-none {{ $status === 'Terlambat' ? 'border-danger' : '' }}">
                <div class="card-body p-4 d-flex flex-column justify-content-between">
                    <div class="d-flex justify-content-between align-items-start mb-3">
                        <span class="kpi-icon-blue-solid kpi-icon-danger">
                            <i class="bi bi-exclamation-circle-fill"></i>
                        </span>
                        <span class="kpi-badge-blue-solid kpi-badge-danger">
                            {{ $countTerlambat }} Lewat Tempo
                        </span>
                    </div>
                    <div>
                        <h2 class="small text-body-secondary fw-semibold mb-1">Jatuh Tempo</h2>
                        <p class="h4 fw-bold text-dark mb-1">Rp {{ number_format($totalTerlambat, 0, ',', '.') }}</p>
                        <small class="text-secondary fw-medium d-inline-flex align-items-center" style="font-size: 0.75rem;">
                            <i class="bi bi-bell-fill me-1"></i>Perlu follow-up penagihan
                        </small>
                    </div>
                </div>
            </a>
        </div>
    </section>

    <!-- Main Table Card (Identik dengan Kelola Data Unit & Pelanggan) -->
    <section id="sectionDaftarAngsuran" aria-label="Daftar Tagihan &amp; Faktur" class="card shadow-sm border rounded-3 overflow-hidden mb-4">
        <!-- Tabbed Card Header -->
        <header class="card-header bg-white p-3 border-bottom">
            <div class="d-flex flex-column flex-lg-row justify-content-between align-items-lg-center gap-3 pb-3 border-bottom">
                <div class="d-flex align-items-center gap-3">
                    <div class="kpi-icon-blue-solid flex-shrink-0" style="width: 40px; height: 40px; font-size: 1.15rem; border-radius: 10px;">
                        <i class="bi bi-receipt-cutoff"></i>
                    </div>
                    <div>
                        <div class="d-flex align-items-center gap-2">
                            <h2 class="h6 fw-bold text-dark mb-0">Daftar Tagihan &amp; Faktur Invoice</h2>
                            <span class="badge bg-primary text-white rounded-pill px-2 py-0.5 fw-semibold ms-1" style="font-size: 0.75rem;">
                                {{ number_format($invoices->total()) }} Faktur
                            </span>
                        </div>
                        <p class="text-body-secondary small mb-0 mt-0.5">Monitoring status pelunasan sewa bulanan, instalasi (OTC), dan penagihan piutang mitra.</p>
                    </div>
                </div>

                <!-- Quick Alert Badges -->
                <div class="d-flex align-items-center gap-2 flex-wrap">
                    @if($countTerlambat > 0)
                        <span class="badge rounded-pill px-3 py-1.5 fw-semibold d-inline-flex align-items-center gap-1.5"
                              style="font-size: 0.76rem; background-color: #ffffff; color: #dc2626; border: 1.5px solid #f87171;">
                            <i class="bi bi-exclamation-circle-fill" style="color: #dc2626;"></i>
                            <span>{{ $countTerlambat }} Lewat Jatuh Tempo</span>
                        </span>
                    @endif
                    @if($countMenunggu > 0)
                        <span class="badge rounded-pill px-3 py-1.5 fw-semibold d-inline-flex align-items-center gap-1.5"
                              style="font-size: 0.76rem; background-color: #ffffff; color: #854d0e; border: 1.5px solid #eab308;">
                            <i class="bi bi-hourglass-split" style="color: #ca8a04;"></i>
                            <span>{{ $countMenunggu }} Menunggu Bayar</span>
                        </span>
                    @endif
                </div>
            </div>

            <!-- Toolbar Filter Dropdowns & Instant Search -->
            <form action="{{ route('admin.angsuran.index') }}" method="GET" class="pt-3 d-flex flex-column flex-lg-row justify-content-between align-items-lg-center gap-3 no-print">
                @if(request('per_page'))
                    <input type="hidden" name="per_page" value="{{ request('per_page') }}">
                @endif

                <!-- Status & Tipe Dropdowns Group -->
                <div class="d-flex align-items-center flex-wrap gap-2.5">
                    <!-- Dropdown Status -->
                    <div class="d-flex align-items-center gap-2">
                        <label for="selectFilterStatus" class="small fw-bold text-dark text-nowrap d-flex align-items-center mb-0" style="font-size: 0.78rem;">
                            <i class="bi bi-funnel-fill text-primary me-1.5"></i>Status:
                        </label>
                        <select name="status" id="selectFilterStatus" class="form-select form-select-sm rounded-3 fw-semibold text-secondary shadow-xs" style="font-size: 0.82rem; height: 38px; min-width: 185px; border-color: #cbd5e1;" onchange="this.form.submit()">
                            <option value="Semua" {{ $status === 'Semua' ? 'selected' : '' }}>Semua Status ({{ $totalCount }})</option>
                            <option value="Menunggu" {{ $status === 'Menunggu' ? 'selected' : '' }}>Menunggu Bayar ({{ $countMenunggu }})</option>
                            <option value="Terlambat" {{ $status === 'Terlambat' ? 'selected' : '' }}>Jatuh Tempo ({{ $countTerlambat }})</option>
                            <option value="Lunas" {{ $status === 'Lunas' ? 'selected' : '' }}>Lunas ({{ $countLunas }})</option>
                            <option value="Draft" {{ $status === 'Draft' ? 'selected' : '' }}>Draft ({{ $countDraft }})</option>
                        </select>
                    </div>

                    <!-- Dropdown Tipe -->
                    <div class="d-flex align-items-center gap-2 ps-lg-2 border-start">
                        <label for="selectFilterTipe" class="small fw-bold text-dark text-nowrap d-flex align-items-center mb-0 ms-lg-1" style="font-size: 0.78rem;">
                            <i class="bi bi-tag-fill text-primary me-1.5"></i>Tipe:
                        </label>
                        <select name="tipe" id="selectFilterTipe" class="form-select form-select-sm rounded-3 fw-semibold text-secondary shadow-xs" style="font-size: 0.82rem; height: 38px; min-width: 160px; border-color: #cbd5e1;" onchange="this.form.submit()">
                            @foreach(['Semua' => 'Semua Tipe', 'Bulanan' => 'Sewa Bulanan', 'OTC' => 'Biaya OTC', 'Pelunasan' => 'Pelunasan Unit', 'Termin' => 'Termin Proyek'] as $tpVal => $tpLabel)
                                <option value="{{ $tpVal }}" {{ $tipe === $tpVal ? 'selected' : '' }}>
                                    {{ $tpLabel }}
                                </option>
                            @endforeach
                        </select>
                    </div>
                </div>

                <!-- Search Input & Reset Button -->
                <div class="d-flex align-items-center gap-2">
                    <div class="position-relative" style="min-width: 270px;">
                        <i class="bi bi-search position-absolute top-50 start-0 translate-middle-y ms-3 text-secondary" style="font-size: 0.85rem;"></i>
                        <input type="text" name="search" class="form-control rounded-3 ps-5" placeholder="Cari No Invoice, PT, Kontrak..." value="{{ $search }}" style="font-size: 0.84rem; height: 38px; border-color: #cbd5e1;">
                    </div>
                    <button type="submit" class="btn btn-primary fw-semibold px-3 rounded-3" style="height: 38px; font-size: 0.84rem;">Cari</button>
                    @if($status !== 'Semua' || $tipe !== 'Semua' || !empty($search))
                        <a href="{{ route('admin.angsuran.index') }}" class="btn btn-outline-danger rounded-3 px-3 d-flex align-items-center justify-content-center" style="height: 38px; font-size: 0.84rem;" title="Reset Semua Filter">
                            <i class="bi bi-x-lg me-1"></i>Reset
                        </a>
                    @endif
                </div>
            </form>
        </header>

        <!-- Table with Spaced Floating Card Rows -->
        <div class="angsuran-table-container">
            <table class="table angsuran-table align-middle mb-0">
                <thead>
                    <tr>
                        <th class="ps-3" style="min-width: 190px;">No. Invoice &amp; Tipe</th>
                        <th style="min-width: 220px;">Mitra Pelanggan</th>
                        <th style="min-width: 220px;">Kontrak &amp; Proyek</th>
                        <th style="min-width: 170px;">Periode Tagihan</th>
                        <th style="min-width: 140px;">Jatuh Tempo</th>
                        <th class="text-end" style="min-width: 135px;">Total Tagihan</th>
                        <th class="text-end" style="min-width: 130px;">Terbayar</th>
                        <th class="text-end" style="min-width: 135px;">Sisa Piutang</th>
                        <th class="text-center" style="min-width: 120px;">Status</th>
                        <th class="pe-3 text-end" style="min-width: 170px;">Aksi Proyek</th>
                    </tr>
                </thead>
                <tbody>
                    @forelse($invoices as $inv)
                        @php
                            $kontrak = $inv->kontrakSewa;
                            $req = $inv->rentalRequest;
                            $pelanggan = $kontrak ? $kontrak->pelanggan : ($req ? $req->pelanggan : null);
                            $isOverdue = in_array($inv->status_bayar, ['Menunggu', 'Menunggu Pembayaran', 'Terkirim', 'Terlambat']) 
                                         && $inv->tgl_jatuh_tempo 
                                         && $inv->tgl_jatuh_tempo->isPast();
                            $targetProjectId = $inv->id_request ?: ($kontrak ? ($kontrak->id_request ?: $kontrak->id_kontrak) : 1);
                        @endphp
                        <tr class="{{ $isOverdue ? 'row-overdue' : '' }}">
                            <!-- No. Invoice & Tipe -->
                            <td class="ps-3">
                                <div class="fw-bold font-monospace text-dark text-nowrap" style="font-size: 0.88rem;">{{ $inv->nomor_invoice }}</div>
                                <div class="mt-1 d-flex align-items-center gap-2 flex-wrap">
                                    @if($inv->tipe === 'OTC')
                                        <span class="badge badge-tipe-otc rounded-pill px-2.5 py-1 fw-semibold d-inline-flex align-items-center gap-1" style="font-size: 0.7rem;">
                                            <i class="bi bi-tools"></i>
                                            <span>Biaya OTC</span>
                                        </span>
                                    @elseif($inv->tipe === 'Pelunasan')
                                        <span class="badge badge-tipe-pelunasan rounded-pill px-2.5 py-1 fw-semibold d-inline-flex align-items-center gap-1" style="font-size: 0.7rem;">
                                            <i class="bi bi-cash-stack"></i>
                                            <span>Pelunasan 100%</span>
                                        </span>
                                    @elseif($inv->tipe === 'Termin')
                                        <span class="badge badge-tipe-termin rounded-pill px-2.5 py-1 fw-semibold d-inline-flex align-items-center gap-1" style="font-size: 0.7rem;">
                                            <i class="bi bi-clock-history"></i>
                                            <span>Termin</span>
                                        </span>
                                    @else
                                        <span class="badge badge-tipe-bulanan rounded-pill px-2.5 py-1 fw-semibold d-inline-flex align-items-center gap-1" style="font-size: 0.7rem;">
                                            <i class="bi bi-calendar-check"></i>
                                            <span>Sewa Bulanan</span>
                                        </span>
                                    @endif
                                    @if($inv->tanggal_kirim)
                                        <span class="text-body-secondary small text-nowrap d-inline-flex align-items-center gap-1" style="font-size: 0.7rem;">
                                            <i class="bi bi-send text-muted"></i>
                                            <span>{{ $inv->tanggal_kirim->format('d/m/y') }}</span>
                                        </span>
                                    @endif
                                </div>
                            </td>

                            <!-- Mitra Pelanggan -->
                            <td>
                                <div class="d-flex align-items-center gap-3">
                                    <div class="client-avatar-chip">
                                        {{ strtoupper(substr($pelanggan ? $pelanggan->nama_perusahaan : ($req->nama_klien ?? 'UM'), 0, 2)) }}
                                    </div>
                                    <div style="min-width: 0;">
                                        <div class="fw-bold text-dark text-truncate" style="max-width: 175px; font-size: 0.85rem;" title="{{ $pelanggan ? $pelanggan->nama_perusahaan : ($req->nama_klien ?? 'Umum') }}">
                                            {{ $pelanggan ? $pelanggan->nama_perusahaan : ($req->nama_klien ?? 'Umum') }}
                                        </div>
                                        <div class="text-body-secondary small text-truncate d-inline-flex align-items-center gap-1.5 mt-0.5" style="max-width: 175px; font-size: 0.74rem;">
                                            <i class="bi bi-person text-muted"></i>
                                            <span>{{ $pelanggan->pic_nama ?? ($pelanggan->pic_telepon ?? '—') }}</span>
                                        </div>
                                    </div>
                                </div>
                            </td>

                            <!-- Kontrak & Proyek -->
                            <td>
                                @if($kontrak)
                                    <div class="d-inline-flex align-items-center gap-1">
                                        <span class="badge bg-primary-subtle text-primary border border-primary-subtle font-monospace px-2 py-0.5 rounded-pill" style="font-size: 0.72rem;">
                                            {{ $kontrak->nomor_kontrak }}
                                        </span>
                                    </div>
                                    <div class="text-body-secondary text-truncate mt-1" style="max-width: 185px; font-size: 0.76rem;" title="{{ $kontrak->judul_proyek }}">
                                        {{ $kontrak->judul_proyek }}
                                    </div>
                                @elseif($req)
                                    <div class="d-inline-flex align-items-center gap-1">
                                        <span class="badge bg-secondary-subtle text-secondary border font-monospace px-2 py-0.5 rounded-pill" style="font-size: 0.72rem;">
                                            {{ $req->nomor_request }}
                                        </span>
                                    </div>
                                    <div class="text-body-secondary text-truncate mt-1" style="max-width: 185px; font-size: 0.76rem;" title="{{ $req->lokasi_site ?: 'Site Pelanggan' }}">
                                        {{ $req->lokasi_site ?: 'Site Pelanggan' }}
                                    </div>
                                @else
                                    <span class="text-body-secondary small">—</span>
                                @endif
                            </td>

                            <!-- Periode Tagihan -->
                            <td>
                                @if($inv->periode_tagihan)
                                    <div class="d-inline-flex align-items-center gap-2 px-2.5 py-1 rounded-2 bg-light border text-dark font-monospace text-nowrap" style="font-size: 0.78rem;">
                                        <i class="bi bi-calendar4-week text-primary"></i>
                                        <span>{{ $inv->periode_tagihan }}</span>
                                    </div>
                                @else
                                    <span class="text-body-secondary small">—</span>
                                @endif
                            </td>

                            <!-- Jatuh Tempo -->
                            <td>
                                @if($inv->tgl_jatuh_tempo)
                                    <div class="fw-semibold text-nowrap d-inline-flex align-items-center gap-1.5 {{ $isOverdue ? 'text-danger' : 'text-dark' }}" style="font-size: 0.85rem;">
                                        <i class="bi bi-calendar-event {{ $isOverdue ? 'text-danger' : 'text-muted' }}"></i>
                                        <span>{{ $inv->tgl_jatuh_tempo->format('d/m/Y') }}</span>
                                    </div>
                                    @if($isOverdue)
                                        @php
                                            $hariTerlambat = (int) $inv->tgl_jatuh_tempo->copy()->startOfDay()->diffInDays(now()->startOfDay());
                                        @endphp
                                        <div style="margin-top: 3px;">
                                            @if($hariTerlambat > 0)
                                                <span class="badge bg-danger text-white overdue-pill-compact shadow-xs">
                                                    <i class="bi bi-exclamation-circle-fill"></i>
                                                    <span>Lewat {{ $hariTerlambat }} hari</span>
                                                </span>
                                            @else
                                                <span class="badge bg-warning text-dark overdue-pill-compact shadow-xs">
                                                    <i class="bi bi-clock-history"></i>
                                                    <span>Hari ini</span>
                                                </span>
                                            @endif
                                        </div>
                                    @endif
                                @else
                                    <span class="text-body-secondary small">—</span>
                                @endif
                            </td>

                            <!-- Total Tagihan -->
                            <td class="text-end">
                                <div class="fw-bold text-dark text-nowrap" style="font-size: 0.88rem;">Rp {{ number_format($inv->total_tagihan, 0, ',', '.') }}</div>
                                @if((float) ($inv->ppn_persen ?? 0) > 0 || (float) ($inv->pph23_persen ?? 0) > 0)
                                    <div class="d-flex justify-content-end gap-1 flex-wrap mt-0.5">
                                        @if((float) ($inv->ppn_persen ?? 0) > 0)
                                            <span class="badge bg-info-subtle text-info-emphasis border border-info-subtle" style="font-size: 0.64rem;">+PPN 11%</span>
                                        @endif
                                        @if((float) ($inv->pph23_persen ?? 0) > 0)
                                            <span class="badge bg-warning-subtle text-warning-emphasis border border-warning-subtle" style="font-size: 0.64rem;">-PPh23 2%</span>
                                        @endif
                                    </div>
                                @endif
                            </td>

                            <!-- Terbayar -->
                            <td class="text-end">
                                <div class="fw-semibold text-success text-nowrap" style="font-size: 0.85rem;">Rp {{ number_format($inv->total_terbayar, 0, ',', '.') }}</div>
                            </td>

                            <!-- Sisa Piutang -->
                            <td class="text-end">
                                <div class="fw-bold text-nowrap {{ $inv->sisa_tagihan > 0 ? 'text-danger' : 'text-muted' }}" style="font-size: 0.88rem;">
                                    Rp {{ number_format($inv->sisa_tagihan, 0, ',', '.') }}
                                </div>
                            </td>

                            <!-- Status Bayar -->
                            <td class="text-center align-middle">
                                <div class="d-flex flex-column align-items-center justify-content-center">
                                    @if($inv->status_bayar === 'Lunas')
                                        <span class="status-dot-pill bg-success-subtle text-success border border-success-subtle text-nowrap">
                                            <span class="status-dot bg-success"></span>
                                            <span>Lunas</span>
                                        </span>
                                        @if($inv->verifikator)
                                            <small class="text-body-secondary d-block mt-1 text-center text-nowrap" style="font-size: 0.68rem;">Oleh: {{ $inv->verifikator->displayName ?? 'Admin' }}</small>
                                        @endif
                                    @elseif($isOverdue)
                                        <span class="status-dot-pill bg-danger-subtle text-danger border border-danger-subtle text-nowrap">
                                            <span class="status-dot bg-danger"></span>
                                            <span>Terlambat</span>
                                        </span>
                                    @elseif(in_array($inv->status_bayar, ['Menunggu', 'Menunggu Pembayaran', 'Terkirim']))
                                        <span class="status-dot-pill text-nowrap" style="background-color: #ffffff; color: #92400e; border: 1px solid #f59e0b;">
                                            <span class="status-dot" style="background-color: #d97706;"></span>
                                            <span>Menunggu</span>
                                        </span>
                                    @elseif($inv->status_bayar === 'Draft')
                                        <span class="status-dot-pill bg-secondary-subtle text-secondary border border-secondary-subtle text-nowrap">
                                            <span class="status-dot bg-secondary"></span>
                                            <span>Draft</span>
                                        </span>
                                    @else
                                        <span class="badge {{ $inv->status_badge }} rounded-pill px-2.5 py-1 text-nowrap">
                                            {{ $inv->status_bayar }}
                                        </span>
                                    @endif
                                </div>
                            </td>

                            <!-- Aksi -->
                            <td class="pe-3 text-end">
                                <div class="d-inline-flex align-items-center gap-2">
                                    @if($inv->status_bayar !== 'Lunas' && $inv->status_bayar !== 'Dibatalkan')
                                        <button type="button" 
                                                class="action-btn action-btn-notif" 
                                                title="Kirim Notifikasi Jatuh Tempo (Email &amp; WhatsApp)"
                                                onclick="openNotifikasiModal({{ $inv->id_pembayaran }}, '{{ $inv->nomor_invoice }}', '{{ addslashes($pelanggan ? $pelanggan->nama_perusahaan : ($req ? $req->nama_klien : 'Mitra')) }}', '{{ $pelanggan && $pelanggan->pic_email ? e($pelanggan->pic_email) : '' }}', '{{ $pelanggan && $pelanggan->pic_telepon ? e($pelanggan->pic_telepon) : '' }}', '{{ $inv->tgl_jatuh_tempo ? $inv->tgl_jatuh_tempo->format('d/m/Y') : '' }}', 'Rp {{ number_format($inv->sisa_tagihan, 0, ',', '.') }}')">
                                            <i class="bi bi-bell-fill"></i>
                                        </button>
                                    @endif
                                    <a href="{{ route('admin.proyek.detail', $targetProjectId) }}#tagihan" 
                                       class="action-btn action-btn-detail"
                                       title="Buka Tab Tagihan &amp; Pembayaran Proyek">
                                        <i class="bi bi-kanban"></i>
                                    </a>

                                    <button type="button" class="action-btn action-btn-edit" onclick='openEditInvoiceAngsuranModal(@json($inv))' title="Edit Tagihan">
                                        <i class="bi bi-pencil"></i>
                                    </button>

                                    @if($inv->notification_count > 0)
                                        <button type="button"
                                                class="action-btn action-btn-info position-relative"
                                                onclick="openRiwayatNotifikasiModal({{ $inv->id_pembayaran }}, '{{ $inv->nomor_invoice }}')"
                                                title="Riwayat Notifikasi (Terkirim {{ $inv->notification_count }}x)">
                                            <i class="bi bi-info-circle-fill"></i>
                                            <span class="action-btn-count">{{ $inv->notification_count }}</span>
                                        </button>
                                    @endif

                                    <button type="button" class="action-btn action-btn-delete" onclick="openHapusInvoiceAngsuranModal({{ $inv->id_pembayaran }}, '{{ $inv->nomor_invoice }}', 'Rp {{ number_format($inv->total_tagihan, 0, ',', '.') }}')" title="Hapus Tagihan">
                                        <i class="bi bi-trash"></i>
                                    </button>
                                </div>
                            </td>
                        </tr>
                    @empty
                        <tr>
                            <td colspan="10" class="text-center py-5 text-muted bg-white rounded-4 border">
                                <i class="bi bi-receipt fs-1 d-block mb-2 text-secondary opacity-25"></i>
                                <div class="fw-semibold text-dark">Tidak ada data tagihan atau invoice yang sesuai kriteria.</div>
                                <div class="small mt-1 text-muted">Coba ubah status filter atau kata kunci pencarian.</div>
                            </td>
                        </tr>
                    @endforelse
                </tbody>
            </table>
        </div>

        <!-- Footer Pagination -->
        <div class="card-footer bg-white border-top p-3">
            {{ $invoices->links('partials.admin-pagination', ['label' => 'tagihan invoice', 'perPageParam' => 'per_page']) }}
        </div>
    </section>
</div>

<!-- ======================================================== -->
<!-- MODAL KIRIM NOTIFIKASI TEMPO (EMAIL & WHATSAPP)          -->
<!-- ======================================================== -->
<div class="modal fade" id="modalKirimNotifikasi" tabindex="-1" aria-labelledby="modalKirimNotifikasiLabel" aria-hidden="true">
    <div class="modal-dialog modal-dialog-centered modal-lg">
        <div class="modal-content border-0 shadow-lg rounded-4 overflow-hidden">
            <div class="modal-header text-white p-3 px-4" style="background-color: #00174B;">
                <div class="d-flex align-items-center gap-2">
                    <div class="rounded-circle bg-white bg-opacity-25 p-2 d-flex align-items-center justify-content-center" style="width: 36px; height: 36px;">
                        <i class="bi bi-bell-fill fs-5 text-white"></i>
                    </div>
                    <div>
                        <h5 class="modal-title fw-bold mb-0" id="modalKirimNotifikasiLabel">Kirim Notifikasi Jatuh Tempo Invoice</h5>
                        <small class="text-white text-opacity-75">Kirim pengingat otomatis ke Email &amp; WhatsApp Klien serta Admin PT Utama Telekomindo</small>
                    </div>
                </div>
                <button type="button" class="btn-close btn-close-white" data-bs-dismiss="modal" aria-label="Close"></button>
            </div>

            <form id="formKirimNotifikasi" method="POST" action="">
                @csrf
                <div class="modal-body p-4 bg-light">
                    <!-- Ringkasan Tagihan Card -->
                    <div class="card border rounded-3 p-3 bg-white mb-3 shadow-xs">
                        <div class="row g-2 align-items-center">
                            <div class="col-md-6 border-end">
                                <span class="text-muted small d-block">Nomor Faktur / Invoice:</span>
                                <span class="fw-bold font-monospace text-primary fs-6" id="notifModalNoInv">—</span>
                                <div class="text-dark small fw-semibold mt-1" id="notifModalNamaKlien">—</div>
                            </div>
                            <div class="col-md-3 border-end">
                                <span class="text-muted small d-block">Jatuh Tempo:</span>
                                <span class="fw-bold text-danger" id="notifModalTglTempo">—</span>
                            </div>
                            <div class="col-md-3">
                                <span class="text-muted small d-block">Sisa Tagihan:</span>
                                <span class="fw-bold text-dark fs-6" id="notifModalSisaTagihan">Rp 0</span>
                            </div>
                        </div>
                    </div>

                    <!-- Petunjuk Saluran -->
                    <div class="alert alert-info py-2 px-3 small mb-3 rounded-3 d-flex align-items-start gap-2 border-0 bg-primary-subtle text-primary-emphasis">
                        <i class="bi bi-info-circle-fill text-primary fs-5 mt-0.5"></i>
                        <div style="font-size: 0.8rem;">
                            <strong>Mekanisme Notifikasi:</strong>
                            <ul class="mb-0 ps-3 mt-1">
                                <li><strong>Email</strong>: Dikirim langsung ke email resmi mitra (To) &amp; tembusan internal (CC Admin).</li>
                                <li><strong>WhatsApp</strong>: Format pesan resmi langsung disiapkan. Anda dapat mengklik tombol <strong>"Chat WA Klien"</strong> atau <strong>"Chat WA Admin"</strong> untuk langsung membuka WhatsApp Web/Desktop.</li>
                            </ul>
                        </div>
                    </div>

                    <!-- Target Penerima Klien & Admin -->
                    <div class="row g-3 mb-3">
                        <!-- Kontak Klien -->
                        <div class="col-12 col-md-6">
                            <div class="card border-0 shadow-sm rounded-3 p-3 h-100 bg-white">
                                <div class="fw-bold text-dark small text-uppercase mb-2 d-flex align-items-center gap-2">
                                    <i class="bi bi-person-fill text-primary"></i>
                                    <span>Kontak Mitra Klien</span>
                                </div>
                                <div class="mb-2">
                                    <label class="form-label small text-muted mb-1">Email Klien (To):</label>
                                    <div class="input-group input-group-sm">
                                        <span class="input-group-text bg-light"><i class="bi bi-envelope text-primary"></i></span>
                                        <input type="email" name="email_klien" id="notifClientEmail" class="form-control" placeholder="contoh: finance@perusahaan-klien.com">
                                    </div>
                                </div>
                                <div>
                                    <label class="form-label small text-muted mb-1">No. WhatsApp / HP Klien:</label>
                                    <div class="input-group input-group-sm">
                                        <span class="input-group-text bg-light"><i class="bi bi-whatsapp text-success"></i></span>
                                        <input type="text" name="wa_klien" id="notifClientWa" class="form-control" placeholder="contoh: 081381541032" required>
                                    </div>
                                </div>
                            </div>
                        </div>

                        <!-- Kontak Admin PT Utama Telekomindo -->
                        <div class="col-12 col-md-6">
                            <div class="card border-0 shadow-sm rounded-3 p-3 h-100 bg-white">
                                <div class="fw-bold text-dark small text-uppercase mb-2 d-flex align-items-center gap-2">
                                    <i class="bi bi-building-fill text-success"></i>
                                    <span>Kontak Direktur / CEO PT Utama Telekomindo</span>
                                </div>
                                <div class="mb-2">
                                    <label class="form-label small text-muted mb-1">Email PT / Admin (CC Tembusan):</label>
                                    <div class="input-group input-group-sm">
                                        <span class="input-group-text bg-light"><i class="bi bi-envelope-check text-success"></i></span>
                                        <input type="email" name="email_admin" id="notifAdminEmail" class="form-control" value="{{ config('tera.admin_email', 'pt.utama@ymail.com') }}" placeholder="pt.utama@ymail.com">
                                    </div>
                                </div>
                                <div>
                                    <label class="form-label small text-muted mb-1">No. WhatsApp Direktur / CEO U-TEL:</label>
                                    <div class="input-group input-group-sm">
                                        <span class="input-group-text bg-light"><i class="bi bi-whatsapp text-success"></i></span>
                                        <input type="text" name="wa_admin" id="notifAdminWa" class="form-control" value="{{ config('tera.admin_wa_number', '+62 815-9507-569') }}" placeholder="+62 815-9507-569">
                                    </div>
                                </div>
                            </div>
                        </div>
                    </div>

                    <!-- Saluran Notifikasi -->
                    <div class="card border-0 shadow-sm rounded-3 p-3 mb-3 bg-white">
                        <label class="form-label small fw-semibold text-secondary mb-2">Pilih Saluran / Channel Pengiriman:</label>
                        <div class="d-flex gap-3 flex-wrap">
                            <div class="form-check">
                                <input class="form-check-input" type="radio" name="channel" id="channelAll" value="all" checked>
                                <label class="form-check-label fw-semibold text-dark small d-inline-flex align-items-center gap-1.5" for="channelAll">
                                    <i class="bi bi-send-check text-primary"></i>
                                    <span>Email &amp; WhatsApp (Klien + Admin)</span>
                                </label>
                            </div>
                            <div class="form-check">
                                <input class="form-check-input" type="radio" name="channel" id="channelEmail" value="email">
                                <label class="form-check-label text-dark small d-inline-flex align-items-center gap-1.5" for="channelEmail">
                                    <i class="bi bi-envelope text-primary"></i>
                                    <span>Hanya Email</span>
                                </label>
                            </div>
                            <div class="form-check">
                                <input class="form-check-input" type="radio" name="channel" id="channelWa" value="wa">
                                <label class="form-check-label text-dark small d-inline-flex align-items-center gap-1.5" for="channelWa">
                                    <i class="bi bi-whatsapp text-success"></i>
                                    <span>Hanya WhatsApp</span>
                                </label>
                            </div>
                        </div>
                    </div>

                    <!-- Catatan Tambahan (Opsional) -->
                    <div class="mb-3">
                        <label class="form-label small fw-semibold text-secondary mb-1">Catatan Tambahan (Opsional):</label>
                        <textarea name="catatan" class="form-control form-control-sm" rows="2" placeholder="Tuliskan catatan khusus untuk pengingat ini jika diperlukan..."></textarea>
                    </div>

                    <!-- Preview Pesan WhatsApp & Tombol Salin -->
                    <div class="card border-0 shadow-sm rounded-3 p-3 bg-white">
                        <div class="d-flex justify-content-between align-items-center mb-2">
                            <span class="small fw-bold text-dark d-inline-flex align-items-center gap-1.5">
                                <i class="bi bi-whatsapp text-success"></i>
                                <span>Preview Format Pesan WhatsApp:</span>
                            </span>
                            <button type="button" id="btnSalinPesanWa" class="btn btn-sm btn-outline-secondary rounded-pill px-2.5 py-0.5 fw-semibold d-inline-flex align-items-center gap-1.5" style="font-size: 0.72rem;" onclick="salinTeksPesanWa()">
                                <i class="bi bi-clipboard"></i>
                                <span>Salin Teks Pesan</span>
                            </button>
                        </div>
                        <textarea id="previewTextareaWa" class="form-control form-control-sm bg-light font-monospace text-dark" rows="5" readonly style="font-size: 0.76rem;"></textarea>
                    </div>
                </div>

                <div class="modal-footer bg-white border-top p-3 px-4 d-flex justify-content-between align-items-center flex-wrap gap-2">
                    <div class="d-flex align-items-center gap-2">
                        <a href="#" id="btnDirectWaKlien" target="_blank" class="btn btn-sm btn-outline-success fw-bold d-inline-flex align-items-center gap-2 shadow-xs" title="Buka WhatsApp Web Klien Langsung">
                            <i class="bi bi-whatsapp"></i>
                            <span>Chat WA Klien</span>
                        </a>
                        <a href="#" id="btnDirectWaAdmin" target="_blank" class="btn btn-sm btn-outline-secondary fw-bold d-inline-flex align-items-center gap-2 shadow-xs" title="Buka WhatsApp Web Admin Langsung">
                            <i class="bi bi-whatsapp"></i>
                            <span>Chat WA Admin</span>
                        </a>
                    </div>
                    <div class="d-flex align-items-center gap-2">
                        <div class="form-check form-switch me-2 d-none d-sm-block">
                            <input class="form-check-input" type="checkbox" id="checkAutoOpenWa" checked>
                            <label class="form-check-label small text-muted" for="checkAutoOpenWa">Buka WA Web</label>
                        </div>
                        <button type="button" class="btn btn-light border px-3" data-bs-dismiss="modal">Tutup</button>
                        <button type="submit" class="btn btn-primary px-4 fw-bold shadow-sm d-inline-flex align-items-center gap-2">
                            <i class="bi bi-send-fill"></i>
                            <span>Kirim Notifikasi</span>
                        </button>
                    </div>
                        </button>
                    </div>
                </div>
            </form>
        </div>
    </div>
</div>

<!-- ======================================================== -->
<!-- MODAL RIWAYAT LOG NOTIFIKASI                             -->
<!-- ======================================================== -->
<div class="modal fade" id="modalRiwayatNotifikasi" tabindex="-1" aria-labelledby="modalRiwayatNotifikasiLabel" aria-hidden="true">
    <div class="modal-dialog modal-dialog-centered modal-lg">
        <div class="modal-content border-0 shadow-lg rounded-4 overflow-hidden">
            <div class="modal-header bg-light border-bottom p-3 px-4">
                <div class="d-flex align-items-center gap-2">
                    <i class="bi bi-clock-history fs-5 text-primary"></i>
                    <h5 class="modal-title fw-bold text-dark mb-0" id="modalRiwayatNotifikasiLabel">
                        Riwayat Notifikasi: <span id="riwayatModalNoInv" class="font-monospace text-primary">—</span>
                    </h5>
                </div>
                <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Close"></button>
            </div>
            <div class="modal-body p-3">
                <div class="tera-table-container-sm">
                    <table class="table tera-floating-table tera-floating-table-sm align-middle mb-0">
                        <thead>
                            <tr>
                                <th>Waktu Kirim</th>
                                <th>Status Tempo</th>
                                <th>Saluran</th>
                                <th>Email Klien &amp; Admin</th>
                                <th>WhatsApp</th>
                                <th>Status</th>
                            </tr>
                        </thead>
                        <tbody id="tbodyRiwayatNotifikasi">
                            <tr>
                                <td colspan="6" class="text-center py-4 text-muted">
                                    <div class="spinner-border spinner-border-sm text-primary me-2" role="status"></div>
                                    Memuat riwayat pengiriman notifikasi...
                                </td>
                            </tr>
                        </tbody>
                    </table>
                </div>
            </div>
            <div class="modal-footer bg-light border-top p-3 px-4">
                <button type="button" class="btn btn-secondary px-4 fw-semibold" data-bs-dismiss="modal">Tutup</button>
            </div>
        </div>
    </div>
</div>

<!-- Modal Edit Tagihan / Invoice (Monitoring Angsuran) -->
<div class="modal fade" id="modalEditInvoiceAngsuran" tabindex="-1" aria-hidden="true">
    <div class="modal-dialog modal-dialog-centered">
        <div class="modal-content border-0 shadow-lg rounded-4 overflow-hidden">
            <div class="modal-header text-white p-3 px-4" style="background-color: #00174B;">
                <div>
                    <h5 class="modal-title fw-bold mb-0"><i class="bi bi-pencil-square me-2"></i>Edit Data Tagihan Invoice</h5>
                    <small class="text-white-50">No. Invoice: <span id="editAngsuranInvNomor" class="fw-bold text-warning font-monospace">—</span></small>
                </div>
                <button type="button" class="btn-close btn-close-white" data-bs-dismiss="modal"></button>
            </div>
            <form id="formEditInvoiceAngsuran" action="#" method="POST">
                @csrf
                @method('PUT')
                <div class="modal-body p-4">
                    <div class="row g-3 mb-3">
                        <div class="col-md-6">
                            <label class="form-label small fw-bold text-secondary">Tipe Tagihan <span class="text-danger">*</span></label>
                            <select name="tipe" id="editAngsuranInvTipe" class="form-select" required>
                                <option value="Bulanan">Bulanan (Sewa Rutin)</option>
                                <option value="Pelunasan">Pelunasan</option>
                                <option value="Termin">Termin</option>
                                <option value="OTC">OTC (Instalasi)</option>
                                <option value="Ganti Rugi">Ganti Rugi (Rusak/Hilang)</option>
                            </select>
                        </div>
                        <div class="col-md-6">
                            <label class="form-label small fw-bold text-secondary">Status Pembayaran <span class="text-danger">*</span></label>
                            <select name="status_bayar" id="editAngsuranInvStatus" class="form-select" required>
                                <option value="Draft">Draft</option>
                                <option value="Menunggu Pembayaran">Menunggu Pembayaran</option>
                                <option value="Lunas">Lunas</option>
                                <option value="Terlambat">Terlambat</option>
                                <option value="Dibatalkan">Dibatalkan</option>
                            </select>
                        </div>
                    </div>
                    <div class="mb-3">
                        <label class="form-label small fw-bold text-secondary">Periode Tagihan <span class="text-danger">*</span></label>
                        <input type="text" name="periode_tagihan" id="editAngsuranInvPeriode" class="form-control" placeholder="Contoh: Bulan Ke-1 (Januari 2026)" required>
                    </div>
                    <div class="row g-3 mb-3">
                        <div class="col-md-6">
                            <label class="form-label small fw-bold text-secondary">Tanggal Jatuh Tempo <span class="text-danger">*</span></label>
                            <input type="date" name="tgl_jatuh_tempo" id="editAngsuranInvJatuhTempo" class="form-control" required>
                        </div>
                        <div class="col-md-6">
                            <label class="form-label small fw-bold text-secondary">Nominal Dasar / DPP (Rp) <span class="text-danger">*</span></label>
                            <input type="number" step="0.01" name="nominal_dasar" id="editAngsuranInvDpp" class="form-control fw-bold text-primary" oninput="previewEditAngsuranTax()" required>
                            <input type="hidden" name="total_tagihan" id="editAngsuranInvNominal" value="0">
                        </div>
                    </div>
                    <div class="mb-3">
                        <label class="form-label small fw-bold text-secondary">Skema Pajak (Pilih Otomatis — Tersinkron ke Klien)</label>
                        <select name="jenis_pajak" id="editAngsuranInvJenisPajak" class="form-select" onchange="previewEditAngsuranTax()">
                            <option value="none">Tanpa Pajak (0%)</option>
                            <option value="ppn_11">PPN 11% (Penjualan &amp; Sewa Barang)</option>
                            <option value="pph23_2">Potongan PPh 23 2% (Jasa Instalasi / Jasa Barang)</option>
                            <option value="ppn_11_pph23_2">PPN 11% + Potongan PPh 23 2% (Sewa &amp; Jasa Lengkap)</option>
                        </select>
                        <div class="p-2.5 mt-2 rounded-3 bg-light border small" style="font-size: 0.78rem;">
                            <div class="d-flex justify-content-between"><span>+ PPN 11%:</span><strong id="editAngsuranPpnPrev">Rp 0</strong></div>
                            <div class="d-flex justify-content-between text-danger"><span>&minus; Potongan PPh 23 (2%):</span><strong id="editAngsuranPphPrev">-Rp 0</strong></div>
                            <div class="d-flex justify-content-between pt-1 mt-1 border-top fw-bold text-primary"><span>Total Tagihan Neto:</span><strong id="editAngsuranTotalPrev">Rp 0</strong></div>
                        </div>
                    </div>
                    <div class="mb-0">
                        <label class="form-label small fw-bold text-secondary">Catatan / Keterangan Tagihan</label>
                        <textarea name="catatan" id="editAngsuranInvCatatan" class="form-control" rows="2" placeholder="Catatan internal atau keterangan untuk pelanggan..."></textarea>
                    </div>
                </div>
                <div class="modal-footer bg-light p-3 px-4">
                    <button type="button" class="btn btn-outline-secondary rounded-3" data-bs-dismiss="modal">Batal</button>
                    <button type="submit" class="btn btn-primary rounded-3 px-4 fw-bold shadow-sm">
                        <i class="bi bi-save me-1"></i> Simpan Perubahan Tagihan
                    </button>
                </div>
            </form>
        </div>
    </div>
</div>

<!-- Modal Hapus Tagihan / Invoice (Monitoring Angsuran) -->
<div class="modal fade" id="modalHapusInvoiceAngsuran" tabindex="-1" aria-hidden="true">
    <div class="modal-dialog modal-dialog-centered">
        <div class="modal-content border-0 shadow-lg rounded-4 overflow-hidden">
            <div class="modal-header bg-danger text-white p-3 px-4">
                <h5 class="modal-title fw-bold mb-0"><i class="bi bi-trash-fill me-2"></i>Konfirmasi Hapus Tagihan</h5>
                <button type="button" class="btn-close btn-close-white" data-bs-dismiss="modal"></button>
            </div>
            <form id="formHapusInvoiceAngsuran" action="#" method="POST">
                @csrf
                @method('DELETE')
                <div class="modal-body p-4 text-center">
                    <div class="mb-3 text-danger">
                        <i class="bi bi-exclamation-triangle-fill display-4"></i>
                    </div>
                    <h6 class="fw-bold text-dark mb-2">Hapus Tagihan Invoice Ini?</h6>
                    <p class="text-secondary small mb-3">
                        Anda akan menghapus tagihan nomor <strong id="hapusAngsuranInvNomor" class="font-monospace text-primary">—</strong> sebesar <strong id="hapusAngsuranInvNominal" class="text-danger">—</strong> dari sistem. Tindakan ini tidak dapat dibatalkan.
                    </p>
                </div>
                <div class="modal-footer bg-light p-3 px-4 justify-content-center">
                    <button type="button" class="btn btn-outline-secondary rounded-3 px-3" data-bs-dismiss="modal">Batal</button>
                    <button type="submit" class="btn btn-danger rounded-3 px-4 fw-bold shadow-sm">
                        <i class="bi bi-trash me-1"></i> Ya, Hapus Tagihan
                    </button>
                </div>
            </form>
        </div>
    </div>
</div>

<script>
function openNotifikasiModal(id, noInv, namaKlien, emailKlien, waKlien, tglTempo, sisaTagihan) {
    const modalEl = document.getElementById('modalKirimNotifikasi');
    const form = document.getElementById('formKirimNotifikasi');

    form.action = `/admin/invoice/${id}/kirim-notifikasi`;
    document.getElementById('notifModalNoInv').textContent = noInv;
    document.getElementById('notifModalNamaKlien').textContent = namaKlien;
    document.getElementById('notifModalTglTempo').textContent = tglTempo || '—';
    document.getElementById('notifModalSisaTagihan').textContent = sisaTagihan || 'Rp 0';

    document.getElementById('notifClientEmail').value = emailKlien || '';
    document.getElementById('notifClientWa').value = waKlien || '';

    // Fetch direct WA links dynamically
    fetch(`/admin/invoice/${id}/wa-links`)
        .then(res => res.json())
        .then(data => {
            if (data.client_wa_url) {
                document.getElementById('btnDirectWaKlien').href = data.client_wa_url;
            }
            if (data.admin_wa_url) {
                document.getElementById('btnDirectWaAdmin').href = data.admin_wa_url;
            }
            if (data.message_text) {
                const previewEl = document.getElementById('previewTextareaWa');
                if (previewEl) {
                    previewEl.value = data.message_text;
                }
            }
        })
        .catch(() => {});

    form.onsubmit = function() {
        const autoOpen = document.getElementById('checkAutoOpenWa') ? document.getElementById('checkAutoOpenWa').checked : true;
        const channelWaChecked = document.getElementById('channelAll').checked || document.getElementById('channelWa').checked;
        const clientWaLink = document.getElementById('btnDirectWaKlien').href;
        if (autoOpen && channelWaChecked && clientWaLink && clientWaLink !== '#' && !clientWaLink.endsWith('#')) {
            window.open(clientWaLink, '_blank');
        }
    };

    const modal = new bootstrap.Modal(modalEl);
    modal.show();
}

function salinTeksPesanWa() {
    const txt = document.getElementById('previewTextareaWa');
    if (!txt) return;
    txt.select();
    txt.setSelectionRange(0, 99999);
    if (navigator.clipboard && navigator.clipboard.writeText) {
        navigator.clipboard.writeText(txt.value).then(() => {
            tampilkanStatusSalin();
        }).catch(() => {
            document.execCommand('copy');
            tampilkanStatusSalin();
        });
    } else {
        document.execCommand('copy');
        tampilkanStatusSalin();
    }
}

function tampilkanStatusSalin() {
    const btn = document.getElementById('btnSalinPesanWa');
    if (btn) {
        btn.innerHTML = '<i class="bi bi-check2 text-success me-1"></i> Tersalin!';
        btn.classList.add('border-success', 'text-success');
        setTimeout(() => {
            btn.innerHTML = '<i class="bi bi-clipboard me-1"></i> Salin Teks Pesan';
            btn.classList.remove('border-success', 'text-success');
        }, 2500);
    }
}

function openRiwayatNotifikasiModal(id, noInv) {
    const modalEl = document.getElementById('modalRiwayatNotifikasi');
    document.getElementById('riwayatModalNoInv').textContent = noInv;
    const tbody = document.getElementById('tbodyRiwayatNotifikasi');
    tbody.innerHTML = `<tr><td colspan="6" class="text-center py-4 text-muted"><div class="spinner-border spinner-border-sm text-primary me-2"></div>Memuat riwayat...</td></tr>`;

    fetch(`/admin/invoice/${id}/riwayat-notifikasi`)
        .then(res => res.json())
        .then(data => {
            if (!data.logs || data.logs.length === 0) {
                tbody.innerHTML = `<tr><td colspan="6" class="text-center py-4 text-muted">Belum ada riwayat pengiriman notifikasi untuk invoice ini.</td></tr>`;
                return;
            }

            let html = '';
            data.logs.forEach(l => {
                const date = new Date(l.created_at).toLocaleString('id-ID', { dateStyle: 'short', timeStyle: 'short' });
                const emailBadge = (l.status_email === 'Terkirim') ? '<span class="badge bg-success-subtle text-success">Email: Terkirim</span>' : `<span class="badge bg-danger-subtle text-danger">Email: ${l.status_email}</span>`;
                const waBadge = (l.status_wa === 'Terkirim') ? '<span class="badge bg-success-subtle text-success">WA: Terkirim</span>' : `<span class="badge bg-secondary-subtle text-secondary">WA: ${l.status_wa}</span>`;

                html += `
                    <tr>
                        <td class="small fw-semibold text-dark">${date}</td>
                        <td><span class="badge bg-light text-primary border">${l.tipe_notifikasi}</span></td>
                        <td class="small">${l.channel}</td>
                        <td class="small font-monospace">${l.email_klien || '—'}<br><small class="text-muted">CC: ${l.email_admin || '—'}</small></td>
                        <td class="small font-monospace">${l.wa_klien || '—'}</td>
                        <td>${emailBadge} ${waBadge}</td>
                    </tr>
                `;
            });
            tbody.innerHTML = html;
        })
        .catch(err => {
            tbody.innerHTML = `<tr><td colspan="6" class="text-center py-4 text-danger">Gagal memuat riwayat notifikasi.</td></tr>`;
        });

    const modal = new bootstrap.Modal(modalEl);
    modal.show();
}

function previewEditAngsuranTax() {
    const base = Math.max(0, parseFloat(document.getElementById('editAngsuranInvDpp')?.value || '0') || 0);
    const mode = document.getElementById('editAngsuranInvJenisPajak')?.value || 'none';
    const ppn = (mode === 'ppn_11' || mode === 'ppn_11_pph23_2') ? Math.round(base * 0.11) : 0;
    const pph = (mode === 'pph23_2' || mode === 'ppn_11_pph23_2') ? Math.round(base * 0.02) : 0;
    const total = Math.max(0, base + ppn - pph);

    const hidden = document.getElementById('editAngsuranInvNominal');
    if (hidden) hidden.value = total;
    const ppnEl = document.getElementById('editAngsuranPpnPrev');
    const pphEl = document.getElementById('editAngsuranPphPrev');
    const totEl = document.getElementById('editAngsuranTotalPrev');
    if (ppnEl) ppnEl.textContent = 'Rp ' + ppn.toLocaleString('id-ID');
    if (pphEl) pphEl.textContent = '-Rp ' + pph.toLocaleString('id-ID');
    if (totEl) totEl.textContent = 'Rp ' + total.toLocaleString('id-ID');
}

function openEditInvoiceAngsuranModal(inv) {
    const form = document.getElementById('formEditInvoiceAngsuran');
    form.action = `/admin/invoice/${inv.id_pembayaran}`;
    document.getElementById('editAngsuranInvNomor').textContent = inv.nomor_invoice;
    document.getElementById('editAngsuranInvTipe').value = inv.tipe;
    document.getElementById('editAngsuranInvPeriode').value = inv.periode_tagihan || '';

    let tglTempo = '';
    if (inv.tgl_jatuh_tempo) {
        tglTempo = String(inv.tgl_jatuh_tempo).substring(0, 10);
    }
    document.getElementById('editAngsuranInvJatuhTempo').value = tglTempo;
    const dppVal = (inv.nominal_dasar && parseFloat(inv.nominal_dasar) > 0) ? inv.nominal_dasar : inv.total_tagihan;
    document.getElementById('editAngsuranInvDpp').value = dppVal;
    document.getElementById('editAngsuranInvJenisPajak').value = inv.jenis_pajak || 'none';
    document.getElementById('editAngsuranInvStatus').value = inv.status_bayar;
    document.getElementById('editAngsuranInvCatatan').value = inv.catatan || '';
    previewEditAngsuranTax();

    new bootstrap.Modal(document.getElementById('modalEditInvoiceAngsuran')).show();
}

function openHapusInvoiceAngsuranModal(id, noInv, nominal) {
    const form = document.getElementById('formHapusInvoiceAngsuran');
    form.action = `/admin/invoice/${id}`;
    document.getElementById('hapusAngsuranInvNomor').textContent = noInv;
    document.getElementById('hapusAngsuranInvNominal').textContent = nominal;

    new bootstrap.Modal(document.getElementById('modalHapusInvoiceAngsuran')).show();
}
</script>
@endsection
