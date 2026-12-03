@extends('layouts.admin')

@section('title', 'Laporan Pendapatan')

@section('content')
<div class="container-fluid px-0">
    <!-- Page Header -->
    <header class="d-flex flex-column flex-lg-row justify-content-between align-items-start align-items-lg-center gap-3 pb-3 mb-4 border-bottom">
        <div class="flex-grow-1 min-w-0">
            <h1 class="h4 fw-bold text-dark mb-1">Laporan Pendapatan</h1>
            <p class="text-body-secondary small mb-0">Analitik arus kas sewa perangkat, pelunasan invoice bulanan, dan komitmen kontrak B2B.</p>
        </div>
        <div class="d-flex align-items-center justify-content-end gap-2 no-print flex-shrink-0 ms-auto flex-wrap flex-sm-nowrap">
            <a href="{{ route('admin.angsuran.index') }}" 
               class="btn btn-outline-secondary fw-semibold px-3 py-2 rounded-3 shadow-sm d-inline-flex align-items-center gap-2 text-nowrap flex-shrink-0"
               style="font-size: 0.875rem;">
                <i class="bi bi-credit-card-2-front"></i>
                <span>Monitoring Angsuran</span>
            </a>
            <a href="{{ route('admin.laporan-pendapatan.cetak-pdf', request()->query()) }}"
               target="_blank"
               rel="noopener noreferrer"
               class="btn btn-primary fw-semibold px-3 py-2 rounded-3 shadow-sm d-inline-flex align-items-center gap-2 text-nowrap flex-shrink-0"
               style="font-size: 0.875rem;">
                <i class="bi bi-file-earmark-pdf-fill"></i>
                <span>Cetak Laporan PDF</span>
            </a>
        </div>
    </header>

    <!-- ── 4 KPI CARDS FINANSIAL (DESAIN BIRU SOLID IDENTIK DENGAN DASHBOARD TERA) ── -->
    <section aria-label="Ringkasan Eksekutif Keuangan" class="row g-3 mb-4">
        <!-- 1. Total Komitmen Kontrak -->
        <div class="col-12 col-sm-6 col-xl-3">
            <a href="#sectionGrafikArusKas" class="card h-100 kpi-card-blue-solid shadow-sm text-decoration-none">
                <div class="card-body p-4 d-flex flex-column justify-content-between">
                    <div class="d-flex justify-content-between align-items-start mb-3">
                        <span class="kpi-icon-blue-solid">
                            <i class="bi bi-briefcase-fill"></i>
                        </span>
                        <span class="kpi-badge-blue-solid">
                            {{ $persenTargetTahunan ?? 0 }}% Target
                        </span>
                    </div>
                    <div>
                        <h2 class="small text-body-secondary fw-semibold mb-1">Total Komitmen Kontrak</h2>
                        <p class="h3 fw-bold text-dark mb-1">Rp {{ number_format($totalKomitmenKontrak ?? 0, 0, ',', '.') }}</p>
                        <div class="mt-2">
                            <div class="d-flex justify-content-between small text-secondary mb-1" style="font-size: 0.73rem;">
                                <span>Target: {{ \App\Helpers\CurrencyHelper::formatRingkas($targetTahunan ?? 3500000000) }}</span>
                                <span class="fw-bold text-secondary">{{ min(100, $persenTargetTahunan ?? 0) }}%</span>
                            </div>
                            <div class="progress" style="height: 5px; background-color: #e2e8f0; border-radius: 999px;">
                                <div class="progress-bar bg-primary" role="progressbar" style="width: {{ min(100, $persenTargetTahunan ?? 0) }}%;" aria-valuenow="{{ $persenTargetTahunan ?? 0 }}" aria-valuemin="0" aria-valuemax="100"></div>
                            </div>
                        </div>
                    </div>
                </div>
            </a>
        </div>

        <!-- 2. Total Kas Masuk Lunas -->
        <div class="col-12 col-sm-6 col-xl-3">
            <a href="{{ route('admin.laporan-pendapatan.index', ['status_transaksi' => 'Lunas']) }}#sectionTransaksiFinansial" class="card h-100 kpi-card-blue-solid shadow-sm text-decoration-none">
                <div class="card-body p-4 d-flex flex-column justify-content-between">
                    <div class="d-flex justify-content-between align-items-start mb-3">
                        <span class="kpi-icon-blue-solid">
                            <i class="bi bi-cash-coin"></i>
                        </span>
                        <span class="kpi-badge-blue-solid">
                            Terverifikasi
                        </span>
                    </div>
                    <div>
                        <h2 class="small text-body-secondary fw-semibold mb-1">Total Kas Masuk Lunas</h2>
                        <p class="h3 fw-bold text-dark mb-1">Rp {{ number_format($totalKasMasuk ?? 0, 0, ',', '.') }}</p>
                        <small class="text-secondary fw-medium d-inline-flex align-items-center" style="font-size: 0.75rem;">
                            <i class="bi bi-check-circle-fill me-1.5"></i>Kas riil diterima di rekening
                        </small>
                    </div>
                </div>
            </a>
        </div>

        <!-- 3. Total Piutang Berjalan -->
        <div class="col-12 col-sm-6 col-xl-3">
            <a href="{{ route('admin.laporan-pendapatan.index', ['status_transaksi' => 'Menunggu']) }}#sectionTransaksiFinansial" class="card h-100 kpi-card-blue-solid shadow-sm text-decoration-none">
                <div class="card-body p-4 d-flex flex-column justify-content-between">
                    <div class="d-flex justify-content-between align-items-start mb-3">
                        <span class="kpi-icon-blue-solid">
                            <i class="bi bi-hourglass-split"></i>
                        </span>
                        <span class="kpi-badge-blue-solid">
                            Belum Lunas
                        </span>
                    </div>
                    <div>
                        <h2 class="small text-body-secondary fw-semibold mb-1">Total Piutang Berjalan</h2>
                        <p class="h3 fw-bold text-dark mb-1">Rp {{ number_format($totalPiutang ?? 0, 0, ',', '.') }}</p>
                        <small class="text-secondary fw-medium d-inline-flex align-items-center" style="font-size: 0.75rem;">
                            <i class="bi bi-clock-history me-1.5"></i>Tagihan invoice menunggu jatuh tempo
                        </small>
                    </div>
                </div>
            </a>
        </div>

        <!-- 4. Invoice Lunas -->
        <div class="col-12 col-sm-6 col-xl-3">
            <a href="{{ route('admin.laporan-pendapatan.index', ['status_transaksi' => 'Lunas']) }}#sectionTransaksiFinansial" class="card h-100 kpi-card-blue-solid shadow-sm text-decoration-none">
                <div class="card-body p-4 d-flex flex-column justify-content-between">
                    <div class="d-flex justify-content-between align-items-start mb-3">
                        <span class="kpi-icon-blue-solid">
                            <i class="bi bi-receipt-cutoff"></i>
                        </span>
                        <span class="kpi-badge-blue-solid">
                            Selesai Bayar
                        </span>
                    </div>
                    <div>
                        <h2 class="small text-body-secondary fw-semibold mb-1">Invoice Lunas</h2>
                        <p class="h3 fw-bold text-dark mb-1">{{ number_format($transaksiLunasCount ?? 0) }} Faktur</p>
                        <small class="text-secondary fw-medium d-inline-flex align-items-center" style="font-size: 0.75rem;">
                            <i class="bi bi-shield-check me-1.5"></i>Total faktur berstatus lunas
                        </small>
                    </div>
                </div>
            </a>
        </div>
    </section>

    <!-- Charts & Breakdown Row -->
    <section id="sectionGrafikArusKas" aria-label="Grafik Arus Kas" class="row g-3 mb-4">
        <div class="col-12 col-lg-8">
            <article class="card border-0 bg-white rounded-4 shadow-sm h-100">
                <header class="card-header bg-white p-4 border-bottom d-flex justify-content-between align-items-center flex-wrap gap-2">
                    <div>
                        <h2 class="h6 fw-bold text-dark mb-1 d-flex align-items-center">
                            <i class="bi bi-graph-up-arrow text-primary me-2 fs-5"></i>
                            <span>Tren Arus Kas Pendapatan Sewa</span>
                        </h2>
                        <p class="small text-body-secondary mb-0">Total penagihan sewa bulanan dan OTC dalam 6 bulan terakhir</p>
                    </div>
                    <span class="badge bg-light text-secondary border rounded-pill px-3 py-1.5 small fw-semibold">
                        Real-time Data
                    </span>
                </header>
                <div class="card-body p-4">
                    <div style="position: relative; height: 270px; width: 100%;">
                        <canvas id="revenueTrendChart"></canvas>
                    </div>
                </div>
            </article>
        </div>

        <div class="col-12 col-lg-4">
            <article class="card border-0 bg-white rounded-4 shadow-sm h-100 d-flex flex-column">
                <header class="card-header bg-white p-4 border-bottom">
                    <h2 class="h6 fw-bold text-dark mb-1 d-flex align-items-center">
                        <i class="bi bi-bar-chart-steps text-primary me-2 fs-5"></i>
                        <span>Sumber Pendapatan</span>
                    </h2>
                    <p class="small text-body-secondary mb-0">Kontribusi riil per kategori perangkat terpasang</p>
                </header>
                <div class="card-body p-4 d-flex flex-column justify-content-between gap-3 flex-grow-1">
                    <div class="d-flex flex-column" style="gap: 1rem;">
                        @forelse($sumberPendapatan as $sp)
                            <div class="sumber-item">
                                <div class="d-flex align-items-center justify-content-between gap-2 mb-1">
                                    <div class="d-flex align-items-center gap-2 min-w-0">
                                        <span class="rounded-circle flex-shrink-0" style="width: 9px; height: 9px; background-color: {{ $sp['color'] }}; display: inline-block;"></span>
                                        <span class="fw-semibold text-dark text-truncate" style="font-size: 0.84rem;" title="{{ $sp['kategori'] }}">{{ $sp['kategori'] }}</span>
                                    </div>
                                    <span class="fw-bold text-secondary text-nowrap" style="font-size: 0.78rem;">{{ $sp['persen'] }}%</span>
                                </div>
                                <div class="d-flex align-items-center justify-content-between gap-2 mb-1.5" style="padding-left: 17px;">
                                    <span class="text-muted" style="font-size: 0.74rem;">
                                        @if(!empty($sp['total_unit']))
                                            {{ number_format($sp['total_unit']) }} Unit terpasang
                                        @else
                                            Kontribusi kategori
                                        @endif
                                    </span>
                                    <span class="fw-bold text-dark text-nowrap" style="font-size: 0.82rem;">Rp {{ number_format($sp['nominal'], 0, ',', '.') }}</span>
                                </div>
                                <div class="progress" style="height: 6px; background-color: #f1f5f9; border-radius: 999px;">
                                    <div class="progress-bar" role="progressbar" style="width: {{ min(100, $sp['persen']) }}%; background-color: {{ $sp['color'] }}; border-radius: 999px;" aria-valuenow="{{ $sp['persen'] }}" aria-valuemin="0" aria-valuemax="100"></div>
                                </div>
                            </div>
                        @empty
                            <div class="text-center py-4 text-body-secondary small">
                                Belum ada data kontribusi pendapatan kategori.
                            </div>
                        @endforelse
                    </div>

                    <div class="pt-3 border-top d-flex align-items-center justify-content-between gap-2">
                        <span class="small text-secondary fw-medium">Total Komitmen</span>
                        <span class="fw-bold text-dark text-nowrap" style="font-size: 0.88rem;">Rp {{ number_format($totalKomitmenKontrak ?? 0, 0, ',', '.') }}</span>
                    </div>
                </div>
            </article>
        </div>
    </section>

    <!-- Rekap Penjumlahan Pemasukan per Klien (Terpisah) — Card Seragam TERA -->
    @if(!empty($incomeSummary['clients']))
        <section id="sectionRekapPerKlien" aria-label="Rekap Pemasukan per Klien Terpisah" class="card border-0 bg-white rounded-4 shadow-sm overflow-hidden mb-4">
            <header class="card-header bg-white p-4 border-bottom d-flex flex-column flex-md-row justify-content-between align-items-start align-items-md-center gap-3">
                <div class="d-flex align-items-center gap-3 min-w-0">
                    <span class="kpi-icon-blue-solid flex-shrink-0" style="width: 40px; height: 40px; font-size: 1.1rem; border-radius: 10px;">
                        <i class="bi bi-building-check"></i>
                    </span>
                    <div class="min-w-0">
                        <div class="d-flex align-items-center gap-2 flex-wrap">
                            <h2 class="h6 fw-bold text-dark mb-0">Rekap Penjumlahan Pemasukan per Klien (Terpisah)</h2>
                            <span class="badge bg-primary text-white rounded-pill px-2.5 py-0.5 fw-semibold" style="font-size: 0.72rem;">
                                {{ count($incomeSummary['clients']) }} Klien
                            </span>
                        </div>
                        <p class="small text-body-secondary mb-0 mt-0.5">Ringkasan pemasukan invoice terpisah per perusahaan mitra sesuai filter periode aktif.</p>
                    </div>
                </div>
                <div class="d-flex align-items-center gap-2 flex-wrap">
                    <span class="badge bg-success-subtle text-success-emphasis border border-success-subtle rounded-pill px-3 py-2 fw-bold d-inline-flex align-items-center gap-1.5" style="font-size: 0.78rem;">
                        <i class="bi bi-cash-coin"></i>
                        <span>Total Pemasukan Terfilter: Rp {{ number_format((float) ($incomeSummary['grand_total_pemasukan'] ?? 0), 0, ',', '.') }}</span>
                    </span>
                </div>
            </header>

            <div class="tera-table-container">
                <table class="table tera-floating-table align-middle mb-0">
                    <thead>
                        <tr>
                            <th class="ps-3" style="min-width: 220px;">Klien / Perusahaan Mitra</th>
                            <th class="text-center" style="min-width: 130px;">Invoice Lunas / Total</th>
                            <th class="text-end" style="min-width: 130px;">DPP</th>
                            <th class="text-end" style="min-width: 115px;">PPN 11%</th>
                            <th class="text-end" style="min-width: 125px;">Pot. PPh 23 (2%)</th>
                            <th class="text-end pe-3" style="min-width: 165px;">Jumlah Pemasukan Klien</th>
                        </tr>
                    </thead>
                    <tbody>
                        @foreach($incomeSummary['clients'] as $cSum)
                            <tr>
                                <td class="ps-3">
                                    <div class="d-flex align-items-center gap-2.5 min-w-0">
                                        <span class="rounded-3 d-inline-flex align-items-center justify-content-center fw-bold flex-shrink-0"
                                              style="width: 34px; height: 34px; background-color: #eff6ff; color: #1d4ed8; font-size: 0.78rem;">
                                            {{ strtoupper(substr(preg_replace('/^(PT\.?|CV\.?)\s+/i', '', $cSum['nama_perusahaan']), 0, 2) ?: 'CL') }}
                                        </span>
                                        <div class="fw-bold text-dark text-truncate" style="max-width: 240px;" title="{{ $cSum['nama_perusahaan'] }}">
                                            {{ $cSum['nama_perusahaan'] }}
                                        </div>
                                    </div>
                                </td>
                                <td class="text-center text-nowrap">
                                    <span class="badge bg-light text-dark border rounded-pill px-2.5 py-1 fw-semibold" style="font-size: 0.74rem;">
                                        {{ $cSum['jumlah_lunas'] }} / {{ $cSum['jumlah_invoice'] }} Faktur
                                    </span>
                                </td>
                                <td class="text-end text-nowrap fw-semibold text-dark">Rp {{ number_format($cSum['total_dpp'], 0, ',', '.') }}</td>
                                <td class="text-end text-nowrap text-primary fw-medium">+Rp {{ number_format($cSum['total_ppn'], 0, ',', '.') }}</td>
                                <td class="text-end text-nowrap text-danger fw-medium">-Rp {{ number_format($cSum['total_pph23'], 0, ',', '.') }}</td>
                                <td class="text-end pe-3 text-nowrap fw-bold text-success">Rp {{ number_format($cSum['total_pemasukan'], 0, ',', '.') }}</td>
                            </tr>
                        @endforeach
                    </tbody>
                </table>
            </div>

            <footer class="card-footer bg-light border-top px-4 py-3 d-flex flex-column flex-md-row justify-content-between align-items-md-center gap-2 small">
                <div class="fw-bold text-dark text-uppercase" style="letter-spacing: 0.02em;">Grand Total Keseluruhan</div>
                <div class="d-flex flex-wrap align-items-center gap-3">
                    <span class="text-secondary">DPP: <strong class="text-dark">Rp {{ number_format((float) ($incomeSummary['grand_total_dpp'] ?? 0), 0, ',', '.') }}</strong></span>
                    <span class="text-secondary">PPN 11%: <strong class="text-primary">+Rp {{ number_format((float) ($incomeSummary['grand_total_ppn'] ?? 0), 0, ',', '.') }}</strong></span>
                    <span class="text-secondary">PPh 23 (2%): <strong class="text-danger">-Rp {{ number_format((float) ($incomeSummary['grand_total_pph23'] ?? 0), 0, ',', '.') }}</strong></span>
                    <span class="badge bg-primary text-white rounded-pill px-3 py-1.5 fw-bold" style="font-size: 0.8rem;">
                        Pemasukan: Rp {{ number_format((float) ($incomeSummary['grand_total_pemasukan'] ?? 0), 0, ',', '.') }}
                    </span>
                </div>
            </footer>
        </section>
    @endif

    <!-- Recent Financial Transactions -->
    <section id="sectionTransaksiFinansial" aria-label="Transaksi Finansial Terkini" class="card border-0 bg-white rounded-4 shadow-sm overflow-hidden mb-4">
        <header class="card-header bg-white p-4 border-bottom">
            <div class="d-flex flex-column flex-md-row justify-content-between align-items-start align-items-md-center gap-3">
                <div>
                    <div class="d-flex align-items-center gap-2 mb-1 flex-wrap">
                        <span class="badge bg-primary-subtle text-primary border border-primary-subtle rounded-pill px-2.5 py-1 small fw-semibold d-inline-flex align-items-center">
                            <i class="bi bi-cash-stack me-1.5"></i>Arus Tagihan &amp; Kas Masuk
                        </span>
                        <h2 class="h6 fw-bold text-dark mb-0">Transaksi Finansial Terkini</h2>
                    </div>
                    <p class="small text-body-secondary mb-0">Daftar tagihan kontrak dan pembayaran invoice mitra korporat.</p>
                </div>
                <div class="d-flex align-items-center gap-2 flex-wrap no-print">
                    <a href="{{ route('admin.laporan-pendapatan.cetak-pdf', request()->query()) }}" target="_blank" rel="noopener noreferrer" class="btn btn-sm btn-outline-danger rounded-3 fw-semibold px-3 py-1.5 d-inline-flex align-items-center gap-1.5 shadow-xs" style="font-size: 0.8rem;">
                        <i class="bi bi-file-earmark-pdf-fill"></i>
                        <span>Cetak PDF Filter Ini</span>
                    </a>
                    <a href="{{ route('admin.angsuran.index') }}" class="btn btn-sm btn-outline-primary rounded-3 fw-semibold px-3 py-1.5 d-inline-flex align-items-center gap-1.5 shadow-xs" style="font-size: 0.8rem;">
                        <i class="bi bi-credit-card-2-front"></i>
                        <span>Monitoring Angsuran</span>
                    </a>
                </div>
            </div>

            <!-- Filter Bulanan / Tahunan & Keseluruhan vs Per Klien (Seragam 38px) -->
            @php
                $bulanListFilter = [1=>'Januari',2=>'Februari',3=>'Maret',4=>'April',5=>'Mei',6=>'Juni',7=>'Juli',8=>'Agustus',9=>'September',10=>'Oktober',11=>'November',12=>'Desember'];
                $hasActivePendapatanFilter = ($periodeMode ?? 'semua') !== 'semua' || !empty($selectedPelangganId) || !empty($searchTransaksi) || ($statusTransaksi ?? 'Semua') !== 'Semua';
            @endphp
            <form method="GET" action="{{ route('admin.laporan-pendapatan.index') }}#sectionTransaksiFinansial" class="pt-3 mt-3 border-top d-flex flex-column flex-xl-row justify-content-between align-items-xl-center gap-2.5 no-print">
                <input type="hidden" name="per_page_transaksi" value="{{ request('per_page_transaksi', 10) }}">
                <input type="hidden" name="status_transaksi" value="{{ $statusTransaksi ?? 'Semua' }}">

                <div class="d-flex align-items-center flex-wrap gap-2">
                    <div class="d-flex align-items-center gap-1.5">
                        <label for="pendPeriodeMode" class="small fw-bold text-dark text-nowrap mb-0" style="font-size: 0.78rem;">
                            <i class="bi bi-calendar3 text-primary me-1"></i>Periode:
                        </label>
                        <select name="periode_mode" id="pendPeriodeMode" class="form-select form-select-sm rounded-3 fw-semibold text-secondary shadow-xs" style="font-size: 0.82rem; height: 38px; min-width: 135px; border-color: #cbd5e1;" onchange="this.form.submit()">
                            <option value="semua" {{ ($periodeMode ?? 'semua') === 'semua' ? 'selected' : '' }}>Semua Periode</option>
                            <option value="bulanan" {{ ($periodeMode ?? '') === 'bulanan' ? 'selected' : '' }}>Per Bulan</option>
                            <option value="tahunan" {{ ($periodeMode ?? '') === 'tahunan' ? 'selected' : '' }}>Per Tahun</option>
                        </select>
                    </div>

                    @if(($periodeMode ?? 'semua') === 'bulanan')
                        <select name="bulan" class="form-select form-select-sm rounded-3 fw-semibold text-secondary shadow-xs" style="font-size: 0.82rem; height: 38px; min-width: 120px; border-color: #cbd5e1;" onchange="this.form.submit()" aria-label="Pilih Bulan">
                            @foreach($bulanListFilter as $bNum => $bNama)
                                <option value="{{ $bNum }}" {{ (int) ($selectedBulan ?? now()->month) === $bNum ? 'selected' : '' }}>{{ $bNama }}</option>
                            @endforeach
                        </select>
                    @endif

                    @if(in_array($periodeMode ?? 'semua', ['bulanan', 'tahunan'], true))
                        <select name="tahun" class="form-select form-select-sm rounded-3 fw-semibold text-secondary shadow-xs" style="font-size: 0.82rem; height: 38px; min-width: 92px; border-color: #cbd5e1;" onchange="this.form.submit()" aria-label="Pilih Tahun">
                            @foreach($daftarTahun ?? [now()->year] as $th)
                                <option value="{{ $th }}" {{ (int) ($selectedTahun ?? now()->year) === (int) $th ? 'selected' : '' }}>{{ $th }}</option>
                            @endforeach
                        </select>
                    @endif

                    <div class="d-flex align-items-center gap-1.5">
                        <label for="pendPelangganFilter" class="small fw-bold text-dark text-nowrap mb-0" style="font-size: 0.78rem;">
                            <i class="bi bi-building text-primary me-1"></i>Klien:
                        </label>
                        <select name="pelanggan_id" id="pendPelangganFilter" class="form-select form-select-sm rounded-3 fw-semibold text-secondary shadow-xs" style="font-size: 0.82rem; height: 38px; min-width: 185px; border-color: #cbd5e1;" onchange="this.form.submit()">
                            <option value="">Keseluruhan (Semua Klien — Terpisah)</option>
                            @foreach($daftarPelanggan ?? [] as $pelOpt)
                                <option value="{{ $pelOpt->id_pelanggan }}" {{ (int) ($selectedPelangganId ?? 0) === (int) $pelOpt->id_pelanggan ? 'selected' : '' }}>
                                    Per Klien: {{ $pelOpt->nama_perusahaan }}
                                </option>
                            @endforeach
                        </select>
                    </div>
                </div>

                <!-- Search Input Box (Seragam dengan Laporan Penyewaan & Angsuran) -->
                <div class="d-flex align-items-center gap-2 flex-wrap">
                    <div class="position-relative flex-grow-1" style="min-width: 220px;">
                        <i class="bi bi-search position-absolute top-50 start-0 translate-middle-y ms-3 text-secondary" style="font-size: 0.85rem;"></i>
                        <input type="text" name="search_transaksi" value="{{ $searchTransaksi ?? '' }}"
                               class="form-control rounded-3 ps-5" placeholder="Cari No. Invoice, Mitra, PIC..."
                               style="font-size: 0.84rem; height: 38px; border-color: #cbd5e1;">
                    </div>
                    <button type="submit" class="btn btn-primary fw-semibold px-3 rounded-3" style="height: 38px; font-size: 0.84rem;">Cari</button>
                    @if($hasActivePendapatanFilter)
                        <a href="{{ route('admin.laporan-pendapatan.index') }}#sectionTransaksiFinansial" class="btn btn-outline-danger rounded-3 px-2.5 d-inline-flex align-items-center justify-content-center" style="height: 38px;" title="Reset Filter">
                            <i class="bi bi-x-lg"></i>
                        </a>
                    @endif
                </div>
            </form>

            <!-- Status Pills Filter -->
            <div class="pt-3 mt-2 d-flex align-items-center flex-wrap no-print" style="gap: 8px;">
                <span class="small fw-bold text-dark me-1 text-nowrap d-flex align-items-center" style="font-size: 0.78rem;">
                    <i class="bi bi-funnel-fill text-primary me-1.5"></i>Status:
                </span>
                <a href="{{ route('admin.laporan-pendapatan.index', array_merge(request()->except('page_transaksi', 'status_transaksi'), ['status_transaksi' => 'Semua'])) }}#sectionTransaksiFinansial"
                   class="btn btn-sm {{ ($statusTransaksi ?? 'Semua') === 'Semua' ? 'btn-primary active shadow-xs' : 'bg-primary-subtle text-primary border border-primary-subtle' }} rounded-pill px-3.5 py-1.5 fw-semibold d-inline-flex align-items-center" style="font-size: 0.76rem;">
                    <i class="bi bi-grid-fill me-1.5"></i>Semua
                </a>
                <a href="{{ route('admin.laporan-pendapatan.index', array_merge(request()->except('page_transaksi', 'status_transaksi'), ['status_transaksi' => 'Lunas'])) }}#sectionTransaksiFinansial"
                   class="btn btn-sm {{ ($statusTransaksi ?? '') === 'Lunas' ? 'btn-success active text-white shadow-xs' : 'bg-success-subtle text-success border border-success-subtle' }} rounded-pill px-3.5 py-1.5 fw-semibold d-inline-flex align-items-center" style="font-size: 0.76rem;">
                    <i class="bi bi-check-circle-fill me-1.5"></i>Lunas
                </a>
                <a href="{{ route('admin.laporan-pendapatan.index', array_merge(request()->except('page_transaksi', 'status_transaksi'), ['status_transaksi' => 'Menunggu'])) }}#sectionTransaksiFinansial"
                   class="btn btn-sm {{ ($statusTransaksi ?? '') === 'Menunggu' ? 'btn-warning active text-dark shadow-xs' : 'bg-white border' }} rounded-pill px-3.5 py-1.5 fw-semibold d-inline-flex align-items-center" style="font-size: 0.76rem; {{ ($statusTransaksi ?? '') === 'Menunggu' ? '' : 'color: #b45309; border-color: #f59e0b !important;' }}">
                    <i class="bi bi-clock-history me-1.5"></i>Menunggu
                </a>
            </div>
        </header>

        <div class="tera-table-container">
            <table class="table tera-floating-table align-middle mb-0">
                <thead>
                    <tr>
                        <th class="ps-3" style="width: 170px;">No. Invoice</th>
                        <th style="min-width: 220px;">Mitra Perusahaan</th>
                        <th style="min-width: 140px;">Tanggal</th>
                        <th style="min-width: 200px;">Keterangan</th>
                        <th style="min-width: 140px;">Nominal</th>
                        <th class="text-center" style="min-width: 110px;">Status</th>
                        <th class="pe-3 text-end no-print" style="width: 100px;">Aksi</th>
                    </tr>
                </thead>
                <tbody>
                    @forelse($transactions as $t)
                        @php
                            $stLower = strtolower($t['status']);
                            if (str_contains($stLower, 'lunas') || str_contains($stLower, 'success')) {
                                $badgeCls = 'bg-success-subtle text-success border border-success-subtle';
                                $badgeDot = 'bg-success';
                                $badgeLabel = 'Lunas';
                            } elseif (str_contains($stLower, 'menunggu') || str_contains($stLower, 'terkirim') || str_contains($stLower, 'pending')) {
                                $badgeCls = 'bg-warning-subtle text-warning-emphasis border border-warning-subtle';
                                $badgeDot = 'bg-warning';
                                $badgeLabel = 'Menunggu';
                            } elseif (str_contains($stLower, 'draft')) {
                                $badgeCls = 'bg-secondary-subtle text-secondary border border-secondary-subtle';
                                $badgeDot = 'bg-secondary';
                                $badgeLabel = 'Draft';
                            } else {
                                $badgeCls = 'bg-danger-subtle text-danger border border-danger-subtle';
                                $badgeDot = 'bg-danger';
                                $badgeLabel = 'Overdue';
                            }
                        @endphp
                        <tr>
                            <td class="ps-4">
                                <span class="badge bg-light text-primary border font-monospace px-2.5 py-1 fw-semibold" style="font-size: 0.8rem;">
                                    {{ $t['id'] }}
                                </span>
                            </td>
                            <td>
                                <div class="d-flex align-items-center gap-2.5">
                                    <span class="rounded-circle d-inline-flex align-items-center justify-content-center fw-bold flex-shrink-0 shadow-2xs"
                                          style="width: 34px; height: 34px; background-color: {{ $t['avatar_color'] }}; color: #1e293b; font-size: 0.75rem;">
                                        {{ strtoupper(substr(preg_replace('/^(PT\.?|CV\.?)\s+/i', '', $t['customer']), 0, 2)) }}
                                    </span>
                                    <div>
                                        <div class="fw-bold text-dark" style="font-size: 0.86rem;">{{ $t['customer'] }}</div>
                                        @if(!empty($t['nomor_kontrak']))
                                            <span class="text-secondary small font-monospace" style="font-size: 0.72rem;">
                                                <i class="bi bi-file-earmark-text me-1"></i>{{ $t['nomor_kontrak'] }}
                                            </span>
                                        @endif
                                    </div>
                                </div>
                            </td>
                            <td class="text-body-secondary text-nowrap" style="font-size: 0.84rem;">
                                <i class="bi bi-calendar3 me-1.5 text-secondary"></i>{{ $t['date'] }}
                            </td>
                            <td class="text-body-secondary" style="font-size: 0.84rem;">
                                <div class="fw-medium text-dark">{{ $t['unit_type'] }}</div>
                                @if(!empty($t['tipe']))
                                    <span class="badge bg-light text-secondary border rounded-pill px-2 py-0.5" style="font-size: 0.7rem;">
                                        {{ $t['tipe'] }}
                                    </span>
                                @endif
                            </td>
                            <td class="text-nowrap">
                                <span class="fw-bold text-success" style="font-size: 0.9rem;">{{ $t['amount'] }}</span>
                            </td>
                            <td class="text-center">
                                <span class="badge {{ $badgeCls }} rounded-pill px-2.5 py-1 d-inline-flex align-items-center justify-content-center" style="font-size: 0.75rem;">
                                    <span class="rounded-circle me-1.5 {{ $badgeDot }}" style="width: 6px; height: 6px; display: inline-block;"></span>
                                    {{ $badgeLabel }}
                                </span>
                            </td>
                            <td class="pe-4 text-end no-print">
                                <a href="{{ route('admin.angsuran.index', ['search' => $t['id']]) }}" 
                                   class="btn btn-sm btn-outline-primary rounded-3 d-inline-flex align-items-center gap-1 shadow-xs px-2.5 py-1"
                                   style="font-size: 0.76rem;" title="Lihat di Monitoring Angsuran">
                                    <i class="bi bi-credit-card-2-front"></i>
                                    <span>Detail</span>
                                </a>
                            </td>
                        </tr>
                    @empty
                        <tr>
                            <td colspan="7" class="text-center py-5 text-body-secondary">
                                <i class="bi bi-receipt-cutoff fs-2 d-block mb-2 text-muted"></i>
                                <span class="fw-medium">Belum ada transaksi faktur invoice yang tercatat.</span>
                            </td>
                        </tr>
                    @endforelse
                </tbody>
            </table>
        </div>

        <!-- Pagination Footer -->
        <div class="card-footer bg-white p-3 border-top">
            {{ $transactions->links('partials.admin-pagination', ['label' => 'transaksi invoice', 'perPageParam' => 'per_page_transaksi']) }}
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

@media print {
    .no-print, .btn, form, input {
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
    const canvas = document.getElementById('revenueTrendChart');
    if (!canvas) return;
    const ctx = canvas.getContext('2d');
    const trendLabels = @json($chartLabels ?? []);
    const trendDataJuta = @json($chartDataJuta ?? []);
    const trendDataRaw = @json($chartDataRaw ?? []);

    const formatRupiahRingkas = (rawValue, withPrefix = true) => {
        const val = Number(rawValue) || 0;
        const abs = Math.abs(val);
        const sign = val < 0 ? '-' : '';
        const prefix = withPrefix ? 'Rp ' : '';
        const fmt = (n) => (Math.round(n * 100) / 100).toLocaleString('id-ID', { minimumFractionDigits: 0, maximumFractionDigits: 2 });

        if (abs >= 1e12) return sign + prefix + fmt(abs / 1e12) + ' Triliun';
        if (abs >= 1e9) return sign + prefix + fmt(abs / 1e9) + ' Miliar';
        if (abs >= 1e6) return sign + prefix + fmt(abs / 1e6) + ' Jt';
        return sign + prefix + Math.round(abs).toLocaleString('id-ID');
    };

    new Chart(ctx, {
        type: 'line',
        data: {
            labels: trendLabels,
            datasets: [{
                label: 'Arus Tagihan & Kas Masuk',
                data: trendDataJuta,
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
                    padding: 10,
                    cornerRadius: 8,
                    displayColors: false,
                    callbacks: {
                        label: function(c) {
                            const val = trendDataRaw[c.dataIndex] ?? (c.parsed.y * 1000000);
                            const exact = 'Rp ' + Math.round(Number(val) || 0).toLocaleString('id-ID');
                            return Math.abs(Number(val) || 0) >= 1000000
                                ? exact + ' (' + formatRupiahRingkas(val, false) + ')'
                                : exact;
                        }
                    }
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
                    ticks: {
                        font: { family: 'Inter', size: 11 },
                        color: '#94a3b8',
                        callback: function(v) {
                            if (Number(v) === 0) return 'Rp 0';
                            return formatRupiahRingkas(Number(v) * 1000000);
                        }
                    }
                }
            }
        }
    });
});
</script>
@endpush
@endsection
