@extends('layouts.admin')

@push('styles')
<link rel="stylesheet" href="{{ asset('css/admin/pelanggan.css') }}?v={{ file_exists(public_path('css/admin/pelanggan.css')) ? substr(md5_file(public_path('css/admin/pelanggan.css')), 0, 10) : time() }}">
@endpush

@section('title', 'Kelola Data Pelanggan Korporat')

@section('content')
<div class="container-fluid px-0">
    <!-- Page Header -->
    <header class="d-flex flex-column flex-md-row justify-content-between align-items-md-center gap-3 pb-3 mb-4 border-bottom">
        <div>
            <h1 class="h4 fw-semibold mb-1">Data Pelanggan Korporat</h1>
            <p class="text-body-secondary small mb-0">Direktori mitra perusahaan (PT/CV), akun akses login portal klien, legalitas NPWP, dan kontak penanggung jawab (PIC).</p>
        </div>
        <div>
            <button type="button" class="btn btn-primary fw-semibold px-3 py-2 rounded-3 shadow-sm d-inline-flex align-items-center gap-2"
                    style="font-size: 0.875rem;" data-bs-toggle="modal" data-bs-target="#tambahPelangganModal">
                <i class="bi bi-plus-circle-fill"></i>
                <span>Tambah Mitra</span>
            </button>
        </div>
    </header>

    @if(session('created_account_credentials'))
    @php $cred = session('created_account_credentials'); @endphp
    <div class="alert alert-light border border-primary-subtle shadow-sm rounded-4 p-3 p-md-4 mb-4 alert-dismissible fade show" role="alert" style="background-color: #eff6ff;">
        <div class="d-flex flex-column flex-lg-row justify-content-between align-items-lg-center gap-3">
            <div class="d-flex align-items-start gap-3">
                <div class="rounded-3 bg-primary text-white d-flex align-items-center justify-content-center flex-shrink-0 shadow-sm" style="width: 44px; height: 44px;">
                    <i class="bi bi-key-fill fs-5"></i>
                </div>
                <div>
                    <div class="d-flex flex-wrap align-items-center gap-2 mb-1">
                        <h2 class="h6 fw-bold text-dark mb-0">
                            {{ !empty($cred['is_reset']) ? 'Password Baru Akun Portal Klien (By System)' : 'Kredensial Akun Portal Klien Berhasil Dibuat (By System)' }}
                        </h2>
                        <span class="badge bg-primary-subtle text-primary border border-primary-subtle rounded-pill" style="font-size: 0.7rem;">Simpan / Salin Sekarang</span>
                    </div>
                    <p class="small text-body-secondary mb-2">
                        Mitra: <strong class="text-dark" id="flashCredPerusahaan">{{ $cred['nama_perusahaan'] }}</strong> ({{ $cred['pic_nama'] }}). Password dienkripsi di database dan hanya ditampilkan sekali.
                    </p>
                    <div class="d-flex flex-wrap align-items-center gap-2">
                        <div class="d-inline-flex align-items-center gap-2 bg-white border rounded-3 px-2.5 py-1.5 small">
                            <span class="text-muted">Username:</span>
                            <code class="fw-bold text-dark" id="flashCredUsername">{{ $cred['username'] }}</code>
                            <button type="button" class="btn btn-sm btn-link text-primary p-0 text-decoration-none" onclick="copyElementText('flashCredUsername', this)" title="Salin Username">
                                <i class="bi bi-clipboard"></i>
                            </button>
                        </div>
                        <div class="d-inline-flex align-items-center gap-2 bg-white border rounded-3 px-2.5 py-1.5 small">
                            <span class="text-muted">Email:</span>
                            <code class="fw-bold text-dark" id="flashCredEmail">{{ $cred['email'] }}</code>
                            <button type="button" class="btn btn-sm btn-link text-primary p-0 text-decoration-none" onclick="copyElementText('flashCredEmail', this)" title="Salin Email">
                                <i class="bi bi-clipboard"></i>
                            </button>
                        </div>
                        <div class="d-inline-flex align-items-center gap-2 bg-white border border-primary border-opacity-50 rounded-3 px-2.5 py-1.5 small">
                            <span class="text-muted">Password:</span>
                            <code class="fw-bold text-primary fs-6" id="flashCredPassword">{{ $cred['password'] }}</code>
                            <button type="button" class="btn btn-sm btn-primary py-0.5 px-2 rounded-2 d-inline-flex align-items-center gap-1" onclick="copyElementText('flashCredPassword', this)" title="Salin Password">
                                <i class="bi bi-clipboard"></i>
                                <span>Salin Password</span>
                            </button>
                        </div>
                    </div>
                </div>
            </div>
            <div class="d-flex align-items-center gap-2 flex-shrink-0">
                <button type="button" class="btn btn-sm btn-outline-primary fw-semibold px-3 py-2 rounded-3 d-inline-flex align-items-center gap-1.5" onclick="copyAllFlashCredentials(this)">
                    <i class="bi bi-clipboard-check"></i>
                    <span>Salin Semua Kredensial</span>
                </button>
            </div>
        </div>
        <button type="button" class="btn-close shadow-none" data-bs-dismiss="alert" aria-label="Tutup"></button>
    </div>
    @endif

    <!-- 3 Metric Summary Cards -->
    <section aria-label="Ringkasan Pelanggan Korporat" class="row g-3 mb-4">
        <!-- 1. Total Mitra -->
        <div class="col-12 col-md-4">
            <a href="{{ route('admin.pelanggan.index') }}#sectionDaftarPelanggan" class="card h-100 kpi-card-blue-solid shadow-sm text-decoration-none">
                <div class="card-body p-4 d-flex flex-column justify-content-between">
                    <div class="d-flex justify-content-between align-items-start mb-3">
                        <span class="kpi-icon-blue-solid">
                            <i class="bi bi-buildings-fill"></i>
                        </span>
                        <span class="kpi-badge-blue-solid">
                            Terdaftar
                        </span>
                    </div>
                    <div>
                        <h2 class="small text-body-secondary fw-semibold mb-1">Total Mitra</h2>
                        <p class="h3 fw-bold text-dark mb-1">{{ number_format($totalPelanggan) }}</p>
                        <small class="text-secondary fw-medium d-inline-flex align-items-center" style="font-size: 0.75rem;">
                            <i class="bi bi-person-lines-fill me-1"></i>Direktori mitra terdaftar
                        </small>
                    </div>
                </div>
            </a>
        </div>

        <!-- 2. Mitra Aktif -->
        <div class="col-12 col-md-4">
            <a href="{{ route('admin.pelanggan.index', ['status' => 'Aktif']) }}#sectionDaftarPelanggan" class="card h-100 kpi-card-blue-solid shadow-sm text-decoration-none">
                <div class="card-body p-4 d-flex flex-column justify-content-between">
                    <div class="d-flex justify-content-between align-items-start mb-3">
                        <span class="kpi-icon-blue-solid">
                            <i class="bi bi-patch-check-fill"></i>
                        </span>
                        <span class="kpi-badge-blue-solid">
                            {{ $totalPelanggan > 0 ? round(($pelangganAktif / $totalPelanggan) * 100) : 0 }}% Aktif
                        </span>
                    </div>
                    <div>
                        <h2 class="small text-body-secondary fw-semibold mb-1">Mitra Aktif</h2>
                        <p class="h3 fw-bold text-dark mb-1">{{ number_format($pelangganAktif) }}</p>
                        <small class="text-secondary fw-medium d-inline-flex align-items-center" style="font-size: 0.75rem;">
                            <i class="bi bi-file-earmark-check me-1"></i>Kontrak sewa berjalan
                        </small>
                    </div>
                </div>
            </a>
        </div>

        <!-- 3. Tidak Aktif -->
        <div class="col-12 col-md-4">
            <a href="{{ route('admin.pelanggan.index', ['status' => 'Tidak Aktif']) }}#sectionDaftarPelanggan" class="card h-100 kpi-card-blue-solid shadow-sm text-decoration-none">
                <div class="card-body p-4 d-flex flex-column justify-content-between">
                    <div class="d-flex justify-content-between align-items-start mb-3">
                        <span class="kpi-icon-blue-solid">
                            <i class="bi bi-building-slash"></i>
                        </span>
                        <span class="kpi-badge-blue-solid">
                            Nonaktif
                        </span>
                    </div>
                    <div>
                        <h2 class="small text-body-secondary fw-semibold mb-1">Tidak Aktif</h2>
                        <p class="h3 fw-bold text-dark mb-1">{{ number_format($pelangganTidakAktif) }}</p>
                        <small class="text-secondary fw-medium d-inline-flex align-items-center" style="font-size: 0.75rem;">
                            <i class="bi bi-archive me-1"></i>Arsip / Kontrak berakhir
                        </small>
                    </div>
                </div>
            </a>
        </div>
    </section>

    <!-- Corporate Customers Table Card -->
    <section id="sectionDaftarPelanggan" aria-label="Daftar Mitra Korporat" class="card shadow-sm border rounded-3 overflow-hidden mb-4">
        <!-- Tabbed Card Header -->
        <header class="card-header bg-white p-3 border-bottom">
            <div class="d-flex flex-column flex-lg-row justify-content-between align-items-lg-center gap-3 pb-3 border-bottom">
                <div class="d-flex align-items-center gap-3">
                    <div class="kpi-icon-blue-solid flex-shrink-0" style="width: 40px; height: 40px; font-size: 1.15rem; border-radius: 10px;">
                        <i class="bi bi-buildings"></i>
                    </div>
                    <div>
                        <div class="d-flex align-items-center gap-2">
                            <h2 class="h6 fw-bold text-dark mb-0">Daftar Mitra Perusahaan</h2>
                            <span class="badge bg-primary text-white rounded-pill px-2 py-1 fw-semibold ms-1" style="font-size: 0.75rem;">
                                {{ number_format($pelanggan->total()) }} Mitra
                            </span>
                        </div>
                        <p class="text-body-secondary small mb-0 mt-0.5">Direktori perusahaan mitra B2B, kredensial akun portal klien, NPWP, dan kontak PIC.</p>
                    </div>
                </div>

                <!-- Search Form -->
                <form action="{{ route('admin.pelanggan.index') }}" method="GET" class="d-flex align-items-center gap-2">
                    <input type="hidden" name="status" value="{{ $currentFilter }}">
                    <div class="input-group input-group-sm" style="min-width: 240px;">
                        <span class="input-group-text bg-white border-end-0 text-body-secondary">
                            <i class="bi bi-search"></i>
                        </span>
                        <input type="text" name="search" class="form-control form-control-sm border-start-0 ps-0"
                               placeholder="Cari PT, user, PIC, email..." value="{{ $search }}" aria-label="Cari mitra">
                        @if($search)
                            <a href="{{ route('admin.pelanggan.index', ['status' => $currentFilter]) }}" class="btn btn-sm btn-outline-secondary border-start-0" title="Reset Pencarian">
                                <i class="bi bi-x"></i>
                            </a>
                        @endif
                    </div>
                </form>
            </div>

            <!-- Status Tabs -->
            <div class="pt-3 pb-1 d-flex align-items-center gap-2 flex-wrap">
                <span class="small fw-bold text-dark me-1 text-nowrap d-flex align-items-center" style="font-size: 0.78rem;">
                    <i class="bi bi-funnel-fill text-primary me-1.5"></i>Status Mitra:
                </span>
                <a href="{{ route('admin.pelanggan.index', ['status' => 'Semua', 'search' => $search]) }}"
                   class="category-tab-btn {{ $currentFilter === 'Semua' ? 'active' : '' }}">
                    <i class="bi bi-grid-fill"></i>
                    <span>Semua ({{ $totalPelanggan }})</span>
                </a>
                <a href="{{ route('admin.pelanggan.index', ['status' => 'Aktif', 'search' => $search]) }}"
                   class="category-tab-btn {{ $currentFilter === 'Aktif' ? 'active' : '' }}">
                    <i class="bi bi-check-circle-fill"></i>
                    <span>Aktif ({{ $pelangganAktif }})</span>
                </a>
                <a href="{{ route('admin.pelanggan.index', ['status' => 'Tidak Aktif', 'search' => $search]) }}"
                   class="category-tab-btn {{ $currentFilter === 'Tidak Aktif' ? 'active' : '' }}">
                    <i class="bi bi-x-circle-fill"></i>
                    <span>Tidak Aktif ({{ $pelangganTidakAktif }})</span>
                </a>
            </div>
        </header>

        <!-- Table with Spaced Floating Card Rows -->
        <div class="pelanggan-table-container">
            <table class="table pelanggan-table align-middle mb-0">
                <thead>
                    <tr>
                        <th class="ps-3" style="min-width: 220px;">Perusahaan &amp; NPWP</th>
                        <th style="min-width: 160px;">Penanggung Jawab (PIC)</th>
                        <th style="min-width: 190px;">Akun Portal Klien</th>
                        <th style="min-width: 170px;">Kontak PIC</th>
                        <th style="min-width: 180px;">Alamat Kantor</th>
                        <th class="text-center" style="min-width: 85px;">Kontrak</th>
                        <th style="min-width: 100px;">Status</th>
                        <th class="pe-3 text-end" style="min-width: 130px;">Aksi</th>
                    </tr>
                </thead>
                <tbody>
                    @php
                        $avatarThemes = [
                            ['bg' => '#eff6ff', 'text' => '#1d4ed8'],
                            ['bg' => '#eef2ff', 'text' => '#4338ca'],
                            ['bg' => '#fef3c7', 'text' => '#b45309'],
                            ['bg' => '#f0fdf4', 'text' => '#15803d'],
                            ['bg' => '#faf5ff', 'text' => '#7e22ce'],
                            ['bg' => '#fff7ed', 'text' => '#c2410c'],
                        ];
                    @endphp

                    @forelse($pelanggan as $p)
                        @php
                            $theme = $avatarThemes[$loop->index % count($avatarThemes)];
                            $cleanName = trim(preg_replace('/^(PT\.?|CV\.?|UD\.?)\s+/i', '', $p->nama_perusahaan));
                            $words = preg_split('/\s+/', $cleanName);
                            $inisial = count($words) >= 2
                                ? strtoupper(substr($words[0], 0, 1) . substr($words[1], 0, 1))
                                : strtoupper(substr($cleanName, 0, 2));

                            $userAcc = $p->userAccount ?? $p->user;
                        @endphp
                        <tr>
                            <!-- 1. Perusahaan & NPWP -->
                            <td class="ps-3" style="max-width: 255px;">
                                <div class="d-flex align-items-center gap-3 min-w-0">
                                    <div class="rounded-3 d-inline-flex align-items-center justify-content-center fw-bold flex-shrink-0 shadow-xs border"
                                         style="width: 42px; height: 42px; background-color: {{ $theme['bg'] }}; color: {{ $theme['text'] }}; border-color: rgba(37,99,235,0.15) !important; font-size: 0.9rem;">
                                        {{ $inisial }}
                                    </div>
                                    <div class="min-w-0 flex-grow-1" style="max-width: 195px; overflow: hidden;">
                                        <div class="fw-bold text-dark text-truncate" style="font-size: 0.88rem;" title="{{ $p->nama_perusahaan }}">
                                            {{ $p->nama_perusahaan }}
                                        </div>
                                        <div class="mt-1">
                                            <span class="badge bg-light text-secondary border font-monospace px-2 py-0.5 d-inline-block text-truncate align-bottom" style="font-size: 0.72rem; max-width: 100%;" title="{{ $p->npwp ?: 'NPWP Belum Diisi' }}">
                                                <i class="bi bi-card-text text-primary me-1"></i>{{ $p->npwp ?: 'NPWP Belum Diisi' }}
                                            </span>
                                        </div>
                                    </div>
                                </div>
                            </td>

                            <!-- 2. PIC -->
                            <td style="max-width: 175px;">
                                <div class="fw-bold text-dark text-truncate" style="font-size: 0.86rem; max-width: 165px;" title="{{ $p->pic_nama }}">
                                    <i class="bi bi-person-fill text-primary me-1"></i>{{ $p->pic_nama }}
                                </div>
                                <div class="text-body-secondary small mt-0.5 text-truncate" style="font-size: 0.74rem; max-width: 165px;" title="{{ $p->pic_jabatan ?: 'PIC Perusahaan' }}">
                                    {{ $p->pic_jabatan ?: 'PIC Perusahaan' }}
                                </div>
                            </td>

                            <!-- 3. Akun Portal Klien (User Account) -->
                            <td style="max-width: 200px;">
                                @if($userAcc)
                                    <div class="d-flex align-items-center gap-1.5 mb-1 min-w-0">
                                        <span class="badge bg-primary-subtle text-primary border border-primary-subtle rounded-pill px-2.5 py-1 font-monospace fw-semibold text-truncate" style="font-size: 0.75rem; max-width: 150px;" title="{{ '@' . $userAcc->username }}">
                                            <i class="bi bi-person-circle me-1"></i>{{ '@' . $userAcc->username }}
                                        </span>
                                        <span class="badge bg-success-subtle text-success border border-success-subtle rounded-pill px-1.5 py-0.5 flex-shrink-0" style="font-size: 0.68rem;" title="Akun Terhubung & Aktif">
                                            <i class="bi bi-check-circle-fill"></i>
                                        </span>
                                    </div>
                                    <div class="fw-medium text-dark text-truncate" style="font-size: 0.8rem; max-width: 185px;" title="{{ $userAcc->nama }}">
                                        {{ $userAcc->nama }}
                                    </div>
                                    <div class="text-body-secondary small text-truncate" style="font-size: 0.72rem; max-width: 185px;" title="{{ $userAcc->email }}">
                                        <i class="bi bi-envelope me-1 text-primary"></i>{{ $userAcc->email }}
                                    </div>
                                @else
                                    <div>
                                        <span class="badge bg-secondary-subtle text-secondary border border-secondary-subtle rounded-pill px-2 py-0.5" style="font-size: 0.72rem;">
                                            <i class="bi bi-person-x me-1"></i>Belum Ada Akun
                                        </span>
                                        <button type="button" class="btn btn-link btn-sm p-0 d-block mt-1 text-decoration-none text-primary fw-semibold" style="font-size: 0.74rem;"
                                                onclick="openModalBuatAkun({{ $p->id_pelanggan }}, '{{ addslashes($p->nama_perusahaan) }}', '{{ addslashes($p->pic_nama) }}', '{{ addslashes($p->pic_email) }}')">
                                            <i class="bi bi-person-plus-fill me-0.5"></i>Buatkan Akun
                                        </button>
                                    </div>
                                @endif
                            </td>

                            <!-- 4. Kontak -->
                            <td style="max-width: 195px;">
                                <div class="small min-w-0" style="max-width: 185px; overflow: hidden;">
                                    <a href="mailto:{{ $p->pic_email }}" class="d-flex align-items-center gap-1.5 text-decoration-none text-dark small mb-1 hover-primary min-w-0" title="{{ $p->pic_email }}">
                                        <i class="bi bi-envelope-at-fill text-primary flex-shrink-0"></i>
                                        <span class="text-truncate min-w-0">{{ $p->pic_email }}</span>
                                    </a>
                                    <a href="https://wa.me/{{ preg_replace('/[^0-9]/', '', $p->pic_telepon) }}" target="_blank" class="d-flex align-items-center gap-1.5 text-decoration-none text-success small fw-medium min-w-0" title="{{ $p->pic_telepon }}">
                                        <i class="bi bi-whatsapp flex-shrink-0"></i>
                                        <span class="text-truncate min-w-0">{{ $p->pic_telepon }}</span>
                                    </a>
                                </div>
                            </td>

                            <!-- 5. Alamat Kantor -->
                            <td style="max-width: 200px;">
                                <div class="small text-body-secondary d-flex align-items-center gap-1 min-w-0" style="max-width: 190px; overflow: hidden;" title="{{ $p->alamat_kantor }}">
                                    <i class="bi bi-geo-alt-fill text-danger flex-shrink-0"></i>
                                    <span class="text-truncate min-w-0">{{ $p->alamat_kantor ?: '-' }}</span>
                                </div>
                            </td>

                            <!-- 6. Kontrak Aktif -->
                            <td class="text-center">
                                @if(($p->kontrak_sewa_count ?? 0) > 0)
                                    <span class="badge bg-primary-subtle text-primary border border-primary-subtle rounded-pill px-2.5 py-1 fw-bold">
                                        <i class="bi bi-file-earmark-text-fill me-1"></i>{{ $p->kontrak_sewa_count }}
                                    </span>
                                @else
                                    <span class="badge bg-light text-secondary border rounded-pill px-2.5 py-1">0</span>
                                @endif
                            </td>

                            <!-- 7. Status Kemitraan -->
                            <td>
                                @if(strtolower($p->status_aktif) === 'aktif')
                                    <span class="badge bg-success-subtle text-success-emphasis border border-success-subtle rounded-pill px-2.5 py-1 fw-semibold d-inline-flex align-items-center gap-1 text-nowrap">
                                        <i class="bi bi-check-circle-fill text-success"></i>
                                        <span>Aktif</span>
                                    </span>
                                @else
                                    <span class="badge bg-danger-subtle text-danger-emphasis border border-danger-subtle rounded-pill px-2.5 py-1 fw-semibold d-inline-flex align-items-center gap-1 text-nowrap">
                                        <i class="bi bi-x-circle-fill text-danger"></i>
                                        <span>Tidak Aktif</span>
                                    </span>
                                @endif
                            </td>

                            <!-- 8. Aksi -->
                            <td class="pe-3 text-end text-nowrap">
                                <div class="d-inline-flex align-items-center gap-1.5">
                                    <button type="button" class="action-btn action-btn-detail"
                                            title="Lihat Profil Lengkap"
                                            onclick="openDetailPelanggan({{ json_encode($p) }}, '{{ $inisial }}', '{{ $theme['bg'] }}', '{{ $theme['text'] }}', {{ json_encode($userAcc) }})">
                                        <i class="bi bi-eye-fill"></i>
                                    </button>
                                    <button type="button" class="action-btn action-btn-edit"
                                            title="Edit Data Mitra"
                                            onclick="openEditPelanggan({{ json_encode($p) }}, {{ json_encode($userAcc) }})">
                                        <i class="bi bi-pencil-fill"></i>
                                    </button>
                                    <button type="button" class="action-btn action-btn-delete"
                                            title="Hapus Mitra & Akun Terkait"
                                            onclick="confirmDeletePelanggan({{ $p->id_pelanggan }}, '{{ addslashes($p->nama_perusahaan) }}', '{{ $userAcc ? '@' . $userAcc->username : 'Tidak ada' }}')">
                                        <i class="bi bi-trash-fill"></i>
                                    </button>
                                </div>
                            </td>
                        </tr>
                    @empty
                        <tr>
                            <td colspan="8" class="text-center py-5 text-body-secondary">
                                <i class="bi bi-buildings fs-2 d-block mb-2 opacity-50"></i>
                                <div class="fw-medium">Belum ada data pelanggan korporat yang sesuai kriteria pencarian.</div>
                            </td>
                        </tr>
                    @endforelse
                </tbody>
            </table>
        </div>

        <!-- Pagination Footer -->
        <footer class="card-footer bg-white border-top py-3 px-4">
            {{ $pelanggan->links('partials.admin-pagination') }}
        </footer>
    </section>

    @if(isset($unlinkedUsers) && $unlinkedUsers->isNotEmpty())
    <!-- Akun Pengguna Pelanggan Belum Tertaut Profil Perusahaan -->
    <section aria-label="Akun Pengguna Belum Tertaut" class="card shadow-sm border border-warning-subtle rounded-3 overflow-hidden mb-4">
        <header class="card-header bg-warning-subtle bg-opacity-50 p-3 border-bottom d-flex justify-content-between align-items-center flex-wrap gap-2">
            <div class="d-flex align-items-center gap-2">
                <i class="bi bi-person-exclamation text-warning-emphasis fs-5"></i>
                <div>
                    <h2 class="h6 fw-bold text-dark mb-0">Akun Pengguna Pelanggan Belum Tertaut Perusahaan ({{ $unlinkedUsers->count() }})</h2>
                    <p class="text-body-secondary small mb-0">Akun login dengan peran Pelanggan yang belum memiliki entitas perusahaan di tabel atas.</p>
                </div>
            </div>
        </header>
        <div class="tera-table-container">
            <table class="table tera-floating-table align-middle mb-0">
                <thead>
                    <tr>
                        <th class="ps-3">Username</th>
                        <th>Nama Lengkap</th>
                        <th>Email</th>
                        <th>Terdaftar</th>
                        <th class="pe-3 text-end">Aksi</th>
                    </tr>
                </thead>
                <tbody>
                    @foreach($unlinkedUsers as $uu)
                        <tr>
                            <td class="ps-3 font-monospace fw-semibold text-primary text-truncate" style="max-width: 170px;" title="{{ '@' . $uu->username }}">{{ '@' . $uu->username }}</td>
                            <td class="fw-medium text-dark text-truncate" style="max-width: 190px;" title="{{ $uu->nama }}">{{ $uu->nama }}</td>
                            <td class="small text-secondary text-truncate" style="max-width: 220px;" title="{{ $uu->email }}">{{ $uu->email }}</td>
                            <td class="small text-muted text-nowrap">{{ $uu->created_at ? $uu->created_at->format('d/m/Y H:i') : '-' }}</td>
                            <td class="pe-3 text-end text-nowrap">
                                <form action="{{ route('admin.pelanggan.destroy-user', $uu->id_user) }}" method="POST" class="d-inline"
                                      onsubmit="return confirm('Hapus permanen akun pengguna {{ '@' . addslashes($uu->username) }} ({{ addslashes($uu->email) }}) beserta seluruh data & sesi terkaitnya?');">
                                    @csrf
                                    @method('DELETE')
                                    <button type="submit" class="btn btn-sm btn-outline-danger rounded-pill px-3">
                                        <i class="bi bi-trash-fill me-1"></i> Hapus Akun
                                    </button>
                                </form>
                            </td>
                        </tr>
                    @endforeach
                </tbody>
            </table>
        </div>
    </section>
    @endif
</div>

<!-- MODAL 1: TAMBAH MITRA PERUSAHAAN -->
<div class="modal fade modal-modern" id="tambahPelangganModal" tabindex="-1" aria-labelledby="tambahPelangganModalLabel" aria-hidden="true">
    <div class="modal-dialog modal-dialog-centered modal-dialog-scrollable modal-lg">
        <div class="modal-content">
            <form action="{{ route('admin.pelanggan.store') }}" method="POST">
                @csrf
                <div class="modal-header d-flex align-items-center justify-content-between">
                    <div>
                        <h2 class="h5 fw-bold text-dark mb-0" id="tambahPelangganModalLabel">Tambah Mitra Korporat</h2>
                        <p class="text-body-secondary small mb-0 mt-1">Daftarkan perusahaan mitra, akun portal login klien, dan faktur B2B.</p>
                    </div>
                    <button type="button" class="btn-close shadow-none" data-bs-dismiss="modal" aria-label="Tutup"></button>
                </div>

                <div class="modal-body">
                    <!-- Section 1: Profil Legal Perusahaan -->
                    <div class="modal-form-section">
                        <div class="modal-section-title">
                            <span>Identitas &amp; Legalitas Badan Usaha</span>
                        </div>
                        <div class="row g-3">
                            <div class="col-12 col-md-7">
                                <label for="addNamaPerusahaan" class="form-label-modern">
                                    Nama Legal Perusahaan (PT/CV) <span class="text-danger">*</span>
                                </label>
                                <div class="input-group input-group-modern">
                                    <span class="input-group-text"><i class="bi bi-building"></i></span>
                                    <input type="text" name="nama_perusahaan" id="addNamaPerusahaan" class="form-control" required
                                           placeholder="PT Kalimantan Energi Prima" value="{{ old('nama_perusahaan') }}">
                                </div>
                            </div>

                            <div class="col-12 col-md-5">
                                <label for="addNpwp" class="form-label-modern">
                                    NPWP Badan Usaha
                                </label>
                                <div class="input-group input-group-modern">
                                    <span class="input-group-text"><i class="bi bi-card-heading"></i></span>
                                    <input type="text" name="npwp" id="addNpwp" class="form-control font-monospace"
                                           placeholder="01.234.567.8-901.000" value="{{ old('npwp') }}">
                                </div>
                            </div>
                        </div>
                    </div>

                    <!-- Section 2: Person In Charge (PIC) -->
                    <div class="modal-form-section">
                        <div class="modal-section-title">
                            <span>Penanggung Jawab (PIC) &amp; Kontak Resmi</span>
                        </div>
                        <div class="row g-3">
                            <div class="col-12 col-md-6">
                                <label for="addPicNama" class="form-label-modern">
                                    Nama Lengkap PIC <span class="text-danger">*</span>
                                </label>
                                <div class="input-group input-group-modern">
                                    <span class="input-group-text"><i class="bi bi-person"></i></span>
                                    <input type="text" name="pic_nama" id="addPicNama" class="form-control" required
                                           placeholder="Ir. Bambang Suryono" value="{{ old('pic_nama') }}" oninput="autoSuggestUsername(this.value)">
                                </div>
                            </div>

                            <div class="col-12 col-md-6">
                                <label for="addPicJabatan" class="form-label-modern">
                                    Jabatan PIC
                                </label>
                                <div class="input-group input-group-modern">
                                    <span class="input-group-text"><i class="bi bi-briefcase"></i></span>
                                    <input type="text" name="pic_jabatan" id="addPicJabatan" class="form-control"
                                           placeholder="Head of Procurement" value="{{ old('pic_jabatan') }}">
                                </div>
                            </div>

                            <div class="col-12 col-md-6">
                                <label for="addPicEmail" class="form-label-modern">
                                    Email Resmi Perusahaan <span class="text-danger">*</span>
                                </label>
                                <div class="input-group input-group-modern">
                                    <span class="input-group-text"><i class="bi bi-envelope-at"></i></span>
                                    <input type="email" name="pic_email" id="addPicEmail" class="form-control" required
                                           placeholder="procurement@perusahaan.co.id" value="{{ old('pic_email') }}">
                                </div>
                            </div>

                            <div class="col-12 col-md-6">
                                <label for="addPicTelepon" class="form-label-modern">
                                    No. Telepon / WhatsApp <span class="text-danger">*</span>
                                </label>
                                <div class="input-group input-group-modern">
                                    <span class="input-group-text text-success"><i class="bi bi-whatsapp"></i></span>
                                    <input type="text" name="pic_telepon" id="addPicTelepon" class="form-control" required
                                           placeholder="+62 811-5544-3321" value="{{ old('pic_telepon') }}">
                                </div>
                            </div>
                        </div>
                    </div>

                    <!-- Section 3: Akun Login Portal Klien (User Account) -->
                    <div class="modal-form-section">
                        <div class="modal-section-title d-flex justify-content-between align-items-center flex-wrap gap-2">
                            <span>Akun Login Portal Klien (Akses Pelanggan)</span>
                            <div class="form-check form-switch m-0">
                                <input class="form-check-input" type="checkbox" role="switch" id="addCreateAccountCheck" name="create_user_account" value="1" checked onchange="toggleAddAccountFields(this.checked)">
                                <label class="form-check-label small fw-semibold text-dark text-none" style="text-transform: none; letter-spacing: normal;" for="addCreateAccountCheck">Aktifkan Akun</label>
                            </div>
                        </div>
                        <div id="addAccountFieldsContainer" class="row g-3">
                            <div class="col-12" id="addUsernameWrapper">
                                <label for="addUserUsername" class="form-label-modern">
                                    Username Akun Login Portal
                                </label>
                                <div class="input-group input-group-modern">
                                    <span class="input-group-text"><i class="bi bi-person-badge"></i></span>
                                    <input type="text" name="user_username" id="addUserUsername" class="form-control font-monospace"
                                           placeholder="otomatis dibuat jika kosong" value="{{ old('user_username') }}">
                                </div>
                                <div class="form-text text-muted" style="font-size: 0.72rem;">Digunakan untuk login ke Portal Klien TERA.</div>
                            </div>

                            <div class="col-12" id="addPasswordBySystemWrapper">
                                <label for="addGeneratedPassword" class="form-label-modern d-flex align-items-center gap-2 flex-wrap">
                                    <span>Password Akun Login Portal</span>
                                    <span class="badge bg-primary-subtle text-primary border border-primary-subtle rounded-pill" style="font-size: 0.66rem;">Otomatis by System</span>
                                </label>
                                <div class="input-group input-group-modern">
                                    <span class="input-group-text"><i class="bi bi-shield-lock-fill text-primary"></i></span>
                                    <input type="text" name="generated_password" id="addGeneratedPassword" class="form-control font-monospace fw-semibold bg-light"
                                           readonly placeholder="Dibuat otomatis oleh sistem" value="{{ old('generated_password') }}">
                                    <button type="button" class="btn btn-outline-primary d-inline-flex align-items-center gap-1" onclick="copyPasswordField('addGeneratedPassword', this)" title="Salin Password">
                                        <i class="bi bi-clipboard"></i>
                                        <span>Salin</span>
                                    </button>
                                    <button type="button" class="btn btn-outline-secondary" onclick="regeneratePasswordField('addGeneratedPassword')" title="Generate Ulang Password">
                                        <i class="bi bi-arrow-clockwise"></i>
                                    </button>
                                </div>
                                <div class="form-text text-muted" style="font-size: 0.72rem;">Password dibuat otomatis oleh sistem (tidak perlu diketik manual). Klik tombol <strong>Salin</strong> untuk membagikan akses ke klien.</div>
                            </div>

                            @if(isset($availableUsers) && $availableUsers->count() > 0)
                            <div class="col-12">
                                <label for="addLinkUser" class="form-label-modern">
                                    Atau Tautkan ke Akun User Pelanggan yang Sudah Ada
                                </label>
                                <div class="input-group input-group-modern">
                                    <span class="input-group-text"><i class="bi bi-people"></i></span>
                                    <select name="link_id_user" id="addLinkUser" class="form-select" onchange="toggleAddLinkUser(this.value)">
                                        <option value="">-- Buat Akun Baru Secara Otomatis --</option>
                                        @foreach($availableUsers as $au)
                                            <option value="{{ $au->id_user }}">{{ $au->nama }} (@ {{ $au->username }} - {{ $au->email }})</option>
                                        @endforeach
                                    </select>
                                </div>
                            </div>
                            @endif
                        </div>
                    </div>

                    <!-- Section 4: Domisili & Operasional -->
                    <div class="modal-form-section">
                        <div class="modal-section-title">
                            <span>Domisili &amp; Operasional Kemitraan</span>
                        </div>
                        <div class="row g-3">
                            <div class="col-12">
                                <label for="addAlamatKantor" class="form-label-modern">
                                    Alamat Kantor Pusat
                                </label>
                                <div class="input-group input-group-modern">
                                    <span class="input-group-text align-items-start pt-2"><i class="bi bi-pin-map"></i></span>
                                    <textarea name="alamat_kantor" id="addAlamatKantor" class="form-control" rows="2"
                                              placeholder="Gedung, kavling, jalan, kota/provinsi...">{{ old('alamat_kantor') }}</textarea>
                                </div>
                            </div>

                            <div class="col-12 col-md-6">
                                <label for="addStatusAktif" class="form-label-modern">
                                    Status Kemitraan <span class="text-danger">*</span>
                                </label>
                                <div class="input-group input-group-modern">
                                    <span class="input-group-text"><i class="bi bi-check-circle"></i></span>
                                    <select name="status_aktif" id="addStatusAktif" class="form-select" required>
                                        <option value="Aktif" {{ old('status_aktif') == 'Aktif' ? 'selected' : '' }}>Aktif (Siap Transaksi)</option>
                                        <option value="Tidak Aktif" {{ old('status_aktif') == 'Tidak Aktif' ? 'selected' : '' }}>Tidak Aktif (Suspend)</option>
                                    </select>
                                </div>
                            </div>

                            <div class="col-12 col-md-6">
                                <label for="addCatatan" class="form-label-modern">
                                    Catatan Kemitraan
                                </label>
                                <div class="input-group input-group-modern">
                                    <span class="input-group-text"><i class="bi bi-sticky"></i></span>
                                    <input type="text" name="catatan" id="addCatatan" class="form-control"
                                           placeholder="Catatan tambahan (MOU, PIC teknis, dsb)..." value="{{ old('catatan') }}">
                                </div>
                            </div>
                        </div>
                    </div>
                </div>

                <div class="modal-footer d-flex align-items-center justify-content-between">
                    <button type="button" class="btn btn-sm btn-outline-secondary px-3" data-bs-dismiss="modal">
                        <i class="bi bi-x-lg me-1"></i>Batal
                    </button>
                    <button type="submit" class="btn btn-sm btn-primary px-3 d-inline-flex align-items-center gap-1.5 shadow-sm">
                        <i class="bi bi-check-lg"></i>
                        <span>Simpan Mitra</span>
                    </button>
                </div>
            </form>
        </div>
    </div>
</div>

<!-- MODAL 2: EDIT MITRA PERUSAHAAN -->
<div class="modal fade modal-modern" id="editPelangganModal" tabindex="-1" aria-labelledby="editPelangganModalLabel" aria-hidden="true">
    <div class="modal-dialog modal-dialog-centered modal-dialog-scrollable modal-lg">
        <div class="modal-content">
            <form id="editPelangganForm" method="POST">
                @csrf
                @method('PUT')
                <div class="modal-header d-flex align-items-center justify-content-between">
                    <div>
                        <h2 class="h5 fw-bold text-dark mb-0" id="editPelangganModalLabel">Edit Data Mitra &amp; Akun</h2>
                        <p class="text-body-secondary small mb-0 mt-1">Perbarui profil legalitas, akun portal, atau kontak PIC perusahaan.</p>
                    </div>
                    <button type="button" class="btn-close shadow-none" data-bs-dismiss="modal" aria-label="Tutup"></button>
                </div>

                <div class="modal-body">
                    <!-- Section 1: Profil Legal Perusahaan -->
                    <div class="modal-form-section">
                        <div class="modal-section-title">
                            <span>Identitas &amp; Legalitas Badan Usaha</span>
                        </div>
                        <div class="row g-3">
                            <div class="col-12 col-md-7">
                                <label for="editNamaPerusahaan" class="form-label-modern">
                                    Nama Legal Perusahaan <span class="text-danger">*</span>
                                </label>
                                <div class="input-group input-group-modern">
                                    <span class="input-group-text"><i class="bi bi-building"></i></span>
                                    <input type="text" name="nama_perusahaan" id="editNamaPerusahaan" class="form-control" required>
                                </div>
                            </div>

                            <div class="col-12 col-md-5">
                                <label for="editNpwp" class="form-label-modern">
                                    NPWP Badan Usaha
                                </label>
                                <div class="input-group input-group-modern">
                                    <span class="input-group-text"><i class="bi bi-card-heading"></i></span>
                                    <input type="text" name="npwp" id="editNpwp" class="form-control font-monospace">
                                </div>
                            </div>
                        </div>
                    </div>

                    <!-- Section 2: Person In Charge (PIC) -->
                    <div class="modal-form-section">
                        <div class="modal-section-title">
                            <span>Penanggung Jawab (PIC) &amp; Kontak Resmi</span>
                        </div>
                        <div class="row g-3">
                            <div class="col-12 col-md-6">
                                <label for="editPicNama" class="form-label-modern">
                                    Nama Lengkap PIC <span class="text-danger">*</span>
                                </label>
                                <div class="input-group input-group-modern">
                                    <span class="input-group-text"><i class="bi bi-person"></i></span>
                                    <input type="text" name="pic_nama" id="editPicNama" class="form-control" required>
                                </div>
                            </div>

                            <div class="col-12 col-md-6">
                                <label for="editPicJabatan" class="form-label-modern">
                                    Jabatan PIC
                                </label>
                                <div class="input-group input-group-modern">
                                    <span class="input-group-text"><i class="bi bi-briefcase"></i></span>
                                    <input type="text" name="pic_jabatan" id="editPicJabatan" class="form-control">
                                </div>
                            </div>

                            <div class="col-12 col-md-6">
                                <label for="editPicEmail" class="form-label-modern">
                                    Email Resmi Perusahaan <span class="text-danger">*</span>
                                </label>
                                <div class="input-group input-group-modern">
                                    <span class="input-group-text"><i class="bi bi-envelope-at"></i></span>
                                    <input type="email" name="pic_email" id="editPicEmail" class="form-control" required>
                                </div>
                            </div>

                            <div class="col-12 col-md-6">
                                <label for="editPicTelepon" class="form-label-modern">
                                    No. Telepon / WhatsApp <span class="text-danger">*</span>
                                </label>
                                <div class="input-group input-group-modern">
                                    <span class="input-group-text text-success"><i class="bi bi-whatsapp"></i></span>
                                    <input type="text" name="pic_telepon" id="editPicTelepon" class="form-control" required>
                                </div>
                            </div>
                        </div>
                    </div>

                    <!-- Section 3: Akun Login Portal Klien (User Account) -->
                    <div class="modal-form-section">
                        <div class="modal-section-title d-flex justify-content-between align-items-center flex-wrap gap-2">
                            <span>Akun Login Portal Klien (User Account)</span>
                            <div class="form-check form-switch m-0 d-none" id="editCreateAccountSwitchWrap">
                                <input class="form-check-input" type="checkbox" role="switch" id="editCreateAccountCheck" name="create_user_account" value="1" onchange="toggleEditAccountCreation()">
                                <label class="form-check-label small fw-semibold text-dark" style="text-transform: none; letter-spacing: normal;" for="editCreateAccountCheck">Buatkan Akun Baru</label>
                            </div>
                            <div class="form-check form-switch m-0 d-none" id="editResetPasswordSwitchWrap">
                                <input class="form-check-input" type="checkbox" role="switch" id="editResetPasswordCheck" name="reset_user_password" value="1" onchange="toggleEditPasswordReset()">
                                <label class="form-check-label small fw-semibold text-primary" style="text-transform: none; letter-spacing: normal;" for="editResetPasswordCheck">Reset Password (By System)</label>
                            </div>
                        </div>
                        <div class="row g-3">
                            <div class="col-12">
                                <label for="editUserUsername" class="form-label-modern">
                                    Username Akun Portal
                                </label>
                                <div class="input-group input-group-modern">
                                    <span class="input-group-text"><i class="bi bi-person-badge"></i></span>
                                    <input type="text" name="user_username" id="editUserUsername" class="form-control font-monospace"
                                           placeholder="Belum ada akun portal" oninput="onEditUsernameInput()">
                                </div>
                                <div class="form-text text-muted" style="font-size: 0.72rem;">Kosongkan jika tidak ingin membuat/mengubah username. Password digenerate otomatis oleh sistem saat pembuatan atau reset akun.</div>
                            </div>

                            <div class="col-12 d-none" id="editPasswordBySystemWrapper">
                                <label for="editGeneratedPassword" class="form-label-modern d-flex align-items-center justify-content-between gap-2 flex-wrap">
                                    <span class="d-inline-flex align-items-center gap-2">
                                        <span>Password Akun Login Portal</span>
                                        <span class="badge bg-primary-subtle text-primary border border-primary-subtle rounded-pill" style="font-size: 0.66rem;">Otomatis by System</span>
                                    </span>
                                    <span id="editPasswordDbBadge" class="badge bg-secondary-subtle text-secondary border rounded-pill d-none" style="font-size: 0.68rem;"></span>
                                </label>
                                <div class="input-group input-group-modern">
                                    <span class="input-group-text"><i class="bi bi-shield-lock-fill text-primary"></i></span>
                                    <input type="text" name="generated_password" id="editGeneratedPassword" class="form-control font-monospace fw-semibold bg-light"
                                           readonly placeholder="Dibuat otomatis oleh sistem">
                                    <button type="button" class="btn btn-outline-primary d-inline-flex align-items-center gap-1" onclick="copyPasswordField('editGeneratedPassword', this)" title="Salin Password">
                                        <i class="bi bi-clipboard"></i>
                                        <span>Salin</span>
                                    </button>
                                    <button type="button" class="btn btn-outline-secondary" id="btnEditRegeneratePwd" onclick="onEditRegeneratePasswordClick()" title="Generate Ulang & Simpan ke DB">
                                        <i class="bi bi-arrow-clockwise"></i>
                                    </button>
                                </div>
                                <div class="form-text text-muted" id="editPasswordStatusHint" style="font-size: 0.72rem;">Password dibuat otomatis oleh sistem dan langsung tersimpan ke database saat Reset Password diaktifkan.</div>
                            </div>

                            @if(isset($availableUsers) && $availableUsers->count() > 0)
                            <div class="col-12">
                                <label for="editLinkUser" class="form-label-modern">
                                    Tautkan / Alihkan ke Akun Pelanggan Tertentu
                                </label>
                                <div class="input-group input-group-modern">
                                    <span class="input-group-text"><i class="bi bi-people"></i></span>
                                    <select name="link_id_user" id="editLinkUser" class="form-select" onchange="toggleEditLinkUser(this.value)">
                                        <option value="">-- Pertahankan Akun Saat Ini / Buat Akun Baru --</option>
                                        @foreach($availableUsers as $au)
                                            <option value="{{ $au->id_user }}">{{ $au->nama }} (@ {{ $au->username }} - {{ $au->email }})</option>
                                        @endforeach
                                    </select>
                                </div>
                            </div>
                            @endif
                        </div>
                    </div>

                    <!-- Section 4: Domisili & Operasional -->
                    <div class="modal-form-section">
                        <div class="modal-section-title">
                            <span>Domisili &amp; Operasional Kemitraan</span>
                        </div>
                        <div class="row g-3">
                            <div class="col-12">
                                <label for="editAlamatKantor" class="form-label-modern">
                                    Alamat Kantor Pusat
                                </label>
                                <div class="input-group input-group-modern">
                                    <span class="input-group-text align-items-start pt-2"><i class="bi bi-pin-map"></i></span>
                                    <textarea name="alamat_kantor" id="editAlamatKantor" class="form-control" rows="2"></textarea>
                                </div>
                            </div>

                            <div class="col-12 col-md-6">
                                <label for="editStatusAktif" class="form-label-modern">
                                    Status Kemitraan <span class="text-danger">*</span>
                                </label>
                                <div class="input-group input-group-modern">
                                    <span class="input-group-text"><i class="bi bi-check-circle"></i></span>
                                    <select name="status_aktif" id="editStatusAktif" class="form-select" required>
                                        <option value="Aktif">Aktif (Siap Transaksi)</option>
                                        <option value="Tidak Aktif">Tidak Aktif (Suspend)</option>
                                    </select>
                                </div>
                            </div>

                            <div class="col-12 col-md-6">
                                <label for="editCatatan" class="form-label-modern">
                                    Catatan Kemitraan
                                </label>
                                <div class="input-group input-group-modern">
                                    <span class="input-group-text"><i class="bi bi-sticky"></i></span>
                                    <input type="text" name="catatan" id="editCatatan" class="form-control">
                                </div>
                            </div>
                        </div>
                    </div>
                </div>

                <div class="modal-footer d-flex align-items-center justify-content-between">
                    <button type="button" class="btn btn-sm btn-outline-secondary px-3" data-bs-dismiss="modal">
                        <i class="bi bi-x-lg me-1"></i>Batal
                    </button>
                    <button type="submit" class="btn btn-sm btn-primary px-3 d-inline-flex align-items-center gap-1.5 shadow-sm">
                        <i class="bi bi-check-lg"></i>
                        <span>Simpan Perubahan</span>
                    </button>
                </div>
            </form>
        </div>
    </div>
</div>

<!-- MODAL 3: DETAIL PROFIL MITRA -->
<div class="modal fade modal-modern" id="detailPelangganModal" tabindex="-1" aria-labelledby="detailPelangganModalLabel" aria-hidden="true">
    <div class="modal-dialog modal-dialog-centered modal-dialog-scrollable modal-lg">
        <div class="modal-content">
            <div class="modal-header d-flex align-items-center justify-content-between">
                <div class="d-flex align-items-center gap-3">
                    <div class="modal-header-icon bg-primary-subtle text-primary border border-primary-subtle">
                        <i class="bi bi-buildings fs-5"></i>
                    </div>
                    <div>
                        <h2 class="h5 fw-bold text-dark mb-0" id="detailPelangganModalLabel">Profil Mitra Korporat</h2>
                        <p class="text-body-secondary small mb-0">Informasi legalitas, akun portal klien, kontak PIC, dan riwayat kemitraan.</p>
                    </div>
                </div>
                <button type="button" class="btn-close shadow-none" data-bs-dismiss="modal" aria-label="Tutup"></button>
            </div>

            <div class="modal-body">
                <!-- 1. Hero Profile Card -->
                <div class="detail-profile-hero">
                    <div class="d-flex flex-column flex-sm-row align-items-sm-center justify-content-between gap-3">
                        <div class="d-flex align-items-center gap-3">
                            <div id="detailAvatar" class="rounded-3 d-flex align-items-center justify-content-center fw-bold flex-shrink-0 border shadow-xs"
                                 style="width: 58px; height: 58px; font-size: 1.35rem;">
                            </div>
                            <div class="min-w-0">
                                <h3 class="h5 fw-bold mb-1 text-dark text-truncate" id="detailNamaPerusahaan"></h3>
                                <div class="text-body-secondary small d-flex align-items-center gap-1.5" id="detailPicInfo"></div>
                            </div>
                        </div>
                        <div class="d-flex flex-wrap align-items-center gap-2">
                            <div id="detailStatusBadge"></div>
                            <div id="detailKontrakBadge"></div>
                        </div>
                    </div>
                </div>

                <!-- 2. Three Metric Quick Stats -->
                <div class="row g-2.5 mb-3">
                    <div class="col-12 col-md-4">
                        <div class="detail-metric-card h-100">
                            <div class="label"><i class="bi bi-card-text me-1 text-primary"></i>NPWP Badan Usaha</div>
                            <div class="value font-monospace" style="font-size: 0.88rem;" id="detailNpwp">-</div>
                        </div>
                    </div>
                    <div class="col-6 col-md-4">
                        <div class="detail-metric-card h-100">
                            <div class="label"><i class="bi bi-file-earmark-text me-1 text-primary"></i>Kontrak Berjalan</div>
                            <div class="value text-primary" id="detailKontrakCount">0 Kontrak</div>
                        </div>
                    </div>
                    <div class="col-6 col-md-4">
                        <div class="detail-metric-card h-100">
                            <div class="label"><i class="bi bi-shield-check me-1 text-primary"></i>Status Kerjasama</div>
                            <div class="value" id="detailStatusText">Aktif</div>
                        </div>
                    </div>
                </div>

                <!-- 3. Akun Login Portal Klien Card -->
                <div class="modal-form-section">
                    <div class="modal-section-title">
                        <i class="bi bi-shield-lock"></i>
                        <span>Akun Login Portal Klien (User Account)</span>
                    </div>
                    <div class="p-3 rounded-3 bg-light border d-flex flex-column flex-sm-row align-items-sm-center justify-content-between gap-3">
                        <div class="d-flex align-items-center gap-3">
                            <div class="rounded-circle bg-primary-subtle text-primary border border-primary-subtle d-flex align-items-center justify-content-center flex-shrink-0" style="width: 44px; height: 44px; font-size: 1.25rem;">
                                <i class="bi bi-person-fill"></i>
                            </div>
                            <div class="min-w-0">
                                <div class="fw-bold text-dark font-monospace" id="detailUserUsername">@ -</div>
                                <div class="text-body-secondary small text-truncate" id="detailUserEmail">-</div>
                            </div>
                        </div>
                        <div id="detailUserStatusBadge" class="flex-shrink-0">
                            <span class="badge bg-secondary-subtle text-secondary border">Belum Terhubung</span>
                        </div>
                    </div>
                </div>

                <!-- 4. Direct Communication Channels -->
                <div class="modal-form-section">
                    <div class="modal-section-title">
                        <i class="bi bi-chat-square-text"></i>
                        <span>Saluran Komunikasi Langsung PIC</span>
                    </div>
                    <div class="row g-2.5">
                        <div class="col-12 col-sm-6">
                            <div class="detail-contact-card">
                                <div class="min-w-0">
                                    <div class="text-body-secondary" style="font-size: 0.72rem; font-weight: 600; text-transform: uppercase;">Email Resmi</div>
                                    <div class="fw-semibold text-dark text-truncate small mt-0.5" id="detailEmail">-</div>
                                </div>
                                <a id="detailEmailBtn" href="#" class="btn btn-sm btn-outline-primary d-inline-flex align-items-center gap-1.5 flex-shrink-0" title="Kirim Email Langsung">
                                    <i class="bi bi-envelope-fill"></i>
                                    <span class="d-none d-md-inline">Email</span>
                                </a>
                            </div>
                        </div>

                        <div class="col-12 col-sm-6">
                            <div class="detail-contact-card">
                                <div class="min-w-0">
                                    <div class="text-body-secondary" style="font-size: 0.72rem; font-weight: 600; text-transform: uppercase;">WhatsApp / Telepon</div>
                                    <div class="fw-semibold text-dark text-truncate small mt-0.5" id="detailTelepon">-</div>
                                </div>
                                <a id="detailWaBtn" href="#" target="_blank" class="btn btn-sm btn-success d-inline-flex align-items-center gap-1.5 flex-shrink-0 shadow-xs" title="Chat WhatsApp Langsung">
                                    <i class="bi bi-whatsapp"></i>
                                    <span class="d-none d-md-inline">Chat WA</span>
                                </a>
                            </div>
                        </div>
                    </div>
                </div>

                <!-- 5. Domisili Kantor & Catatan Internal -->
                <div class="modal-form-section">
                    <div class="modal-section-title">
                        <i class="bi bi-geo-alt"></i>
                        <span>Domisili Kantor &amp; Catatan Internal</span>
                    </div>
                    <div class="row g-3 small">
                        <div class="col-12">
                            <div class="d-flex align-items-start gap-2 p-2.5 rounded-3 bg-light border">
                                <i class="bi bi-geo-alt-fill text-danger flex-shrink-0 mt-0.5 fs-6"></i>
                                <div>
                                    <span class="fw-semibold text-dark d-block mb-0.5">Alamat Kantor Pusat:</span>
                                    <span class="text-body-secondary" id="detailAlamat">-</span>
                                </div>
                            </div>
                        </div>

                        <div class="col-12">
                            <div class="d-flex align-items-start gap-2 p-2.5 rounded-3 bg-light border">
                                <i class="bi bi-chat-left-text-fill text-primary flex-shrink-0 mt-0.5 fs-6"></i>
                                <div>
                                    <span class="fw-semibold text-dark d-block mb-0.5">Catatan Khusus Kemitraan:</span>
                                    <span class="text-body-secondary" id="detailCatatan">-</span>
                                </div>
                            </div>
                        </div>
                    </div>
                </div>
            </div>

            <div class="modal-footer d-flex align-items-center justify-content-between">
                <button type="button" class="btn btn-sm btn-outline-secondary px-3" data-bs-dismiss="modal">
                    Tutup
                </button>
                <button type="button" class="btn btn-sm btn-primary px-3 d-inline-flex align-items-center gap-1.5 shadow-sm" onclick="editFromDetail()">
                    <i class="bi bi-pencil-square"></i>
                    <span>Edit Mitra Ini</span>
                </button>
            </div>
        </div>
    </div>
</div>

<!-- MODAL 4: BUAT AKUN PORTAL INSTAN -->
<div class="modal fade modal-modern" id="buatAkunModal" tabindex="-1" aria-labelledby="buatAkunModalLabel" aria-hidden="true">
    <div class="modal-dialog modal-dialog-centered">
        <div class="modal-content">
            <form id="buatAkunForm" method="POST">
                @csrf
                <div class="modal-header d-flex align-items-center justify-content-between">
                    <div>
                        <h2 class="h5 fw-bold text-dark mb-0" id="buatAkunModalLabel">Buat Akun Portal Klien</h2>
                        <p class="text-body-secondary small mb-0 mt-1" id="buatAkunPerusahaanNama"></p>
                    </div>
                    <button type="button" class="btn-close shadow-none" data-bs-dismiss="modal" aria-label="Tutup"></button>
                </div>
                <div class="modal-body">
                    <div class="alert alert-info py-2 px-3 small border-0 rounded-3 mb-3 d-flex align-items-center gap-2">
                        <i class="bi bi-info-circle-fill fs-5 flex-shrink-0 text-primary"></i>
                        <div>Akun login akan dibuat dan terhubung ke profil mitra ini untuk login ke Portal Klien TERA.</div>
                    </div>
                    <div class="mb-3">
                        <label class="form-label-modern">Username Login Portal</label>
                        <input type="text" name="username" id="instantUsername" class="form-control font-monospace" placeholder="otomatis digenerate jika kosong">
                        <div class="form-text text-muted" style="font-size: 0.72rem;">Username akun portal klien yang digunakan untuk masuk ke sistem.</div>
                    </div>
                    <div class="mb-2">
                        <label for="instantGeneratedPassword" class="form-label-modern d-flex align-items-center gap-2 flex-wrap">
                            <span>Password Login Portal</span>
                            <span class="badge bg-primary-subtle text-primary border border-primary-subtle rounded-pill" style="font-size: 0.66rem;">Otomatis by System</span>
                        </label>
                        <div class="input-group input-group-modern">
                            <span class="input-group-text"><i class="bi bi-shield-lock-fill text-primary"></i></span>
                            <input type="text" name="generated_password" id="instantGeneratedPassword" class="form-control font-monospace fw-semibold bg-light"
                                   readonly placeholder="Dibuat otomatis oleh sistem">
                            <button type="button" class="btn btn-outline-primary d-inline-flex align-items-center gap-1" onclick="copyPasswordField('instantGeneratedPassword', this)" title="Salin Password">
                                <i class="bi bi-clipboard"></i>
                                <span>Salin</span>
                            </button>
                            <button type="button" class="btn btn-outline-secondary" onclick="regeneratePasswordField('instantGeneratedPassword')" title="Generate Ulang Password">
                                <i class="bi bi-arrow-clockwise"></i>
                            </button>
                        </div>
                        <div class="form-text text-muted" style="font-size: 0.72rem;">Password dibuat otomatis oleh sistem. Klik tombol <strong>Salin</strong> untuk menyalin password ini.</div>
                    </div>
                </div>
                <div class="modal-footer d-flex justify-content-between">
                    <button type="button" class="btn btn-sm btn-outline-secondary px-3" data-bs-dismiss="modal">Batal</button>
                    <button type="submit" class="btn btn-sm btn-primary px-3 shadow-sm d-inline-flex align-items-center gap-1.5">
                        <i class="bi bi-check-lg"></i>
                        <span>Buat &amp; Tautkan Akun</span>
                    </button>
                </div>
            </form>
        </div>
    </div>
</div>
@endsection

@push('scripts')
<script>
let currentDetailPelanggan = null;
let currentDetailUser = null;
let currentEditHasUser = false;
let currentEditPelangganId = null;
let isResettingPasswordAjax = false;

/**
 * Generate password kuat otomatis oleh sistem (tanpa karakter ambigu).
 */
function generateSystemPasswordClient(randomLen = 8) {
    const upper = 'ABCDEFGHJKLMNPQRSTUVWXYZ';
    const lower = 'abcdefghjkmnpqrstuvwxyz';
    const digits = '23456789';
    const symbols = '@#$%&*';
    const all = upper + lower + digits + symbols;

    const getRandInt = (max) => {
        if (window.crypto && window.crypto.getRandomValues) {
            const arr = new Uint32Array(1);
            window.crypto.getRandomValues(arr);
            return arr[0] % max;
        }
        return Math.floor(Math.random() * max);
    };

    const chars = [
        upper[getRandInt(upper.length)],
        lower[getRandInt(lower.length)],
        digits[getRandInt(digits.length)],
        symbols[getRandInt(symbols.length)],
    ];

    const targetLen = Math.max(8, randomLen);
    for (let i = 4; i < targetLen; i++) {
        chars.push(all[getRandInt(all.length)]);
    }

    for (let i = chars.length - 1; i > 0; i--) {
        const j = getRandInt(i + 1);
        [chars[i], chars[j]] = [chars[j], chars[i]];
    }

    return 'Tera-' + chars.join('');
}

function regeneratePasswordField(inputId) {
    const el = document.getElementById(inputId);
    if (el) {
        el.value = generateSystemPasswordClient();
    }
}

function showCopiedButtonFeedback(btnEl, copiedLabel = 'Tersalin!') {
    if (!btnEl) return;
    if (!btnEl.dataset.origHtml) {
        btnEl.dataset.origHtml = btnEl.innerHTML;
    }
    const hadOutlinePrimary = btnEl.classList.contains('btn-outline-primary');
    const hadPrimary = btnEl.classList.contains('btn-primary');
    const hadLink = btnEl.classList.contains('btn-link');

    if (hadOutlinePrimary) {
        btnEl.classList.remove('btn-outline-primary');
        btnEl.classList.add('btn-success');
    } else if (hadPrimary) {
        btnEl.classList.remove('btn-primary');
        btnEl.classList.add('btn-success');
    } else if (hadLink) {
        btnEl.classList.remove('text-primary');
        btnEl.classList.add('text-success');
    }

    btnEl.innerHTML = hadLink
        ? '<i class="bi bi-check2-circle"></i>'
        : `<i class="bi bi-check2"></i> <span>${copiedLabel}</span>`;

    clearTimeout(btnEl._copyTimer);
    btnEl._copyTimer = setTimeout(() => {
        btnEl.innerHTML = btnEl.dataset.origHtml;
        if (hadOutlinePrimary) {
            btnEl.classList.remove('btn-success');
            btnEl.classList.add('btn-outline-primary');
        } else if (hadPrimary) {
            btnEl.classList.remove('btn-success');
            btnEl.classList.add('btn-primary');
        } else if (hadLink) {
            btnEl.classList.remove('text-success');
            btnEl.classList.add('text-primary');
        }
    }, 1800);
}

function copyTextToClipboard(text, btnEl, copiedLabel = 'Tersalin!') {
    if (!text) return;

    const fallbackCopy = () => {
        const ta = document.createElement('textarea');
        ta.value = text;
        ta.setAttribute('readonly', '');
        ta.style.position = 'fixed';
        ta.style.opacity = '0';
        ta.style.left = '-9999px';
        document.body.appendChild(ta);
        ta.select();
        try {
            document.execCommand('copy');
            showCopiedButtonFeedback(btnEl, copiedLabel);
        } catch (e) {
            window.prompt('Salin teks berikut (Ctrl+C):', text);
        } finally {
            document.body.removeChild(ta);
        }
    };

    if (navigator.clipboard && window.isSecureContext) {
        navigator.clipboard.writeText(text)
            .then(() => showCopiedButtonFeedback(btnEl, copiedLabel))
            .catch(fallbackCopy);
    } else {
        fallbackCopy();
    }
}

function copyPasswordField(inputId, btnEl) {
    const input = document.getElementById(inputId);
    if (!input) return;
    if (!input.value) {
        input.value = generateSystemPasswordClient();
    }
    copyTextToClipboard(input.value, btnEl, 'Tersalin!');
}

function copyElementText(elId, btnEl) {
    const el = document.getElementById(elId);
    if (!el) return;
    copyTextToClipboard((el.textContent || '').trim(), btnEl, 'Tersalin!');
}

function copyAllFlashCredentials(btnEl) {
    const perusahaan = (document.getElementById('flashCredPerusahaan')?.textContent || '').trim();
    const username = (document.getElementById('flashCredUsername')?.textContent || '').trim();
    const email = (document.getElementById('flashCredEmail')?.textContent || '').trim();
    const password = (document.getElementById('flashCredPassword')?.textContent || '').trim();
    const loginUrl = window.location.origin + '/login';

    const payload = [
        `Akun Login Portal Klien TERA`,
        `Perusahaan : ${perusahaan}`,
        `Username   : ${username}`,
        `Email      : ${email}`,
        `Password   : ${password}`,
        `URL Login  : ${loginUrl}`,
    ].join('\n');

    copyTextToClipboard(payload, btnEl, 'Semua Tersalin!');
}

function toggleAddAccountFields(checked) {
    const el = document.getElementById('addAccountFieldsContainer');
    if (el) {
        el.style.display = checked ? 'flex' : 'none';
    }
    const pwdInput = document.getElementById('addGeneratedPassword');
    if (checked && pwdInput && !pwdInput.value) {
        pwdInput.value = generateSystemPasswordClient();
    }
}

function toggleAddLinkUser(selectedUserId) {
    const pwdWrap = document.getElementById('addPasswordBySystemWrapper');
    const userWrap = document.getElementById('addUsernameWrapper');
    const isLinkingExisting = Boolean(selectedUserId);

    if (pwdWrap) {
        pwdWrap.classList.toggle('d-none', isLinkingExisting);
    }
    if (userWrap) {
        userWrap.classList.toggle('d-none', isLinkingExisting);
    }
    if (!isLinkingExisting) {
        const pwdInput = document.getElementById('addGeneratedPassword');
        if (pwdInput && !pwdInput.value) {
            pwdInput.value = generateSystemPasswordClient();
        }
    }
}

function setEditPasswordStatus(state, message) {
    const badge = document.getElementById('editPasswordDbBadge');
    const hint = document.getElementById('editPasswordStatusHint');

    if (badge) {
        badge.classList.remove('d-none', 'bg-secondary-subtle', 'text-secondary', 'bg-primary-subtle', 'text-primary', 'bg-success-subtle', 'text-success', 'bg-danger-subtle', 'text-danger', 'border-success-subtle', 'border-danger-subtle', 'border-primary-subtle');
        if (state === 'saving') {
            badge.classList.add('bg-primary-subtle', 'text-primary', 'border-primary-subtle');
            badge.innerHTML = '<span class="spinner-border spinner-border-sm me-1" style="width:0.65rem;height:0.65rem;"></span>Menyimpan ke DB...';
        } else if (state === 'saved') {
            badge.classList.add('bg-success-subtle', 'text-success', 'border-success-subtle');
            badge.innerHTML = '<i class="bi bi-database-check me-1"></i>Tersimpan ke DB';
        } else if (state === 'error') {
            badge.classList.add('bg-danger-subtle', 'text-danger', 'border-danger-subtle');
            badge.innerHTML = '<i class="bi bi-exclamation-triangle-fill me-1"></i>Gagal Simpan DB';
        } else if (state === 'pending') {
            badge.classList.add('bg-secondary-subtle', 'text-secondary');
            badge.innerHTML = '<i class="bi bi-clock me-1"></i>Akan disimpan saat Simpan';
        } else {
            badge.classList.add('d-none');
        }
    }

    if (hint && message) {
        hint.innerHTML = message;
    }
}

async function persistEditResetPasswordToDb(passwordCandidate) {
    if (!currentEditPelangganId || isResettingPasswordAjax) return;

    const pwdInput = document.getElementById('editGeneratedPassword');
    const regenBtn = document.getElementById('btnEditRegeneratePwd');
    const linkSelect = document.getElementById('editLinkUser');
    const csrf = document.querySelector('meta[name="csrf-token"]')?.getAttribute('content') || '';

    isResettingPasswordAjax = true;
    if (regenBtn) regenBtn.disabled = true;
    setEditPasswordStatus('saving', '<span class="text-primary">Sedang menyimpan password baru ke tabel <code>users</code> di database...</span>');

    try {
        const res = await fetch(`/admin/pelanggan/${currentEditPelangganId}/reset-password`, {
            method: 'POST',
            headers: {
                'Content-Type': 'application/json',
                'Accept': 'application/json',
                'X-CSRF-TOKEN': csrf,
                'X-Requested-With': 'XMLHttpRequest',
            },
            body: JSON.stringify({
                generated_password: passwordCandidate || '',
                link_id_user: linkSelect && linkSelect.value ? linkSelect.value : null,
            }),
        });

        const data = await res.json().catch(() => ({}));
        if (!res.ok || !data.success || !data.credentials) {
            throw new Error(data.message || 'Gagal menyimpan password baru ke database.');
        }

        if (pwdInput) {
            pwdInput.value = data.credentials.password;
        }
        const timeStr = data.credentials.updated_at || new Date().toLocaleTimeString('id-ID');
        setEditPasswordStatus(
            'saved',
            `<span class="text-success fw-medium"><i class="bi bi-check-circle-fill me-1"></i>Password baru untuk <strong>@${data.credentials.username}</strong> sudah <strong>tersimpan ke database</strong> (${timeStr}) dan siap langsung digunakan login.</span>`
        );
    } catch (err) {
        setEditPasswordStatus(
            'error',
            `<span class="text-danger"><i class="bi bi-exclamation-circle-fill me-1"></i>${err.message || 'Gagal menyimpan ke DB.'} Klik tombol <i class="bi bi-arrow-clockwise"></i> atau <strong>Simpan Perubahan</strong> untuk mencoba lagi.</span>`
        );
    } finally {
        isResettingPasswordAjax = false;
        if (regenBtn) regenBtn.disabled = false;
    }
}

function onEditRegeneratePasswordClick() {
    const newPwd = generateSystemPasswordClient();
    const pwdInput = document.getElementById('editGeneratedPassword');
    if (pwdInput) {
        pwdInput.value = newPwd;
    }
    const resetCheck = document.getElementById('editResetPasswordCheck');
    if (currentEditHasUser && resetCheck && resetCheck.checked) {
        persistEditResetPasswordToDb(newPwd);
    }
}

function toggleEditPasswordReset() {
    const resetCheck = document.getElementById('editResetPasswordCheck');
    const pwdWrap = document.getElementById('editPasswordBySystemWrapper');
    const pwdInput = document.getElementById('editGeneratedPassword');
    const shouldShow = Boolean(resetCheck && resetCheck.checked);

    if (pwdWrap) {
        pwdWrap.classList.toggle('d-none', !shouldShow);
    }
    if (shouldShow && pwdInput) {
        const freshPwd = generateSystemPasswordClient();
        pwdInput.value = freshPwd;
        persistEditResetPasswordToDb(freshPwd);
    } else {
        if (pwdInput) pwdInput.value = '';
        setEditPasswordStatus('hidden', 'Password dibuat otomatis oleh sistem dan langsung tersimpan ke database saat Reset Password diaktifkan.');
    }
}

function toggleEditAccountCreation() {
    const createCheck = document.getElementById('editCreateAccountCheck');
    const pwdWrap = document.getElementById('editPasswordBySystemWrapper');
    const pwdInput = document.getElementById('editGeneratedPassword');
    const usernameInput = document.getElementById('editUserUsername');
    const linkSelect = document.getElementById('editLinkUser');
    const isLinking = Boolean(linkSelect && linkSelect.value);
    const shouldCreate = !currentEditHasUser && !isLinking && Boolean(
        (createCheck && createCheck.checked) || (usernameInput && usernameInput.value.trim() !== '')
    );

    if (pwdWrap) {
        pwdWrap.classList.toggle('d-none', !shouldCreate);
    }
    if (shouldCreate && pwdInput) {
        if (!pwdInput.value) {
            pwdInput.value = generateSystemPasswordClient();
        }
        setEditPasswordStatus('pending', 'Password dibuat otomatis oleh sistem dan akan tersimpan ke database saat Anda klik <strong>Simpan Perubahan</strong>.');
    } else {
        setEditPasswordStatus('hidden', '');
    }
}

function onEditUsernameInput() {
    if (!currentEditHasUser) {
        const createCheck = document.getElementById('editCreateAccountCheck');
        const usernameInput = document.getElementById('editUserUsername');
        if (createCheck && usernameInput && usernameInput.value.trim() !== '') {
            createCheck.checked = true;
        }
        toggleEditAccountCreation();
    }
}

function toggleEditLinkUser(selectedUserId) {
    if (!currentEditHasUser) {
        toggleEditAccountCreation();
    } else if (selectedUserId) {
        const resetCheck = document.getElementById('editResetPasswordCheck');
        if (resetCheck) {
            toggleEditPasswordReset();
        }
    }
}

function autoSuggestUsername(picName) {
    const usernameInput = document.getElementById('addUserUsername');
    if (usernameInput && (!usernameInput.value || usernameInput.dataset.autoGenerated === 'true')) {
        const clean = picName.toLowerCase().replace(/[^a-z0-9]/g, '').slice(0, 12);
        if (clean) {
            usernameInput.value = clean + Math.floor(10 + Math.random() * 90);
            usernameInput.dataset.autoGenerated = 'true';
        }
    }
}

function openModalBuatAkun(id, namaPt, picNama, picEmail) {
    document.getElementById('buatAkunForm').action = `/admin/pelanggan/${id}/buat-akun`;
    document.getElementById('buatAkunPerusahaanNama').textContent = `${namaPt} • ${picNama}`;

    const clean = (picNama || namaPt).toLowerCase().replace(/[^a-z0-9]/g, '').slice(0, 12);
    document.getElementById('instantUsername').value = clean + Math.floor(10 + Math.random() * 90);
    document.getElementById('instantGeneratedPassword').value = generateSystemPasswordClient();

    new bootstrap.Modal(document.getElementById('buatAkunModal')).show();
}

function openEditPelanggan(p, userAcc) {
    document.getElementById('editNamaPerusahaan').value = p.nama_perusahaan || '';
    document.getElementById('editNpwp').value = p.npwp || '';
    document.getElementById('editPicNama').value = p.pic_nama || '';
    document.getElementById('editPicJabatan').value = p.pic_jabatan || '';
    document.getElementById('editPicEmail').value = p.pic_email || '';
    document.getElementById('editPicTelepon').value = p.pic_telepon || '';
    document.getElementById('editAlamatKantor').value = p.alamat_kantor || '';
    document.getElementById('editStatusAktif').value = p.status_aktif || 'Aktif';
    document.getElementById('editCatatan').value = p.catatan || '';

    const resolvedUser = userAcc || p.user || p.user_account;
    currentEditHasUser = Boolean(resolvedUser);
    currentEditPelangganId = p.id_pelanggan;

    if (document.getElementById('editUserUsername')) {
        document.getElementById('editUserUsername').value = resolvedUser ? resolvedUser.username : '';
    }
    if (document.getElementById('editLinkUser')) {
        document.getElementById('editLinkUser').value = p.id_user || (resolvedUser ? resolvedUser.id_user : '');
    }

    const createWrap = document.getElementById('editCreateAccountSwitchWrap');
    const createCheck = document.getElementById('editCreateAccountCheck');
    const resetWrap = document.getElementById('editResetPasswordSwitchWrap');
    const resetCheck = document.getElementById('editResetPasswordCheck');
    const pwdWrap = document.getElementById('editPasswordBySystemWrapper');
    const pwdInput = document.getElementById('editGeneratedPassword');

    if (createCheck) createCheck.checked = false;
    if (resetCheck) resetCheck.checked = false;
    if (pwdInput) pwdInput.value = '';
    if (pwdWrap) pwdWrap.classList.add('d-none');
    setEditPasswordStatus('hidden', 'Password dibuat otomatis oleh sistem dan langsung tersimpan ke database saat Reset Password diaktifkan.');

    if (currentEditHasUser) {
        if (createWrap) createWrap.classList.add('d-none');
        if (resetWrap) resetWrap.classList.remove('d-none');
    } else {
        if (createWrap) createWrap.classList.remove('d-none');
        if (resetWrap) resetWrap.classList.add('d-none');
    }

    document.getElementById('editPelangganForm').action = `/admin/pelanggan/${p.id_pelanggan}`;
    new bootstrap.Modal(document.getElementById('editPelangganModal')).show();
}

document.addEventListener('DOMContentLoaded', function () {
    const addModalEl = document.getElementById('tambahPelangganModal');
    const addPwdInput = document.getElementById('addGeneratedPassword');
    if (addPwdInput && !addPwdInput.value) {
        addPwdInput.value = generateSystemPasswordClient();
    }
    if (addModalEl) {
        addModalEl.addEventListener('show.bs.modal', function () {
            const pwdInput = document.getElementById('addGeneratedPassword');
            if (pwdInput) {
                pwdInput.value = generateSystemPasswordClient();
            }
            const linkSel = document.getElementById('addLinkUser');
            if (linkSel) {
                toggleAddLinkUser(linkSel.value);
            }
        });
    }
});

function openDetailPelanggan(p, inisial, bg, text, userAcc) {
    currentDetailPelanggan = p;
    const resolvedUser = userAcc || p.user || p.user_account;
    currentDetailUser = resolvedUser;

    document.getElementById('detailNamaPerusahaan').textContent = p.nama_perusahaan || '-';
    document.getElementById('detailPicInfo').innerHTML = `<i class="bi bi-person-fill text-primary"></i> <span class="fw-medium text-dark">${p.pic_nama || '-'}</span> <span class="text-body-secondary">(${p.pic_jabatan || 'PIC Perusahaan'})</span>`;
    document.getElementById('detailEmail').textContent = p.pic_email || '-';
    document.getElementById('detailTelepon').textContent = p.pic_telepon || '-';
    document.getElementById('detailNpwp').textContent = p.npwp || 'Belum Dilengkapi';
    document.getElementById('detailAlamat').textContent = p.alamat_kantor || 'Belum ada data alamat kantor pusat.';
    document.getElementById('detailCatatan').textContent = p.catatan || 'Tidak ada catatan khusus.';

    // Email link
    const emailBtn = document.getElementById('detailEmailBtn');
    if (emailBtn) {
        if (p.pic_email) {
            emailBtn.href = `mailto:${p.pic_email}`;
            emailBtn.classList.remove('disabled');
        } else {
            emailBtn.href = '#';
            emailBtn.classList.add('disabled');
        }
    }

    // WhatsApp link
    const waBtn = document.getElementById('detailWaBtn');
    if (waBtn) {
        if (p.pic_telepon) {
            const cleanPhone = p.pic_telepon.replace(/[^0-9]/g, '');
            waBtn.href = `https://wa.me/${cleanPhone}`;
            waBtn.classList.remove('disabled');
        } else {
            waBtn.href = '#';
            waBtn.classList.add('disabled');
        }
    }

    // Avatar styling
    const avatar = document.getElementById('detailAvatar');
    if (avatar) {
        avatar.textContent = inisial;
        avatar.style.backgroundColor = bg;
        avatar.style.color = text;
        avatar.style.borderColor = 'rgba(37,99,235,0.2) !important';
    }

    // User account details
    if (resolvedUser) {
        document.getElementById('detailUserUsername').textContent = '@' + resolvedUser.username;
        document.getElementById('detailUserEmail').textContent = `${resolvedUser.email} • Akun PIC: ${resolvedUser.nama || '-'}`;
        document.getElementById('detailUserStatusBadge').innerHTML = '<span class="badge bg-success-subtle text-success-emphasis border border-success-subtle rounded-pill px-2.5 py-1 fw-semibold"><i class="bi bi-shield-check me-1 text-success"></i>Akun Aktif</span>';
    } else {
        document.getElementById('detailUserUsername').textContent = 'Belum Ada Akun';
        document.getElementById('detailUserEmail').textContent = 'Pelanggan ini belum memiliki akun akses ke Portal Klien TERA';
        document.getElementById('detailUserStatusBadge').innerHTML = `<button type="button" class="btn btn-sm btn-primary rounded-pill px-3 py-1" onclick="openModalBuatAkun(${p.id_pelanggan}, '${(p.nama_perusahaan||'').replace(/'/g, "\\'")}', '${(p.pic_nama||'').replace(/'/g, "\\'")}', '${(p.pic_email||'').replace(/'/g, "\\'")}')"><i class="bi bi-person-plus-fill me-1"></i>Buatkan Akun</button>`;
    }

    // Kontrak count
    const kCount = p.kontrak_sewa_count || 0;
    const detailKontrakCount = document.getElementById('detailKontrakCount');
    if (detailKontrakCount) {
        detailKontrakCount.textContent = `${kCount} Kontrak`;
    }

    const detailKontrakBadge = document.getElementById('detailKontrakBadge');
    if (detailKontrakBadge) {
        if (kCount > 0) {
            detailKontrakBadge.innerHTML = `<span class="badge bg-primary-subtle text-primary border border-primary-subtle rounded-pill px-2.5 py-1 fw-bold"><i class="bi bi-file-earmark-text-fill me-1"></i>${kCount} Kontrak</span>`;
        } else {
            detailKontrakBadge.innerHTML = `<span class="badge bg-light text-secondary border rounded-pill px-2.5 py-1">0 Kontrak</span>`;
        }
    }

    // Status badge & text
    const isAktif = (p.status_aktif || '').toLowerCase() === 'aktif';
    const statusBadge = document.getElementById('detailStatusBadge');
    const detailStatusText = document.getElementById('detailStatusText');

    if (isAktif) {
        if (statusBadge) statusBadge.innerHTML = '<span class="badge bg-success-subtle text-success-emphasis border border-success-subtle rounded-pill px-2.5 py-1 fw-semibold"><i class="bi bi-check-circle-fill text-success me-1"></i>Mitra Aktif</span>';
        if (detailStatusText) detailStatusText.innerHTML = '<span class="text-success fw-bold"><i class="bi bi-check-circle-fill me-1"></i>Aktif</span>';
    } else {
        if (statusBadge) statusBadge.innerHTML = '<span class="badge bg-danger-subtle text-danger-emphasis border border-danger-subtle rounded-pill px-2.5 py-1 fw-semibold"><i class="bi bi-x-circle-fill text-danger me-1"></i>Tidak Aktif</span>';
        if (detailStatusText) detailStatusText.innerHTML = '<span class="text-danger fw-bold"><i class="bi bi-x-circle-fill me-1"></i>Suspend</span>';
    }

    new bootstrap.Modal(document.getElementById('detailPelangganModal')).show();
}

function editFromDetail() {
    if (currentDetailPelanggan) {
        const detailModalEl = document.getElementById('detailPelangganModal');
        const detailModal = bootstrap.Modal.getInstance(detailModalEl);
        if (detailModal) {
            detailModal.hide();
        }
        setTimeout(() => {
            openEditPelanggan(currentDetailPelanggan, currentDetailUser);
        }, 350);
    }
}

function confirmDeletePelanggan(id, nama, userAccountStr) {
    const akunMsg = userAccountStr && userAccountStr !== 'Tidak ada'
        ? `\n\nPERINGATAN: Akun login portal pelanggan ${userAccountStr} juga akan ikut DIHAPUS PERMANEN.`
        : '';

    if (confirm(`Hapus data mitra perusahaan "${nama}"?${akunMsg}\nSeluruh data transaksi, kontrak, tagihan, dan alokasi unit terkait akan dibersihkan bersih.`)) {
        const form = document.createElement('form');
        form.method = 'POST';
        form.action = `/admin/pelanggan/${id}`;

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
</script>
@endpush
