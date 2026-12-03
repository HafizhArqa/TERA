<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <meta name="csrf-token" content="{{ csrf_token() }}">
    <title>@yield('title', 'TERA Client Portal - PT Utama Telekomindo')</title>
    <link rel="icon" type="image/png" href="{{ asset('images/tera-favicon.png') }}">

    <!-- Google Fonts: Inter -->
    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
    <link href="https://fonts.googleapis.com/css2?family=Inter:wght@400;500;600;700;800&display=swap" rel="stylesheet">

    <!-- Bootstrap 5 CSS & Icons -->
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/css/bootstrap.min.css" rel="stylesheet">
    <link rel="stylesheet" href="https://cdn.jsdelivr.net/npm/bootstrap-icons@1.11.3/font/bootstrap-icons.min.css">

    <!-- Client Portal Stylesheets -->
    <link rel="stylesheet" href="{{ asset('css/client/dashboard.css') }}?v={{ file_exists(public_path('css/client/dashboard.css')) ? filemtime(public_path('css/client/dashboard.css')) : time() }}">
    <link rel="stylesheet" href="{{ asset('css/client/portal-modern.css') }}?v={{ file_exists(public_path('css/client/portal-modern.css')) ? filemtime(public_path('css/client/portal-modern.css')) : time() }}">
    @stack('styles')
</head>
<body class="cp-body">
    @php
        $navSummary = \App\Services\ClientPortalService::getNavbarSummary();
        $activePel = $navSummary['activePelanggan'];
        $daftarPt = $navSummary['daftarPerusahaan'];
        $cartItemsCount = $navSummary['cartItemsCount'];
        $unpaidCount = $navSummary['unpaidCount'];
        $dueSoonCount = $navSummary['dueSoonCount'];
        $unpaidList = $navSummary['unpaidInvoices'];
        $recentNotifs = $navSummary['recentNotifLogs'];
        $activeSlaCount = (int) ($navSummary['activeSlaCount'] ?? 0);
        $activeSlaTickets = $navSummary['activeSlaTickets'] ?? collect();
        $penawaranNotifs = $navSummary['penawaranNotifs'] ?? collect();
        $penawaranNotifCount = (int) ($navSummary['penawaranNotifCount'] ?? 0);
        $totalBellNotifCount = (int) $unpaidCount + $activeSlaCount + $penawaranNotifCount;
        $adminWaNumber = config('tera.admin_wa_number', '+62 815-9507-569');
        $companyHotline = config('tera.company_phone', '+62 815-9507-569');
        $companyEmailPrimary = config('tera.company_email', 'pt.utama@ymail.com');
        $companyEmailAlt = config('tera.company_email_alt', 'info@utel.co.id');
        $waHelpUrl = \App\Services\WhatsAppNotificationService::getClickToChatUrl(
            $adminWaNumber,
            "Yth. Bapak/Ibu *Direktur / CEO PT Utama Telekomindo*,\nSaya dari *" . ($activePel->nama_perusahaan ?? 'Mitra Klien') . "* ingin berkoordinasi mengenai layanan sewa perangkat telekomunikasi TERA."
        );
        $userDisplayTitle = $activePel ? $activePel->nama_perusahaan : (auth()->user()->displayName ?? 'Akun Pelanggan');
        $userInitial = strtoupper(substr(trim(preg_replace('/^(PT\.?|CV\.?)\s+/i', '', $userDisplayTitle)), 0, 2) ?: 'CL');
        $isClientProfileComplete = empty(\App\Services\ClientPortalService::getIncompleteProfileFields($activePel));
    @endphp

    <!-- Minimalist Deep Navy Top Navigation Bar -->
    <nav class="client-topnav" id="clientTopnav" aria-label="Navigasi Portal Klien">
        <div class="topnav-inner">
            <!-- Left: Clean TERA Brand Lockup -->
            <a href="{{ route('pelanggan.dashboard') }}" class="topnav-brand" title="TERA Client Portal — PT Utama Telekomindo">
                <span class="topnav-brand-lockup">
                    <span class="topnav-brand-icon-bg">
                        <img src="{{ asset('images/tera-logo-navy.png') }}?v={{ file_exists(public_path('images/tera-logo-navy.png')) ? filemtime(public_path('images/tera-logo-navy.png')) : 1 }}"
                             alt="TERA"
                             class="topnav-brand-wordmark">
                    </span>
                    <span class="topnav-brand-name">TERA</span>
                </span>
                <span class="topnav-brand-divider d-none d-xl-inline-block" aria-hidden="true"></span>
                <span class="topnav-brand-portal d-none d-xl-inline-flex">
                    <span class="topnav-brand-portal-title">Client Portal</span>
                    <span class="topnav-brand-portal-sub">PT Utama Telekomindo</span>
                </span>
            </a>

            <!-- Center: 5 Minimalist Nav Links -->
            <div class="topnav-links">
                <a href="{{ route('pelanggan.dashboard') }}" class="topnav-link {{ request()->routeIs('pelanggan.dashboard*') ? 'active' : '' }}">
                    <i class="bi bi-grid-1x2"></i>
                    <span>Dashboard</span>
                </a>
                <a href="{{ route('pelanggan.unit.index') }}" class="topnav-link {{ request()->routeIs('pelanggan.unit*') || request()->routeIs('pelanggan.katalog*') ? 'active' : '' }}">
                    <i class="bi bi-broadcast"></i>
                    <span>Daftar Unit</span>
                </a>
                <a href="{{ route('pelanggan.keranjang') }}" class="topnav-link {{ request()->routeIs('pelanggan.keranjang*') || request()->routeIs('pelanggan.penyewaan.create*') ? 'active' : '' }}">
                    <i class="bi bi-cart3"></i>
                    <span>Keranjang</span>
                    @if($cartItemsCount > 0)
                        <span class="topnav-badge red">{{ $cartItemsCount }}</span>
                    @endif
                </a>
                <a href="{{ route('pelanggan.angsuran.index') }}" class="topnav-link {{ request()->routeIs('pelanggan.angsuran*') ? 'active' : '' }}">
                    <i class="bi bi-credit-card-2-front"></i>
                    <span>Angsuran</span>
                    @if($unpaidCount > 0)
                        <span class="topnav-badge red">{{ $unpaidCount }}</span>
                    @endif
                </a>
                <a href="{{ route('pelanggan.penyewaan.history') }}" class="topnav-link {{ request()->routeIs('pelanggan.penyewaan.history*') || request()->routeIs('pelanggan.permintaan*') ? 'active' : '' }}">
                    <i class="bi bi-clock-history"></i>
                    <span>Riwayat</span>
                </a>
            </div>

            <!-- Right: Strictly Minimalist Bell + User Dropdown -->
            <div class="topnav-right">
                <button type="button" class="topnav-icon-btn position-relative" title="Notifikasi Tagihan & SLA" id="btnNotifikasi" aria-label="Notifikasi">
                    <i class="bi bi-bell"></i>
                    @if($totalBellNotifCount > 0)
                        <span class="notif-count-badge" aria-label="{{ $totalBellNotifCount }} notifikasi">{{ $totalBellNotifCount > 99 ? '99+' : $totalBellNotifCount }}</span>
                    @endif
                </button>

                <div class="dropdown">
                    <button type="button" class="topnav-user border-0" id="clientUserMenuBtn" data-bs-toggle="dropdown" aria-expanded="false" title="Menu Akun">
                        <span class="topnav-user-avatar">{{ $userInitial }}</span>
                        <span class="topnav-user-name d-none d-md-inline">{{ $userDisplayTitle }}</span>
                        <i class="bi bi-chevron-down topnav-user-chevron d-none d-md-inline"></i>
                    </button>

                    <div class="dropdown-menu dropdown-menu-end cp-account-menu" aria-labelledby="clientUserMenuBtn">
                        <!-- Account Identity Header -->
                        <div class="cp-account-header">
                            <span class="cp-account-avatar">{{ $userInitial }}</span>
                            <div class="min-w-0 flex-grow-1 lh-sm">
                                <div class="fw-bold text-dark text-truncate" style="font-size: 0.86rem;">{{ auth()->user()->displayName ?? 'Akun Pelanggan' }}</div>
                                <div class="text-muted text-truncate mt-0.5" style="font-size: 0.74rem;">{{ auth()->user()->email ?? '' }}</div>
                                <div class="mt-1.5">
                                    @if($isClientProfileComplete)
                                        <span class="cp-account-status ok"><i class="bi bi-check-circle-fill"></i> Profil Lengkap</span>
                                    @else
                                        <span class="cp-account-status warn"><i class="bi bi-exclamation-circle-fill"></i> Lengkapi NPWP</span>
                                    @endif
                                </div>
                            </div>
                        </div>

                        <!-- Menu Items -->
                        <div class="cp-account-body">
                            <a href="{{ route('profile.edit') }}" class="cp-account-item">
                                <span class="cp-menu-icon blue"><i class="bi bi-person-vcard-fill"></i></span>
                                <span class="flex-grow-1 min-w-0">
                                    <span class="cp-account-item-title">Profil Akun &amp; NPWP</span>
                                    <span class="cp-account-item-sub">Identitas akun &amp; legalitas</span>
                                </span>
                                @if(!$isClientProfileComplete)
                                    <span class="rounded-circle bg-warning flex-shrink-0" style="width: 7px; height: 7px;"></span>
                                @else
                                    <i class="bi bi-chevron-right cp-account-chevron"></i>
                                @endif
                            </a>

                            <button type="button" class="cp-account-item" onclick="openPopup('popupPengaturan')">
                                <span class="cp-menu-icon slate"><i class="bi bi-building-fill"></i></span>
                                <span class="flex-grow-1 min-w-0">
                                    <span class="cp-account-item-title">Profil Perusahaan</span>
                                    <span class="cp-account-item-sub">Entitas mitra terdaftar</span>
                                </span>
                                <i class="bi bi-chevron-right cp-account-chevron"></i>
                            </button>

                            <button type="button" class="cp-account-item" onclick="openPopup('popupBantuan')">
                                <span class="cp-menu-icon green"><i class="bi bi-whatsapp"></i></span>
                                <span class="flex-grow-1 min-w-0">
                                    <span class="cp-account-item-title">Bantuan &amp; WA Admin</span>
                                    <span class="cp-account-item-sub">Support teknis &amp; billing</span>
                                </span>
                                <i class="bi bi-chevron-right cp-account-chevron"></i>
                            </button>
                        </div>

                        <!-- Logout Footer -->
                        <div class="cp-account-footer">
                            <button type="button" class="cp-account-item danger" data-bs-toggle="modal" data-bs-target="#clientLogoutModal">
                                <span class="cp-menu-icon red"><i class="bi bi-box-arrow-right"></i></span>
                                <span class="flex-grow-1 min-w-0">
                                    <span class="cp-account-item-title">Keluar</span>
                                </span>
                            </button>
                        </div>
                    </div>
                </div>

                <form method="POST" action="{{ route('logout') }}" id="logoutForm" class="d-none">
                    @csrf
                </form>

                <!-- Mobile Menu Button -->
                <button type="button" class="mobile-nav-toggle" id="mobileNavToggle" aria-label="Menu navigasi" aria-expanded="false">
                    <i class="bi bi-list" id="mobileNavToggleIcon"></i>
                </button>
            </div>
        </div>

        <!-- Mobile Nav Drawer (Complete & Responsive) -->
        <div class="topnav-mobile-menu" id="mobileMenu">
            <a href="{{ route('pelanggan.dashboard') }}" class="topnav-link {{ request()->routeIs('pelanggan.dashboard*') ? 'active' : '' }}">
                <i class="bi bi-grid-1x2"></i> <span>Dashboard</span>
            </a>
            <a href="{{ route('pelanggan.unit.index') }}" class="topnav-link {{ request()->routeIs('pelanggan.unit*') || request()->routeIs('pelanggan.katalog*') ? 'active' : '' }}">
                <i class="bi bi-broadcast"></i> <span>Daftar Unit</span>
            </a>
            <a href="{{ route('pelanggan.keranjang') }}" class="topnav-link {{ request()->routeIs('pelanggan.keranjang*') ? 'active' : '' }}">
                <i class="bi bi-cart3"></i> <span>Keranjang</span>
                @if($cartItemsCount > 0)<span class="topnav-badge red ms-auto">{{ $cartItemsCount }}</span>@endif
            </a>
            <a href="{{ route('pelanggan.angsuran.index') }}" class="topnav-link {{ request()->routeIs('pelanggan.angsuran*') ? 'active' : '' }}">
                <i class="bi bi-credit-card-2-front"></i> <span>Angsuran</span>
                @if($unpaidCount > 0)<span class="topnav-badge red ms-auto">{{ $unpaidCount }}</span>@endif
            </a>
            <a href="{{ route('pelanggan.penyewaan.history') }}" class="topnav-link {{ request()->routeIs('pelanggan.penyewaan.history*') || request()->routeIs('pelanggan.permintaan*') ? 'active' : '' }}">
                <i class="bi bi-clock-history"></i> <span>Riwayat</span>
            </a>
            <div class="border-top border-white border-opacity-10 my-2"></div>
            <a href="{{ route('profile.edit') }}" class="topnav-link {{ request()->routeIs('profile.*') ? 'active' : '' }}">
                <i class="bi bi-person-vcard"></i> <span>Profil Akun &amp; NPWP</span>
            </a>
            <button type="button" class="topnav-link border-0 bg-transparent text-start w-100" onclick="closeMobileMenu(); openPopup('popupBantuan');">
                <i class="bi bi-whatsapp text-success"></i> <span>Bantuan &amp; WA Admin</span>
            </button>
            <button type="button" class="topnav-link border-0 bg-transparent text-start w-100 text-danger-emphasis" style="color: #fca5a5 !important;" onclick="closeMobileMenu();" data-bs-toggle="modal" data-bs-target="#clientLogoutModal">
                <i class="bi bi-box-arrow-right"></i> <span>Keluar</span>
            </button>
        </div>
    </nav>

    <!-- Main Content -->
    <main class="cp-main">
        @include('partials.flash-notifications', ['isClientPortal' => false])

        @yield('content')
    </main>

    <!-- Structured Corporate Footer (Matching Deep Navy #00174B Brand) -->
    <footer class="cp-footer">
        <div class="cp-footer-inner">
            <div class="row g-4">
                <!-- Col 1: Brand & Office -->
                <div class="col-12 col-lg-4">
                    <div class="d-flex align-items-center gap-3 mb-3">
                        <span class="topnav-brand-lockup">
                            <span class="topnav-brand-icon-bg">
                                <img src="{{ asset('images/tera-logo-navy.png') }}?v={{ file_exists(public_path('images/tera-logo-navy.png')) ? filemtime(public_path('images/tera-logo-navy.png')) : 1 }}"
                                     alt="TERA"
                                     class="cp-footer-brand-logo">
                            </span>
                            <span class="topnav-brand-name">TERA</span>
                        </span>
                        <span class="topnav-brand-divider" aria-hidden="true"></span>
                        <div class="lh-sm">
                            <div class="fw-bold text-white" style="font-size: 0.88rem; letter-spacing: 0.01em;">Client Portal</div>
                            <div style="font-size: 0.72rem; color: rgba(191, 219, 254, 0.8);">PT Utama Telekomindo (U-TEL)</div>
                        </div>
                    </div>
                    <p class="mb-3" style="font-size: 0.8rem; line-height: 1.65; color: rgba(203, 213, 225, 0.82); max-width: 340px;">
                        Penyedia solusi sistem komunikasi radio VHF/UHF, repeater industri, dan layanan sewa perangkat telekomunikasi B2B dengan dukungan SLA profesional.
                    </p>
                    <div class="d-flex flex-column gap-2" style="font-size: 0.78rem; color: rgba(203, 213, 225, 0.84);">
                        <div class="d-flex align-items-start gap-2">
                            <i class="bi bi-geo-alt-fill text-primary mt-1 flex-shrink-0"></i>
                            <span>Griya Asri I Blok A9/16, Tambun - Bekasi<br>INDONESIA</span>
                        </div>
                        <div class="d-flex align-items-center gap-2">
                            <i class="bi bi-whatsapp text-success flex-shrink-0"></i>
                            <a href="{{ $waHelpUrl }}"
                               target="_blank"
                               rel="noopener noreferrer"
                               class="cp-footer-contact-link"
                               title="Chat WhatsApp PT Utama Telekomindo">{{ $companyHotline }}</a>
                        </div>
                        <div class="d-flex align-items-start gap-2">
                            <i class="bi bi-envelope-fill text-primary mt-1 flex-shrink-0"></i>
                            <span>
                                <a href="mailto:{{ $companyEmailPrimary }}"
                                   class="cp-footer-contact-link"
                                   title="Kirim Email ke {{ $companyEmailPrimary }}">{{ $companyEmailPrimary }}</a>
                                <span style="color: rgba(148, 163, 184, 0.75);"> / </span>
                                <a href="mailto:{{ $companyEmailAlt }}"
                                   class="cp-footer-contact-link"
                                   title="Kirim Email ke {{ $companyEmailAlt }}">{{ $companyEmailAlt }}</a>
                            </span>
                        </div>
                    </div>
                </div>

                <!-- Col 2: Quick Portal Navigation -->
                <div class="col-6 col-md-4 col-lg-3">
                    <div class="cp-footer-heading">Navigasi Portal</div>
                    <ul class="list-unstyled d-flex flex-column gap-1 mb-0">
                        <li><a href="{{ route('pelanggan.dashboard') }}" class="cp-footer-link"><i class="bi bi-chevron-right" style="font-size: 0.65rem;"></i>Dashboard</a></li>
                        <li><a href="{{ route('pelanggan.unit.index') }}" class="cp-footer-link"><i class="bi bi-chevron-right" style="font-size: 0.65rem;"></i>Daftar Unit &amp; Katalog</a></li>
                        <li><a href="{{ route('pelanggan.keranjang') }}" class="cp-footer-link"><i class="bi bi-chevron-right" style="font-size: 0.65rem;"></i>Keranjang Sewa</a></li>
                        <li><a href="{{ route('pelanggan.angsuran.index') }}" class="cp-footer-link"><i class="bi bi-chevron-right" style="font-size: 0.65rem;"></i>Tracking Angsuran</a></li>
                        <li><a href="{{ route('pelanggan.penyewaan.history') }}" class="cp-footer-link"><i class="bi bi-chevron-right" style="font-size: 0.65rem;"></i>Riwayat Transaksi</a></li>
                        <li><a href="{{ route('profile.edit') }}" class="cp-footer-link"><i class="bi bi-chevron-right" style="font-size: 0.65rem;"></i>Profil Akun &amp; NPWP</a></li>
                    </ul>
                </div>

                <!-- Col 3: Office Location Map -->
                <div class="col-12 col-md-8 col-lg-5">
                    <div class="cp-footer-heading d-flex align-items-center justify-content-between gap-2">
                        <span>Lokasi Kantor</span>
                        <a href="https://www.google.com/maps/search/?api=1&amp;query=PT.+Utama+Telekomindo%2C+I%2C+Tambun%2C+Komplek%2C+Jl.+Komp.+Griya+Asri+Bekasi+Griya+Asri+1+No.16%2C+Sumberjaya%2C+Kec.+Tambun+Sel.%2C+Kabupaten+Bekasi%2C+Jawa+Barat+17510" target="_blank" rel="noopener noreferrer" class="cp-footer-map-link">
                            <i class="bi bi-box-arrow-up-right"></i>
                            <span>Buka di Google Maps</span>
                        </a>
                    </div>
                    <div class="cp-footer-map-wrap">
                        <iframe
                            title="Lokasi Kantor PT Utama Telekomindo - Jl. Komp. Griya Asri Bekasi Griya Asri 1 No.16, Sumberjaya, Tambun Selatan, Kabupaten Bekasi"
                            src="https://maps.google.com/maps?hl=id&amp;q=PT.+Utama+Telekomindo%2C+I%2C+Tambun%2C+Komplek%2C+Jl.+Komp.+Griya+Asri+Bekasi+Griya+Asri+1+No.16%2C+Sumberjaya%2C+Kec.+Tambun+Sel.%2C+Kabupaten+Bekasi%2C+Jawa+Barat+17510&amp;t=&amp;z=17&amp;ie=UTF8&amp;iwloc=B&amp;output=embed"
                            width="100%"
                            height="185"
                            style="border: 0; display: block;"
                            allowfullscreen=""
                            loading="lazy"
                            referrerpolicy="no-referrer-when-downgrade">
                        </iframe>
                    </div>
                </div>
            </div>

            <div class="cp-footer-bottom d-flex flex-column flex-sm-row align-items-center justify-content-between gap-2">
                <div>&copy; {{ date('Y') }} <strong class="text-white">PT Utama Telekomindo</strong>. Seluruh hak cipta dilindungi.</div>
                <div class="d-flex align-items-center gap-3">
                    <span><i class="bi bi-shield-check text-primary me-1"></i>Portal Klien Terenkripsi</span>
                    <span class="opacity-50">&bull;</span>
                    <span>TERA B2B Rental System</span>
                </div>
            </div>
        </div>
    </footer>

    <!-- Popup Overlay -->
    <div class="popup-overlay" id="popupOverlay"></div>

    <!-- Notification Popup -->
    <div class="popup-modal" id="popupNotifikasi">
        <div class="popup-header">
            <div class="d-flex align-items-center gap-2">
                <h3 class="mb-0"><i class="bi bi-bell-fill text-primary"></i> Notifikasi</h3>
                @if($totalBellNotifCount > 0)
                    <span class="badge rounded-pill px-2 py-1 fw-bold" style="background-color: #dc2626; color: #ffffff; font-size: 0.68rem;">
                        {{ $totalBellNotifCount }}
                    </span>
                @endif
            </div>
            <button class="popup-close" onclick="closePopup('popupNotifikasi')">&times;</button>
        </div>
        <div class="popup-body" style="max-height: 440px; overflow-y: auto;">
            @foreach($penawaranNotifs as $pNotif)
                @php
                    $pReq = $pNotif->rentalRequest;
                    $pRef = ($pReq && $pReq->kontrak) ? $pReq->kontrak->nomor_kontrak : ($pReq->nomor_request ?? $pNotif->nomor_penawaran);
                @endphp
                <div class="cp-notif-card mb-3" style="border-color: #bfdbfe;">
                    <div class="d-flex align-items-start gap-3">
                        <span class="cp-kpi-icon blue" style="width: 36px; height: 36px; font-size: 0.95rem;">
                            <i class="bi bi-file-earmark-text-fill"></i>
                        </span>
                        <div class="flex-grow-1 min-w-0">
                            <div class="d-flex flex-wrap align-items-center gap-1.5 mb-1">
                                <span class="fw-bold text-dark" style="font-size: 0.82rem;">
                                    Penawaran Diperbarui: <span class="font-monospace text-primary">{{ $pRef }}</span>
                                </span>
                                <span class="badge bg-primary-subtle rounded-pill px-2 py-0.5 fw-semibold" style="font-size: 0.65rem;">
                                    Baru
                                </span>
                            </div>
                            <div class="text-secondary" style="font-size: 0.78rem;">
                                {{ $pNotif->client_notif_summary ?: 'Admin memperbarui rincian penawaran kontrak Anda.' }}
                                @if($pNotif->client_notif_at)
                                    <span class="text-muted">&bull; {{ $pNotif->client_notif_at->diffForHumans() }}</span>
                                @endif
                            </div>
                            <div class="mt-2">
                                <a href="{{ route('pelanggan.permintaan.show', $pNotif->id_request) }}#cardPenawaranAdmin" class="btn btn-sm btn-primary rounded-pill px-3 py-1 fw-semibold" style="font-size: 0.74rem;">
                                    Lihat Penawaran
                                </a>
                            </div>
                        </div>
                    </div>
                </div>
            @endforeach

            @foreach($unpaidList as $inv)
                @php
                    $tempoStatus = \App\Services\WhatsAppNotificationService::getTempoStatusText($inv);
                    $isLate = $inv->tgl_jatuh_tempo && $inv->tgl_jatuh_tempo->isPast();
                    $waInvUrl = \App\Services\ClientPortalService::generatePaymentWhatsAppUrl($inv);
                @endphp
                <div class="cp-notif-card {{ $isLate ? 'is-late' : 'is-warn' }} mb-3">
                    <div class="d-flex align-items-start gap-3">
                        <span class="cp-kpi-icon {{ $isLate ? 'red' : 'amber' }}" style="width: 36px; height: 36px; font-size: 0.95rem;">
                            <i class="bi {{ $isLate ? 'bi-exclamation-triangle-fill' : 'bi-calendar-event' }}"></i>
                        </span>
                        <div class="flex-grow-1 min-w-0">
                            <div class="d-flex flex-wrap align-items-center gap-1.5 mb-1">
                                <span class="fw-bold text-dark" style="font-size: 0.82rem;">
                                    {{ $loop->first ? 'Tagihan Terdekat:' : 'Tagihan:' }}
                                    <span class="font-monospace">{{ $inv->nomor_invoice }}</span>
                                </span>
                                <span class="cp-status-pill {{ $isLate ? 'danger' : 'warning' }}" style="padding: 0.14rem 0.52rem; font-size: 0.66rem;">
                                    <span class="dot"></span> {{ $tempoStatus }}
                                </span>
                            </div>
                            <div class="text-secondary" style="font-size: 0.78rem;">
                                Sisa <strong class="text-dark">Rp {{ number_format($inv->sisa_tagihan, 0, ',', '.') }}</strong>
                                @if($inv->tgl_jatuh_tempo)
                                    &bull; Jatuh tempo {{ $inv->tgl_jatuh_tempo->format('d M Y') }}
                                @endif
                            </div>
                            <div class="d-flex align-items-center gap-2 mt-2">
                                <a href="{{ route('pelanggan.angsuran.index') }}" class="btn btn-sm {{ $isLate ? 'btn-danger' : 'btn-primary' }} rounded-pill px-3 py-1 fw-semibold" style="font-size: 0.74rem;">
                                    Bayar Sekarang
                                </a>
                                <a href="{{ $waInvUrl }}" target="_blank" class="cp-action-icon wa" style="width: 30px; height: 30px; font-size: 0.8rem;" title="Konfirmasi via WhatsApp Admin">
                                    <i class="bi bi-whatsapp"></i>
                                </a>
                            </div>
                        </div>
                    </div>
                </div>
            @endforeach

            @foreach($activeSlaTickets as $slaItem)
                <div class="cp-notif-card {{ $slaItem->is_breached ? 'is-late' : ($slaItem->is_at_risk ? 'is-warn' : '') }} mb-3">
                    <div class="d-flex align-items-start gap-3">
                        <span class="cp-kpi-icon {{ $slaItem->status === 'Selesai' ? 'green' : ($slaItem->is_breached ? 'red' : 'blue') }}" style="width: 36px; height: 36px; font-size: 0.95rem;">
                            <i class="bi {{ $slaItem->status === 'Selesai' ? 'bi-check-circle-fill' : 'bi-shield-check' }}"></i>
                        </span>
                        <div class="flex-grow-1 min-w-0">
                            <div class="d-flex flex-wrap align-items-center gap-1.5 mb-1">
                                <span class="fw-bold text-dark" style="font-size: 0.82rem;">
                                    SLA: <span class="font-monospace">{{ $slaItem->nomor_tiket }}</span>
                                </span>
                                <span class="cp-status-pill {{ $slaItem->status === 'Selesai' ? 'success' : ($slaItem->is_breached ? 'danger' : ($slaItem->is_at_risk ? 'warning' : 'primary')) }}" style="padding: 0.14rem 0.52rem; font-size: 0.66rem;">
                                    <span class="dot"></span> {{ $slaItem->status }}
                                </span>
                            </div>
                            <div class="text-secondary" style="font-size: 0.78rem;">
                                <strong class="text-dark">{{ $slaItem->judul }}</strong> &bull; {{ $slaItem->sisa_waktu_label }}
                            </div>
                            <div class="mt-2">
                                <a href="{{ route('pelanggan.penyewaan.history', ['sla_search' => $slaItem->nomor_tiket]) }}#sectionSlaPelanggan" class="btn btn-sm btn-outline-primary rounded-pill px-3 py-1 fw-semibold" style="font-size: 0.74rem;">
                                    Pantau Progres SLA
                                </a>
                            </div>
                        </div>
                    </div>
                </div>
            @endforeach

            @if($unpaidList->isEmpty() && $activeSlaTickets->isEmpty() && $penawaranNotifs->isEmpty())
                <div class="text-center py-4 text-muted">
                    <i class="bi bi-check-circle text-success fs-2 d-block mb-2"></i>
                    <div class="small fw-semibold text-dark">Semua penawaran, tagihan &amp; SLA aman</div>
                    <div style="font-size: 0.76rem;">Tidak ada notifikasi tertunda saat ini.</div>
                </div>
            @endif
        </div>
    </div>

    <!-- Modal Konfirmasi Logout Pelanggan -->
    <div class="modal fade" id="clientLogoutModal" tabindex="-1" aria-labelledby="clientLogoutModalLabel" aria-hidden="true">
        <div class="modal-dialog modal-dialog-centered modal-sm">
            <div class="modal-content border-0 shadow-lg rounded-4 overflow-hidden">
                <div class="modal-header border-bottom bg-white py-3 px-4 d-flex align-items-center justify-content-between">
                    <div class="d-flex align-items-center gap-2">
                        <span class="d-inline-flex align-items-center justify-content-center rounded-3 bg-danger-subtle text-danger flex-shrink-0" style="width: 34px; height: 34px;">
                            <i class="bi bi-box-arrow-right"></i>
                        </span>
                        <h2 class="modal-title h6 fw-bold text-dark mb-0" id="clientLogoutModalLabel">Konfirmasi Keluar</h2>
                    </div>
                    <button type="button" class="btn-close shadow-none" data-bs-dismiss="modal" aria-label="Tutup"></button>
                </div>
                <div class="modal-body text-body-secondary small px-4 py-3">
                    Apakah Anda yakin ingin keluar dari Portal Klien TERA? Sesi aktif Anda akan diakhiri dan Anda akan diarahkan ke halaman login.
                </div>
                <div class="modal-footer bg-light border-top px-4 py-3 d-flex justify-content-end gap-2">
                    <button type="button" class="btn btn-sm btn-light border px-3 rounded-3 fw-medium" data-bs-dismiss="modal">Batal</button>
                    <button type="button" class="btn btn-sm btn-danger px-3 rounded-3 fw-semibold shadow-sm d-inline-flex align-items-center gap-1" onclick="document.getElementById('logoutForm').submit();">
                        <i class="bi bi-box-arrow-right"></i><span>Ya, Keluar</span>
                    </button>
                </div>
            </div>
        </div>
    </div>

    <!-- Help & WhatsApp Popup -->
    <div class="popup-modal" id="popupBantuan">
        <div class="popup-header">
            <h3><i class="bi bi-whatsapp text-success"></i> Pusat Bantuan TERA</h3>
            <button class="popup-close" onclick="closePopup('popupBantuan')">&times;</button>
        </div>
        <div class="popup-body">
            <div class="help-item">
                <i class="bi bi-whatsapp text-success"></i>
                <div>
                    <h4>Hotline Telepon &amp; WhatsApp Resmi</h4>
                    <p class="mb-2">Nomor Resmi: <strong>{{ $companyHotline }}</strong></p>
                    <a href="{{ $waHelpUrl }}" target="_blank" class="btn btn-sm btn-success rounded-pill px-3 fw-semibold">
                        <i class="bi bi-whatsapp me-1"></i> Buka Chat WhatsApp
                    </a>
                </div>
            </div>
            <div class="help-item">
                <i class="bi bi-envelope text-primary"></i>
                <div>
                    <h4>Email Resmi PT Utama Telekomindo</h4>
                    <p class="mb-0">
                        <a href="mailto:{{ $companyEmailPrimary }}" class="text-decoration-none fw-semibold text-dark">{{ $companyEmailPrimary }}</a>
                        <span class="text-muted mx-1">/</span>
                        <a href="mailto:{{ $companyEmailAlt }}" class="text-decoration-none fw-semibold text-dark">{{ $companyEmailAlt }}</a>
                    </p>
                </div>
            </div>
            <div class="help-item">
                <i class="bi {{ $isClientProfileComplete ? 'bi-bank text-dark' : 'bi-shield-lock text-warning' }}"></i>
                <div>
                    @if($isClientProfileComplete)
                        <h4>Rekening Resmi (a.n. PT Utama Telekomindo)</h4>
                        <p class="mb-0">Bank Mandiri: <strong>123-00-0987654-1</strong></p>
                        <p class="mb-0">Bank BCA: <strong>789-0123-456</strong></p>
                    @else
                        <h4>Informasi Rekening Resmi Dilindungi</h4>
                        <p class="mb-2">Nomor rekening resmi hanya ditampilkan setelah data profil perusahaan &amp; NPWP Anda lengkap.</p>
                        <a href="{{ route('profile.edit') }}" class="btn btn-sm btn-warning text-dark rounded-pill px-3 fw-semibold">
                            <i class="bi bi-person-vcard me-1"></i> Lengkapi Profil &amp; NPWP
                        </a>
                    @endif
                </div>
            </div>
        </div>
    </div>

    <!-- Switch Perusahaan / Profil Mitra Popup -->
    <div class="popup-modal" id="popupPengaturan">
        <div class="popup-header">
            <h3><i class="bi bi-building text-primary"></i> Profil Perusahaan Mitra</h3>
            <button class="popup-close" onclick="closePopup('popupPengaturan')">&times;</button>
        </div>
        <div class="popup-body">
            @if($daftarPt->count() > 1)
                <form action="{{ route('pelanggan.switch-perusahaan') }}" method="POST">
                    @csrf
                    <div class="mb-3">
                        <label class="form-label small fw-semibold text-secondary">Pilih Entitas Perusahaan Anda</label>
                        <select name="id_pelanggan" class="form-select">
                            @foreach($daftarPt as $pt)
                                <option value="{{ $pt->id_pelanggan }}" {{ ($activePel && $activePel->id_pelanggan == $pt->id_pelanggan) ? 'selected' : '' }}>
                                    {{ $pt->nama_perusahaan }} (PIC: {{ $pt->pic_nama }})
                                </option>
                            @endforeach
                        </select>
                    </div>
                    <div class="d-flex justify-content-end gap-2">
                        <button type="button" class="btn btn-light border px-3" onclick="closePopup('popupPengaturan')">Batal</button>
                        <button type="submit" class="btn btn-primary px-4 fw-semibold">Terapkan</button>
                    </div>
                </form>
            @elseif($activePel)
                <div class="p-3 rounded-3 bg-light border mb-3">
                    <div class="fw-bold text-dark">{{ $activePel->nama_perusahaan }}</div>
                    <div class="small text-secondary mt-1 d-flex flex-column gap-1">
                        <div><i class="bi bi-card-text me-1 text-primary"></i> NPWP: {{ $activePel->npwp ?: 'Belum diisi' }}</div>
                        <div><i class="bi bi-person me-1 text-primary"></i> PIC: {{ $activePel->pic_nama }}</div>
                        <div><i class="bi bi-telephone me-1 text-success"></i> Telp/WA: {{ ($activePel->pic_telepon && $activePel->pic_telepon !== '-') ? $activePel->pic_telepon : 'Belum diisi' }}</div>
                    </div>
                </div>
                <div class="d-flex justify-content-end gap-2">
                    <button type="button" class="btn btn-light border px-3" onclick="closePopup('popupPengaturan')">Tutup</button>
                    <a href="{{ route('profile.edit') }}" class="btn btn-primary px-4 fw-semibold">Edit Profil &amp; NPWP</a>
                </div>
            @else
                <div class="p-3 rounded-3 bg-light border mb-3 text-secondary small">
                    Profil perusahaan Anda belum dilengkapi. Silakan isi data perusahaan dan NPWP di halaman Profil Akun.
                </div>
                <div class="d-flex justify-content-end gap-2">
                    <button type="button" class="btn btn-light border px-3" onclick="closePopup('popupPengaturan')">Tutup</button>
                    <a href="{{ route('profile.edit') }}" class="btn btn-primary px-4 fw-semibold">Lengkapi Profil</a>
                </div>
            @endif
        </div>
    </div>

    <!-- Bootstrap 5 JS Bundle -->
    <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/js/bootstrap.bundle.min.js"></script>

    <script>
        const mobileNavToggle = document.getElementById('mobileNavToggle');
        const mobileNavToggleIcon = document.getElementById('mobileNavToggleIcon');
        const mobileMenu = document.getElementById('mobileMenu');

        function setMobileMenuOpen(open) {
            if (!mobileMenu) return;
            mobileMenu.classList.toggle('show', open);
            if (mobileNavToggle) mobileNavToggle.setAttribute('aria-expanded', open ? 'true' : 'false');
            if (mobileNavToggleIcon) {
                mobileNavToggleIcon.className = open ? 'bi bi-x-lg' : 'bi bi-list';
            }
        }

        function closeMobileMenu() {
            setMobileMenuOpen(false);
        }

        if (mobileNavToggle && mobileMenu) {
            mobileNavToggle.addEventListener('click', (e) => {
                e.stopPropagation();
                setMobileMenuOpen(!mobileMenu.classList.contains('show'));
            });
            document.addEventListener('click', (e) => {
                if (mobileMenu.classList.contains('show') && !mobileMenu.contains(e.target) && !mobileNavToggle.contains(e.target)) {
                    closeMobileMenu();
                }
            });
            window.addEventListener('resize', () => {
                if (window.innerWidth >= 992) closeMobileMenu();
            });
        }

        const overlay = document.getElementById('popupOverlay');
        function openPopup(id) {
            const popup = document.getElementById(id);
            if (popup && overlay) {
                document.querySelectorAll('.popup-modal.show').forEach(p => p.classList.remove('show'));
                popup.classList.add('show');
                overlay.classList.add('show');
            }
        }
        function closePopup(id) {
            const popup = document.getElementById(id);
            if (popup) popup.classList.remove('show');
            if (overlay) overlay.classList.remove('show');
        }
        if (overlay) {
            overlay.addEventListener('click', () => {
                document.querySelectorAll('.popup-modal.show').forEach(p => p.classList.remove('show'));
                overlay.classList.remove('show');
            });
        }

        document.getElementById('btnNotifikasi')?.addEventListener('click', () => {
            closeMobileMenu();
            openPopup('popupNotifikasi');
        });

        document.addEventListener('keydown', (e) => {
            if (e.key === 'Escape') {
                closeMobileMenu();
                document.querySelectorAll('.popup-modal.show').forEach(p => p.classList.remove('show'));
                if (overlay) overlay.classList.remove('show');
            }
        });

        document.addEventListener('show.bs.modal', (event) => {
            const modalEl = event.target;
            if (modalEl && modalEl.parentElement !== document.body && !modalEl.closest('form')) {
                document.body.appendChild(modalEl);
            }
        });

        // Batas ukuran upload global (maks 2 MB untuk gambar, 3 MB untuk dokumen) agar server tidak berat
        document.addEventListener('change', (event) => {
            const input = event.target;
            if (!input || input.tagName !== 'INPUT' || input.type !== 'file' || !input.files || !input.files.length) return;
            const file = input.files[0];
            const isImage = (file.type && file.type.startsWith('image/')) || /\.(jpe?g|png|webp|gif)$/i.test(file.name || '');
            const maxMb = parseFloat(input.dataset.maxMb || (isImage ? '2' : '3')) || 2;
            const maxBytes = maxMb * 1024 * 1024;
            if (file.size > maxBytes) {
                const sizeMb = (file.size / (1024 * 1024)).toFixed(2);
                alert(`Ukuran berkas "${file.name}" (${sizeMb} MB) melebihi batas maksimal ${maxMb} MB. Silakan kompres gambar/berkas terlebih dahulu.`);
                input.value = '';
            }
        });

        @if(session('auto_open_wa') && session('wa_redirect_url'))
            window.addEventListener('DOMContentLoaded', () => {
                window.open(@json(session('wa_redirect_url')), '_blank');
            });
        @endif
    </script>
    @stack('modals')
    @stack('scripts')
</body>
</html>
