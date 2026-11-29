@extends('layouts.pelanggan')

@section('title', 'Dashboard Pelanggan - TERA Client Portal')

@section('content')
    @php
        $namaKlienBanner = $activePelanggan ? $activePelanggan->pic_nama : (auth()->user()->displayName ?? 'Mitra Klien');
        $namaPtBanner    = $activePelanggan ? $activePelanggan->nama_perusahaan : (auth()->user()->displayName ?? 'Akun Pelanggan');
        $adminWa         = config('tera.admin_wa_number', '+62 815-9507-569');
        $waSupportUrl    = \App\Services\WhatsAppNotificationService::getClickToChatUrl(
            $adminWa,
            "Halo Tim Support & Admin *PT Utama Telekomindo*,\nSaya *{$namaKlienBanner}* dari *{$namaPtBanner}* ingin berkonsultasi mengenai layanan perangkat radio sewa kami."
        );
        $missingDashProfile = \App\Services\ClientPortalService::getIncompleteProfileFields($activePelanggan);
        $activeContractsCount = $contracts->where('status_kontrak', 'Aktif')->count();
    @endphp

    <!-- 1. Swipeable Highlight Slider (Di Atas Welcome Hero) -->
    <section class="mb-4" aria-label="Sorotan Layanan TERA">
        <div id="clientShowcaseSlider" class="carousel slide cp-slider-wrap" data-bs-ride="carousel" data-bs-interval="5500" data-bs-touch="true">
            <div class="carousel-indicators">
                <button type="button" data-bs-target="#clientShowcaseSlider" data-bs-slide-to="0" class="active" aria-current="true" aria-label="Slide 1"></button>
                <button type="button" data-bs-target="#clientShowcaseSlider" data-bs-slide-to="1" aria-label="Slide 2"></button>
                <button type="button" data-bs-target="#clientShowcaseSlider" data-bs-slide-to="2" aria-label="Slide 3"></button>
                <button type="button" data-bs-target="#clientShowcaseSlider" data-bs-slide-to="3" aria-label="Slide 4"></button>
            </div>

            <div class="carousel-inner">
                <!-- Slide 1 -->
                <div class="carousel-item active">
                    <div class="cp-slide-item" style="background-image: url('{{ asset('images/site-operations/tower-antenna.jpg') }}');">
                        <div class="cp-slide-scrim"></div>
                        <div class="cp-slide-content">
                            <span class="cp-slide-kicker"><i class="bi bi-broadcast-pin"></i> Infrastruktur Telekomunikasi B2B</span>
                            <h2 class="cp-slide-title">Solusi Radio Komunikasi &amp; Repeater Standar Industri</h2>
                            <p class="cp-slide-desc">Perencanaan jaringan VHF/UHF, instalasi tower repeater, dan perangkat radio terkalibrasi siap operasional di seluruh site.</p>
                            <a href="{{ route('pelanggan.unit.index') }}" class="cp-btn-hero-white">
                                <i class="bi bi-broadcast"></i> Lihat Katalog Unit
                            </a>
                        </div>
                    </div>
                </div>

                <!-- Slide 2 -->
                <div class="carousel-item">
                    <div class="cp-slide-item" style="background-image: url('{{ asset('images/site-operations/technician-tower.jpg') }}');">
                        <div class="cp-slide-scrim"></div>
                        <div class="cp-slide-content">
                            <span class="cp-slide-kicker"><i class="bi bi-shield-check"></i> Jaminan SLA &amp; Pemeliharaan</span>
                            <h2 class="cp-slide-title">Garansi Tukar Unit 1&times;24 Jam Selama Masa Kontrak</h2>
                            <p class="cp-slide-desc">Setiap perangkat telah lolos uji kalibrasi RF Power &amp; audio dengan perawatan berkala untuk menjaga kelancaran operasi tim lapangan.</p>
                            <a href="{{ route('pelanggan.keranjang') }}" class="cp-btn-hero-white">
                                <i class="bi bi-cart-check"></i> Ajukan Sewa Sekarang
                            </a>
                        </div>
                    </div>
                </div>

                <!-- Slide 3 -->
                <div class="carousel-item">
                    <div class="cp-slide-item" style="background-image: url('{{ asset('images/site-operations/field-engineer-truck.jpg') }}');">
                        <div class="cp-slide-scrim"></div>
                        <div class="cp-slide-content">
                            <span class="cp-slide-kicker"><i class="bi bi-headset"></i> Dukungan RF Engineer</span>
                            <h2 class="cp-slide-title">Tim Teknisi Lapangan Siaga Membantu Site Anda</h2>
                            <p class="cp-slide-desc">Konsultasikan kebutuhan frekuensi khusus, instalasi antena outdoor, maupun addendum penambahan unit langsung bersama tim kami.</p>
                            <a href="{{ $waSupportUrl }}" target="_blank" class="cp-btn-hero-white">
                                <i class="bi bi-whatsapp text-success"></i> Konsultasi via WhatsApp
                            </a>
                        </div>
                    </div>
                </div>

                <!-- Slide 4 -->
                <div class="carousel-item">
                    <div class="cp-slide-item" style="background-image: url('{{ asset('images/site-operations/rigger-climbing.jpg') }}');">
                        <div class="cp-slide-scrim"></div>
                        <div class="cp-slide-content">
                            <span class="cp-slide-kicker"><i class="bi bi-calendar-range"></i> Kontrak Fleksibel</span>
                            <h2 class="cp-slide-title">Pilihan Sewa 6–60 Bulan atau Pembelian Lepas</h2>
                            <p class="cp-slide-desc">Skema pembayaran bulanan, termin, maupun lunas yang transparan — pantau seluruh tagihan dan bukti transfer dari satu portal.</p>
                            <a href="{{ route('pelanggan.angsuran.index') }}" class="cp-btn-hero-white">
                                <i class="bi bi-credit-card-2-front"></i> Tracking Angsuran
                            </a>
                        </div>
                    </div>
                </div>
            </div>

            <!-- Compact Prev / Next Controls -->
            <div class="cp-slider-controls">
                <button type="button" class="cp-slider-arrow" data-bs-target="#clientShowcaseSlider" data-bs-slide="prev" aria-label="Slide sebelumnya">
                    <i class="bi bi-chevron-left"></i>
                </button>
                <button type="button" class="cp-slider-arrow" data-bs-target="#clientShowcaseSlider" data-bs-slide="next" aria-label="Slide berikutnya">
                    <i class="bi bi-chevron-right"></i>
                </button>
            </div>
        </div>
    </section>

    <!-- 2. Compact Welcome Hero -->
    <section class="cp-hero-card">
        <div class="d-flex flex-column flex-lg-row align-items-lg-center justify-content-between gap-4 position-relative" style="z-index: 1;">
            <div>
                <div class="cp-hero-kicker">
                    <i class="bi bi-broadcast-pin"></i>
                    <span>PT Utama Telekomindo &bull; Portal Klien</span>
                </div>
                <h1 class="cp-hero-title">Selamat Datang, {{ $namaKlienBanner }}</h1>
                <p class="cp-hero-sub">
                    <strong>{{ $namaPtBanner }}</strong> &mdash; Pantau perangkat sewa, jadwal angsuran, dan status pengajuan kontrak Anda dalam satu layar.
                </p>
            </div>
            <div class="d-flex flex-wrap align-items-center gap-2 flex-shrink-0">
                <a href="{{ route('pelanggan.unit.index') }}" class="cp-btn-hero-white">
                    <i class="bi bi-broadcast"></i>
                    <span>Jelajahi Katalog</span>
                </a>
                <a href="{{ route('pelanggan.keranjang') }}" class="cp-btn-hero-glass">
                    <i class="bi bi-cart3"></i>
                    <span>Keranjang</span>
                    @if($cartCount > 0)
                        <span class="badge bg-white text-primary rounded-pill ms-1">{{ $cartCount }}</span>
                    @endif
                </a>
            </div>
        </div>
    </section>

    <!-- 2. Contextual Notices (Only shown when action is needed) -->
    @if(!empty($missingDashProfile))
        <div class="cp-notice-strip warn">
            <div class="d-flex align-items-center gap-3">
                <span class="cp-kpi-icon amber"><i class="bi bi-person-vcard"></i></span>
                <div>
                    <div class="fw-bold text-dark small">Lengkapi Profil Perusahaan &amp; NPWP</div>
                    <div class="text-secondary" style="font-size: 0.8rem;">
                        Diperlukan sebelum mengajukan sewa: <strong class="text-dark">{{ implode(', ', $missingDashProfile) }}</strong>.
                    </div>
                </div>
            </div>
            <a href="{{ route('profile.edit', ['from' => 'keranjang']) }}" class="btn btn-warning btn-sm text-dark fw-semibold rounded-pill px-3 py-1.5 text-nowrap">
                Lengkapi Sekarang <i class="bi bi-arrow-right ms-1"></i>
            </a>
        </div>
    @endif

    <!-- 3. 4 Metric Cards (Desain Unified Blue Solid Identik dengan Admin TERA) -->
    <section class="row g-3 mb-4" aria-label="Ringkasan Akun">
        <!-- 1. Unit Aktif Disewa -->
        <div class="col-12 col-sm-6 col-xl-3">
            <a href="{{ route('pelanggan.penyewaan.history', ['status' => 'aktif']) }}" class="card h-100 kpi-card-blue-solid shadow-sm text-decoration-none">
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
                        <h2 class="small text-body-secondary fw-semibold mb-1">Unit Aktif Disewa</h2>
                        <p class="h3 fw-bold text-dark mb-1">{{ number_format($totalPerangkatAktif) }}</p>
                        <small class="text-secondary fw-medium d-inline-flex align-items-center" style="font-size: 0.75rem;">
                            <i class="bi bi-geo-alt me-1"></i>Terpasang di lokasi site
                        </small>
                    </div>
                </div>
            </a>
        </div>

        <!-- 2. Kontrak Berjalan -->
        <div class="col-12 col-sm-6 col-xl-3">
            <a href="{{ route('pelanggan.penyewaan.history') }}" class="card h-100 kpi-card-blue-solid shadow-sm text-decoration-none">
                <div class="card-body p-4 d-flex flex-column justify-content-between">
                    <div class="d-flex justify-content-between align-items-start mb-3">
                        <span class="kpi-icon-blue-solid">
                            <i class="bi bi-file-earmark-check-fill"></i>
                        </span>
                        <span class="kpi-badge-blue-solid">
                            {{ $requests->count() }} Pengajuan
                        </span>
                    </div>
                    <div>
                        <h2 class="small text-body-secondary fw-semibold mb-1">Kontrak Berjalan</h2>
                        <p class="h3 fw-bold text-dark mb-1">{{ number_format($activeContractsCount) }}</p>
                        <small class="text-secondary fw-medium d-inline-flex align-items-center" style="font-size: 0.75rem;">
                            <i class="bi bi-shield-check me-1"></i>Perjanjian sewa aktif
                        </small>
                    </div>
                </div>
            </a>
        </div>

        <!-- 3. Sisa Tagihan -->
        <div class="col-12 col-sm-6 col-xl-3">
            <a href="{{ route('pelanggan.angsuran.index') }}" class="card h-100 kpi-card-blue-solid shadow-sm text-decoration-none">
                <div class="card-body p-4 d-flex flex-column justify-content-between">
                    <div class="d-flex justify-content-between align-items-start mb-3">
                        <span class="kpi-icon-blue-solid">
                            <i class="bi bi-wallet2"></i>
                        </span>
                        <span class="kpi-badge-blue-solid">
                            {{ $unpaidInvoices->count() > 0 ? $unpaidInvoices->count() . ' Aktif' : 'Lunas' }}
                        </span>
                    </div>
                    <div>
                        <h2 class="small text-body-secondary fw-semibold mb-1">Sisa Tagihan</h2>
                        <p class="h3 fw-bold text-dark mb-1" title="Rp {{ number_format($totalSisaTagihan, 0, ',', '.') }}">
                            {{ \App\Helpers\CurrencyHelper::formatRingkas($totalSisaTagihan) }}
                        </p>
                        <small class="text-secondary fw-medium d-inline-flex align-items-center" style="font-size: 0.75rem;">
                            <i class="bi bi-receipt me-1"></i>{{ $unpaidInvoices->count() > 0 ? 'Pantau jadwal angsuran' : 'Semua tagihan terbayar' }}
                        </small>
                    </div>
                </div>
            </a>
        </div>

        <!-- 4. Katalog Siap Sewa -->
        <div class="col-12 col-sm-6 col-xl-3">
            <a href="{{ route('pelanggan.unit.index') }}" class="card h-100 kpi-card-blue-solid shadow-sm text-decoration-none">
                <div class="card-body p-4 d-flex flex-column justify-content-between">
                    <div class="d-flex justify-content-between align-items-start mb-3">
                        <span class="kpi-icon-blue-solid">
                            <i class="bi bi-boxes"></i>
                        </span>
                        <span class="kpi-badge-blue-solid">
                            {{ number_format($totalJenisUnit) }} Model
                        </span>
                    </div>
                    <div>
                        <h2 class="small text-body-secondary fw-semibold mb-1">Katalog Siap Sewa</h2>
                        <p class="h3 fw-bold text-dark mb-1">{{ number_format($totalStokTersedia) }}</p>
                        <small class="text-secondary fw-medium d-inline-flex align-items-center" style="font-size: 0.75rem;">
                            <i class="bi bi-layers me-1"></i>Unit tersedia di gudang
                        </small>
                    </div>
                </div>
            </a>
        </div>
    </section>

    <!-- 5. Featured Ready-to-Rent Units (Clean 4-Card Row) -->
    <section class="mb-4" aria-label="Perangkat Siap Sewa">
        <div class="cp-section-head">
            <div>
                <h2 class="cp-section-title">Perangkat Siap Sewa</h2>
                <p class="cp-section-sub">Stok perangkat radio pilihan yang siap dikirim dari gudang TERA.</p>
            </div>
            <a href="{{ route('pelanggan.unit.index') }}" class="btn btn-sm btn-outline-primary rounded-pill px-3 fw-semibold">
                Lihat Semua Katalog <i class="bi bi-arrow-right ms-1"></i>
            </a>
        </div>

        <div class="row g-3">
            @forelse($featuredUnits->take(4) as $u)
                @php
                    $stokReady = max(0, (int) $u->stok);
                    $hasRealImage = $u->gambar && !str_contains($u->gambar_url ?? '', 'ui-avatars.com');
                @endphp
                <div class="col-12 col-sm-6 col-lg-3">
                    <div class="cp-unit-card">
                        <div class="cp-unit-stage">
                            @if($hasRealImage)
                                <img src="{{ $u->gambar_url }}" alt="{{ $u->nama_unit }}">
                            @else
                                <div class="text-center text-muted opacity-50">
                                    <i class="bi bi-broadcast display-5 d-block"></i>
                                </div>
                            @endif

                            <span class="cp-stock-chip {{ $stokReady <= 0 ? 'empty' : '' }}">
                                <span class="cp-stock-dot"></span>
                                {{ $stokReady > 0 ? 'Stok ' . $stokReady : 'Habis' }}
                            </span>
                        </div>

                        <div class="cp-unit-body">
                            <div class="cp-unit-meta">
                                <span class="cp-unit-cat">{{ $u->kategori ?: 'Radio' }}</span>
                                <span class="cp-unit-code" title="{{ $u->kode_unit }}">{{ $u->kode_unit }}</span>
                            </div>
                            <div class="cp-unit-name" title="{{ $u->nama_unit }}">{{ $u->nama_unit }}</div>
                            <div class="cp-unit-desc">
                                {{ $u->deskripsi ?: 'Perangkat telekomunikasi standar industri siap operasional.' }}
                            </div>
                            <div class="cp-unit-price-box">
                                <div class="cp-unit-price">
                                    Rp {{ number_format($u->harga_sewa, 0, ',', '.') }} <small>/bln</small>
                                </div>
                                <span class="cp-unit-merk-pill">{{ $u->merk ?: 'OEM' }}</span>
                            </div>
                            <button type="button" class="cp-unit-btn cp-unit-btn-outline w-100 mt-auto"
                                    onclick="showUnitDetails({{ $u->id_unit }})">
                                <i class="bi bi-eye"></i><span>Detail &amp; Sewa</span>
                            </button>
                        </div>
                    </div>
                </div>
            @empty
                <div class="col-12">
                    <div class="cp-card cp-empty-state">
                        <div class="cp-empty-icon"><i class="bi bi-broadcast"></i></div>
                        <div class="fw-semibold text-dark mb-1">Belum ada perangkat unggulan</div>
                        <div class="small mb-3">Silakan buka halaman katalog untuk melihat seluruh inventaris.</div>
                        <a href="{{ route('pelanggan.unit.index') }}" class="btn btn-primary btn-sm rounded-pill px-4">Buka Katalog</a>
                    </div>
                </div>
            @endforelse
        </div>
    </section>

    <!-- 6. Recent Contracts & Requests (Admin-Identical Table Card Style) -->
    <section class="card cp-admin-table-card mb-4" aria-label="Kontrak dan Pengajuan Terkini">
        <header class="card-header bg-white p-3 px-4 border-bottom">
            <div class="d-flex flex-column flex-md-row justify-content-between align-items-md-center gap-3">
                <div class="d-flex align-items-center gap-3">
                    <span class="kpi-icon-blue-solid" style="width: 40px; height: 40px; font-size: 1.1rem;">
                        <i class="bi bi-receipt-cutoff"></i>
                    </span>
                    <div>
                        <div class="d-flex align-items-center gap-2">
                            <h2 class="h6 fw-bold text-dark mb-0">Kontrak &amp; Pengajuan Terkini</h2>
                            <span class="badge bg-primary text-white rounded-pill px-2.5 py-1 fw-semibold" style="font-size: 0.72rem;">
                                {{ $requests->count() }} Total
                            </span>
                        </div>
                        <p class="text-body-secondary small mb-0 mt-0.5">Daftar pengajuan sewa dan kontrak aktif terbaru Anda.</p>
                    </div>
                </div>
                <div class="d-flex align-items-center gap-2">
                    <a href="{{ route('pelanggan.unit.index') }}" class="btn btn-primary btn-sm rounded-3 px-3 py-1.5 fw-semibold shadow-sm d-inline-flex align-items-center gap-1">
                        <i class="bi bi-plus-circle-fill"></i> Sewa Baru
                    </a>
                    <a href="{{ route('pelanggan.penyewaan.history') }}" class="btn btn-outline-secondary btn-sm rounded-3 px-3 py-1.5 fw-semibold">
                        Lihat Semua
                    </a>
                </div>
            </div>
        </header>

        <div class="tera-table-container">
            <table class="table tera-floating-table cp-contract-table align-middle mb-0">
                <colgroup>
                    <col style="width: 21%;">
                    <col style="width: 30%;">
                    <col style="width: 24%;">
                    <col style="width: 13%;">
                    <col style="width: 12%;">
                </colgroup>
                <thead>
                    <tr>
                        <th class="ps-3">No. Referensi</th>
                        <th>Perangkat &amp; Site</th>
                        <th>Periode &amp; Nilai</th>
                        <th class="text-center">Status</th>
                        <th class="text-end pe-3">Aksi</th>
                    </tr>
                </thead>
                <tbody>
                    @forelse($requests->take(5) as $req)
                        @php
                            $kontrak = $req->kontrak;
                            $noRef = $kontrak ? $kontrak->nomor_kontrak : $req->nomor_request;
                            $firstItem = $req->items->first();
                            $totalUnitReq = $req->items->sum('jumlah') ?: ($kontrak ? $kontrak->unit_terpasang : 1);
                            $namaUnitUtama = $firstItem ? $firstItem->nama_unit_snapshot : ($kontrak ? $kontrak->judul_proyek : 'Perangkat Radio');
                            if ($req->items->count() > 1) {
                                $namaUnitUtama .= ' +' . ($req->items->count() - 1) . ' lainnya';
                            }
                            $lokasiSite = $req->lokasi_site ?: ($kontrak->lokasi_site ?? 'Site Operasional');
                            $perusahaanLabel = $req->pelanggan->nama_perusahaan ?? $req->nama_klien;
                            $nilaiBulanan = $kontrak && $kontrak->angsuran_bulanan > 0 ? $kontrak->angsuran_bulanan : $req->estimasi_nilai_bulanan;
                            $nilaiTotal = $kontrak ? $kontrak->nilai_kontrak : $req->estimasi_total;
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
                                        <span class="cp-tbl-title text-truncate" title="{{ $namaUnitUtama }}">{{ $namaUnitUtama }}</span>
                                        <span class="cp-tbl-unit-chip">{{ $totalUnitReq }} Unit</span>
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
                                            <i class="bi bi-calendar3 text-muted me-1"></i>{{ $req->tipe_transaksi === 'Jual Lepas' ? 'Beli Lepas' : $req->durasi_sewa_bulan . ' Bulan' }}
                                        </span>
                                    @endif
                                    <div class="cp-tbl-price-row">
                                        <strong class="cp-tbl-price" title="Rp {{ number_format($nilaiTotal, 0, ',', '.') }}">{{ \App\Helpers\CurrencyHelper::formatRingkas($nilaiTotal) }}</strong>
                                        @if($req->tipe_transaksi !== 'Jual Lepas')
                                            <span class="cp-tbl-rate">Rp {{ number_format($nilaiBulanan, 0, ',', '.') }}/bln</span>
                                        @endif
                                    </div>
                                </div>
                            </td>
                            <td class="text-center">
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
                            </td>
                            <td class="text-end pe-3">
                                <div class="d-inline-flex align-items-center justify-content-end gap-2">
                                    <a href="{{ route('pelanggan.permintaan.show', $req->id_request) }}" class="action-btn action-btn-detail" title="Lihat Detail & Tracking Proyek">
                                        <i class="bi bi-eye-fill"></i>
                                    </a>
                                    <button type="button" class="action-btn action-btn-edit" title="Ajukan Perpanjangan / Addendum"
                                            onclick="openPerpanjangModal({{ $req->id_request }}, '{{ addslashes($noRef) }}', '{{ addslashes($namaUnitUtama) }}')">
                                        <i class="bi bi-arrow-repeat"></i>
                                    </button>
                                </div>
                            </td>
                        </tr>
                    @empty
                        <tr>
                            <td colspan="5" class="text-center py-5 text-body-secondary">
                                <i class="bi bi-folder2-open fs-2 d-block mb-2 opacity-50"></i>
                                Belum ada kontrak atau pengajuan. Mulai pilih perangkat di <a href="{{ route('pelanggan.unit.index') }}" class="fw-semibold text-primary">Katalog Unit</a>.
                            </td>
                        </tr>
                    @endforelse
                </tbody>
            </table>
        </div>
    </section>

    <!-- Modal Detail Unit -->
    <div class="modal fade" id="unitModal" tabindex="-1" aria-hidden="true">
        <div class="modal-dialog modal-lg modal-dialog-centered">
            <div class="modal-content rounded-4 border-0 shadow-lg overflow-hidden">
                <div class="modal-header border-bottom px-4 py-3">
                    <h5 class="modal-title fw-bold text-dark fs-6" id="modalUnitTitle">Detail Perangkat</h5>
                    <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Close"></button>
                </div>
                <div class="modal-body p-4">
                    <div class="row g-4 align-items-center">
                        <div class="col-md-5">
                            <div class="rounded-4 border d-flex align-items-center justify-content-center position-relative overflow-hidden"
                                 style="height: 260px; background-color: #ffffff; padding: 2.75rem 1.25rem 1.1rem;">
                                <img id="modalUnitImage" src="" alt="Perangkat Radio" style="width: 100%; height: 100%; max-width: 100%; max-height: 100%; object-fit: contain; object-position: center; display: block;">
                                <span class="badge bg-primary position-absolute top-0 start-0 m-3 rounded-pill" id="modalUnitCategory" style="z-index: 2;">-</span>
                            </div>
                        </div>
                        <div class="col-md-7">
                            <span class="cp-unit-code d-inline-block mb-2" id="modalUnitCode">-</span>
                            <h4 class="fw-bold text-dark mb-1 fs-5" id="modalUnitName">-</h4>
                            <p class="text-muted small mb-3" id="modalUnitMerk">-</p>
                            <div class="fs-4 fw-bold text-primary mb-3" id="modalUnitPrice">Rp 0 <span class="fs-6 text-muted fw-normal">/ bulan</span></div>
                            <ul class="list-unstyled small d-flex flex-column gap-2 text-secondary mb-4">
                                <li><i class="bi bi-check-circle-fill text-success me-2"></i>Lolos kalibrasi RF Power &amp; audio standar industri</li>
                                <li><i class="bi bi-check-circle-fill text-success me-2"></i>Garansi tukar unit 1&times;24 jam selama masa kontrak</li>
                                <li><i class="bi bi-check-circle-fill text-success me-2"></i>Mendukung sewa bulanan &amp; beli lepas</li>
                            </ul>
                            <form id="modalFormSewa" action="#" method="POST" class="d-flex gap-2 m-0">
                                @csrf
                                <input type="hidden" name="durasi_bulan" value="12">
                                <input type="hidden" name="jumlah" value="1">
                                <button type="submit" name="redirect_checkout" value="0" class="btn btn-outline-primary rounded-pill px-3 py-2 fw-semibold flex-fill d-inline-flex align-items-center justify-content-center text-center gap-1">
                                    <i class="bi bi-cart-plus"></i> <span>+ Keranjang</span>
                                </button>
                                <button type="submit" name="redirect_checkout" value="1" class="btn btn-primary rounded-pill px-3 py-2 fw-semibold flex-fill d-inline-flex align-items-center justify-content-center text-center gap-1">
                                    <span>Sewa Sekarang</span> <i class="bi bi-arrow-right"></i>
                                </button>
                            </form>
                        </div>
                    </div>
                </div>
            </div>
        </div>
    </div>

    <!-- Modal Perpanjangan Kontrak -->
    <div class="popup-modal" id="popupPerpanjang">
        <div class="popup-header">
            <h3><i class="bi bi-arrow-repeat text-primary"></i> Ajukan Perpanjangan Kontrak</h3>
            <button class="popup-close" onclick="closePopup('popupPerpanjang')">&times;</button>
        </div>
        <div class="popup-body">
            <form id="formPerpanjangKontrak" action="#" method="POST">
                @csrf
                <div class="p-3 rounded-3 bg-light border mb-3">
                    <div class="fw-bold text-dark small" id="perpanjangUnitName">-</div>
                    <div class="text-muted font-monospace" style="font-size: 0.76rem;" id="perpanjangNoRef">-</div>
                </div>
                <div class="mb-3">
                    <label class="cp-form-label">Tambahan Durasi Perpanjangan</label>
                    <select name="durasi_tambahan" class="form-select">
                        <option value="6" selected>6 Bulan</option>
                        <option value="12">12 Bulan (1 Tahun)</option>
                        <option value="24">24 Bulan (2 Tahun)</option>
                        <option value="36">36 Bulan (3 Tahun)</option>
                        <option value="60">60 Bulan (5 Tahun)</option>
                    </select>
                </div>
                <div class="mb-3">
                    <label class="cp-form-label">Catatan untuk Admin (Opsional)</label>
                    <textarea name="catatan_perpanjangan" class="form-control" rows="3" placeholder="Tambahan unit di site atau catatan khusus..."></textarea>
                </div>
                <div class="d-flex justify-content-end gap-2 mt-4">
                    <button type="button" class="btn btn-light border rounded-pill px-3" onclick="closePopup('popupPerpanjang')">Batal</button>
                    <button type="submit" class="btn btn-primary rounded-pill px-4 fw-semibold">
                        <i class="bi bi-send me-1"></i> Kirim Pengajuan
                    </button>
                </div>
            </form>
        </div>
    </div>
@endsection

@push('scripts')
<script>
    const featuredUnitsData = @json($featuredUnits);

    function showUnitDetails(unitId) {
        const unit = featuredUnitsData.find(u => u.id_unit === unitId);
        if (!unit) return;

        document.getElementById('modalUnitTitle').textContent = unit.nama_unit;
        document.getElementById('modalUnitName').textContent = unit.nama_unit;
        document.getElementById('modalUnitCode').textContent = unit.kode_unit || '-';
        document.getElementById('modalUnitMerk').textContent = (unit.merk || 'Original OEM') + ' • ' + (unit.kategori || 'Telekomunikasi');
        document.getElementById('modalUnitCategory').textContent = (unit.kategori || 'RADIO').toUpperCase();
        document.getElementById('modalUnitPrice').innerHTML = 'Rp ' + Number(unit.harga_sewa).toLocaleString('id-ID') + ' <span class="fs-6 text-muted fw-normal">/ bulan</span>';

        const imgEl = document.getElementById('modalUnitImage');
        if (imgEl) {
            imgEl.src = unit.gambar_url || 'https://ui-avatars.com/api/?name=RF&background=eff6ff&color=2563eb&size=200';
        }

        const formEl = document.getElementById('modalFormSewa');
        if (formEl) {
            formEl.action = `/pelanggan/keranjang/tambah/${unit.id_unit}`;
        }

        const modalEl = document.getElementById('unitModal');
        if (modalEl && typeof bootstrap !== 'undefined') {
            new bootstrap.Modal(modalEl).show();
        }
    }

    function openPerpanjangModal(reqId, noRef, unitName) {
        const form = document.getElementById('formPerpanjangKontrak');
        if (form) {
            form.action = `/pelanggan/permintaan/${reqId}/perpanjang`;
        }
        document.getElementById('perpanjangNoRef').textContent = 'Referensi: ' + noRef;
        document.getElementById('perpanjangUnitName').textContent = unitName;
        openPopup('popupPerpanjang');
    }

    // Mouse drag / swipe support for desktop showcase slider
    (function () {
        const sliderEl = document.getElementById('clientShowcaseSlider');
        if (!sliderEl || typeof bootstrap === 'undefined') return;
        let startX = 0;
        let dragging = false;

        sliderEl.addEventListener('mousedown', (e) => {
            if (e.target.closest('a, button')) return;
            dragging = true;
            startX = e.clientX;
        });

        window.addEventListener('mouseup', (e) => {
            if (!dragging) return;
            dragging = false;
            const diff = e.clientX - startX;
            if (Math.abs(diff) > 45) {
                const instance = bootstrap.Carousel.getOrCreateInstance(sliderEl);
                if (diff < 0) instance.next();
                else instance.prev();
            }
        });
    })();
</script>
@endpush
