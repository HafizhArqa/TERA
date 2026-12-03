@extends('layouts.admin')

@section('title', 'Laporan Penyewaan Unit')

@section('content')
<div class="container-fluid px-0">
    <!-- Page Header -->
    <header class="d-flex flex-column flex-lg-row justify-content-between align-items-start align-items-lg-center gap-3 pb-3 mb-4 border-bottom">
        <div class="flex-grow-1 min-w-0">
            <h1 class="h4 fw-bold text-dark mb-1">Laporan Penyewaan Unit</h1>
            <p class="text-body-secondary small mb-0">
                Monitoring real-time utilisasi armada radio telekomunikasi, jadwal proyeksi tagihan sewa mitra, dan performa pendapatan aset.
            </p>
        </div>
        <div class="d-flex align-items-center justify-content-end gap-2 no-print flex-shrink-0 ms-auto flex-wrap flex-sm-nowrap">
            <a href="{{ route('admin.angsuran.index') }}" 
               class="btn btn-outline-secondary fw-semibold px-3 py-2 rounded-3 shadow-sm d-inline-flex align-items-center gap-2 text-nowrap flex-shrink-0"
               style="font-size: 0.875rem;">
                <i class="bi bi-credit-card-2-front"></i>
                <span>Monitoring Angsuran</span>
            </a>
            <a href="{{ route('admin.laporan-penyewaan.cetak-pdf', request()->query()) }}"
               target="_blank"
               rel="noopener noreferrer"
               class="btn btn-primary fw-semibold px-3 py-2 rounded-3 shadow-sm d-inline-flex align-items-center gap-2 text-nowrap flex-shrink-0"
               style="font-size: 0.875rem;">
                <i class="bi bi-file-earmark-pdf-fill"></i>
                <span>Cetak Laporan PDF</span>
            </a>
        </div>
    </header>

    <!-- ── 4 KPI CARDS (WARNA BIRU SENADA IDENTIK DENGAN DASHBOARD TERA) ── -->
    <section aria-label="Ringkasan Eksekutif Penyewaan" class="row g-3 mb-4">
        <!-- 1. Total Kontrak Sewa -->
        <div class="col-12 col-sm-6 col-xl-3">
            <a href="#sectionJadwalMitra" class="card h-100 kpi-card-blue-solid shadow-sm text-decoration-none">
                <div class="card-body p-4 d-flex flex-column justify-content-between">
                    <div class="d-flex justify-content-between align-items-start mb-3">
                        <span class="kpi-icon-blue-solid">
                            <i class="bi bi-file-earmark-text-fill"></i>
                        </span>
                        <span class="kpi-badge-blue-solid">
                            {{ $totalMitraAktif ?? 0 }} Mitra Aktif
                        </span>
                    </div>
                    <div>
                        <h2 class="small text-body-secondary fw-semibold mb-1">Total Kontrak Sewa</h2>
                        <p class="h3 fw-bold text-dark mb-1">{{ number_format($totalKontrak) }}</p>
                        <small class="text-secondary fw-medium d-inline-flex align-items-center" style="font-size: 0.75rem;">
                            <i class="bi bi-check2-circle me-1.5"></i>Kontrak sewa terikat B2B
                        </small>
                    </div>
                </div>
            </a>
        </div>

        <!-- 2. Rata-Rata Durasi Sewa -->
        <div class="col-12 col-sm-6 col-xl-3">
            <a href="#sectionJadwalMitra" class="card h-100 kpi-card-blue-solid shadow-sm text-decoration-none">
                <div class="card-body p-4 d-flex flex-column justify-content-between">
                    <div class="d-flex justify-content-between align-items-start mb-3">
                        <span class="kpi-icon-blue-solid">
                            <i class="bi bi-hourglass-split"></i>
                        </span>
                        <span class="kpi-badge-blue-solid">
                            Standar 12–60 Bln
                        </span>
                    </div>
                    <div>
                        <h2 class="small text-body-secondary fw-semibold mb-1">Rata-Rata Durasi Sewa</h2>
                        <p class="h3 fw-bold text-dark mb-1">{{ $rataRataDurasi }}</p>
                        <small class="text-secondary fw-medium d-inline-flex align-items-center" style="font-size: 0.75rem;">
                            <i class="bi bi-calendar-range me-1.5"></i>Rata-rata komitmen operasional
                        </small>
                    </div>
                </div>
            </a>
        </div>

        <!-- 3. Tipe Unit Terlaris -->
        <div class="col-12 col-sm-6 col-xl-3">
            <a href="#sectionPerformaUnit" class="card h-100 kpi-card-blue-solid shadow-sm text-decoration-none">
                <div class="card-body p-4 d-flex flex-column justify-content-between">
                    <div class="d-flex justify-content-between align-items-start mb-3">
                        <span class="kpi-icon-blue-solid">
                            <i class="bi bi-award-fill"></i>
                        </span>
                        <span class="kpi-badge-blue-solid">
                            {{ $unitPalingLarisFrekuensi }}x Tersewa
                        </span>
                    </div>
                    <div>
                        <h2 class="small text-body-secondary fw-semibold mb-1">Tipe Unit Terlaris</h2>
                        <p class="h4 fw-bold text-dark mb-1 text-truncate" style="font-size: 1.1rem;" title="{{ $unitPalingLaris }}">
                            {{ $unitPalingLaris }}
                        </p>
                        <small class="text-secondary fw-medium d-inline-flex align-items-center" style="font-size: 0.75rem;">
                            <i class="bi bi-fire me-1.5"></i>Model paling diminati mitra
                        </small>
                    </div>
                </div>
            </a>
        </div>

        <!-- 4. Tingkat Utilisasi Armada -->
        <div class="col-12 col-sm-6 col-xl-3">
            <a href="#sectionTrenPenyewaan" class="card h-100 kpi-card-blue-solid shadow-sm text-decoration-none">
                <div class="card-body p-4 d-flex flex-column justify-content-between">
                    <div class="d-flex justify-content-between align-items-start mb-3">
                        <span class="kpi-icon-blue-solid">
                            <i class="bi bi-broadcast"></i>
                        </span>
                        <span class="kpi-badge-blue-solid">
                            {{ $unitDisewa ?? 0 }} / {{ $totalUnit ?? 0 }} Unit
                        </span>
                    </div>
                    <div>
                        <h2 class="small text-body-secondary fw-semibold mb-1">Tingkat Utilisasi Armada</h2>
                        <p class="h3 fw-bold text-dark mb-1">{{ $tingkatUtilisasi }}%</p>
                        <small class="text-secondary fw-medium d-inline-flex align-items-center" style="font-size: 0.75rem;">
                            <i class="bi bi-activity me-1.5"></i>Perangkat aktif bekerja di lapangan
                        </small>
                    </div>
                </div>
            </a>
        </div>
    </section>

    <!-- ── CHARTS & DISTRIBUTION ROW ── -->
    <section id="sectionTrenPenyewaan" aria-label="Grafik & Distribusi Penyewaan" class="row g-3 mb-4">
        <!-- Tren Volume Penyewaan -->
        <div class="col-12 col-lg-8">
            <article class="card border-0 bg-white rounded-4 shadow-sm h-100">
                <header class="card-header bg-white p-4 border-bottom d-flex justify-content-between align-items-center">
                    <div>
                        <h2 class="h6 fw-bold text-dark mb-1 d-flex align-items-center">
                            <i class="bi bi-graph-up text-primary me-2 fs-5"></i>
                            <span>Tren Volume Penyewaan Unit</span>
                        </h2>
                        <p class="small text-body-secondary mb-0">Fluktuasi armada radio komunikasi beroperasi dalam 6 bulan terakhir</p>
                    </div>
                    <span class="badge bg-light text-secondary border rounded-pill px-3 py-1.5 small fw-semibold">
                        Real-time Data
                    </span>
                </header>
                <div class="card-body p-4">
                    <div style="position: relative; height: 260px; width: 100%;">
                        <canvas id="rentalTrendChart"></canvas>
                    </div>
                </div>
            </article>
        </div>

        <!-- Distribusi Kategori Unit -->
        <div class="col-12 col-lg-4">
            <article class="card border-0 bg-white rounded-4 shadow-sm h-100">
                <header class="card-header bg-white p-4 border-bottom">
                    <h2 class="h6 fw-bold text-dark mb-1 d-flex align-items-center">
                        <i class="bi bi-pie-chart-fill text-primary me-2 fs-5"></i>
                        <span>Distribusi Kategori Unit</span>
                    </h2>
                    <p class="small text-body-secondary mb-0">Komposisi inventaris berdasarkan jenis perangkat</p>
                </header>
                <div class="card-body p-4 d-flex flex-column justify-content-center gap-3">
                    @foreach($distribusiKategori as $kat)
                        <div>
                            <div class="d-flex justify-content-between align-items-center mb-1.5">
                                <div class="d-flex align-items-center">
                                    <span class="legend-dot me-2" style="background-color: {{ $kat['color'] }}; width: 10px; height: 10px; border-radius: 50%; display: inline-block; flex-shrink: 0;"></span>
                                    <span class="fw-semibold text-dark small me-1.5">{{ $kat['nama'] }}</span>
                                    <span class="text-secondary small fw-normal">({{ $kat['jumlah'] }} Unit)</span>
                                </div>
                                <span class="badge bg-light text-dark border rounded-pill px-2.5 py-1 fw-bold" style="font-size: 0.74rem;">
                                    {{ $kat['persentase'] }}%
                                </span>
                            </div>
                            <div class="progress" style="height: 8px; border-radius: 9999px; background: #f1f5f9;">
                                <div class="progress-bar" role="progressbar" 
                                     style="width: {{ $kat['persentase'] }}%; background-color: {{ $kat['color'] }}; border-radius: 9999px;" 
                                     aria-valuenow="{{ $kat['persentase'] }}" aria-valuemin="0" aria-valuemax="100">
                                </div>
                            </div>
                        </div>
                    @endforeach
                </div>
            </article>
        </div>
    </section>

    <!-- ── 1. JADWAL ESTIMASI TAGIHAN AWAL & JATUH TEMPO MITRA (AUTO-PROJECTION) ── -->
    <section id="sectionJadwalMitra" aria-label="Jadwal Estimasi Tagihan Awal & Jatuh Tempo Mitra" class="card border-0 bg-white rounded-4 shadow-sm overflow-hidden mb-4">
        <header class="card-header bg-white p-4 border-bottom">
            <div class="d-flex flex-column flex-xl-row justify-content-between align-items-xl-center gap-3">
                <div>
                    <div class="d-flex align-items-center gap-2 mb-1.5 flex-wrap">
                        <span class="badge bg-primary-subtle text-primary border border-primary-subtle rounded-pill px-3 py-1.5 fw-semibold d-inline-flex align-items-center" style="font-size: 0.75rem;">
                            <i class="bi bi-robot me-1.5"></i>Otomatis Terjadwal
                        </span>
                        <h2 class="h5 fw-bold text-dark mb-0 d-flex align-items-center">
                            <i class="bi bi-calendar2-week-fill text-primary me-2"></i>
                            <span>Jadwal Estimasi Tagihan Awal &amp; Jatuh Tempo Mitra</span>
                        </h2>
                    </div>
                    <p class="text-body-secondary small mb-0">
                        Kalkulasi otomatis tanggal penagihan awal, proyeksi siklus jatuh tempo bulanan, dan estimasi arus kas sewa mitra tanpa perlu menghitung manual.
                    </p>
                </div>
                <div class="d-flex align-items-center flex-wrap" style="gap: 8px;">
                    <span class="badge bg-light text-dark border rounded-pill px-3 py-2 fw-semibold d-inline-flex align-items-center" style="font-size: 0.78rem;">
                        <i class="bi bi-file-earmark-check-fill text-primary me-2"></i>
                        <span>{{ $jadwalPaginator->total() }} Kontrak Sewa</span>
                    </span>
                    @if($countJatuhTempoSegera > 0)
                        <span class="badge bg-danger-subtle text-danger border border-danger-subtle rounded-pill px-3 py-2 fw-semibold d-inline-flex align-items-center" style="font-size: 0.78rem;">
                            <i class="bi bi-exclamation-octagon-fill me-2"></i>
                            <span>{{ $countJatuhTempoSegera }} Segera Tempo / Perlu Tindakan</span>
                        </span>
                    @else
                        <span class="badge bg-success-subtle text-success-emphasis border border-success-subtle rounded-pill px-3 py-2 fw-semibold d-inline-flex align-items-center" style="font-size: 0.78rem;">
                            <i class="bi bi-check-circle-fill me-2"></i>
                            <span>Semua Tagihan Aman</span>
                        </span>
                    @endif
                    <span class="badge bg-primary text-white rounded-pill px-3 py-2 fw-bold d-inline-flex align-items-center shadow-xs" style="font-size: 0.78rem;">
                        <i class="bi bi-cash-stack me-2"></i>
                        <span>Rp {{ number_format($totalEstimasiRutinBulanan, 0, ',', '.') }} / bln</span>
                    </span>
                </div>
            </div>

            <!-- Filter Periode (Bulanan/Tahunan) & Klien (Seragam dengan Laporan Pendapatan) -->
            @php
                $bulanListSewa = [1=>'Januari',2=>'Februari',3=>'Maret',4=>'April',5=>'Mei',6=>'Juni',7=>'Juli',8=>'Agustus',9=>'September',10=>'Oktober',11=>'November',12=>'Desember'];
            @endphp
            <form method="GET" action="{{ route('admin.laporan-penyewaan.index') }}#sectionJadwalMitra" class="pt-3 mt-3 border-top d-flex flex-column flex-xl-row justify-content-between align-items-xl-center gap-2.5 no-print">
                <input type="hidden" name="kategori_unit" value="{{ $kategoriUnit ?? 'Semua' }}">
                <input type="hidden" name="status_unit_filter" value="{{ $statusUnitFilter ?? 'Semua' }}">
                <input type="hidden" name="search_unit" value="{{ $searchUnit ?? '' }}">

                <div class="d-flex align-items-center flex-wrap gap-2">
                    <div class="d-flex align-items-center gap-1.5">
                        <label for="sewaPeriodeMode" class="small fw-bold text-dark text-nowrap mb-0" style="font-size: 0.78rem;">
                            <i class="bi bi-calendar3 text-primary me-1"></i>Periode:
                        </label>
                        <select name="periode_mode" id="sewaPeriodeMode" class="form-select form-select-sm rounded-3 fw-semibold text-secondary shadow-xs" style="font-size: 0.82rem; height: 38px; min-width: 135px; border-color: #cbd5e1;" onchange="this.form.submit()">
                            <option value="semua" {{ ($periodeMode ?? 'semua') === 'semua' ? 'selected' : '' }}>Semua Periode</option>
                            <option value="bulanan" {{ ($periodeMode ?? '') === 'bulanan' ? 'selected' : '' }}>Per Bulan</option>
                            <option value="tahunan" {{ ($periodeMode ?? '') === 'tahunan' ? 'selected' : '' }}>Per Tahun</option>
                        </select>
                    </div>

                    @if(($periodeMode ?? 'semua') === 'bulanan')
                        <select name="bulan" class="form-select form-select-sm rounded-3 fw-semibold text-secondary shadow-xs" style="font-size: 0.82rem; height: 38px; min-width: 120px; border-color: #cbd5e1;" onchange="this.form.submit()" aria-label="Bulan">
                            @foreach($bulanListSewa as $bNum => $bNama)
                                <option value="{{ $bNum }}" {{ (int) ($selectedBulan ?? now()->month) === $bNum ? 'selected' : '' }}>{{ $bNama }}</option>
                            @endforeach
                        </select>
                    @endif

                    @if(in_array($periodeMode ?? 'semua', ['bulanan', 'tahunan'], true))
                        <select name="tahun" class="form-select form-select-sm rounded-3 fw-semibold text-secondary shadow-xs" style="font-size: 0.82rem; height: 38px; min-width: 92px; border-color: #cbd5e1;" onchange="this.form.submit()" aria-label="Tahun">
                            @foreach($daftarTahun ?? [now()->year] as $th)
                                <option value="{{ $th }}" {{ (int) ($selectedTahun ?? now()->year) === (int) $th ? 'selected' : '' }}>{{ $th }}</option>
                            @endforeach
                        </select>
                    @endif

                    <div class="d-flex align-items-center gap-1.5">
                        <label for="sewaPelangganFilter" class="small fw-bold text-dark text-nowrap mb-0" style="font-size: 0.78rem;">
                            <i class="bi bi-building text-primary me-1"></i>Klien:
                        </label>
                        <select name="pelanggan_id" id="sewaPelangganFilter" class="form-select form-select-sm rounded-3 fw-semibold text-secondary shadow-xs" style="font-size: 0.82rem; height: 38px; min-width: 185px; border-color: #cbd5e1;" onchange="this.form.submit()">
                            <option value="">Keseluruhan (Semua Klien)</option>
                            @foreach($daftarPelanggan ?? [] as $pelOpt)
                                <option value="{{ $pelOpt->id_pelanggan }}" {{ (int) ($selectedPelangganId ?? 0) === (int) $pelOpt->id_pelanggan ? 'selected' : '' }}>
                                    Per Klien: {{ $pelOpt->nama_perusahaan }}
                                </option>
                            @endforeach
                        </select>
                    </div>

                    @if(($periodeMode ?? 'semua') !== 'semua' || !empty($selectedPelangganId))
                        <a href="{{ route('admin.laporan-penyewaan.index') }}#sectionJadwalMitra" class="btn btn-outline-danger rounded-3 px-2.5 d-inline-flex align-items-center justify-content-center" style="height: 38px;" title="Reset Filter Periode & Klien">
                            <i class="bi bi-x-lg"></i>
                        </a>
                    @endif
                </div>

                <div class="d-flex align-items-center gap-2 flex-wrap">
                    <div class="position-relative flex-grow-1" style="min-width: 240px;">
                        <i class="bi bi-search position-absolute top-50 start-0 translate-middle-y ms-3 text-secondary" style="font-size: 0.85rem;"></i>
                        <input type="text" id="searchJadwalMitra" class="form-control rounded-3 ps-5" placeholder="Cari Mitra PT, PIC, atau No Kontrak..." style="font-size: 0.84rem; height: 38px; border-color: #cbd5e1;">
                    </div>
                </div>
            </form>

            <!-- Status Pills Filter -->
            <div class="pt-3 mt-2 d-flex align-items-center flex-wrap no-print" style="gap: 8px;">
                <span class="small fw-bold text-dark me-1 text-nowrap d-flex align-items-center" style="font-size: 0.78rem;">
                    <i class="bi bi-funnel-fill text-primary me-1.5"></i>Status Tempo:
                </span>
                <button type="button" class="btn btn-sm btn-primary filter-jadwal-btn active rounded-pill px-3.5 py-1.5 fw-semibold d-inline-flex align-items-center shadow-xs" data-filter="all" style="font-size: 0.76rem;">
                    <i class="bi bi-grid-fill me-1.5"></i>Semua ({{ $jadwalPaginator->total() }})
                </button>
                <button type="button" class="btn btn-sm bg-danger-subtle text-danger border border-danger-subtle filter-jadwal-btn rounded-pill px-3.5 py-1.5 fw-semibold d-inline-flex align-items-center" data-filter="action_needed" style="font-size: 0.76rem;">
                    <i class="bi bi-bell-fill me-1.5"></i>Perlu Tindakan ({{ $countJatuhTempoSegera }})
                </button>
                <button type="button" class="btn btn-sm bg-success-subtle text-success border border-success-subtle filter-jadwal-btn rounded-pill px-3.5 py-1.5 fw-semibold d-inline-flex align-items-center" data-filter="safe" style="font-size: 0.76rem;">
                    <i class="bi bi-shield-check me-1.5"></i>Berjalan Lancar
                </button>
            </div>
        </header>

        <div class="tera-table-container">
            <table class="table tera-floating-table align-middle mb-0 jadwal-mitra-table" id="tableJadwalMitra">
                <colgroup>
                    <col style="width: 52px;">
                    <col style="width: 295px;">
                    <col style="width: 210px;">
                    <col style="width: 165px;">
                    <col style="width: 190px;">
                    <col style="width: 165px;">
                    <col style="width: 178px;">
                </colgroup>
                <thead>
                    <tr>
                        <th class="ps-3 text-center">No</th>
                        <th>Mitra Pelanggan</th>
                        <th>Kontrak &amp; Tenor</th>
                        <th>Tagihan Awal</th>
                        <th>Tagihan Berikutnya</th>
                        <th class="text-center">Jatuh Tempo</th>
                        <th class="pe-3 text-end no-print">Aksi</th>
                    </tr>
                </thead>
                <tbody>
                    @forelse($jadwalPaginator as $j)
                        @php
                            $rowNum = ($jadwalPaginator->currentPage() - 1) * $jadwalPaginator->perPage() + $loop->iteration;
                        @endphp
                        <tr class="row-jadwal-mitra" data-tempo-type="{{ $j['tempo_badge'] }}">
                            <!-- 1. No -->
                            <td class="ps-3 text-center text-body-secondary small fw-semibold text-nowrap">{{ $rowNum }}</td>

                            <!-- 2. Mitra Pelanggan -->
                            <td class="jadwal-cell-clip">
                                <div class="d-flex align-items-center gap-3 w-100" style="min-width: 0;">
                                    <div class="avatar-mitra-circle bg-primary-subtle text-primary fw-bold rounded-3 d-flex align-items-center justify-content-center flex-shrink-0" style="width: 38px; height: 38px; font-size: 0.82rem;">
                                        {{ strtoupper(substr($j['nama_perusahaan'], 0, 2)) }}
                                    </div>
                                    <div class="jadwal-mitra-meta">
                                        <div class="fw-bold text-dark jadwal-ellipsis" style="font-size: 0.855rem; line-height: 1.35;" title="{{ $j['nama_perusahaan'] }}">
                                            {{ $j['nama_perusahaan'] }}
                                        </div>
                                        <div class="text-secondary jadwal-ellipsis" style="font-size: 0.75rem; line-height: 1.4; margin-top: 2px;" title="{{ $j['pic_nama'] }}{{ $j['pic_telepon'] && $j['pic_telepon'] !== '-' ? ' • ' . $j['pic_telepon'] : '' }}">
                                            {{ $j['pic_nama'] }}@if($j['pic_telepon'] && $j['pic_telepon'] !== '-') &middot; <span class="font-monospace">{{ $j['pic_telepon'] }}</span>@endif
                                        </div>
                                        <div class="jadwal-ellipsis" style="font-size: 0.715rem; color: #94a3b8; line-height: 1.35; margin-top: 2px;" title="{{ $j['lokasi_site'] }}">
                                            {{ $j['lokasi_site'] }}
                                        </div>
                                    </div>
                                </div>
                            </td>

                            <!-- 3. Kontrak & Tenor -->
                            <td class="jadwal-cell-clip">
                                <div class="d-flex align-items-center justify-content-between gap-2 mb-1">
                                    <span class="fw-bold font-monospace text-primary jadwal-ellipsis" style="font-size: 0.81rem;" title="{{ $j['nomor_kontrak'] }}">{{ $j['nomor_kontrak'] }}</span>
                                    <span class="fw-semibold text-secondary text-nowrap flex-shrink-0" style="font-size: 0.72rem;">{{ $j['progress_bulan'] }}/{{ $j['total_bulan'] }} bln</span>
                                </div>
                                <div class="progress mb-1" style="height: 5px; border-radius: 9999px; background: #e2e8f0;">
                                    <div class="progress-bar bg-primary" role="progressbar" style="width: {{ $j['persen_tenor'] }}%; border-radius: 9999px;" aria-valuenow="{{ $j['persen_tenor'] }}" aria-valuemin="0" aria-valuemax="100"></div>
                                </div>
                                <div class="text-muted jadwal-ellipsis" style="font-size: 0.715rem; line-height: 1.35;">
                                    {{ $j['tgl_mulai'] ? $j['tgl_mulai']->format('d/m/Y') : '-' }} &ndash; {{ $j['tgl_selesai'] ? $j['tgl_selesai']->format('d/m/Y') : '-' }}
                                </div>
                            </td>

                            <!-- 4. Tagihan Awal (Bulan 1) -->
                            <td class="jadwal-cell-clip">
                                <div class="fw-bold text-dark jadwal-ellipsis" style="font-size: 0.845rem; line-height: 1.35;">
                                    Rp {{ number_format($j['nominal_awal'], 0, ',', '.') }}
                                </div>
                                <div class="text-secondary jadwal-ellipsis" style="font-size: 0.735rem; line-height: 1.35; margin-top: 2px;">
                                    {{ $j['tgl_jatuh_tempo_awal'] ? $j['tgl_jatuh_tempo_awal']->format('d M Y') : '-' }}
                                </div>
                                <div style="margin-top: 5px;">
                                    @if(in_array($j['status_awal'], ['Lunas', 'Disetujui']))
                                        <span class="jadwal-chip jadwal-chip-success">Lunas</span>
                                    @elseif(in_array($j['status_awal'], ['Menunggu', 'Menunggu Pembayaran', 'Terkirim']))
                                        <span class="jadwal-chip jadwal-chip-warning">Menunggu</span>
                                    @else
                                        <span class="jadwal-chip jadwal-chip-muted">{{ $j['status_awal'] }}</span>
                                    @endif
                                </div>
                            </td>

                            <!-- 5. Tagihan Berikutnya -->
                            <td class="jadwal-cell-clip">
                                @if($j['tgl_jatuh_tempo_next'])
                                    <div class="fw-bold text-dark jadwal-ellipsis" style="font-size: 0.845rem; line-height: 1.35;">
                                        Rp {{ number_format($j['nominal_next'], 0, ',', '.') }} <span class="text-secondary fw-normal" style="font-size: 0.72rem;">/ bln</span>
                                    </div>
                                    <div class="text-secondary jadwal-ellipsis" style="font-size: 0.735rem; line-height: 1.35; margin-top: 3px;" title="{{ $j['periode_next'] }}">
                                        {{ $j['periode_next'] }}
                                    </div>
                                @else
                                    <div class="text-secondary small">Selesai</div>
                                @endif
                            </td>

                            <!-- 6. Jatuh Tempo & Status -->
                            <td class="text-center jadwal-cell-clip">
                                @if($j['tgl_jatuh_tempo_next'])
                                    <div class="d-flex flex-column align-items-center" style="gap: 5px;">
                                        <span class="fw-bold text-dark text-nowrap" style="font-size: 0.835rem; line-height: 1.3;">
                                            {{ $j['tgl_jatuh_tempo_next']->format('d M Y') }}
                                        </span>
                                        @if($j['tempo_badge'] === 'overdue')
                                            <span class="jadwal-chip jadwal-chip-danger">{{ $j['tempo_text'] }}</span>
                                        @elseif($j['tempo_badge'] === 'urgent')
                                            <span class="jadwal-chip jadwal-chip-danger">Hari Ini</span>
                                        @elseif($j['tempo_badge'] === 'warning')
                                            <span class="jadwal-chip jadwal-chip-warning">{{ $j['tempo_text'] }}</span>
                                        @elseif($j['tempo_badge'] === 'safe')
                                            <span class="jadwal-chip jadwal-chip-success">{{ $j['tempo_text'] }}</span>
                                        @endif
                                    </div>
                                @else
                                    <span class="jadwal-chip jadwal-chip-muted">Tenor Selesai</span>
                                @endif
                            </td>

                            <!-- 7. Aksi -->
                            <td class="pe-3 text-end no-print text-nowrap">
                                <div class="d-inline-flex align-items-center flex-nowrap" style="gap: 6px;">
                                    <a href="{{ route('admin.angsuran.index', ['search' => $j['nomor_kontrak']]) }}" 
                                       class="btn btn-sm btn-outline-primary fw-semibold rounded-3 d-inline-flex align-items-center text-nowrap" 
                                       style="font-size: 0.74rem; padding: 0.34rem 0.62rem;"
                                       title="Lihat Invoice &amp; Piutang di Monitoring Angsuran">
                                        <span>Angsuran</span>
                                    </a>

                                    <a href="{{ route('admin.transaksi.show', $j['id_kontrak']) }}" 
                                       class="action-btn action-btn-detail" 
                                       title="Lihat Rincian Kontrak &amp; BAST">
                                        <i class="bi bi-file-earmark-text"></i>
                                    </a>

                                    @if($j['wa_phone'])
                                        @php
                                            $waMsg = "Halo " . $j['pic_nama'] . " (" . $j['nama_perusahaan'] . "),\n\n"
                                                   . "Kami dari Tim Keuangan & Operasional PT Utama Telekomindo menginformasikan jadwal jatuh tempo penyewaan radio telekomunikasi (Kontrak: " . $j['nomor_kontrak'] . "):\n"
                                                   . "• Periode: " . $j['periode_next'] . "\n"
                                                   . "• Jatuh Tempo: " . ($j['tgl_jatuh_tempo_next'] ? $j['tgl_jatuh_tempo_next']->format('d/m/Y') : '-') . "\n"
                                                   . "• Estimasi Tagihan: Rp " . number_format($j['nominal_next'], 0, ',', '.') . "\n\n"
                                                   . "Mohon dapat diproses pembayarannya sebelum jatuh tempo. Terima kasih atas kerja samanya.";
                                        @endphp
                                        <a href="https://wa.me/{{ $j['wa_phone'] }}?text={{ urlencode($waMsg) }}" 
                                           target="_blank" 
                                           class="action-btn"
                                           style="color: #16a34a;"
                                           title="Kirim Jadwal via WhatsApp ke PIC">
                                            <i class="bi bi-whatsapp"></i>
                                        </a>
                                    @endif
                                </div>
                            </td>
                        </tr>
                    @empty
                        <tr>
                            <td colspan="7" class="text-center py-5 text-body-secondary">
                                <i class="bi bi-inbox fs-2 d-block mb-2 text-muted"></i>
                                <span class="fw-medium">Belum ada kontrak sewa aktif yang tercatat di sistem.</span>
                            </td>
                        </tr>
                    @endforelse
                </tbody>
            </table>
        </div>

        <!-- Pagination Jadwal Estimasi -->
        <div class="card-footer bg-white p-3 border-top">
            {{ $jadwalPaginator->links('partials.admin-pagination', ['label' => 'kontrak sewa', 'perPageParam' => 'per_page_jadwal']) }}
        </div>
    </section>

    <!-- ── 2. REKAPITULASI PERFORMA UNIT INVENTARIS DENGAN FILTER & PAGINASI ── -->
    <section id="sectionPerformaUnit" aria-label="Rekapitulasi Performa Unit Inventaris" class="card border-0 bg-white rounded-4 shadow-sm overflow-hidden mb-4">
        <header class="card-header bg-white p-4 border-bottom">
            <div class="d-flex flex-column flex-xl-row justify-content-between align-items-xl-center gap-3">
                <div>
                    <div class="d-flex align-items-center gap-2 mb-1.5 flex-wrap">
                        <span class="badge bg-info-subtle text-info-emphasis border border-info-subtle rounded-pill px-3 py-1.5 fw-semibold d-inline-flex align-items-center" style="font-size: 0.75rem;">
                            <i class="bi bi-boxes me-1.5"></i>Inventaris Telekomunikasi
                        </span>
                        <h2 class="h5 fw-bold text-dark mb-0 d-flex align-items-center">
                            <i class="bi bi-cpu-fill text-primary me-2"></i>
                            <span>Rekapitulasi Performa Unit Inventaris</span>
                        </h2>
                    </div>
                    <p class="text-body-secondary small mb-0">
                        Frekuensi sewa, durasi operasional di lapangan, utilitas perangkat, dan estimasi pendapatan riil per unit.
                    </p>
                </div>
                <div class="d-flex align-items-center gap-2 flex-wrap">
                    <span class="badge bg-light text-dark border rounded-pill px-3 py-2 fw-semibold d-inline-flex align-items-center" style="font-size: 0.78rem;">
                        <i class="bi bi-layers-fill text-primary me-1.5"></i>Total Terdata: <strong class="ms-1.5 text-primary">{{ $rentals->total() }}</strong> Unit
                    </span>
                </div>
            </div>

            <!-- Toolbar Filter & Search Unit -->
            <form action="{{ route('admin.laporan-penyewaan.index') }}" method="GET" class="pt-3 mt-3 border-top d-flex flex-column flex-lg-row justify-content-between align-items-lg-center gap-3 no-print">
                <input type="hidden" name="page_unit" value="1">
                {{-- Pertahankan parameter paginasi jadwal jika ada --}}
                @if(request('page_jadwal'))<input type="hidden" name="page_jadwal" value="{{ request('page_jadwal') }}">@endif
                @if(request('per_page_jadwal'))<input type="hidden" name="per_page_jadwal" value="{{ request('per_page_jadwal') }}">@endif
                @if(request('per_page_unit'))<input type="hidden" name="per_page_unit" value="{{ request('per_page_unit') }}">@endif

                <!-- Kategori & Status Filter Dropdowns -->
                <div class="d-flex align-items-center flex-wrap gap-2.5">
                    <!-- Dropdown Kategori -->
                    <div class="d-flex align-items-center gap-2">
                        <label for="selectKategoriUnit" class="small fw-bold text-dark text-nowrap d-flex align-items-center mb-0" style="font-size: 0.78rem;">
                            <i class="bi bi-tag-fill text-primary me-1.5"></i>Kategori:
                        </label>
                        <select name="kategori_unit" id="selectKategoriUnit" class="form-select form-select-sm rounded-3 fw-semibold text-secondary shadow-xs" style="font-size: 0.82rem; height: 38px; min-width: 155px; border-color: #cbd5e1;" onchange="this.form.submit()">
                            @foreach(['Semua' => 'Semua Kategori', 'Radio HT' => 'Radio HT', 'Repeater' => 'Repeater', 'Radio Base' => 'Radio Base', 'Radio HF SSB' => 'Radio HF SSB'] as $kVal => $kLabel)
                                <option value="{{ $kVal }}" {{ ($kategoriUnit ?? 'Semua') === $kVal ? 'selected' : '' }}>
                                    {{ $kLabel }}
                                </option>
                            @endforeach
                        </select>
                    </div>

                    <!-- Dropdown Status -->
                    <div class="d-flex align-items-center gap-2 ps-lg-2 border-start">
                        <label for="selectStatusUnit" class="small fw-bold text-dark text-nowrap d-flex align-items-center mb-0 ms-lg-1" style="font-size: 0.78rem;">
                            <i class="bi bi-funnel-fill text-primary me-1.5"></i>Status:
                        </label>
                        <select name="status_unit_filter" id="selectStatusUnit" class="form-select form-select-sm rounded-3 fw-semibold text-secondary shadow-xs" style="font-size: 0.82rem; height: 38px; min-width: 145px; border-color: #cbd5e1;" onchange="this.form.submit()">
                            @foreach(['Semua' => 'Semua Status', 'Disewa' => 'Disewa', 'Tersedia' => 'Tersedia'] as $sVal => $sLabel)
                                <option value="{{ $sVal }}" {{ ($statusUnitFilter ?? 'Semua') === $sVal ? 'selected' : '' }}>
                                    {{ $sLabel }}
                                </option>
                            @endforeach
                        </select>
                    </div>
                </div>

                <!-- Search Input Box -->
                <div class="d-flex align-items-center" style="gap: 8px;">
                    <div class="position-relative" style="min-width: 260px;">
                        <i class="bi bi-search position-absolute top-50 start-0 translate-middle-y ms-3 text-secondary" style="font-size: 0.85rem;"></i>
                        <input type="text" name="search_unit" class="form-control rounded-3 ps-5" placeholder="Cari Nama Unit, Kode, Klien..." value="{{ $searchUnit ?? '' }}" style="font-size: 0.84rem; height: 38px; border-color: #cbd5e1;">
                    </div>
                    <button type="submit" class="btn btn-primary fw-semibold px-3 rounded-3" style="height: 38px; font-size: 0.84rem;">Cari</button>
                    @if(!empty($searchUnit) || ($kategoriUnit ?? 'Semua') !== 'Semua' || ($statusUnitFilter ?? 'Semua') !== 'Semua')
                        <a href="{{ route('admin.laporan-penyewaan.index') }}" class="btn btn-outline-danger rounded-3 px-3 d-flex align-items-center justify-content-center" style="height: 38px;" title="Reset Filter">
                            <i class="bi bi-x-lg"></i>
                        </a>
                    @endif
                </div>
            </form>
        </header>

        <div class="tera-table-container">
            <table class="table tera-floating-table align-middle mb-0 unit-rekap-table">
                <thead>
                    <tr>
                        <th class="ps-3" style="min-width: 310px;">Unit &amp; Klien Terpasang</th>
                        <th style="min-width: 140px;">Kategori</th>
                        <th style="min-width: 135px;">Frekuensi Sewa</th>
                        <th style="min-width: 175px;">Durasi / Status</th>
                        <th style="min-width: 165px;">Estimasi Revenue</th>
                        <th class="pe-3 text-end" style="min-width: 130px;">Utilitas</th>
                    </tr>
                </thead>
                <tbody>
                    @forelse($rentals as $r)
                        @php
                            $isDisewa = str_contains($r['status'], 'Disewa');
                            $isTerjual = str_contains($r['status'], 'Terjual');
                            $badgeClass = $isDisewa
                                ? 'bg-primary-subtle text-primary border border-primary-subtle'
                                : ($isTerjual
                                    ? 'bg-warning-subtle text-warning-emphasis border border-warning-subtle'
                                    : 'bg-success-subtle text-success-emphasis border border-success-subtle');

                            $katIcon = match($r['kategori']) {
                                'Radio HT' => 'bi-broadcast-pin text-primary',
                                'Repeater' => 'bi-reception-4 text-danger',
                                'Radio Base' => 'bi-hdd-network text-warning',
                                'Radio HF SSB' => 'bi-soundwave text-info',
                                default => 'bi-cpu text-secondary'
                            };
                        @endphp
                        <tr>
                            <!-- Unit & Klien -->
                            <td class="ps-4">
                                <div class="d-flex align-items-center">
                                    <div class="unit-icon-box bg-light border rounded-3 d-flex align-items-center justify-content-center me-3" style="width: 40px; height: 40px; font-size: 1.15rem; flex-shrink: 0;">
                                        <i class="bi {{ $katIcon }}"></i>
                                    </div>
                                    <div>
                                        <div class="fw-bold text-dark text-truncate mb-0.5" style="max-width: 320px;" title="{{ $r['unit'] }}">
                                            {{ $r['unit'] }}
                                        </div>
                                        <div class="small text-body-secondary d-flex align-items-center gap-2 flex-wrap">
                                            <span class="badge bg-light text-primary border font-monospace fw-semibold px-2 py-0.5" style="font-size: 0.72rem;">{{ $r['kode'] }}</span>
                                            <span>&bull;</span>
                                            <span class="text-truncate text-muted" style="max-width: 220px;" title="{{ $r['klien'] }}">
                                                <i class="bi bi-building me-1 text-secondary"></i>{{ $r['klien'] }}
                                            </span>
                                        </div>
                                    </div>
                                </div>
                            </td>

                            <!-- Kategori -->
                            <td>
                                <span class="badge bg-light text-dark border rounded-pill px-3 py-1 fw-semibold" style="font-size: 0.74rem;">
                                    {{ $r['kategori'] }}
                                </span>
                            </td>

                            <!-- Frekuensi Sewa -->
                            <td>
                                <span class="fw-bold text-dark small d-inline-flex align-items-center">
                                    <i class="bi bi-arrow-repeat text-primary me-1.5"></i>{{ $r['kali_sewa'] }}
                                </span>
                            </td>

                            <!-- Durasi / Status -->
                            <td>
                                <div class="small fw-bold text-dark d-flex align-items-center mb-0.5">
                                    @if($isDisewa)
                                        <span class="status-indicator-dot bg-primary me-2"></span>
                                    @elseif($isTerjual)
                                        <span class="status-indicator-dot bg-warning me-2"></span>
                                    @else
                                        <span class="status-indicator-dot bg-success me-2"></span>
                                    @endif
                                    <span>{{ $r['total_hari'] }}</span>
                                </div>
                                <div class="text-muted" style="font-size: 0.74rem;">Status: <span class="fw-semibold text-secondary">{{ $r['status'] }}</span></div>
                            </td>

                            <!-- Estimasi Revenue -->
                            <td>
                                <div class="fw-bold text-success small mb-0.5">
                                    {{ $r['revenue'] }}
                                </div>
                                <div class="text-muted" style="font-size: 0.72rem;">Nilai Komitmen</div>
                            </td>

                            <!-- Utilitas -->
                            <td class="pe-4 text-end">
                                <span class="badge {{ $badgeClass }} rounded-pill px-3 py-1.5 fw-semibold" style="font-size: 0.75rem;">
                                    {{ $r['utilitas'] }}
                                </span>
                            </td>
                        </tr>
                    @empty
                        <tr>
                            <td colspan="6" class="text-center py-5 text-body-secondary">
                                <i class="bi bi-inbox fs-2 d-block mb-2 text-muted"></i>
                                <span class="fw-medium">Tidak ada data unit yang sesuai dengan filter pencarian.</span>
                            </td>
                        </tr>
                    @endforelse
                </tbody>
            </table>
        </div>

        <!-- Pagination Rekapitulasi Unit -->
        <div class="card-footer bg-white p-3 border-top">
            {{ $rentals->links('partials.admin-pagination', ['label' => 'unit inventaris', 'perPageParam' => 'per_page_unit']) }}
        </div>
    </section>
</div>

@push('styles')
<style>
/* ── CSS Utilities Fallbacks ── */
.gap-1 { gap: 0.25rem !important; }
.gap-1\.5 { gap: 0.375rem !important; }
.gap-2 { gap: 0.5rem !important; }
.gap-2\.5 { gap: 0.625rem !important; }
.gap-3 { gap: 1rem !important; }
.me-1\.5 { margin-right: 0.375rem !important; }
.ms-1\.5 { margin-left: 0.375rem !important; }
.mb-1\.5 { margin-bottom: 0.375rem !important; }
.px-2\.5 { padding-left: 0.625rem !important; padding-right: 0.625rem !important; }
.px-3\.5 { padding-left: 0.875rem !important; padding-right: 0.875rem !important; }
.py-1\.5 { padding-top: 0.375rem !important; padding-bottom: 0.375rem !important; }

/* ── Custom Table Headers ── */
.table-header-custom {
    background-color: #f8fafc !important;
}
.table-header-custom th {
    font-size: 0.74rem !important;
    font-weight: 700 !important;
    text-transform: uppercase !important;
    letter-spacing: 0.5px !important;
    color: #475569 !important;
    padding-top: 0.85rem !important;
    padding-bottom: 0.85rem !important;
    border-bottom: 1.5px solid #e2e8f0 !important;
}

.jadwal-mitra-table {
    table-layout: fixed !important;
    width: 100% !important;
    min-width: 1255px !important;
    border-spacing: 0 12px !important;
}

.unit-rekap-table {
    min-width: 1055px;
}

.jadwal-mitra-table thead th {
    padding: 0.55rem 0.95rem !important;
    overflow: hidden;
    text-overflow: ellipsis;
}

.jadwal-mitra-table tbody td {
    padding: 1rem 0.95rem !important;
    vertical-align: middle !important;
}

.jadwal-cell-clip {
    overflow: hidden !important;
    max-width: 0;
}

.jadwal-mitra-meta {
    flex: 1 1 0%;
    min-width: 0;
    width: 0;
    overflow: hidden;
}

.jadwal-ellipsis {
    display: block;
    max-width: 100%;
    overflow: hidden;
    text-overflow: ellipsis;
    white-space: nowrap;
}

.unit-rekap-table tbody td {
    vertical-align: middle !important;
}

.jadwal-chip {
    display: inline-flex;
    align-items: center;
    justify-content: center;
    padding: 0.22rem 0.62rem;
    border-radius: 9999px;
    font-size: 0.71rem;
    font-weight: 600;
    line-height: 1.2;
    white-space: nowrap;
}

.jadwal-chip-success {
    background-color: #ffffff;
    color: #15803d;
    border: 1px solid #86efac;
}

.jadwal-chip-warning {
    background-color: #ffffff;
    color: #92400e;
    border: 1px solid #f59e0b;
}

.jadwal-chip-danger {
    background-color: #ffffff;
    color: #dc2626;
    border: 1px solid #f87171;
}

.jadwal-chip-muted {
    background-color: #ffffff;
    color: #475569;
    border: 1px solid #cbd5e1;
}

.avatar-mitra-circle {
    transition: transform 0.15s ease;
}
.row-jadwal-mitra:hover .avatar-mitra-circle {
    transform: scale(1.08);
}
.legend-dot {
    width: 10px;
    height: 10px;
    border-radius: 50%;
    display: inline-block;
}
.status-indicator-dot {
    width: 8px;
    height: 8px;
    border-radius: 50%;
    display: inline-block;
}

@media print {
    .no-print, .btn, form, input, .filter-jadwal-btn {
        display: none !important;
    }
    .card {
        border: 1px solid #ddd !important;
        box-shadow: none !important;
        margin-bottom: 20px !important;
        page-break-inside: avoid;
    }
    .table-responsive {
        overflow: visible !important;
    }
}
</style>
@endpush

@push('scripts')
<script>
document.addEventListener("DOMContentLoaded", function () {
    const canvas = document.getElementById('rentalTrendChart');
    if (canvas) {
        const ctx = canvas.getContext('2d');
        const chartLabels = @json($chartLabels ?? []);
        const chartDataUnits = @json($chartDataUnits ?? []);

        new Chart(ctx, {
            type: 'line',
            data: {
                labels: chartLabels,
                datasets: [{
                    label: 'Unit Tersewa Aktif',
                    data: chartDataUnits,
                    borderColor: '#2563eb',
                    backgroundColor: '#2563eb',
                    borderWidth: 2.5,
                    tension: 0,
                    fill: false,
                    pointBackgroundColor: '#2563eb',
                    pointBorderColor: '#ffffff',
                    pointBorderWidth: 2,
                    pointRadius: 4.5,
                    pointHoverRadius: 6.5
                }]
            },
            options: {
                responsive: true,
                maintainAspectRatio: false,
                plugins: { 
                    legend: { display: false },
                    tooltip: {
                        backgroundColor: '#0f172a',
                        titleFont: { family: 'Inter', size: 12, weight: 'bold' },
                        bodyFont: { family: 'Inter', size: 12 },
                        padding: 10,
                        cornerRadius: 8,
                        displayColors: false
                    }
                },
                scales: {
                    x: {
                        grid: { display: false },
                        border: { display: false },
                        ticks: { font: { family: 'Inter', size: 11, weight: '500' }, color: '#64748b' }
                    },
                    y: {
                        beginAtZero: true,
                        grid: { color: '#f1f5f9' },
                        border: { display: false },
                        ticks: { font: { family: 'Inter', size: 11 }, color: '#94a3b8', precision: 0 }
                    }
                }
            }
        });
    }

    // Filter & Instant Search Jadwal Estimasi Mitra
    const searchInput = document.getElementById('searchJadwalMitra');
    const filterButtons = document.querySelectorAll('.filter-jadwal-btn');
    const rows = document.querySelectorAll('.row-jadwal-mitra');

    function applyJadwalFilter() {
        const query = (searchInput?.value || '').toLowerCase().trim();
        const activeBtn = document.querySelector('.filter-jadwal-btn.active');
        const activeFilter = activeBtn ? activeBtn.getAttribute('data-filter') : 'all';

        rows.forEach(row => {
            const text = row.innerText.toLowerCase();
            const tempoType = row.getAttribute('data-tempo-type'); // 'urgent', 'overdue', 'warning', 'safe', 'completed'

            let matchFilter = true;
            if (activeFilter === 'action_needed') {
                matchFilter = (tempoType === 'overdue' || tempoType === 'urgent' || tempoType === 'warning');
            } else if (activeFilter === 'safe') {
                matchFilter = (tempoType === 'safe' || tempoType === 'completed');
            }

            const matchSearch = !query || text.includes(query);
            row.style.display = (matchFilter && matchSearch) ? '' : 'none';
        });
    }

    if (searchInput) {
        searchInput.addEventListener('input', applyJadwalFilter);
    }

    filterButtons.forEach(btn => {
        btn.addEventListener('click', function () {
            filterButtons.forEach(b => {
                b.classList.remove('active');
                const filterVal = b.getAttribute('data-filter');
                if (filterVal === 'all') {
                    b.className = 'btn btn-sm bg-primary-subtle text-primary border border-primary-subtle filter-jadwal-btn rounded-pill px-3.5 py-1.5 fw-semibold d-inline-flex align-items-center';
                } else if (filterVal === 'action_needed') {
                    b.className = 'btn btn-sm bg-danger-subtle text-danger border border-danger-subtle filter-jadwal-btn rounded-pill px-3.5 py-1.5 fw-semibold d-inline-flex align-items-center';
                } else if (filterVal === 'safe') {
                    b.className = 'btn btn-sm bg-success-subtle text-success border border-success-subtle filter-jadwal-btn rounded-pill px-3.5 py-1.5 fw-semibold d-inline-flex align-items-center';
                }
            });

            this.classList.add('active');
            const f = this.getAttribute('data-filter');
            if (f === 'all') {
                this.className = 'btn btn-sm btn-primary filter-jadwal-btn active rounded-pill px-3.5 py-1.5 fw-semibold d-inline-flex align-items-center shadow-xs';
            } else if (f === 'action_needed') {
                this.className = 'btn btn-sm btn-danger filter-jadwal-btn active rounded-pill px-3.5 py-1.5 fw-semibold text-white d-inline-flex align-items-center shadow-xs';
            } else if (f === 'safe') {
                this.className = 'btn btn-sm btn-success filter-jadwal-btn active rounded-pill px-3.5 py-1.5 fw-semibold text-white d-inline-flex align-items-center shadow-xs';
            }

            applyJadwalFilter();
        });
    });
});
</script>
@endpush
@endsection
