@extends('layouts.pelanggan')

@section('title', 'Riwayat Transaksi - TERA Client Portal')

@section('content')
    <!-- Clean Page Header -->
    <div class="cp-page-header">
        <div>
            <h1 class="cp-page-title">Riwayat Transaksi</h1>
            <p class="cp-page-subtitle">Pantau seluruh pengajuan sewa, penawaran, kontrak perangkat radio, serta jaminan &amp; performa SLA Anda.</p>
        </div>
        <div class="d-flex align-items-center gap-2 flex-wrap">
            @if(!empty($hasActiveSlaContract) || $allSlaTickets->isNotEmpty())
                <a href="#sectionSlaPelanggan" class="btn btn-outline-primary rounded-pill px-3 py-2 fw-semibold d-inline-flex align-items-center justify-content-center gap-2">
                    <i class="bi bi-shield-check"></i>
                    <span>SLA {{ $slaMetrics['compliance_persen'] ?? 100 }}%</span>
                    @if(($slaMetrics['aktif'] ?? 0) > 0)
                        <span class="badge bg-danger text-white rounded-pill">{{ $slaMetrics['aktif'] }}</span>
                    @endif
                </a>
            @endif
            <a href="{{ route('pelanggan.unit.index') }}" class="btn btn-primary rounded-pill px-3 py-2 fw-semibold shadow-sm d-inline-flex align-items-center justify-content-center gap-2">
                <i class="bi bi-plus-lg"></i>
                <span>Ajukan Sewa Baru</span>
            </a>
        </div>
    </div>

    <!-- 4 Metric Cards (Desain Unified Blue Solid Identik dengan Admin TERA) -->
    <section class="row g-3 mb-4" aria-label="Ringkasan Riwayat Transaksi">
        <div class="col-12 col-sm-6 col-xl-3">
            <a href="{{ route('pelanggan.penyewaan.history', ['status' => 'all']) }}#sectionDaftarRiwayatPelanggan" class="card h-100 kpi-card-blue-solid shadow-sm text-decoration-none">
                <div class="card-body p-4 d-flex flex-column justify-content-between">
                    <div class="d-flex justify-content-between align-items-start mb-3">
                        <span class="kpi-icon-blue-solid">
                            <i class="bi bi-receipt-cutoff"></i>
                        </span>
                        <span class="kpi-badge-blue-solid">
                            Semua
                        </span>
                    </div>
                    <div>
                        <h2 class="small text-body-secondary fw-semibold mb-1">Total Transaksi</h2>
                        <p class="h3 fw-bold text-dark mb-1">{{ number_format($totalTransaksi) }}</p>
                        <small class="text-secondary fw-medium d-inline-flex align-items-center" style="font-size: 0.75rem;">
                            <i class="bi bi-layers me-1"></i>Pengajuan &amp; kontrak terdata
                        </small>
                    </div>
                </div>
            </a>
        </div>

        <div class="col-12 col-sm-6 col-xl-3">
            <a href="#sectionDaftarRiwayatPelanggan" class="card h-100 kpi-card-blue-solid shadow-sm text-decoration-none">
                <div class="card-body p-4 d-flex flex-column justify-content-between">
                    <div class="d-flex justify-content-between align-items-start mb-3">
                        <span class="kpi-icon-blue-solid">
                            <i class="bi bi-wallet2"></i>
                        </span>
                        <span class="kpi-badge-blue-solid">
                            Akumulasi
                        </span>
                    </div>
                    <div>
                        <h2 class="small text-body-secondary fw-semibold mb-1">Total Nilai Kontrak</h2>
                        <p class="h3 fw-bold text-dark mb-1" title="Rp {{ number_format($totalNilaiKontrak, 0, ',', '.') }}">
                            {{ \App\Helpers\CurrencyHelper::formatRingkas($totalNilaiKontrak) }}
                        </p>
                        <small class="text-secondary fw-medium d-inline-flex align-items-center text-truncate" style="font-size: 0.75rem; max-width: 100%;">
                            <i class="bi bi-cash-stack me-1"></i>Rp {{ number_format($totalNilaiKontrak, 0, ',', '.') }}
                        </small>
                    </div>
                </div>
            </a>
        </div>

        <div class="col-12 col-sm-6 col-xl-3">
            <a href="{{ route('pelanggan.penyewaan.history', ['status' => 'aktif']) }}#sectionDaftarRiwayatPelanggan" class="card h-100 kpi-card-blue-solid shadow-sm text-decoration-none">
                <div class="card-body p-4 d-flex flex-column justify-content-between">
                    <div class="d-flex justify-content-between align-items-start mb-3">
                        <span class="kpi-icon-blue-solid">
                            <i class="bi bi-broadcast"></i>
                        </span>
                        <span class="kpi-badge-blue-solid">
                            On-Site
                        </span>
                    </div>
                    <div>
                        <h2 class="small text-body-secondary fw-semibold mb-1">Unit Aktif</h2>
                        <p class="h3 fw-bold text-dark mb-1">{{ number_format($unitAktifCount) }}</p>
                        <small class="text-secondary fw-medium d-inline-flex align-items-center" style="font-size: 0.75rem;">
                            <i class="bi bi-geo-alt me-1"></i>Beroperasi di lokasi site
                        </small>
                    </div>
                </div>
            </a>
        </div>

        <div class="col-12 col-sm-6 col-xl-3">
            <a href="#sectionDaftarRiwayatPelanggan" class="card h-100 kpi-card-blue-solid shadow-sm text-decoration-none">
                <div class="card-body p-4 d-flex flex-column justify-content-between">
                    <div class="d-flex justify-content-between align-items-start mb-3">
                        <span class="kpi-icon-blue-solid">
                            <i class="bi bi-clock-history"></i>
                        </span>
                        <span class="kpi-badge-blue-solid">
                            Tenor
                        </span>
                    </div>
                    <div>
                        <h2 class="small text-body-secondary fw-semibold mb-1">Durasi Rata-rata</h2>
                        <p class="h3 fw-bold text-dark mb-1">{{ round($avgDurasiBulan, 1) }} <span class="fs-6 fw-semibold text-secondary">Bln</span></p>
                        <small class="text-secondary fw-medium d-inline-flex align-items-center" style="font-size: 0.75rem;">
                            <i class="bi bi-calendar-range me-1"></i>Siklus kontrak sewa
                        </small>
                    </div>
                </div>
            </a>
        </div>
    </section>

    <!-- History Table Card (Admin-Identical Tabbed Header + Spaced Floating Rows) -->
    <section id="sectionDaftarRiwayatPelanggan" class="card cp-admin-table-card" aria-label="Daftar Riwayat Transaksi">
        <header class="card-header bg-white p-3 px-4 border-bottom">
            <div class="d-flex flex-column flex-lg-row justify-content-between align-items-lg-center gap-3 pb-3 border-bottom">
                <div class="d-flex align-items-center gap-3">
                    <span class="kpi-icon-blue-solid" style="width: 40px; height: 40px; font-size: 1.1rem;">
                        <i class="bi bi-clock-history"></i>
                    </span>
                    <div>
                        <div class="d-flex align-items-center gap-2">
                            <h2 class="h6 fw-bold text-dark mb-0">Daftar Riwayat Transaksi &amp; Kontrak</h2>
                            <span class="badge bg-primary text-white rounded-pill px-2.5 py-1 fw-semibold" style="font-size: 0.72rem;">
                                {{ $requests->count() }} Transaksi
                            </span>
                        </div>
                        <p class="text-body-secondary small mb-0 mt-0.5">Rekam jejak pengajuan sewa, penawaran resmi, instalasi, hingga kontrak aktif.</p>
                    </div>
                </div>

                <form action="{{ route('pelanggan.penyewaan.history') }}" method="GET" class="d-flex align-items-center gap-2 flex-wrap cp-admin-filter-group m-0">
                    <input type="hidden" name="status" value="{{ $statusFilter }}">
                    <div class="input-group input-group-sm" style="min-width: 230px;">
                        <span class="input-group-text border-end-0"><i class="bi bi-search"></i></span>
                        <input type="text" name="search" value="{{ $search }}" class="form-control form-control-sm border-start-0 ps-1" placeholder="Cari No. Kontrak, unit, site...">
                        @if(!empty($search))
                            <a href="{{ route('pelanggan.penyewaan.history', ['status' => $statusFilter]) }}" class="btn btn-sm btn-outline-secondary border-start-0" title="Hapus Pencarian"><i class="bi bi-x"></i></a>
                        @endif
                    </div>
                    @if(!empty($search) || $statusFilter !== 'all')
                        <a href="{{ route('pelanggan.penyewaan.history') }}" class="btn btn-sm btn-outline-danger rounded-3"><i class="bi bi-x-circle me-1"></i>Reset</a>
                    @endif
                </form>
            </div>

            <!-- Status Filter Pills (Identik dengan Category Pills Admin) -->
            <div class="category-pills-wrap pt-3 pb-1">
                <span class="small fw-bold text-dark me-1 text-nowrap d-inline-flex align-items-center gap-1.5" style="font-size: 0.78rem;">
                    <i class="bi bi-funnel-fill text-primary"></i>Status:
                </span>
                <a href="{{ route('pelanggan.penyewaan.history', ['status' => 'all', 'search' => $search]) }}"
                   class="category-tab-btn {{ $statusFilter === 'all' ? 'active' : '' }}">
                    <i class="bi bi-grid-fill"></i><span>Semua ({{ $allRequests->count() }})</span>
                </a>
                <a href="{{ route('pelanggan.penyewaan.history', ['status' => 'aktif', 'search' => $search]) }}"
                   class="category-tab-btn {{ $statusFilter === 'aktif' ? 'active' : '' }}">
                    <i class="bi bi-broadcast"></i><span>Aktif</span>
                </a>
                <a href="{{ route('pelanggan.penyewaan.history', ['status' => 'pending', 'search' => $search]) }}"
                   class="category-tab-btn {{ $statusFilter === 'pending' ? 'active' : '' }}">
                    <i class="bi bi-hourglass-split"></i><span>Pengajuan</span>
                </a>
                <a href="{{ route('pelanggan.penyewaan.history', ['status' => 'selesai', 'search' => $search]) }}"
                   class="category-tab-btn {{ $statusFilter === 'selesai' ? 'active' : '' }}">
                    <i class="bi bi-patch-check-fill"></i><span>Selesai</span>
                </a>
                <a href="{{ route('pelanggan.penyewaan.history', ['status' => 'dibatalkan', 'search' => $search]) }}"
                   class="category-tab-btn {{ $statusFilter === 'dibatalkan' ? 'active' : '' }}">
                    <i class="bi bi-x-circle-fill"></i><span>Dibatalkan</span>
                </a>
            </div>
        </header>

        <div class="tera-table-container">
            <table class="table tera-floating-table cp-contract-table align-middle mb-0">
                <colgroup>
                    <col style="width: 19%;">
                    <col style="width: 27%;">
                    <col style="width: 19%;">
                    <col style="width: 14%;">
                    <col style="width: 11%;">
                    <col style="width: 10%;">
                </colgroup>
                <thead>
                    <tr>
                        <th class="ps-3">No. Referensi</th>
                        <th>Perangkat &amp; Site</th>
                        <th>Periode &amp; Durasi</th>
                        <th>Nilai Kontrak</th>
                        <th class="text-center">Status</th>
                        <th class="text-end pe-3">Aksi</th>
                    </tr>
                </thead>
                <tbody>
                    @forelse($requests as $req)
                        @php
                            $kontrak = $req->kontrak;
                            $noRef = $kontrak ? $kontrak->nomor_kontrak : $req->nomor_request;
                            $firstItem = $req->items->first();
                            $totalQty = $req->items->sum('jumlah') ?: ($kontrak ? $kontrak->unit_terpasang : 1);
                            $unitTitle = $firstItem ? $firstItem->nama_unit_snapshot : ($kontrak ? $kontrak->judul_proyek : 'Perangkat Radio');
                            if ($req->items->count() > 1) {
                                $unitTitle .= ' +' . ($req->items->count() - 1) . ' lainnya';
                            }
                            $lokasiSite = $req->lokasi_site ?: ($kontrak->lokasi_site ?? 'Site Operasional');
                            $perusahaanLabel = $req->pelanggan->nama_perusahaan ?? $req->nama_klien;
                            $totalBiaya = $kontrak ? $kontrak->nilai_kontrak : $req->estimasi_total;
                            $monthlyRate = $kontrak && $kontrak->angsuran_bulanan > 0 ? $kontrak->angsuran_bulanan : $req->estimasi_nilai_bulanan;
                            $waUrl = \App\Services\ClientPortalService::generateOrderWhatsAppUrl($req);
                        @endphp
                        <tr>
                            <td class="ps-3">
                                <div class="cp-tbl-stack">
                                    <a href="{{ route('pelanggan.permintaan.show', $req->id_request) }}" class="cp-tbl-ref text-truncate" title="{{ $noRef }}">
                                        {{ $noRef }}
                                    </a>
                                    <span class="cp-tbl-sub text-truncate" title="{{ $perusahaanLabel }}">
                                        {{ $perusahaanLabel }}
                                    </span>
                                </div>
                            </td>

                            <td>
                                <div class="cp-tbl-stack">
                                    <div class="cp-tbl-title-row">
                                        <span class="cp-tbl-title text-truncate" title="{{ $unitTitle }}">{{ $unitTitle }}</span>
                                        <span class="cp-tbl-unit-chip">{{ $totalQty }} Unit</span>
                                    </div>
                                    <span class="cp-tbl-sub text-truncate" title="{{ $lokasiSite }}">
                                        <i class="bi bi-geo-alt-fill text-muted me-1"></i>{{ $lokasiSite }}
                                    </span>
                                </div>
                            </td>

                            <td>
                                <div class="cp-tbl-stack">
                                    @if($kontrak && $kontrak->tgl_mulai)
                                        <span class="cp-tbl-period text-nowrap">
                                            <i class="bi bi-calendar3 text-muted me-1"></i>{{ $kontrak->tgl_mulai->format('d M Y') }} – {{ $kontrak->tgl_selesai ? $kontrak->tgl_selesai->format('d M Y') : '-' }}
                                        </span>
                                    @else
                                        <span class="cp-tbl-period text-nowrap">
                                            <i class="bi bi-calendar3 text-muted me-1"></i>{{ $req->created_at->format('d M Y') }}
                                        </span>
                                    @endif
                                    <span class="cp-tbl-sub text-nowrap">
                                        {{ $req->tipe_transaksi === 'Jual Lepas' ? 'Beli Lepas' : ($req->durasi_sewa_bulan . ' Bulan') }}
                                        &bull; {{ $req->skema_pembayaran ?: 'Bulanan' }}
                                    </span>
                                </div>
                            </td>

                            <td>
                                @php
                                    $hasRowSlaDiscount = $kontrak && ($kontrak->sla_persen_aktual ?? 100) < 100 && ($kontrak->potongan_sla_nominal ?? 0) > 0;
                                @endphp
                                <div class="cp-tbl-stack">
                                    @if($hasRowSlaDiscount && ($kontrak->nilai_kontrak_dasar ?? 0) > 0)
                                        <span class="text-muted text-decoration-line-through" style="font-size: 0.7rem;">
                                            {{ \App\Helpers\CurrencyHelper::formatRingkas($kontrak->nilai_kontrak_dasar) }}
                                        </span>
                                    @endif
                                    <strong class="cp-tbl-price" title="Rp {{ number_format($totalBiaya, 0, ',', '.') }}">
                                        {{ \App\Helpers\CurrencyHelper::formatRingkas($totalBiaya) }}
                                    </strong>
                                    @if($req->tipe_transaksi !== 'Jual Lepas')
                                        <span class="cp-tbl-rate text-nowrap">
                                            Rp {{ number_format($monthlyRate, 0, ',', '.') }}/bln
                                        </span>
                                    @endif
                                    @if($hasRowSlaDiscount)
                                        <span class="text-danger fw-semibold" style="font-size: 0.67rem;">
                                            Potongan SLA -{{ number_format(100 - $kontrak->sla_persen_aktual, 1) }}%
                                        </span>
                                    @endif
                                </div>
                            </td>

                            <td class="text-center">
                                @php
                                    $isRowSlaActive = $kontrak && in_array($kontrak->status_kontrak, ['Aktif', 'Berakhir'], true);
                                    $cSla = ($kontrak && isset($contractSlaMap[$kontrak->id_kontrak])) ? $contractSlaMap[$kontrak->id_kontrak] : null;
                                    $cFin = ($kontrak && isset($contractSlaFinancials[$kontrak->id_kontrak])) ? $contractSlaFinancials[$kontrak->id_kontrak] : null;
                                    $cSlaPct = $cFin ? $cFin['sla_persen'] : (float) ($kontrak->sla_persen_aktual ?? 100.0);
                                    $cSlaOpen = $cSla ? $cSla['aktif'] : 0;
                                    $cSlaBreach = $cSla ? $cSla['terlewat'] : 0;
                                    $cSlaCls = ($cSlaBreach > 0 || $cSlaPct < 100)
                                        ? 'bg-danger-subtle'
                                        : ($cSlaOpen > 0 ? 'bg-warning-subtle' : 'bg-success-subtle');
                                @endphp
                                <div class="d-flex flex-column align-items-center gap-1">
                                    @if(in_array($req->status, ['Aktif', 'Menang']))
                                        <span class="badge bg-success-subtle text-success-emphasis border border-success-subtle rounded-pill cp-tbl-status">
                                            <i class="bi bi-check-circle-fill text-success"></i><span>Aktif</span>
                                        </span>
                                    @elseif($req->status === 'Penawaran')
                                        <span class="badge bg-primary-subtle text-primary border border-primary-subtle rounded-pill cp-tbl-status">
                                            <i class="bi bi-file-earmark-text-fill text-primary"></i><span>Penawaran</span>
                                        </span>
                                    @elseif($req->status === 'Instalasi')
                                        <span class="badge bg-warning-subtle text-warning-emphasis border border-warning-subtle rounded-pill cp-tbl-status">
                                            <i class="bi bi-tools text-warning"></i><span>Instalasi</span>
                                        </span>
                                    @elseif($req->status === 'Selesai')
                                        <span class="badge bg-secondary-subtle text-secondary-emphasis border border-secondary-subtle rounded-pill cp-tbl-status">
                                            <i class="bi bi-patch-check-fill text-secondary"></i><span>Selesai</span>
                                        </span>
                                    @elseif(in_array($req->status, ['Dibatalkan', 'Kalah']))
                                        <span class="badge bg-danger-subtle text-danger-emphasis border border-danger-subtle rounded-pill cp-tbl-status">
                                            <i class="bi bi-x-circle-fill text-danger"></i><span>{{ $req->status }}</span>
                                        </span>
                                    @else
                                        <span class="badge bg-primary-subtle text-primary border border-primary-subtle rounded-pill cp-tbl-status">
                                            <i class="bi bi-clock-history text-primary"></i><span>{{ $req->status }}</span>
                                        </span>
                                    @endif

                                    @if($isRowSlaActive)
                                        <a href="{{ route('pelanggan.permintaan.show', $req->id_request) }}#cardSlaKontrak"
                                           class="badge {{ $cSlaCls }} rounded-pill text-decoration-none"
                                           style="font-size: 0.67rem;"
                                           title="Performa SLA Kontrak {{ $kontrak->nomor_kontrak }}">
                                            <i class="bi bi-shield-check"></i><span>SLA {{ $cSlaPct }}%</span>
                                        </a>
                                    @endif
                                </div>
                            </td>

                            <td class="text-end pe-3">
                                <div class="d-inline-flex align-items-center justify-content-end gap-2">
                                    <a href="{{ route('pelanggan.permintaan.show', $req->id_request) }}" class="action-btn action-btn-detail" title="Lihat Tracking Proyek">
                                        <i class="bi bi-eye-fill"></i>
                                    </a>
                                    <a href="{{ $waUrl }}" target="_blank" class="action-btn action-btn-wa" title="Chat WA Admin">
                                        <i class="bi bi-whatsapp"></i>
                                    </a>
                                </div>
                            </td>
                        </tr>
                    @empty
                        <tr>
                            <td colspan="6" class="text-center py-5 text-body-secondary">
                                <i class="bi bi-folder2-open fs-2 d-block mb-2 opacity-50"></i>
                                Belum ada riwayat transaksi yang ditemukan. <a href="{{ route('pelanggan.unit.index') }}" class="fw-semibold text-primary">Ajukan Sewa Pertama</a>
                            </td>
                        </tr>
                    @endforelse
                </tbody>
            </table>
        </div>
    </section>

    <!-- Layanan, Garansi & Tracking SLA Terintegrasi (Hanya Muncul Jika Memiliki Kontrak Aktif / Disetujui Admin) -->
    @if(!empty($hasActiveSlaContract) || $allSlaTickets->isNotEmpty())
    <section id="sectionSlaPelanggan" class="mt-4" aria-label="Layanan dan Tracking SLA">
        <!-- Active SLA Policies -->
        <div id="sectionJaminanSlaKlien" class="cp-card mb-4">
            <div class="cp-card-head flex-wrap gap-3">
                <div>
                    <div class="d-flex align-items-center gap-2 flex-wrap">
                        <h2 class="cp-card-title mb-0">Standar Jaminan &amp; Performa SLA</h2>
                        <span class="badge bg-success-subtle rounded-pill px-2 py-1 fw-semibold" style="font-size: 0.72rem;">
                            <i class="bi bi-shield-check"></i> SLA Compliance {{ $slaMetrics['compliance_persen'] ?? 100 }}%
                        </span>
                        <span class="badge bg-primary-subtle rounded-pill px-2 py-1 fw-semibold" style="font-size: 0.72rem;">
                            <i class="bi bi-broadcast"></i> Uptime {{ $slaMetrics['uptime_persen'] ?? 100 }}%
                        </span>
                    </div>
                    <p class="cp-card-sub mt-1">Layanan SLA berlaku untuk kontrak sewa yang telah disetujui &amp; aktif oleh Admin PT Utama Telekomindo.</p>
                </div>
                @if(!empty($hasActiveSlaContract))
                    <button type="button" class="btn btn-primary btn-sm rounded-pill px-3 py-2 fw-semibold shadow-sm d-inline-flex align-items-center justify-content-center gap-2 text-center" data-bs-toggle="modal" data-bs-target="#modalLaporSlaKlien">
                        <i class="bi bi-plus-circle-fill"></i>
                        <span>Laporkan Gangguan / Klaim SLA</span>
                    </button>
                @endif
            </div>
            <div class="p-3 px-4 bg-light bg-opacity-50">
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
                        <div class="col-12 col-sm-6 col-xl-3">
                            <div class="bg-white border rounded-3 p-3 h-100 d-flex flex-column justify-content-between">
                                <div>
                                    <span class="badge {{ $pBadge }} rounded-pill px-2 py-1 fw-bold mb-2" style="font-size: 0.7rem;">
                                        {{ $pol->prioritas }}
                                    </span>
                                    <div class="fw-bold text-dark small mb-1">{{ $pol->label_layanan }}</div>
                                    <p class="text-body-secondary mb-3" style="font-size: 0.73rem; line-height: 1.45;">
                                        {{ $pol->deskripsi }}
                                    </p>
                                </div>
                                <div class="border-top pt-2 d-flex justify-content-between align-items-center" style="font-size: 0.74rem;">
                                    <span class="text-body-secondary">Respon &le; <strong class="text-dark">{{ $pol->target_respon_label }}</strong></span>
                                    <span class="text-primary fw-bold">Selesai &le; {{ $pol->target_selesai_jam }}j</span>
                                </div>
                            </div>
                        </div>
                    @endforeach
                </div>
            </div>
        </div>

        <!-- Rincian Biaya & Potongan Penalti SLA per Kontrak Aktif -->
        @if($activeContracts->isNotEmpty())
            <div id="sectionBiayaSlaKlien" class="cp-card mb-4">
                <div class="cp-card-head flex-wrap gap-2">
                    <div>
                        <h2 class="cp-card-title mb-0">Evaluasi Kinerja PT &amp; Penyesuaian SLA per Kontrak Aktif</h2>
                        <p class="cp-card-sub mt-1">Berbasis standar kontrak (toleransi maksimal <strong>3%</strong> / batas minimum <strong>97%</strong>). Nilai &ge; batas kontrak tidak kena denda (mis. 97,6%); nilai di bawah batas kontrak (mis. 96% atau 95%) otomatis dikenakan sanksi denda SLA.</p>
                    </div>
                </div>
                <div class="tera-table-container">
                    <table class="table tera-floating-table cp-contract-table align-middle mb-0">
                        <thead>
                            <tr>
                                <th class="ps-3">No. Kontrak</th>
                                <th>Sewa Dasar / Bln</th>
                                <th class="text-center">SLA &amp; Batas Kontrak</th>
                                <th>Sanksi Denda SLA</th>
                                <th class="text-end">Sewa Efektif / Bln</th>
                                <th class="text-end pe-3">Evaluasi PT</th>
                            </tr>
                        </thead>
                        <tbody>
                            @foreach($activeContracts as $ac)
                                @php
                                    $cFinRow = $contractSlaFinancials[$ac->id_kontrak] ?? \App\Services\SlaAutomationService::getContractSlaFinancials($ac);
                                    $cRowBadge = !empty($cFinRow['kena_denda']) ? 'bg-danger-subtle' : ($cFinRow['sla_persen'] < 100 ? 'bg-info-subtle' : 'bg-success-subtle');
                                @endphp
                                <tr>
                                    <td class="ps-3">
                                        <div class="cp-tbl-stack">
                                            <span class="cp-tbl-ref">{{ $ac->nomor_kontrak }}</span>
                                            <span class="cp-tbl-sub text-truncate">{{ $ac->judul_proyek }}</span>
                                            @if($ac->sla_evaluasi_klien_at)
                                                <span class="text-body-secondary" style="font-size: 0.68rem;">Dinilai: {{ $ac->sla_evaluasi_klien_at->format('d M Y H:i') }}</span>
                                            @endif
                                        </div>
                                    </td>
                                    <td class="text-nowrap">
                                        <div class="fw-semibold text-dark small">Rp {{ number_format($cFinRow['sewa_bulanan_dasar'], 0, ',', '.') }}</div>
                                        <div class="text-body-secondary" style="font-size: 0.71rem;">{{ $cFinRow['durasi_bulan'] }} Bulan</div>
                                    </td>
                                    <td class="text-center text-nowrap">
                                        <span class="badge {{ $cRowBadge }} rounded-pill fw-bold" style="font-size: 0.72rem;">
                                            SLA {{ number_format($cFinRow['sla_persen'], 1) }}%
                                        </span>
                                        <div class="{{ !empty($cFinRow['kena_denda']) ? 'text-danger fw-semibold' : 'text-body-secondary' }} mt-1" style="font-size: 0.69rem;">
                                            Target Kontrak &ge; {{ number_format($cFinRow['sla_target_persen'] ?? 97, 1) }}%
                                        </div>
                                    </td>
                                    <td class="text-nowrap">
                                        @if(!empty($cFinRow['kena_denda']) && $cFinRow['potongan_bulanan'] > 0)
                                            <div class="fw-bold text-danger small">-Rp {{ number_format($cFinRow['potongan_bulanan'], 0, ',', '.') }} / bln (-{{ number_format($cFinRow['penalti_persen'], 1) }}%)</div>
                                            <div class="text-danger" style="font-size: 0.71rem;">Kena Denda &bull; Total: -Rp {{ number_format($cFinRow['potongan_total'], 0, ',', '.') }}</div>
                                        @else
                                            <div class="fw-semibold text-success small">Rp 0 / bln</div>
                                            <div class="text-body-secondary" style="font-size: 0.71rem;">Aman (Dalam toleransi &le; {{ number_format($cFinRow['toleransi_persen'] ?? 3, 1) }}%)</div>
                                        @endif
                                    </td>
                                    <td class="text-end text-nowrap">
                                        <div class="fw-bold text-primary small">Rp {{ number_format($cFinRow['sewa_bulanan_efektif'], 0, ',', '.') }} / bln</div>
                                        <div class="text-body-secondary" style="font-size: 0.71rem;">Total: Rp {{ number_format($cFinRow['nilai_kontrak_efektif'], 0, ',', '.') }}</div>
                                    </td>
                                    <td class="text-end pe-3 text-nowrap">
                                        <button type="button"
                                                class="btn btn-sm btn-outline-primary rounded-pill px-3 py-1 fw-semibold"
                                                style="font-size: 0.72rem;"
                                                data-bs-toggle="modal"
                                                data-bs-target="#modalEvaluasiSlaKlien{{ $ac->id_kontrak }}">
                                            <i class="bi bi-star-half me-1"></i>Nilai Kinerja PT
                                        </button>
                                    </td>
                                </tr>
                            @endforeach
                        </tbody>
                    </table>
                </div>
            </div>
        @endif

        <!-- Client SLA Tickets Tracking Table -->
        <div id="sectionTiketSlaKlien" class="card cp-admin-table-card mb-4">
            <header class="card-header bg-white p-3 px-4 border-bottom">
                <div class="d-flex flex-column flex-lg-row justify-content-between align-items-lg-center gap-3 pb-3 border-bottom">
                    <div class="d-flex align-items-center gap-3">
                        <span class="kpi-icon-blue-solid" style="width: 40px; height: 40px; font-size: 1.1rem;">
                            <i class="bi bi-shield-check"></i>
                        </span>
                        <div>
                            <div class="d-flex align-items-center gap-2">
                                <h2 class="h6 fw-bold text-dark mb-0">Daftar Tiket &amp; Progres SLA Anda</h2>
                                <span class="badge bg-primary text-white rounded-pill px-2 py-1 fw-semibold" style="font-size: 0.72rem;">
                                    {{ $slaTickets->count() }} Tiket
                                </span>
                            </div>
                            <p class="text-body-secondary small mb-0 mt-1">Setiap pembaruan teknisi Admin langsung tampil otomatis di tabel dan lonceng notifikasi Anda.</p>
                        </div>
                    </div>

                    <form action="{{ route('pelanggan.penyewaan.history') }}#sectionSlaPelanggan" method="GET" class="d-flex align-items-center gap-2 flex-wrap cp-admin-filter-group m-0">
                        <input type="hidden" name="status" value="{{ $statusFilter }}">
                        <input type="hidden" name="search" value="{{ $search }}">
                        <input type="hidden" name="sla_status" value="{{ $slaStatusFilter }}">
                        <div class="input-group input-group-sm" style="min-width: 220px;">
                            <span class="input-group-text border-end-0"><i class="bi bi-search"></i></span>
                            <input type="text" name="sla_search" value="{{ $slaSearch }}" class="form-control form-control-sm border-start-0 ps-1" placeholder="Cari No. Tiket, kendala, unit...">
                        </div>
                        @if($slaSearch !== '' || $slaStatusFilter !== 'Semua')
                            <a href="{{ route('pelanggan.penyewaan.history', ['status' => $statusFilter, 'search' => $search]) }}#sectionSlaPelanggan" class="btn btn-sm btn-outline-danger rounded-3">Reset</a>
                        @endif
                    </form>
                </div>

                <div class="category-pills-wrap pt-3 pb-1">
                    <span class="small fw-bold text-dark me-1 text-nowrap d-inline-flex align-items-center gap-1.5" style="font-size: 0.78rem;">
                        <i class="bi bi-funnel-fill text-primary"></i>Tiket SLA:
                    </span>
                    @foreach(['Semua' => 'Semua (' . $allSlaTickets->count() . ')', 'Aktif' => 'Sedang Diproses', 'Selesai' => 'Selesai / Ditutup'] as $val => $lbl)
                        <a href="{{ route('pelanggan.penyewaan.history', ['status' => $statusFilter, 'search' => $search, 'sla_status' => $val, 'sla_search' => $slaSearch]) }}#sectionSlaPelanggan"
                           class="category-tab-btn {{ $slaStatusFilter === $val ? 'active' : '' }}">
                            <span>{{ $lbl }}</span>
                        </a>
                    @endforeach
                </div>
            </header>

            <div class="tera-table-container">
                <table class="table tera-floating-table cp-contract-table align-middle mb-0">
                    <colgroup>
                        <col style="width: 19%;">
                        <col style="width: 31%;">
                        <col style="width: 24%;">
                        <col style="width: 14%;">
                        <col style="width: 12%;">
                    </colgroup>
                    <thead>
                        <tr>
                            <th class="ps-3">No. Tiket</th>
                            <th>Kendala &amp; Perangkat</th>
                            <th>Target &amp; Waktu SLA</th>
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
                                    <div class="cp-tbl-stack">
                                        <span class="cp-tbl-ref">{{ $t->nomor_tiket }}</span>
                                        <span class="cp-tbl-sub text-truncate">
                                            {{ $t->kontrak ? $t->kontrak->nomor_kontrak : 'Layanan Umum' }}
                                        </span>
                                    </div>
                                </td>
                                <td>
                                    <div class="cp-tbl-stack">
                                        <div class="cp-tbl-title-row">
                                            <span class="cp-tbl-title text-truncate" title="{{ $t->judul }}">{{ $t->judul }}</span>
                                            <span class="badge {{ $prioClass }} rounded-pill" style="font-size: 0.65rem; padding: 0.2rem 0.5rem !important;">{{ $t->prioritas }}</span>
                                        </div>
                                        <span class="cp-tbl-sub text-truncate">
                                            {{ $t->kategori_gangguan }}
                                            @if($t->unit)
                                                &bull; {{ $t->unit->nama_unit }}
                                            @endif
                                        </span>
                                    </div>
                                </td>
                                <td>
                                    @php
                                        $kCost = \App\Services\SlaAutomationService::getTicketSlaCostImpact($t);
                                    @endphp
                                    <div class="cp-tbl-stack">
                                        <div>
                                            <span class="badge {{ $slaBadgeClass }} rounded-pill" style="font-size: 0.7rem;">
                                                <i class="bi {{ $t->is_breached ? 'bi-exclamation-circle-fill' : ($t->is_open ? 'bi-clock-history' : 'bi-check-circle-fill') }}"></i>
                                                <span>{{ $t->sisa_waktu_label }}</span>
                                            </span>
                                        </div>
                                        <span class="cp-tbl-sub">
                                            Target: {{ $t->batas_selesai_at ? $t->batas_selesai_at->format('d M Y H:i') : '-' }}
                                        </span>
                                        @if($kCost['applied'] && $kCost['potongan_bulanan'] > 0)
                                            <span class="text-danger fw-semibold" style="font-size: 0.7rem;">
                                                Potongan SLA: -Rp {{ number_format($kCost['potongan_bulanan'], 0, ',', '.') }}/bln (-{{ $kCost['bobot_persen'] }}%)
                                            </span>
                                        @elseif($t->is_open && $kCost['potongan_bulanan'] > 0)
                                            <span class="text-body-secondary" style="font-size: 0.7rem;">
                                                Dampak jika breach: -Rp {{ number_format($kCost['potongan_bulanan'], 0, ',', '.') }}/bln
                                            </span>
                                        @endif
                                    </div>
                                </td>
                                <td class="text-center">
                                    <span class="badge {{ $statClass }} rounded-pill cp-tbl-status">{{ $t->status }}</span>
                                </td>
                                <td class="text-end pe-3">
                                    <div class="d-inline-flex align-items-center justify-content-end gap-2">
                                        <button type="button" class="action-btn action-btn-detail" data-bs-toggle="modal" data-bs-target="#modalDetailSlaKlien{{ $t->id_sla }}" title="Lihat Progres & Timeline">
                                            <i class="bi bi-eye-fill"></i>
                                        </button>
                                        @if($t->status === 'Selesai')
                                            <button type="button" class="action-btn action-btn-wa" data-bs-toggle="modal" data-bs-target="#modalKonfirmasiSla{{ $t->id_sla }}" title="Konfirmasi Selesai & Rating">
                                                <i class="bi bi-check-lg"></i>
                                            </button>
                                        @endif
                                    </div>
                                </td>
                            </tr>
                        @empty
                            <tr>
                                <td colspan="5" class="text-center py-5 text-body-secondary">
                                    <i class="bi bi-shield-check fs-2 d-block mb-2 opacity-50"></i>
                                    Belum ada tiket SLA. Semua perangkat radio Anda beroperasi lancar — gunakan tombol <strong>Laporkan Gangguan / Klaim SLA</strong> jika membutuhkan bantuan teknis atau tukar unit 1&times;24 jam.
                                </td>
                            </tr>
                        @endforelse
                    </tbody>
                </table>
            </div>
        </div>
    </section>

    @push('modals')
        @foreach($activeContracts as $ac)
            @php
                $evFin = $contractSlaFinancials[$ac->id_kontrak] ?? \App\Services\SlaAutomationService::getContractSlaFinancials($ac);
                $evTarget = (float) ($evFin['sla_target_persen'] ?? 97.0);
                $evCurrentKey = number_format((float) $evFin['sla_persen'], 1, '.', '');
            @endphp
            <div class="modal fade" id="modalEvaluasiSlaKlien{{ $ac->id_kontrak }}" tabindex="-1" aria-hidden="true">
                <div class="modal-dialog modal-dialog-centered modal-dialog-scrollable">
                    <form action="{{ route('pelanggan.sla.evaluasi', $ac->id_kontrak) }}" method="POST" class="modal-content rounded-4 overflow-hidden">
                        @csrf
                        <div class="modal-header bg-white border-bottom px-4 py-3">
                            <div class="min-w-0">
                                <h5 class="modal-title h6 fw-bold text-dark mb-0">Evaluasi Kinerja Layanan PT (Berbasis Kontrak)</h5>
                                <small class="text-body-secondary font-monospace d-block text-truncate">{{ $ac->nomor_kontrak }} &bull; Target Kontrak &ge; {{ number_format($evTarget, 1) }}% (Toleransi {{ number_format(100 - $evTarget, 1) }}%)</small>
                            </div>
                            <button type="button" class="btn-close shadow-none flex-shrink-0" data-bs-dismiss="modal"></button>
                        </div>
                        <div class="modal-body p-4">
                            <div class="alert alert-info py-2 px-3 small rounded-3 border-0 bg-primary-subtle text-primary-emphasis mb-3">
                                <i class="bi bi-info-circle-fill me-1"></i>
                                Pilihan penilaian mengikuti <strong>klausul SLA kontrak</strong> (bukan kustomisasi bebas). Nilai <strong>&ge; {{ number_format($evTarget, 1) }}%</strong> (mis. 97,6%) masih dalam batas toleransi sehingga <strong>tidak kena denda</strong>; nilai <strong>&lt; {{ number_format($evTarget, 1) }}%</strong> (mis. 96% / 95%) otomatis dikenakan sanksi denda SLA dan dinotifikasikan ke Direktur PT Utama Telekomindo.
                            </div>

                            <div class="mb-3">
                                <label class="form-label fw-semibold small">Pilih Tingkat Kinerja Layanan PT Utama Telekomindo <span class="text-danger">*</span></label>
                                <select name="tingkat_kinerja"
                                        class="form-select"
                                        onchange="previewClientSlaEval({{ $ac->id_kontrak }}, this.value, {{ $evTarget }}, {{ $evFin['sewa_bulanan_dasar'] }})"
                                        required>
                                    @foreach(\App\Services\SlaAutomationService::CLIENT_SLA_EVALUATION_TIERS as $tierVal => $tierInfo)
                                        <option value="{{ $tierVal }}" {{ $evCurrentKey === $tierVal ? 'selected' : '' }}>
                                            {{ $tierInfo['label'] }}
                                        </option>
                                    @endforeach
                                </select>
                            </div>

                            <div class="p-3 rounded-3 bg-light border small mb-3">
                                <div class="d-flex justify-content-between mb-1">
                                    <span class="text-secondary">Standar Minimum Kontrak:</span>
                                    <strong class="text-dark">&ge; {{ number_format($evTarget, 1) }}% (Toleransi {{ number_format(100 - $evTarget, 1) }}%)</strong>
                                </div>
                                <div class="d-flex justify-content-between mb-1">
                                    <span class="text-secondary">Status Sanksi Denda:</span>
                                    <strong id="clientSlaStatus{{ $ac->id_kontrak }}" class="{{ !empty($evFin['kena_denda']) ? 'text-danger' : 'text-success' }}">
                                        {{ !empty($evFin['kena_denda']) ? 'KENA DENDA (-' . number_format($evFin['penalti_persen'], 1) . '%)' : 'AMAN (Denda Rp 0)' }}
                                    </strong>
                                </div>
                                <div class="d-flex justify-content-between pt-2 mt-2 border-top">
                                    <span class="fw-bold text-dark">Estimasi Sewa Efektif / Bln:</span>
                                    <strong id="clientSlaEfektif{{ $ac->id_kontrak }}" class="text-primary">Rp {{ number_format($evFin['sewa_bulanan_efektif'], 0, ',', '.') }}</strong>
                                </div>
                            </div>

                            <div class="mb-0">
                                <label class="form-label fw-semibold small">Catatan Evaluasi Kinerja (Opsional)</label>
                                <textarea name="catatan_evaluasi" class="form-control" rows="2" maxlength="500" placeholder="Tuliskan catatan kinerja perangkat / respon teknisi selama periode berjalan...">{{ $ac->sla_evaluasi_klien_catatan }}</textarea>
                            </div>
                        </div>
                        <div class="modal-footer bg-light border-top px-4 py-3">
                            <button type="button" class="btn btn-sm btn-light border px-3" data-bs-dismiss="modal">Batal</button>
                            <button type="submit" class="btn btn-sm btn-primary px-4 fw-semibold">
                                <i class="bi bi-send-check me-1"></i>Kirim Penilaian &amp; Notifikasi
                            </button>
                        </div>
                    </form>
                </div>
            </div>
        @endforeach

        @foreach($slaTickets as $t)
            <!-- Modal Detail & Timeline Progres SLA Klien -->
            <div class="modal fade" id="modalDetailSlaKlien{{ $t->id_sla }}" tabindex="-1" aria-hidden="true">
                <div class="modal-dialog modal-lg modal-dialog-centered modal-dialog-scrollable">
                    <div class="modal-content rounded-4 overflow-hidden">
                        <div class="modal-header bg-white border-bottom px-4 py-3">
                            <div class="min-w-0">
                                <h5 class="modal-title h6 fw-bold text-dark mb-0">Detail Tiket {{ $t->nomor_tiket }}</h5>
                                <small class="text-body-secondary d-block text-truncate">{{ $t->judul }}</small>
                            </div>
                            <button type="button" class="btn-close shadow-none flex-shrink-0" data-bs-dismiss="modal"></button>
                        </div>
                        <div class="modal-body p-4">
                            <div class="row g-3 mb-3">
                                <div class="col-md-6">
                                    <div class="p-3 rounded-3 bg-light border h-100 small">
                                        <div class="fw-bold text-dark mb-1">Informasi Laporan</div>
                                        <div><strong>Kategori:</strong> {{ $t->kategori_gangguan }}</div>
                                        <div><strong>Site:</strong> {{ $t->lokasi_site ?: '-' }}</div>
                                        <div><strong>Unit:</strong> {{ $t->unit ? $t->unit->nama_unit . ' (' . $t->jumlah_unit_terdampak . ' unit)' : $t->jumlah_unit_terdampak . ' unit' }}</div>
                                        <div class="mt-2 text-secondary">{{ $t->deskripsi }}</div>
                                    </div>
                                </div>
                                <div class="col-md-6">
                                    <div class="p-3 rounded-3 bg-light border h-100 small">
                                        <div class="fw-bold text-dark mb-1">Status &amp; Penanganan Admin</div>
                                        <div><strong>Status:</strong> {{ $t->status }}</div>
                                        <div><strong>Batas Respon:</strong> {{ $t->batas_respon_at?->format('d M Y H:i') ?: '-' }} ({{ $t->sla_respon_status }})</div>
                                        <div><strong>Batas Selesai:</strong> {{ $t->batas_selesai_at?->format('d M Y H:i') ?: '-' }} ({{ $t->sla_selesai_status }})</div>
                                        @if($t->tindakan_teknisi)
                                            <div class="mt-2"><strong>Tindakan Teknisi:</strong> {{ $t->tindakan_teknisi }}</div>
                                        @endif
                                        @if($t->unit_pengganti_info)
                                            <div class="mt-1"><strong>Unit Pengganti:</strong> {{ $t->unit_pengganti_info }}</div>
                                        @endif
                                        @if($t->catatan_penyelesaian)
                                            <div class="mt-1"><strong>Penyelesaian:</strong> {{ $t->catatan_penyelesaian }}</div>
                                        @endif
                                    </div>
                                </div>
                            </div>

                            <div class="fw-bold text-dark small mb-2">Timeline Otomatis &amp; Riwayat Penanganan</div>
                            <div class="d-flex flex-column gap-2">
                                @foreach($t->logs as $log)
                                    <div class="p-2 rounded-3 border bg-white" style="font-size: 0.76rem;">
                                        <div class="d-flex justify-content-between align-items-center flex-wrap gap-1 mb-1">
                                            <span class="fw-bold text-dark">{{ $log->aksi }} <span class="text-body-secondary fw-normal">({{ $log->aktor_role }})</span></span>
                                            <span class="text-body-secondary">{{ $log->created_at?->format('d M Y H:i') }}</span>
                                        </div>
                                        <div class="text-secondary">{{ $log->keterangan }}</div>
                                    </div>
                                @endforeach
                            </div>
                        </div>
                        <div class="modal-footer bg-light border-top px-4 py-3">
                            @if($t->status === 'Selesai')
                                <button type="button" class="btn btn-sm btn-success rounded-pill px-3 fw-semibold" data-bs-dismiss="modal" data-bs-toggle="modal" data-bs-target="#modalKonfirmasiSla{{ $t->id_sla }}">
                                    <i class="bi bi-check-circle me-1"></i> Konfirmasi Selesai
                                </button>
                            @endif
                            <button type="button" class="btn btn-sm btn-light border px-3" data-bs-dismiss="modal">Tutup</button>
                        </div>
                    </div>
                </div>
            </div>

            <!-- Modal Konfirmasi & Rating Klien -->
            @if($t->status === 'Selesai')
                <div class="modal fade" id="modalKonfirmasiSla{{ $t->id_sla }}" tabindex="-1" aria-hidden="true">
                    <div class="modal-dialog modal-dialog-centered modal-dialog-scrollable">
                        <form action="{{ route('pelanggan.sla.konfirmasi', $t->id_sla) }}" method="POST" class="modal-content rounded-4 overflow-hidden">
                            @csrf
                            <div class="modal-header bg-white border-bottom px-4 py-3">
                                <h5 class="modal-title h6 fw-bold text-dark mb-0">Konfirmasi Penyelesaian {{ $t->nomor_tiket }}</h5>
                                <button type="button" class="btn-close shadow-none" data-bs-dismiss="modal"></button>
                            </div>
                            <div class="modal-body p-4">
                                <div class="mb-3">
                                    <label class="form-label fw-semibold small">Rating Layanan SLA <span class="text-danger">*</span></label>
                                    <select name="rating_klien" class="form-select" required>
                                        <option value="5" selected>5 / 5 — Sangat Memuaskan</option>
                                        <option value="4">4 / 5 — Baik &amp; Cepat</option>
                                        <option value="3">3 / 5 — Cukup Baik</option>
                                        <option value="2">2 / 5 — Perlu Perbaikan</option>
                                        <option value="1">1 / 5 — Kurang Memuaskan</option>
                                    </select>
                                </div>
                                <div>
                                    <label class="form-label fw-semibold small">Ulasan / Masukan (Opsional)</label>
                                    <textarea name="ulasan_klien" class="form-control" rows="2" placeholder="Bagikan feedback Anda untuk tim teknisi kami..."></textarea>
                                </div>
                            </div>
                            <div class="modal-footer bg-light border-top px-4 py-3">
                                <button type="button" class="btn btn-sm btn-light border px-3" data-bs-dismiss="modal">Batal</button>
                                <button type="submit" class="btn btn-sm btn-success px-4 fw-semibold">Konfirmasi &amp; Tutup Tiket</button>
                            </div>
                        </form>
                    </div>
                </div>
            @endif
        @endforeach
    @endpush
    @endif

    @if(!empty($hasActiveSlaContract))
    <!-- Modal Laporkan Gangguan / Klaim SLA Klien (Scrollable & Clean Single-Canvas Redesign) -->
    <div class="modal fade cp-sla-modal" id="modalLaporSlaKlien" tabindex="-1" aria-labelledby="modalLaporSlaKlienLabel" aria-hidden="true">
        <div class="modal-dialog modal-dialog-centered modal-dialog-scrollable">
            <form action="{{ route('pelanggan.sla.store') }}" method="POST" class="modal-content">
                @csrf
                <div class="modal-header d-flex align-items-center justify-content-between gap-3">
                    <div class="d-flex align-items-center gap-3 min-w-0">
                        <span class="cp-sla-modal-icon">
                            <i class="bi bi-headset"></i>
                        </span>
                        <div class="min-w-0">
                            <h5 class="modal-title fw-bold text-dark mb-0" id="modalLaporSlaKlienLabel" style="font-size: 1rem;">
                                Laporkan Gangguan / Klaim Garansi SLA
                            </h5>
                            <div class="text-body-secondary text-truncate" style="font-size: 0.78rem;">
                                Pilih kontrak aktif &amp; jelaskan kendala perangkat agar tim teknis segera menindaklanjuti.
                            </div>
                        </div>
                    </div>
                    <button type="button" class="btn-close shadow-none flex-shrink-0" data-bs-dismiss="modal" aria-label="Tutup"></button>
                </div>

                <div class="modal-body">
                    <!-- Section 1: Kontrak & Perangkat -->
                    <div class="cp-sla-section-label">
                        <i class="bi bi-file-earmark-check-fill"></i>
                        <span>Kontrak Aktif &amp; Perangkat Terdampak</span>
                    </div>

                    <div class="row g-3">
                        <div class="col-12">
                            <label class="form-label" for="slaModalKontrakSelect">Kontrak Sewa Aktif <span class="text-danger">*</span></label>
                            <select name="id_kontrak" id="slaModalKontrakSelect" class="form-select" required
                                    onchange="const opt=this.options[this.selectedIndex]; const siteEl=document.getElementById('slaModalLokasiSite'); if(opt && opt.dataset.site && siteEl){ siteEl.value = opt.dataset.site; }">
                                @foreach($activeContracts as $c)
                                    <option value="{{ $c->id_kontrak }}" data-site="{{ $c->lokasi_site ?: ($activePelanggan->alamat_kantor ?? '') }}">
                                        {{ $c->nomor_kontrak }} — {{ \Illuminate\Support\Str::limit($c->judul_proyek, 48) }}
                                    </option>
                                @endforeach
                            </select>
                        </div>

                        <div class="col-md-7">
                            <label class="form-label" for="slaModalKategori">Kategori Gangguan / SLA <span class="text-danger">*</span></label>
                            <select name="kategori_gangguan" id="slaModalKategori" class="form-select" required>
                                @foreach($slaKategoriList as $kat => $defPrio)
                                    <option value="{{ $kat }}">{{ $kat }} ({{ $defPrio }})</option>
                                @endforeach
                            </select>
                        </div>

                        <div class="col-md-5">
                            <label class="form-label" for="slaModalLokasiSite">Lokasi Site</label>
                            <input type="text" name="lokasi_site" id="slaModalLokasiSite" class="form-control" value="{{ $activeContracts->first()->lokasi_site ?? ($activePelanggan->alamat_kantor ?? '') }}" placeholder="Contoh: Site Jakarta">
                        </div>

                        <div class="col-md-9">
                            <label class="form-label" for="slaModalUnit">Perangkat Terdampak</label>
                            <select name="id_unit" id="slaModalUnit" class="form-select">
                                <option value="">-- Pilih Perangkat (Opsional) --</option>
                                @foreach($clientUnits as $u)
                                    <option value="{{ $u->id_unit }}">[{{ $u->kode_unit }}] {{ $u->nama_unit }}</option>
                                @endforeach
                            </select>
                        </div>

                        <div class="col-md-3">
                            <label class="form-label" for="slaModalJumlah">Jumlah Unit</label>
                            <input type="number" name="jumlah_unit_terdampak" id="slaModalJumlah" class="form-control text-center fw-semibold" value="1" min="1">
                        </div>
                    </div>

                    <hr class="cp-sla-divider">

                    <!-- Section 2: Detail Kendala -->
                    <div class="cp-sla-section-label">
                        <i class="bi bi-clipboard2-pulse-fill"></i>
                        <span>Detail Kendala &amp; Kronologi</span>
                    </div>

                    <div class="mb-3">
                        <label class="form-label" for="slaModalJudul">Ringkasan Kendala <span class="text-danger">*</span></label>
                        <input type="text" name="judul" id="slaModalJudul" class="form-control" required maxlength="160" placeholder="Contoh: Radio HT tidak bisa transmit pada channel 3">
                    </div>

                    <div class="mb-3">
                        <label class="form-label" for="slaModalDeskripsi">Detail Kronologi &amp; Kondisi Perangkat <span class="text-danger">*</span></label>
                        <textarea name="deskripsi" id="slaModalDeskripsi" class="form-control" rows="3" required placeholder="Jelaskan kendala di lapangan, nomor seri (jika ada), dan waktu kejadian..."></textarea>
                    </div>

                    <label class="cp-sla-toggle-card" for="klienButuhTukar">
                        <div class="d-flex align-items-center gap-3 min-w-0">
                            <span class="rounded-3 d-inline-flex align-items-center justify-content-center flex-shrink-0" style="width: 34px; height: 34px; background-color: #eff6ff; color: #2563eb; font-size: 0.95rem;">
                                <i class="bi bi-arrow-left-right"></i>
                            </span>
                            <div class="min-w-0">
                                <div class="fw-semibold text-dark" style="font-size: 0.82rem;">Ajukan Klaim Garansi Tukar Unit 1&times;24 Jam</div>
                                <div class="text-body-secondary" style="font-size: 0.73rem;">Aktifkan jika perangkat mati total atau memerlukan unit cadangan pengganti.</div>
                            </div>
                        </div>
                        <div class="form-check form-switch m-0 flex-shrink-0">
                            <input class="form-check-input" type="checkbox" name="butuh_tukar_unit" value="1" id="klienButuhTukar" style="width: 2.6rem; height: 1.35rem; cursor: pointer;">
                        </div>
                    </label>
                </div>

                <div class="modal-footer d-flex align-items-center justify-content-end">
                    <button type="button" class="btn btn-sm btn-light border rounded-pill px-4 py-2 fw-semibold" data-bs-dismiss="modal">Batal</button>
                    <button type="submit" class="btn btn-sm btn-primary rounded-pill px-4 py-2 fw-semibold shadow-sm d-inline-flex align-items-center justify-content-center gap-2">
                        <i class="bi bi-send-fill"></i>
                        <span>Kirim Tiket SLA</span>
                    </button>
                </div>
            </form>
        </div>
    </div>
    @endif
@endsection

@push('scripts')
<script>
    function previewClientSlaEval(kontrakId, val, targetPct, baseBulanan) {
        const pct = parseFloat(val) || 100;
        const target = parseFloat(targetPct) || 97;
        const base = parseFloat(baseBulanan) || 0;
        const kenaDenda = pct < target;
        const penaltiPct = kenaDenda ? Math.max(0, Math.round((100 - pct) * 10) / 10) : 0;
        const efektif = kenaDenda ? Math.round(base * (pct / 100)) : Math.round(base);

        const stEl = document.getElementById('clientSlaStatus' + kontrakId);
        const efEl = document.getElementById('clientSlaEfektif' + kontrakId);
        if (stEl) {
            stEl.textContent = kenaDenda
                ? `KENA DENDA (-${penaltiPct.toFixed(1)}%)`
                : 'AMAN (Dalam Toleransi — Denda Rp 0)';
            stEl.className = kenaDenda ? 'text-danger' : 'text-success';
        }
        if (efEl) {
            efEl.textContent = 'Rp ' + efektif.toLocaleString('id-ID');
        }
    }
</script>
@endpush
