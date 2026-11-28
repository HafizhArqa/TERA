@php
    $isAdminRole = strtolower((string) auth()->user()->role) === 'admin';
    $layoutName = $isAdminRole ? 'layouts.admin' : 'layouts.pelanggan';
    $displayFullName = $user->nama ?: ($user->name ?: $user->username);
    $avatarInitials = strtoupper(substr(trim($displayFullName), 0, 2) ?: 'US');

    $hasNamaPt = $pelanggan && !empty(trim((string) $pelanggan->nama_perusahaan)) && trim((string) $pelanggan->nama_perusahaan) !== '-';
    $hasNpwp   = $pelanggan && !empty(trim((string) $pelanggan->npwp)) && trim((string) $pelanggan->npwp) !== '-';
    $hasTelp   = $pelanggan && !empty(trim((string) $pelanggan->pic_telepon)) && trim((string) $pelanggan->pic_telepon) !== '-';
    $hasAlamat = $pelanggan && !empty(trim((string) $pelanggan->alamat_kantor)) && trim((string) $pelanggan->alamat_kantor) !== '-';
    $filledChecklist = (int) $hasNamaPt + (int) $hasNpwp + (int) $hasTelp + (int) $hasAlamat;
    $checklistPct = round(($filledChecklist / 4) * 100);
@endphp

@extends($layoutName)

@section('title', 'Pengaturan Profil Akun - TERA')

@push('styles')
<style>
    .profile-header-card {
        background-color: #ffffff;
        border: 1px solid #e2e8f0;
        border-radius: 0.875rem;
        padding: 1.15rem 1.4rem;
        box-shadow: 0 1px 3px rgba(15, 23, 42, 0.04);
    }

    .profile-header-icon {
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

    .profile-card {
        position: relative;
        background: #ffffff;
        border: 1px solid #e2e8f0;
        border-radius: 0.875rem;
        box-shadow: 0 2px 10px -4px rgba(15, 23, 42, 0.06);
        overflow: hidden;
    }

    .profile-avatar-lg {
        width: 72px;
        height: 72px;
        border-radius: 999px;
        background-color: #2563eb;
        color: #ffffff;
        font-size: 1.5rem;
        font-weight: 800;
        letter-spacing: -0.02em;
        display: inline-flex;
        align-items: center;
        justify-content: center;
        box-shadow: 0 10px 22px -8px rgba(37, 99, 235, 0.45);
        border: 3px solid #eff6ff;
    }

    .profile-section-banner {
        background-color: #eff6ff;
        border: 1px solid #bfdbfe;
        border-radius: 0.75rem;
        padding: 0.85rem 1rem;
    }

    .profile-form-label {
        font-size: 0.8rem;
        font-weight: 600;
        color: #334155;
        margin-bottom: 0.35rem;
        display: block;
    }

    .profile-input-group .input-group-text {
        background-color: #f8fafc;
        border-color: #e2e8f0;
        color: #64748b;
        font-size: 0.9rem;
    }

    .profile-input-group .form-control {
        border-color: #e2e8f0;
        font-size: 0.875rem;
        color: #0f172a;
        padding-top: 0.52rem;
        padding-bottom: 0.52rem;
    }

    .profile-input-group .form-control:focus {
        border-color: #2563eb;
        box-shadow: 0 0 0 3px rgba(37, 99, 235, 0.12);
    }

    .profile-checklist-item {
        display: flex;
        align-items: center;
        justify-content: space-between;
        padding: 0.55rem 0.75rem;
        border-radius: 10px;
        background: #f8fafc;
        border: 1px solid #e2e8f0;
        font-size: 0.8rem;
    }

    .profile-password-toggle {
        border-color: #e2e8f0 !important;
        background-color: #ffffff !important;
        color: #64748b !important;
    }

    .profile-password-toggle:hover {
        color: #2563eb !important;
        background-color: #f8fafc !important;
    }
</style>
@endpush

@section('content')
<div class="{{ $isAdminRole ? 'container-fluid px-0' : '' }}">
    <!-- Eye-Catching Page Header -->
    <header class="profile-header-card d-flex flex-column flex-md-row justify-content-between align-items-md-center gap-3 mb-4">
        <div class="d-flex align-items-center gap-3">
            <span class="profile-header-icon">
                <i class="bi bi-person-vcard-fill"></i>
            </span>
            <div>
                <h1 class="h4 fw-bold text-dark mb-0" style="letter-spacing: -0.02em;">Pengaturan Profil Akun</h1>
                <p class="text-body-secondary small mb-0 mt-1">Kelola identitas akun, data legalitas perusahaan mitra (NPWP), dan keamanan kata sandi Anda.</p>
            </div>
        </div>
        <div class="d-flex align-items-center gap-2 flex-wrap">
            @if(!empty($fromCheckout) && !$isAdminRole)
                <a href="{{ route('pelanggan.keranjang') }}" class="btn btn-outline-primary btn-sm rounded-pill px-3 py-2 fw-semibold">
                    <i class="bi bi-cart3 me-1"></i> Kembali ke Keranjang
                </a>
            @endif
            <a href="{{ $isAdminRole ? route('admin.dashboard') : route('pelanggan.dashboard') }}" class="btn btn-light border btn-sm rounded-pill px-3 py-2 fw-semibold text-dark">
                <i class="bi bi-arrow-left me-1"></i> Kembali ke Dashboard
            </a>
        </div>
    </header>

    <!-- Feedback Overlay Notification (Success - Top Center) -->
    @if (session('status') === 'Profil berhasil diperbarui' || session('status') === 'profile-updated' || session('status') === 'password-updated')
        @php
            $profTitle = 'Berhasil';
            $profMsg = session('status') === 'password-updated'
                ? 'Kata sandi akun Anda telah diperbarui dan tersimpan aman di database.'
                : 'Informasi profil akun & perusahaan mitra Anda telah diperbarui dan tersinkronisasi dengan sistem Admin TERA.';
        @endphp
        <div id="profileStatusOverlay" aria-live="polite" aria-atomic="true"
             style="position: fixed; top: 1.15rem; left: 50%; transform: translateX(-50%); z-index: 1090; width: min(500px, calc(100vw - 2rem)); pointer-events: none;">
            <div id="profileStatusToast" class="d-flex align-items-center gap-3 p-3 px-4 rounded-4" role="status"
                 style="pointer-events: auto; background: #ffffff; background-image: none; border: 1px solid #a7f3d0; box-shadow: 0 18px 40px -12px rgba(15, 23, 42, 0.18), 0 4px 12px -4px rgba(15, 23, 42, 0.08); transition: opacity 0.24s ease, transform 0.24s ease;">
                <div class="d-inline-flex align-items-center justify-content-center rounded-3 flex-shrink-0"
                     style="width: 38px; height: 38px; background-color: #ecfdf5; border: 1px solid #a7f3d0; color: #059669;">
                    <i class="bi bi-check-circle-fill fs-5"></i>
                </div>
                <div class="flex-grow-1 min-w-0">
                    <div class="fw-bold text-dark" style="font-size: 0.875rem; line-height: 1.3; margin-bottom: 0.15rem;">{{ $profTitle }}</div>
                    <div class="small text-secondary" style="font-size: 0.815rem; line-height: 1.45;">{{ $profMsg }}</div>
                </div>
                <button type="button" onclick="dismissProfileOverlay()" aria-label="Tutup"
                        style="width: 28px; height: 28px; border-radius: 8px; border: none; background: rgba(15,23,42,0.05); color: #64748b; display: inline-flex; align-items: center; justify-content: center; flex-shrink: 0; cursor: pointer;">
                    <i class="bi bi-x-lg" style="font-size: 0.82rem;"></i>
                </button>
            </div>
        </div>
        <script>
            function dismissProfileOverlay() {
                const toast = document.getElementById('profileStatusToast');
                const wrap = document.getElementById('profileStatusOverlay');
                if (!toast) return;
                toast.style.opacity = '0';
                toast.style.transform = 'translateY(-10px)';
                setTimeout(() => wrap && wrap.remove(), 240);
            }
            document.addEventListener('DOMContentLoaded', function () {
                const toast = document.getElementById('profileStatusToast');
                if (!toast) return;
                let remaining = 6000, start = Date.now(), timer = setTimeout(dismissProfileOverlay, remaining);
                toast.addEventListener('mouseenter', function () { clearTimeout(timer); remaining = Math.max(800, remaining - (Date.now() - start)); });
                toast.addEventListener('mouseleave', function () { start = Date.now(); timer = setTimeout(dismissProfileOverlay, remaining); });
            });
        </script>
    @endif

    <!-- Mandatory Profile & NPWP Warning Banner -->
    @if ($user->isPelanggan() && (session('warning') || !empty($missingProfileFields)))
        <div class="alert fade show mb-4 d-flex flex-column flex-md-row align-items-md-center justify-content-between gap-3 p-3 px-4 rounded-4" role="alert"
             style="background-color: #fefce8; border: 1.5px solid #eab308; box-shadow: 0 4px 12px -6px rgba(202, 138, 4, 0.22);">
            <div class="d-flex align-items-start gap-3">
                <div class="d-inline-flex align-items-center justify-content-center rounded-3 text-dark flex-shrink-0"
                     style="width: 42px; height: 42px; background-color: #ffc107;">
                    <i class="bi bi-exclamation-triangle-fill fs-5"></i>
                </div>
                <div>
                    <div class="d-flex align-items-center gap-2 flex-wrap mb-1">
                        <span class="badge rounded-pill text-uppercase" style="background: #ffffff; color: #854d0e; border: 1.5px solid #eab308; font-size: 0.66rem; font-weight: 700;">Wajib Sebelum Ajukan Sewa</span>
                        <strong class="text-dark small">Lengkapi Data Profil Perusahaan &amp; NPWP</strong>
                    </div>
                    <div class="small text-secondary mb-2">
                        {{ session('warning') ?: 'Sebelum dapat mengajukan permohonan sewa perangkat, mohon lengkapi data akun perusahaan berikut terlebih dahulu:' }}
                    </div>
                    @if(!empty($missingProfileFields))
                        <div class="d-flex flex-wrap gap-1.5">
                            @foreach($missingProfileFields as $mf)
                                <span class="badge bg-white text-danger border border-danger-subtle rounded-pill px-2.5 py-1 fw-semibold" style="font-size: 0.72rem;">
                                    <i class="bi bi-exclamation-circle me-1"></i>{{ $mf }}
                                </span>
                            @endforeach
                        </div>
                    @endif
                </div>
            </div>
            <a href="#sectionPerusahaanMitra" class="btn btn-warning btn-sm text-dark fw-semibold rounded-pill px-3.5 py-2 text-nowrap flex-shrink-0 shadow-sm">
                Isi Data Sekarang <i class="bi bi-arrow-down ms-1"></i>
            </a>
        </div>
    @endif

    <!-- Main 2-Column Profile Layout -->
    <div class="row g-4 align-items-start">
        <!-- Left Column: Identity Summary & Completeness Status -->
        <div class="col-12 col-lg-4">
            <div class="profile-card profile-card-accent p-4 mb-4" style="position: sticky; top: 82px;">
                <div class="text-center pb-3 border-bottom">
                    <div class="profile-avatar-lg mb-3">{{ $avatarInitials }}</div>
                    <h2 class="h6 fw-bold text-dark mb-1">{{ $displayFullName }}</h2>
                    <div class="text-muted font-monospace small mb-2">{{ '@' . $user->username }}</div>
                    <span class="badge {{ $isAdminRole ? 'bg-primary-subtle text-primary border border-primary-subtle' : 'bg-success-subtle text-success-emphasis border border-success-subtle' }} rounded-pill px-3 py-1 fw-semibold" style="font-size: 0.72rem;">
                        <i class="bi {{ $isAdminRole ? 'bi-shield-check' : 'bi-building-check' }} me-1"></i>
                        {{ $isAdminRole ? 'Administrator TERA' : 'Mitra Pelanggan' }}
                    </span>
                </div>

                <div class="py-3 border-bottom d-flex flex-column gap-2 small">
                    <div class="d-flex align-items-center justify-content-between gap-2">
                        <span class="text-muted"><i class="bi bi-envelope me-1.5 text-primary"></i>Email</span>
                        <span class="fw-semibold text-dark text-truncate" style="max-width: 190px;" title="{{ $user->email }}">{{ $user->email }}</span>
                    </div>
                    @if($user->isPelanggan())
                        <div class="d-flex align-items-center justify-content-between gap-2">
                            <span class="text-muted"><i class="bi bi-building me-1.5 text-primary"></i>Entitas</span>
                            <span class="fw-semibold text-dark text-truncate" style="max-width: 190px;">
                                {{ $hasNamaPt ? $pelanggan->nama_perusahaan : 'Belum diisi' }}
                            </span>
                        </div>
                        <div class="d-flex align-items-center justify-content-between gap-2">
                            <span class="text-muted"><i class="bi bi-card-text me-1.5 text-primary"></i>NPWP</span>
                            <span class="fw-semibold font-monospace {{ $hasNpwp ? 'text-dark' : 'text-danger' }}">
                                {{ $hasNpwp ? $pelanggan->npwp : 'Belum diisi' }}
                            </span>
                        </div>
                    @endif
                </div>

                @if($user->isPelanggan())
                    <!-- Live Completeness Meter -->
                    <div class="pt-3">
                        <div class="d-flex align-items-center justify-content-between mb-1.5">
                            <span class="small fw-bold text-dark">Kelengkapan Syarat Sewa</span>
                            <span class="badge {{ $filledChecklist === 4 ? 'bg-success-subtle text-success-emphasis' : 'bg-warning-subtle text-warning-emphasis' }} rounded-pill" style="font-size: 0.7rem;">
                                {{ $filledChecklist }}/4 Lengkap
                            </span>
                        </div>
                        <div class="progress mb-3" style="height: 6px; background-color: #e2e8f0; border-radius: 99px;">
                            <div class="progress-bar {{ $filledChecklist === 4 ? 'bg-success' : 'bg-primary' }} rounded-pill" style="width: {{ $checklistPct }}%;"></div>
                        </div>

                        <div class="d-flex flex-column gap-2 mb-3">
                            <div class="profile-checklist-item">
                                <span class="text-dark fw-medium">Nama Perusahaan</span>
                                <i class="bi {{ $hasNamaPt ? 'bi-check-circle-fill text-success' : 'bi-exclamation-circle-fill text-warning' }}"></i>
                            </div>
                            <div class="profile-checklist-item">
                                <span class="text-dark fw-medium">NPWP Badan Usaha</span>
                                <i class="bi {{ $hasNpwp ? 'bi-check-circle-fill text-success' : 'bi-exclamation-circle-fill text-warning' }}"></i>
                            </div>
                            <div class="profile-checklist-item">
                                <span class="text-dark fw-medium">No. Telepon / WA</span>
                                <i class="bi {{ $hasTelp ? 'bi-check-circle-fill text-success' : 'bi-exclamation-circle-fill text-warning' }}"></i>
                            </div>
                            <div class="profile-checklist-item">
                                <span class="text-dark fw-medium">Alamat Kantor</span>
                                <i class="bi {{ $hasAlamat ? 'bi-check-circle-fill text-success' : 'bi-exclamation-circle-fill text-warning' }}"></i>
                            </div>
                        </div>

                        @if($filledChecklist === 4)
                            <a href="{{ route('pelanggan.keranjang') }}" class="btn btn-primary btn-sm w-100 rounded-pill py-2 fw-semibold shadow-sm">
                                <i class="bi bi-cart-check me-1"></i> Lanjut ke Keranjang Sewa
                            </a>
                        @endif
                    </div>
                @endif
            </div>
        </div>

        <!-- Right Column: Account Info + Company Profile + Password Forms -->
        <div class="col-12 col-lg-8">
            <!-- CARD 1: Informasi Akun & Profil Perusahaan Mitra -->
            <div class="profile-card mb-4">
                <div class="p-3 px-4 bg-white border-bottom d-flex align-items-center gap-3">
                    <span class="kpi-icon-blue-solid" style="width: 40px; height: 40px; font-size: 1.1rem; background-color: #2563eb; color: #fff; border-radius: 10px; display: inline-flex; align-items: center; justify-content: center;">
                        <i class="bi bi-person-lines-fill"></i>
                    </span>
                    <div>
                        <h2 class="h6 fw-bold text-dark mb-0">Informasi Akun &amp; Identitas</h2>
                        <p class="text-body-secondary small mb-0 mt-0.5">Perbarui profil pengguna, username, dan alamat email akun Anda.</p>
                    </div>
                </div>

                <form method="POST" action="{{ route('profile.update') }}">
                    @csrf
                    @method('patch')
                    @if(!empty($fromCheckout))
                        <input type="hidden" name="from_checkout" value="1">
                    @endif

                    <div class="p-4">
                        <div class="row g-3 mb-3">
                            <div class="col-md-6">
                                <label for="nama" class="profile-form-label">Nama Lengkap <span class="text-danger">*</span></label>
                                <div class="input-group profile-input-group">
                                    <span class="input-group-text"><i class="bi bi-person"></i></span>
                                    <input type="text"
                                           class="form-control @error('nama') is-invalid @enderror"
                                           id="nama"
                                           name="nama"
                                           value="{{ old('nama', $user->nama ?: $user->name) }}"
                                           required>
                                    @error('nama')
                                        <div class="invalid-feedback">{{ $message }}</div>
                                    @enderror
                                </div>
                            </div>

                            <div class="col-md-6">
                                <label for="username" class="profile-form-label">Username <span class="text-danger">*</span></label>
                                <div class="input-group profile-input-group">
                                    <span class="input-group-text"><i class="bi bi-at"></i></span>
                                    <input type="text"
                                           class="form-control font-monospace @error('username') is-invalid @enderror"
                                           id="username"
                                           name="username"
                                           value="{{ old('username', $user->username) }}"
                                           required>
                                    @error('username')
                                        <div class="invalid-feedback">{{ $message }}</div>
                                    @enderror
                                </div>
                            </div>

                            <div class="col-12">
                                <label for="email" class="profile-form-label">Alamat Email <span class="text-danger">*</span></label>
                                <div class="input-group profile-input-group">
                                    <span class="input-group-text"><i class="bi bi-envelope"></i></span>
                                    <input type="email"
                                           class="form-control @error('email') is-invalid @enderror"
                                           id="email"
                                           name="email"
                                           value="{{ old('email', $user->email) }}"
                                           required>
                                    @error('email')
                                        <div class="invalid-feedback">{{ $message }}</div>
                                    @enderror
                                </div>
                            </div>
                        </div>

                        @if($user->isPelanggan())
                            <!-- Profil Perusahaan Mitra Section -->
                            <div id="sectionPerusahaanMitra" class="mt-4 pt-3 border-top">
                                <div class="profile-section-banner d-flex flex-wrap align-items-center justify-content-between gap-2 mb-3">
                                    <div class="d-flex align-items-center gap-2.5">
                                        <i class="bi bi-building-check text-primary fs-5"></i>
                                        <div>
                                            <div class="fw-bold text-dark small">Profil Perusahaan Mitra</div>
                                            <div class="text-secondary" style="font-size: 0.74rem;">Perubahan langsung tersinkronisasi ke data Pelanggan &amp; Kontrak Admin TERA.</div>
                                        </div>
                                    </div>
                                    <span class="badge bg-primary-subtle text-primary border border-primary-subtle rounded-pill px-2.5 py-1 fw-semibold" style="font-size: 0.68rem;">
                                        <i class="bi bi-arrow-repeat me-1"></i>Tersinkronisasi Admin
                                    </span>
                                </div>

                                <div class="row g-3">
                                    <div class="col-md-7">
                                        <label for="nama_perusahaan" class="profile-form-label">Nama Perusahaan (PT/CV) <span class="text-danger">*</span></label>
                                        <div class="input-group profile-input-group">
                                            <span class="input-group-text"><i class="bi bi-buildings"></i></span>
                                            <input type="text"
                                                   class="form-control @error('nama_perusahaan') is-invalid @enderror"
                                                   id="nama_perusahaan"
                                                   name="nama_perusahaan"
                                                   value="{{ old('nama_perusahaan', $pelanggan->nama_perusahaan ?? $user->nama) }}"
                                                   placeholder="cth. PT Nusantara Telekomunikasi"
                                                   required>
                                            @error('nama_perusahaan')
                                                <div class="invalid-feedback">{{ $message }}</div>
                                            @enderror
                                        </div>
                                    </div>

                                    <div class="col-md-5">
                                        <label for="npwp" class="profile-form-label">NPWP Badan Usaha <span class="text-danger">*</span></label>
                                        <div class="input-group profile-input-group">
                                            <span class="input-group-text"><i class="bi bi-card-text"></i></span>
                                            <input type="text"
                                                   class="form-control font-monospace @error('npwp') is-invalid @enderror"
                                                   id="npwp"
                                                   name="npwp"
                                                   value="{{ old('npwp', ($pelanggan && $pelanggan->npwp !== '-') ? $pelanggan->npwp : '') }}"
                                                   placeholder="01.234.567.8-901.000"
                                                   required>
                                            @error('npwp')
                                                <div class="invalid-feedback">{{ $message }}</div>
                                            @enderror
                                        </div>
                                    </div>

                                    <div class="col-md-6">
                                        <label for="pic_jabatan" class="profile-form-label">Jabatan PIC</label>
                                        <div class="input-group profile-input-group">
                                            <span class="input-group-text"><i class="bi bi-briefcase"></i></span>
                                            <input type="text"
                                                   class="form-control @error('pic_jabatan') is-invalid @enderror"
                                                   id="pic_jabatan"
                                                   name="pic_jabatan"
                                                   value="{{ old('pic_jabatan', $pelanggan->pic_jabatan ?? '') }}"
                                                   placeholder="cth. Procurement Manager">
                                            @error('pic_jabatan')
                                                <div class="invalid-feedback">{{ $message }}</div>
                                            @enderror
                                        </div>
                                    </div>

                                    <div class="col-md-6">
                                        <label for="pic_telepon" class="profile-form-label">No. Telepon / WhatsApp <span class="text-danger">*</span></label>
                                        <div class="input-group profile-input-group">
                                            <span class="input-group-text"><i class="bi bi-whatsapp text-success"></i></span>
                                            <input type="text"
                                                   class="form-control @error('pic_telepon') is-invalid @enderror"
                                                   id="pic_telepon"
                                                   name="pic_telepon"
                                                   value="{{ old('pic_telepon', ($pelanggan && $pelanggan->pic_telepon !== '-') ? $pelanggan->pic_telepon : '') }}"
                                                   placeholder="08xx-xxxx-xxxx"
                                                   required>
                                            @error('pic_telepon')
                                                <div class="invalid-feedback">{{ $message }}</div>
                                            @enderror
                                        </div>
                                    </div>

                                    <div class="col-12">
                                        <label for="alamat_kantor" class="profile-form-label">Alamat Kantor <span class="text-danger">*</span></label>
                                        <div class="input-group profile-input-group">
                                            <span class="input-group-text align-items-start pt-2.5"><i class="bi bi-geo-alt"></i></span>
                                            <textarea class="form-control @error('alamat_kantor') is-invalid @enderror"
                                                      id="alamat_kantor"
                                                      name="alamat_kantor"
                                                      rows="2"
                                                      placeholder="Alamat lengkap kantor perusahaan Anda..."
                                                      required>{{ old('alamat_kantor', ($pelanggan && $pelanggan->alamat_kantor !== '-') ? $pelanggan->alamat_kantor : '') }}</textarea>
                                            @error('alamat_kantor')
                                                <div class="invalid-feedback">{{ $message }}</div>
                                            @enderror
                                        </div>
                                    </div>
                                </div>
                            </div>
                        @endif
                    </div>

                    <div class="px-4 py-3 bg-light border-top d-flex flex-wrap align-items-center justify-content-between gap-2">
                        <span class="small text-body-secondary">
                            <i class="bi bi-shield-check text-success me-1"></i>Data tersimpan aman &amp; otomatis tersinkronisasi
                        </span>
                        <button type="submit" class="btn btn-primary rounded-pill px-4 py-2 fw-semibold shadow-sm d-inline-flex align-items-center gap-1.5">
                            <i class="bi bi-check2-circle"></i>
                            <span>Simpan Perubahan</span>
                        </button>
                    </div>
                </form>
            </div>

            <!-- CARD 2: Keamanan & Perbarui Password -->
            <div class="profile-card mb-4">
                <div class="p-3 px-4 bg-white border-bottom d-flex align-items-center gap-3">
                    <span class="kpi-icon-blue-solid" style="width: 40px; height: 40px; font-size: 1.1rem; background-color: #2563eb; color: #fff; border-radius: 10px; display: inline-flex; align-items: center; justify-content: center;">
                        <i class="bi bi-shield-lock-fill"></i>
                    </span>
                    <div>
                        <h2 class="h6 fw-bold text-dark mb-0">Keamanan &amp; Perbarui Password</h2>
                        <p class="text-body-secondary small mb-0 mt-0.5">Pastikan akun Anda menggunakan kombinasi kata sandi yang kuat dan mudah diingat.</p>
                    </div>
                </div>

                <form method="POST" action="{{ route('password.update') }}">
                    @csrf
                    @method('put')

                    <div class="p-4">
                        <div class="row g-3">
                            <div class="col-12">
                                <label for="current_password" class="profile-form-label">Password Saat Ini <span class="text-danger">*</span></label>
                                <div class="input-group profile-input-group">
                                    <span class="input-group-text"><i class="bi bi-lock"></i></span>
                                    <input type="password"
                                           class="form-control @error('current_password', 'updatePassword') is-invalid @enderror"
                                           id="current_password"
                                           name="current_password"
                                           autocomplete="current-password"
                                           placeholder="Masukkan password Anda saat ini"
                                           required>
                                    <button type="button" class="btn profile-password-toggle" onclick="togglePassword('current_password', 'toggle-current')" tabindex="-1" aria-label="Tampilkan password">
                                        <i id="toggle-current" class="bi bi-eye"></i>
                                    </button>
                                </div>
                                @error('current_password', 'updatePassword')
                                    <div class="text-danger small mt-1">{{ $message }}</div>
                                @enderror
                            </div>

                            <div class="col-md-6">
                                <label for="new_password" class="profile-form-label">Password Baru <span class="text-danger">*</span></label>
                                <div class="input-group profile-input-group">
                                    <span class="input-group-text"><i class="bi bi-key"></i></span>
                                    <input type="password"
                                           class="form-control @error('password', 'updatePassword') is-invalid @enderror"
                                           id="new_password"
                                           name="password"
                                           autocomplete="new-password"
                                           placeholder="Minimal 8 karakter"
                                           required>
                                    <button type="button" class="btn profile-password-toggle" onclick="togglePassword('new_password', 'toggle-new')" tabindex="-1" aria-label="Tampilkan password baru">
                                        <i id="toggle-new" class="bi bi-eye"></i>
                                    </button>
                                </div>
                                @error('password', 'updatePassword')
                                    <div class="text-danger small mt-1">{{ $message }}</div>
                                @enderror
                            </div>

                            <div class="col-md-6">
                                <label for="password_confirmation" class="profile-form-label">Konfirmasi Password Baru <span class="text-danger">*</span></label>
                                <div class="input-group profile-input-group">
                                    <span class="input-group-text"><i class="bi bi-key-fill"></i></span>
                                    <input type="password"
                                           class="form-control @error('password_confirmation', 'updatePassword') is-invalid @enderror"
                                           id="password_confirmation"
                                           name="password_confirmation"
                                           autocomplete="new-password"
                                           placeholder="Ulangi password baru"
                                           required>
                                    <button type="button" class="btn profile-password-toggle" onclick="togglePassword('password_confirmation', 'toggle-confirm')" tabindex="-1" aria-label="Tampilkan konfirmasi password">
                                        <i id="toggle-confirm" class="bi bi-eye"></i>
                                    </button>
                                </div>
                                @error('password_confirmation', 'updatePassword')
                                    <div class="text-danger small mt-1">{{ $message }}</div>
                                @enderror
                            </div>
                        </div>
                    </div>

                    <div class="px-4 py-3 bg-light border-top d-flex flex-wrap align-items-center justify-content-between gap-2">
                        <span class="small text-body-secondary">
                            <i class="bi bi-info-circle text-primary me-1"></i>Password baru langsung tersimpan terenkripsi ke database
                        </span>
                        <button type="submit" class="btn btn-primary rounded-pill px-4 py-2 fw-semibold shadow-sm d-inline-flex align-items-center gap-1.5">
                            <i class="bi bi-key"></i>
                            <span>Simpan Password</span>
                        </button>
                    </div>
                </form>
            </div>
        </div>
    </div>
</div>
@endsection

@push('scripts')
<script>
    function togglePassword(inputId, iconId) {
        const input = document.getElementById(inputId);
        const icon = document.getElementById(iconId);
        if (!input || !icon) return;

        if (input.type === 'password') {
            input.type = 'text';
            icon.classList.remove('bi-eye');
            icon.classList.add('bi-eye-slash');
        } else {
            input.type = 'password';
            icon.classList.remove('bi-eye-slash');
            icon.classList.add('bi-eye');
        }
    }
</script>
@endpush
