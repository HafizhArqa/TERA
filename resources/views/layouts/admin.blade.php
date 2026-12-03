<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <meta name="csrf-token" content="{{ csrf_token() }}">
    <title>@yield('title', 'Admin Portal') - TERA PT Utama Telekomindo</title>
    <link rel="icon" type="image/png" href="{{ asset('images/tera-favicon.png') }}">

    <!-- Google Fonts: Inter -->
    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
    <link href="https://fonts.googleapis.com/css2?family=Inter:wght@400;500;600;700&display=swap" rel="stylesheet">

    <!-- Bootstrap 5.3.3 Native CSS & Bundle JS -->
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/css/bootstrap.min.css" rel="stylesheet">
    <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/js/bootstrap.bundle.min.js"></script>

    <!-- Bootstrap Icons -->
    <link rel="stylesheet" href="https://cdn.jsdelivr.net/npm/bootstrap-icons@1.11.3/font/bootstrap-icons.min.css">

    <!-- Chart.js -->
    <script src="https://cdn.jsdelivr.net/npm/chart.js"></script>

    <!-- Admin Layout Styles -->
    <link rel="stylesheet" href="{{ asset('css/admin/layout.css') }}?v={{ file_exists(public_path('css/admin/layout.css')) ? substr(md5_file(public_path('css/admin/layout.css')), 0, 10) : time() }}">
    @stack('styles')
</head>
<body>
    @php
        $adminUser = auth()->user();
        $adminName = $adminUser?->nama ?: $adminUser?->username ?: 'Administrator';
        $adminEmail = $adminUser?->email ?: '';
        $adminRole = $adminUser?->role ? strtoupper($adminUser->role) : 'ADMIN';
        $adminInitial = strtoupper(substr($adminName, 0, 1));
        $searchAction = request()->routeIs('admin.pelanggan.*')
            ? route('admin.pelanggan.index')
            : (request()->routeIs('admin.transaksi.*') || request()->routeIs('admin.proyek.*')
                ? route('admin.transaksi.index')
                : (request()->routeIs('admin.angsuran.*')
                    ? route('admin.angsuran.index')
                    : route('admin.units.index')));
    @endphp

    <div class="app-shell">
        <!-- Backdrop Mobile Sidebar -->
        <div class="sidebar-backdrop" id="sidebarBackdrop" aria-hidden="true"></div>

        <!-- Sidebar Navigasi Utama (Full-Height, Full-Fill Modern) -->
        <aside class="app-sidebar" id="appSidebar" aria-label="Navigasi Admin">
            <div class="sidebar-brand d-flex align-items-center justify-content-between">
                <a href="{{ route('admin.dashboard') }}" class="sidebar-brand-link text-decoration-none" title="TERA Admin — PT Utama Telekomindo">
                    <span class="sidebar-brand-lockup">
                        <span class="sidebar-brand-icon-bg">
                            <img src="{{ asset('images/tera-logo-navy.png') }}?v={{ file_exists(public_path('images/tera-logo-navy.png')) ? filemtime(public_path('images/tera-logo-navy.png')) : 1 }}"
                                 alt="TERA"
                                 class="sidebar-brand-logo">
                        </span>
                        <span class="sidebar-brand-wordmark">TERA</span>
                    </span>
                    <span class="sidebar-brand-divider" aria-hidden="true"></span>
                    <span class="sidebar-brand-meta">
                        <span class="sidebar-role-pill">ADMIN</span>
                        <span class="sidebar-company-sub">Utama Telekomindo</span>
                    </span>
                </a>
                <button type="button" class="btn-close btn-close-white d-lg-none" id="sidebarCloseBtn" aria-label="Tutup menu"></button>
            </div>

            <nav class="sidebar-nav nav nav-pills flex-column gap-2" aria-label="Menu Utama">
                <a href="{{ route('admin.dashboard') }}"
                   class="nav-link {{ request()->routeIs('admin.dashboard') ? 'active' : '' }}"
                   @if(request()->routeIs('admin.dashboard')) aria-current="page" @endif>
                    <i class="bi bi-grid-fill"></i>
                    <span>Dashboard</span>
                </a>

                <a href="{{ route('admin.units.index') }}"
                   class="nav-link {{ request()->routeIs('admin.units.*') ? 'active' : '' }}"
                   @if(request()->routeIs('admin.units.*')) aria-current="page" @endif>
                    <i class="bi bi-box-seam"></i>
                    <span>Kelola Data Unit</span>
                </a>

                <a href="{{ route('admin.pelanggan.index') }}"
                   class="nav-link {{ request()->routeIs('admin.pelanggan.*') ? 'active' : '' }}"
                   @if(request()->routeIs('admin.pelanggan.*')) aria-current="page" @endif>
                    <i class="bi bi-buildings"></i>
                    <span>Kelola Pelanggan</span>
                </a>

                <a href="{{ route('admin.transaksi.index') }}"
                   class="nav-link {{ request()->routeIs('admin.transaksi.*') || request()->routeIs('admin.proyek.*') ? 'active' : '' }}"
                   @if(request()->routeIs('admin.transaksi.*') || request()->routeIs('admin.proyek.*')) aria-current="page" @endif>
                    <i class="bi bi-receipt-cutoff"></i>
                    <span>Transaksi Sewa</span>
                </a>

                <a href="{{ route('admin.angsuran.index') }}"
                   class="nav-link {{ request()->routeIs('admin.angsuran.*') ? 'active' : '' }}"
                   @if(request()->routeIs('admin.angsuran.*')) aria-current="page" @endif>
                    <i class="bi bi-wallet2"></i>
                    <span>Monitoring Angsuran</span>
                </a>

                <a href="{{ route('admin.laporan-penyewaan.index') }}"
                   class="nav-link {{ request()->routeIs('admin.laporan-penyewaan.*') ? 'active' : '' }}"
                   @if(request()->routeIs('admin.laporan-penyewaan.*')) aria-current="page" @endif>
                    <i class="bi bi-bar-chart-line"></i>
                    <span>Laporan Penyewaan</span>
                </a>

                <a href="{{ route('admin.laporan-pendapatan.index') }}"
                   class="nav-link {{ request()->routeIs('admin.laporan-pendapatan.*') ? 'active' : '' }}"
                   @if(request()->routeIs('admin.laporan-pendapatan.*')) aria-current="page" @endif>
                    <i class="bi bi-cash-stack"></i>
                    <span>Laporan Pendapatan</span>
                </a>
            </nav>

            <div class="sidebar-footer">
                <a href="{{ route('profile.edit') }}" class="sidebar-user-chip text-decoration-none text-white" title="Pengaturan Profil">
                    <span class="sidebar-user-avatar">{{ $adminInitial }}</span>
                    <span class="min-w-0 flex-grow-1 lh-sm">
                        <span class="d-block small fw-semibold text-truncate">{{ $adminName }}</span>
                        <span class="d-block text-white-50 text-truncate" style="font-size: 0.7rem;">{{ $adminRole }}</span>
                    </span>
                    <i class="bi bi-chevron-right text-white-50 small"></i>
                </a>
                <button type="button" class="btn-sidebar-logout" data-bs-toggle="modal" data-bs-target="#logoutModal">
                    <i class="bi bi-box-arrow-left"></i>
                    <span>Keluar Sistem</span>
                </button>
            </div>
        </aside>

        <!-- Main Workspace Wrapper -->
        <div class="app-main-wrapper">
            <!-- Topbar Header (Matches Design System & Reference UI) -->
            <header class="app-topbar d-flex align-items-center justify-content-between px-3 px-lg-4">
                <!-- Hamburger for mobile & Pill Search Input -->
                <div class="d-flex align-items-center gap-2 gap-sm-3 flex-grow-1" style="max-width: 560px;">
                    <button type="button" class="btn btn-sm btn-outline-secondary d-lg-none" id="sidebarToggleBtn" aria-controls="appSidebar" aria-expanded="false" aria-label="Buka menu navigasi">
                        <i class="bi bi-list fs-5"></i>
                    </button>
                    <a href="{{ route('admin.dashboard') }}" class="topbar-mobile-brand d-lg-none text-decoration-none flex-shrink-0" aria-label="TERA Admin">
                        <img src="{{ asset('images/tera-logo-navy.png') }}?v={{ file_exists(public_path('images/tera-logo-navy.png')) ? filemtime(public_path('images/tera-logo-navy.png')) : 1 }}"
                             alt="TERA"
                             class="topbar-mobile-brand-logo">
                        <span class="topbar-mobile-brand-text">TERA</span>
                    </a>

                    <form action="{{ $searchAction }}" method="GET" role="search" class="w-100">
                        <div class="search-pill">
                            <i class="bi bi-search" aria-hidden="true"></i>
                            <input type="search"
                                   name="search"
                                   value="{{ request('search') }}"
                                   placeholder="Cari data, transaksi, atau unit..."
                                   autocomplete="off"
                                   aria-label="Cari data, transaksi, atau unit">
                        </div>
                    </form>
                </div>

                <!-- Right Action Icons: Bell, Help, Gear, Divider, User Profile -->
                <div class="d-flex align-items-center gap-1 gap-sm-2 ms-2">
                    <!-- 1. Notification Bell Dropdown (Redesigned & Scrollable) -->
                    <div class="dropdown">
                        <button type="button"
                                class="topbar-icon-btn position-relative"
                                id="adminNotifBtn"
                                data-bs-toggle="dropdown"
                                data-bs-auto-close="outside"
                                aria-expanded="false"
                                title="Notifikasi Sistem">
                            <i class="bi bi-bell"></i>
                            @if(($adminNotificationCount ?? 0) > 0)
                                <span class="notif-count-badge" aria-label="{{ $adminNotificationCount }} notifikasi">{{ $adminNotificationCount > 99 ? '99+' : $adminNotificationCount }}</span>
                            @endif
                        </button>
                        <div class="dropdown-menu dropdown-menu-end notif-dropdown-menu mt-2" aria-labelledby="adminNotifBtn">
                            <div class="notif-dropdown-header">
                                <div class="notif-header-left">
                                    <span class="notif-header-icon">
                                        <i class="bi bi-bell-fill"></i>
                                    </span>
                                    <div class="lh-sm">
                                        <h6 class="fw-bold mb-0 text-dark" style="font-size: 0.88rem;">Notifikasi</h6>
                                        <span class="text-body-secondary" style="font-size: 0.72rem;">Aktivitas transaksi &amp; tagihan terbaru</span>
                                    </div>
                                </div>
                                @if(($adminNotificationCount ?? 0) > 0)
                                    <span class="badge bg-danger-subtle text-danger border border-danger-subtle rounded-pill px-2 py-1 fw-bold" style="font-size: 0.7rem;">
                                        {{ $adminNotificationCount }} Baru
                                    </span>
                                @else
                                    <span class="badge bg-light text-secondary border rounded-pill px-2 py-1 fw-semibold" style="font-size: 0.68rem;">
                                        Terbaca
                                    </span>
                                @endif
                            </div>

                            <div class="notif-scroll-area">
                                @forelse(($adminNotifications ?? []) as $notif)
                                    @php
                                        $iconBg = match($notif['color']) {
                                            'primary' => 'bg-primary-subtle text-primary',
                                            'success' => 'bg-success-subtle text-success',
                                            'danger'  => 'bg-danger-subtle text-danger',
                                            'warning' => 'bg-warning-subtle text-warning-emphasis',
                                            default   => 'bg-info-subtle text-info',
                                        };
                                    @endphp
                                    <a href="{{ $notif['url'] }}" class="notif-item">
                                        <div class="notif-item-icon {{ $iconBg }}">
                                            <i class="bi {{ $notif['icon'] }}"></i>
                                        </div>
                                        <div class="flex-grow-1 min-w-0">
                                            <div class="d-flex align-items-center justify-content-between gap-2 mb-1">
                                                <span class="fw-semibold text-dark text-truncate" style="font-size: 0.81rem;">{{ $notif['title'] }}</span>
                                                <span class="notif-time-chip">{{ $notif['time'] }}</span>
                                            </div>
                                            <div class="text-body-secondary" style="font-size: 0.76rem; line-height: 1.4;">
                                                {{ $notif['desc'] }}
                                            </div>
                                        </div>
                                    </a>
                                @empty
                                    <div class="text-center py-5 px-3 text-body-secondary">
                                        <span class="d-inline-flex align-items-center justify-content-center rounded-circle bg-light border mb-2" style="width: 48px; height: 48px;">
                                            <i class="bi bi-bell-slash fs-5 text-muted"></i>
                                        </span>
                                        <div class="small fw-semibold text-dark">Tidak ada notifikasi baru</div>
                                        <div style="font-size: 0.75rem;">Semua operasional transaksi &amp; tagihan terpantau lancar.</div>
                                    </div>
                                @endforelse
                            </div>

                            <div class="notif-dropdown-footer">
                                <a href="{{ route('admin.transaksi.index') }}" class="notif-footer-btn">
                                    <i class="bi bi-receipt"></i><span>Transaksi</span>
                                </a>
                                <a href="{{ route('admin.angsuran.index') }}" class="notif-footer-btn">
                                    <i class="bi bi-wallet2"></i><span>Tagihan</span>
                                </a>
                            </div>
                        </div>
                    </div>

                    <!-- 2. Help Modal Button (?) -->
                    <button type="button"
                            class="topbar-icon-btn"
                            data-bs-toggle="modal"
                            data-bs-target="#adminHelpModal"
                            title="Bantuan & Panduan Sistem">
                        <i class="bi bi-question-circle"></i>
                    </button>

                    <!-- 3. Settings / Profile Button (⚙) -->
                    <a href="{{ route('profile.edit') }}"
                       class="topbar-icon-btn"
                       title="Pengaturan Profil & Keamanan">
                        <i class="bi bi-gear"></i>
                    </a>

                    <!-- Vertical Divider -->
                    <div class="topbar-divider" aria-hidden="true"></div>

                    <!-- 5. User Profile Dropdown (Admin Text + Circular Avatar) -->
                    <div class="dropdown">
                        <button type="button"
                                class="topbar-user-btn"
                                id="adminUserDropdown"
                                data-bs-toggle="dropdown"
                                aria-expanded="false"
                                title="Akun Administrator">
                            <span class="topbar-user-name">Admin</span>
                            <span class="topbar-avatar" aria-hidden="true"></span>
                        </button>
                        <ul class="dropdown-menu dropdown-menu-end shadow-sm" style="min-width: 220px;" aria-labelledby="adminUserDropdown">
                            <li class="px-3 py-2 border-bottom">
                                <div class="fw-semibold small text-body">{{ $adminName }}</div>
                                @if($adminEmail)
                                    <div class="text-body-secondary" style="font-size: 0.75rem;">{{ $adminEmail }}</div>
                                @endif
                                <span class="badge bg-primary-subtle text-primary mt-1">{{ $adminRole }}</span>
                            </li>
                            <li>
                                <a class="dropdown-item d-flex align-items-center gap-2 py-2" href="{{ route('profile.edit') }}">
                                    <i class="bi bi-person-gear text-body-secondary"></i>
                                    <span>Pengaturan Akun</span>
                                </a>
                            </li>
                            <li>
                                <a class="dropdown-item d-flex align-items-center gap-2 py-2" href="{{ route('admin.dashboard') }}">
                                    <i class="bi bi-speedometer2 text-body-secondary"></i>
                                    <span>Dashboard Ringkasan</span>
                                </a>
                            </li>
                            <li><hr class="dropdown-divider my-1"></li>
                            <li>
                                <button type="button" class="dropdown-item d-flex align-items-center gap-2 py-2 text-danger" data-bs-toggle="modal" data-bs-target="#logoutModal">
                                    <i class="bi bi-box-arrow-right"></i>
                                    <span>Keluar Sistem</span>
                                </button>
                            </li>
                        </ul>
                    </div>
                </div>
            </header>

            <!-- Konten Utama -->
            <main id="mainContent" class="app-content">
                @include('partials.flash-notifications')

                @yield('content')
            </main>
        </div>
    </div>

    <!-- Modal Bantuan & Panduan Sistem (?) -->
    <div class="modal fade" id="adminHelpModal" tabindex="-1" aria-labelledby="adminHelpModalLabel" aria-hidden="true">
        <div class="modal-dialog modal-dialog-centered modal-lg">
            <div class="modal-content">
                <div class="modal-header">
                    <div class="d-flex align-items-center gap-2">
                        <span class="kpi-icon bg-primary-subtle text-primary" style="width: 32px; height: 32px; font-size: 0.95rem;">
                            <i class="bi bi-question-circle"></i>
                        </span>
                        <div>
                            <h2 class="modal-title h6 fw-semibold mb-0" id="adminHelpModalLabel">Pusat Bantuan & Panduan Portal Admin TERA</h2>
                            <small class="text-body-secondary">PT Utama Telekomindo — Sistem Manajemen Operasional Telekomunikasi</small>
                        </div>
                    </div>
                    <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Tutup"></button>
                </div>
                <div class="modal-body">
                    <div class="row g-3 mb-3">
                        <div class="col-md-6">
                            <div class="p-3 bg-body-tertiary rounded border h-100">
                                <h6 class="fw-bold mb-2 text-dark"><i class="bi bi-file-earmark-plus text-primary me-2"></i>Alur Permintaan Sewa Masuk</h6>
                                <p class="small text-body-secondary mb-0">
                                    Ketika klien mengajukan sewa dari portal, notifikasi akan muncul di lonceng. Admin dapat meninjau di <strong>Transaksi Sewa</strong>, menerbitkan penawaran harga, dan mengonfirmasi kontrak sewa.
                                </p>
                            </div>
                        </div>
                        <div class="col-md-6">
                            <div class="p-3 bg-body-tertiary rounded border h-100">
                                <h6 class="fw-bold mb-2 text-dark"><i class="bi bi-cash-coin text-success me-2"></i>Verifikasi Pembayaran & Invoice</h6>
                                <p class="small text-body-secondary mb-0">
                                    Bukti transfer yang dikirim klien akan masuk antrean verifikasi di <strong>Monitoring Angsuran</strong>. Notifikasi tempo juga otomatis mendeteksi tagihan yang mendekati/melewati jatuh tempo.
                                </p>
                            </div>
                        </div>
                    </div>

                    @php
                        $adminHelpHotline = config('tera.company_phone', '+62 815-9507-569');
                        $adminHelpWaDigits = \App\Services\WhatsAppNotificationService::formatPhoneNumber(config('tera.admin_wa_number', '+62 815-9507-569'));
                        $adminHelpEmail1 = config('tera.company_email', 'pt.utama@ymail.com');
                        $adminHelpEmail2 = config('tera.company_email_alt', 'info@utel.co.id');
                    @endphp
                    <div class="p-3 border rounded bg-white mb-2">
                        <div class="d-flex align-items-center justify-content-between flex-wrap gap-2">
                            <div>
                                <span class="fw-semibold text-dark d-block">Kontak Dukungan Teknis &amp; Hotline Resmi:</span>
                                <span class="small text-body-secondary">
                                    Email: <a href="mailto:{{ $adminHelpEmail1 }}" class="text-decoration-none fw-medium">{{ $adminHelpEmail1 }}</a> / <a href="mailto:{{ $adminHelpEmail2 }}" class="text-decoration-none fw-medium">{{ $adminHelpEmail2 }}</a>
                                    &nbsp;|&nbsp;
                                    Hotline WA: <a href="https://wa.me/{{ $adminHelpWaDigits }}" target="_blank" rel="noopener noreferrer" class="text-decoration-none fw-medium">{{ $adminHelpHotline }}</a>
                                </span>
                            </div>
                            <a href="https://wa.me/{{ $adminHelpWaDigits }}" target="_blank" rel="noopener noreferrer" class="btn btn-sm btn-outline-success">
                                <i class="bi bi-whatsapp me-1"></i>Hubungi Tim Teknis
                            </a>
                        </div>
                    </div>
                </div>
                <div class="modal-footer">
                    <button type="button" class="btn btn-sm btn-primary" data-bs-dismiss="modal">Mengerti</button>
                </div>
            </div>
        </div>
    </div>

    <!-- Modal Konfirmasi Logout -->
    <div class="modal fade" id="logoutModal" tabindex="-1" aria-labelledby="logoutModalLabel" aria-hidden="true">
        <div class="modal-dialog modal-dialog-centered modal-sm">
            <div class="modal-content border-0 shadow-lg rounded-4 overflow-hidden">
                <div class="modal-header border-bottom bg-white py-3 px-4 d-flex align-items-center justify-content-between">
                    <div class="d-flex align-items-center gap-2">
                        <span class="d-inline-flex align-items-center justify-content-center rounded-3 bg-danger-subtle text-danger flex-shrink-0" style="width: 34px; height: 34px;">
                            <i class="bi bi-box-arrow-right"></i>
                        </span>
                        <h2 class="modal-title h6 fw-bold text-dark mb-0" id="logoutModalLabel">Konfirmasi Logout</h2>
                    </div>
                    <button type="button" class="btn-close shadow-none" data-bs-dismiss="modal" aria-label="Tutup"></button>
                </div>
                <div class="modal-body text-body-secondary small px-4 py-3">
                    Apakah Anda yakin ingin keluar dari sistem TERA? Sesi aktif Anda akan diakhiri dan Anda akan diarahkan kembali ke halaman login.
                </div>
                <div class="modal-footer bg-light border-top px-4 py-3 d-flex justify-content-end gap-2">
                    <button type="button" class="btn btn-sm btn-light border px-3 rounded-3 fw-medium" data-bs-dismiss="modal">Batal</button>
                    <form method="POST" action="{{ route('logout') }}" class="d-inline">
                        @csrf
                        <button type="submit" class="btn btn-sm btn-danger px-3 rounded-3 fw-semibold shadow-sm d-inline-flex align-items-center gap-1">
                            <i class="bi bi-box-arrow-right"></i><span>Ya, Keluar</span>
                        </button>
                    </form>
                </div>
            </div>
        </div>
    </div>

    @stack('modals')

    <script>
        document.addEventListener('show.bs.modal', function (event) {
            const modalEl = event.target;
            if (modalEl && modalEl.parentElement !== document.body && !modalEl.closest('form')) {
                document.body.appendChild(modalEl);
            }
        });

        // Cegah menu dropdown di dalam tabel bertabrakan dengan baris di bawahnya
        document.addEventListener('show.bs.dropdown', function (event) {
            const row = event.target?.closest?.('tr');
            if (row) row.classList.add('tera-dropdown-open');
        });
        document.addEventListener('hide.bs.dropdown', function (event) {
            const row = event.target?.closest?.('tr');
            if (row) row.classList.remove('tera-dropdown-open');
        });

        // Batas ukuran upload global (maks 2 MB untuk gambar, 3 MB untuk dokumen) agar server tidak berat
        document.addEventListener('change', function (event) {
            const input = event.target;
            if (!input || input.tagName !== 'INPUT' || input.type !== 'file' || !input.files || !input.files.length) return;
            const file = input.files[0];
            const isImage = (file.type && file.type.startsWith('image/')) || /\.(jpe?g|png|webp|gif)$/i.test(file.name || '');
            const maxMb = parseFloat(input.dataset.maxMb || (isImage ? '2' : '3')) || 2;
            const maxBytes = maxMb * 1024 * 1024;
            if (file.size > maxBytes) {
                const sizeMb = (file.size / (1024 * 1024)).toFixed(2);
                alert(`Ukuran berkas "${file.name}" (${sizeMb} MB) melebihi batas maksimal ${maxMb} MB. Silakan kompres gambar/berkas terlebih dahulu agar tidak membebani server.`);
                input.value = '';
            }
        });

        document.addEventListener('DOMContentLoaded', function () {
            const toggleBtn = document.getElementById('sidebarToggleBtn');
            const closeBtn = document.getElementById('sidebarCloseBtn');
            const sidebar = document.getElementById('appSidebar');
            const backdrop = document.getElementById('sidebarBackdrop');

            function setSidebarOpen(open) {
                if (!sidebar) return;
                sidebar.classList.toggle('show', open);
                if (backdrop) backdrop.classList.toggle('show', open);
                document.body.classList.toggle('sidebar-open', open);
                if (toggleBtn) toggleBtn.setAttribute('aria-expanded', open ? 'true' : 'false');
                if (open) {
                    const activeLink = sidebar.querySelector('.nav-link.active');
                    activeLink?.scrollIntoView({ block: 'nearest' });
                }
            }

            function toggleSidebar() {
                if (!sidebar) return;
                setSidebarOpen(!sidebar.classList.contains('show'));
            }

            function closeSidebar() {
                setSidebarOpen(false);
            }

            toggleBtn?.addEventListener('click', toggleSidebar);
            closeBtn?.addEventListener('click', closeSidebar);
            backdrop?.addEventListener('click', closeSidebar);

            sidebar?.querySelectorAll('.nav-link').forEach(function (link) {
                link.addEventListener('click', function () {
                    if (window.innerWidth < 992) {
                        closeSidebar();
                    }
                });
            });

            window.addEventListener('resize', function () {
                if (window.innerWidth >= 992 && sidebar?.classList.contains('show')) {
                    closeSidebar();
                }
            });

            document.addEventListener('keydown', function (event) {
                if (event.key === 'Escape' && sidebar?.classList.contains('show')) {
                    closeSidebar();
                }
            });
        });
    </script>
    @stack('scripts')
</body>
</html>
