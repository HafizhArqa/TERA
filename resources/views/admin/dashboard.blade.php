@extends('layouts.admin')

@section('title', 'Dashboard Overview')

@push('styles')
<style>
/* ── Spacing Utilities & Icon Gaps ── */
.gap-1 { gap: 0.25rem !important; }
.gap-1\.5 { gap: 0.375rem !important; }
.gap-2 { gap: 0.5rem !important; }
.gap-2\.5 { gap: 0.625rem !important; }
.gap-3 { gap: 1rem !important; }
.me-1 { margin-right: 0.25rem !important; }
.me-1\.5 { margin-right: 0.375rem !important; }
.me-2 { margin-right: 0.5rem !important; }
.ms-1 { margin-left: 0.25rem !important; }
.ms-1\.5 { margin-left: 0.375rem !important; }
.ms-2 { margin-left: 0.5rem !important; }
.px-2\.5 { padding-left: 0.625rem !important; padding-right: 0.625rem !important; }
.px-3\.5 { padding-left: 0.875rem !important; padding-right: 0.875rem !important; }
.py-1\.5 { padding-top: 0.375rem !important; padding-bottom: 0.375rem !important; }

/* ── Modal Log Audit Trail Card Styling ── */
.admin-log-card {
    background: #ffffff;
    border: 1px solid #e2e8f0;
    border-radius: 0.75rem;
    padding: 1.15rem 1.25rem;
    transition: transform 0.15s ease, box-shadow 0.15s ease, border-color 0.15s ease;
    position: relative;
}
.admin-log-card:hover {
    transform: translateY(-2px);
    box-shadow: 0 8px 20px rgba(0, 0, 0, 0.06) !important;
    border-color: #cbd5e1 !important;
}
</style>
@endpush

@section('content')
<div class="container-fluid px-0">

    <!-- Page Header (Clean, Tanpa Tombol Header Samping) -->
    <header class="pb-3 mb-4 border-bottom">
        <h1 class="h4 fw-semibold mb-1">Dashboard</h1>
        <p class="text-body-secondary small mb-0">Ringkasan inventaris perangkat telekomunikasi, kontrak sewa B2B, dan penerimaan kas.</p>
    </header>

    <!-- 4 KPI Summary Cards (Warna Biru Senada Tanpa Gradient & Navigasi Cepat) -->
    <section aria-label="Ringkasan Metrik Utama" class="row g-3 mb-4">
        <!-- 1. Total Unit -> Navigasi ke Kelola Unit -->
        <div class="col-12 col-sm-6 col-xl-3">
            <a href="{{ route('admin.units.index') }}" class="card h-100 kpi-card-blue-solid shadow-sm text-decoration-none">
                <div class="card-body p-4 d-flex flex-column justify-content-between">
                    <div class="d-flex justify-content-between align-items-start mb-3">
                        <span class="kpi-icon-blue-solid">
                            <i class="bi bi-box-seam-fill"></i>
                        </span>
                        <span class="kpi-badge-blue-solid">
                            Total Aset
                        </span>
                    </div>
                    <div>
                        <h2 class="small text-body-secondary fw-semibold mb-1">Total Unit</h2>
                        <p class="h3 fw-bold text-dark mb-1">{{ number_format($totalUnit ?? 0) }}</p>
                        <small class="text-secondary fw-medium d-inline-flex align-items-center" style="font-size: 0.75rem;">
                            <i class="bi bi-layers me-1"></i>Katalog inventaris terdata
                        </small>
                    </div>
                </div>
            </a>
        </div>

        <!-- 2. Unit Tersedia -> Navigasi ke Unit Status Tersedia -->
        <div class="col-12 col-sm-6 col-xl-3">
            <a href="{{ route('admin.units.index', ['status_unit' => 'Tersedia']) }}" class="card h-100 kpi-card-blue-solid shadow-sm text-decoration-none">
                <div class="card-body p-4 d-flex flex-column justify-content-between">
                    <div class="d-flex justify-content-between align-items-start mb-3">
                        <span class="kpi-icon-blue-solid">
                            <i class="bi bi-check-circle-fill"></i>
                        </span>
                        <span class="kpi-badge-blue-solid">
                            Siap Disewa
                        </span>
                    </div>
                    <div>
                        <h2 class="small text-body-secondary fw-semibold mb-1">Unit Tersedia</h2>
                        <p class="h3 fw-bold text-dark mb-1">{{ number_format($unitTersedia ?? 0) }}</p>
                        <small class="text-secondary fw-medium d-inline-flex align-items-center" style="font-size: 0.75rem;">
                            <i class="bi bi-shield-check me-1"></i>{{ round(($unitTersedia / max(1, ($totalUnit ?? 1))) * 100) }}% siap di gudang
                        </small>
                    </div>
                </div>
            </a>
        </div>

        <!-- 3. Unit Disewa -> Scroll ke Tabel Unit Yang Sedang Disewa -->
        <div class="col-12 col-sm-6 col-xl-3">
            <a href="#sectionUnitDisewa" class="card h-100 kpi-card-blue-solid shadow-sm text-decoration-none">
                <div class="card-body p-4 d-flex flex-column justify-content-between">
                    <div class="d-flex justify-content-between align-items-start mb-3">
                        <span class="kpi-icon-blue-solid">
                            <i class="bi bi-broadcast"></i>
                        </span>
                        <span class="kpi-badge-blue-solid">
                            Sedang Disewa
                        </span>
                    </div>
                    <div>
                        <h2 class="small text-body-secondary fw-semibold mb-1">Unit Disewa</h2>
                        <p class="h3 fw-bold text-dark mb-1">{{ number_format($unitDisewa ?? 0) }}</p>
                        <small class="text-secondary fw-medium d-inline-flex align-items-center" style="font-size: 0.75rem;">
                            <i class="bi bi-geo-alt me-1"></i>{{ round(($unitDisewa / max(1, ($totalUnit ?? 1))) * 100) }}% terpasang on-site
                        </small>
                    </div>
                </div>
            </a>
        </div>

        <!-- 4. Kontrak Aktif -> Navigasi ke Transaksi Sewa Aktif -->
        <div class="col-12 col-sm-6 col-xl-3">
            <a href="{{ route('admin.transaksi.index', ['status' => 'Aktif']) }}" class="card h-100 kpi-card-blue-solid shadow-sm text-decoration-none">
                <div class="card-body p-4 d-flex flex-column justify-content-between">
                    <div class="d-flex justify-content-between align-items-start mb-3">
                        <span class="kpi-icon-blue-solid">
                            <i class="bi bi-file-earmark-check-fill"></i>
                        </span>
                        <span class="kpi-badge-blue-solid">
                            Kontrak Berjalan
                        </span>
                    </div>
                    <div>
                        <h2 class="small text-body-secondary fw-semibold mb-1">Kontrak Aktif</h2>
                        <p class="h3 fw-bold text-dark mb-1">{{ number_format($kontrakAktif ?? 0) }}</p>
                        <small class="text-secondary fw-medium d-inline-flex align-items-center" style="font-size: 0.75rem;">
                            <i class="bi bi-buildings me-1"></i>Mitra B2B aktif sewa
                        </small>
                    </div>
                </div>
            </a>
        </div>
    </section>

    <!-- Chart & Secondary Metrics -->
    <section aria-label="Grafik Pendapatan dan Aktivitas" class="row g-4 mb-4">
        <div class="col-12 col-lg-8">
            <article class="card bg-white border h-100 d-flex flex-column shadow-sm">
                <header class="card-header bg-white py-3 px-4 d-flex justify-content-between align-items-center flex-wrap gap-2 border-bottom">
                    <div>
                        <h2 class="h6 fw-semibold text-dark mb-0">Pendapatan Sewa Unit</h2>
                        <p class="small text-body-secondary mb-0">Ringkasan penagihan 6 bulan terakhir</p>
                    </div>
                    <span class="badge bg-light text-body-secondary border fw-medium">6 Bulan Terakhir</span>
                </header>
                <div class="card-body p-4 d-flex flex-column flex-grow-1">
                    <div class="flex-grow-1" style="position: relative; min-height: 310px; width: 100%;">
                        <canvas id="revenueChart"></canvas>
                    </div>
                </div>
            </article>
        </div>

        <div class="col-12 col-lg-4 d-flex flex-column gap-4">
            <!-- Nilai Kontrak & Target -->
            <article class="card card-navy flex-shrink-0 shadow-sm border-0">
                <div class="card-body p-4">
                    <div class="small text-white-50 mb-1">Total Nilai Kontrak Aktif</div>
                    <div class="d-flex align-items-baseline justify-content-between flex-wrap gap-2 mb-3">
                        <div>
                            <span class="h4 fw-bold mb-0 text-white" title="Rp {{ number_format($totalNilaiKontrakAktif ?? 0, 0, ',', '.') }}" style="cursor: pointer;">
                                {{ \App\Helpers\CurrencyHelper::formatRingkas($totalNilaiKontrakAktif ?? 0) }}
                            </span>
                            <div class="small text-white-50" style="font-size: 0.72rem;">
                                Rp {{ number_format($totalNilaiKontrakAktif ?? 0, 0, ',', '.') }}
                            </div>
                        </div>
                        <span class="badge bg-white bg-opacity-10 text-white rounded-pill fw-normal px-2.5 py-1">{{ $kontrakAktif ?? 0 }} Kontrak</span>
                    </div>

                    <div class="card-navy-accent p-3 rounded-3" style="background-color: #2563eb;">
                        <div class="d-flex justify-content-between small text-white-50 mb-1">
                            <span>Target Bulan Ini</span>
                            <span>Kas: {{ \App\Helpers\CurrencyHelper::formatRingkas($totalKasMasuk ?? 0) }}</span>
                        </div>
                        <div class="d-flex justify-content-between align-items-center small fw-semibold text-white mb-2">
                            <span>{{ $persenTercapai ?? 0 }}% Tercapai</span>
                            <span>{{ \App\Helpers\CurrencyHelper::formatRingkas($currentMonthSum ?? 0) }} / {{ \App\Helpers\CurrencyHelper::formatRingkas($targetBulanan ?? 150000000, false) }}</span>
                        </div>
                        <div class="progress bg-white bg-opacity-25" style="height: 6px;">
                            <div class="progress-bar bg-white rounded-pill" role="progressbar" style="width: {{ min(100, $persenTercapai ?? 0) }}%;" aria-valuenow="{{ min(100, $persenTercapai ?? 0) }}" aria-valuemin="0" aria-valuemax="100"></div>
                        </div>
                    </div>
                </div>
            </article>

            <!-- Aktivitas Terkini -->
            <article class="card activity-card bg-white border shadow-sm flex-grow-1 d-flex flex-column" style="overflow: hidden; min-width: 0;">
                <header class="card-header bg-white py-3 px-4 border-bottom d-flex align-items-center justify-content-between">
                    <h2 class="h6 fw-semibold text-dark mb-0">Aktivitas Terkini</h2>
                    <span class="badge bg-light text-secondary border rounded-pill fw-normal" style="font-size: 0.7rem;">Live Log</span>
                </header>
                <div class="p-4 d-flex flex-column gap-3 flex-grow-1" style="min-width: 0; overflow: hidden;">
                    @forelse($aktivitasTerkini as $akt)
                        <div class="d-flex align-items-start gap-3" style="min-width: 0; width: 100%; overflow: hidden;">
                            <span class="activity-dot flex-shrink-0 mt-1" style="background-color: {{ $akt->color ?? '#2563eb' }}; width: 8px; height: 8px; border-radius: 50%; display: block;"></span>
                            <div class="flex-grow-1 activity-content" style="min-width: 0; max-width: calc(100% - 20px); overflow: hidden;">
                                <div class="fw-semibold text-truncate text-dark small mb-1" style="max-width: 100%; line-height: 1.3;" title="{{ $akt->judul }}">{{ $akt->judul }}</div>
                                <div class="text-body-secondary text-truncate activity-text"
                                     style="font-size: 0.725rem; line-height: 1.4; max-width: 100%; display: block; overflow: hidden; text-overflow: ellipsis; white-space: nowrap;"
                                     title="{{ $akt->waktu ? \Carbon\Carbon::parse($akt->waktu)->diffForHumans() : '-' }} &bull; {{ $akt->keterangan }}">
                                    <span class="text-uppercase text-body-tertiary fw-medium" style="font-size: 0.6875rem;">{{ $akt->waktu ? \Carbon\Carbon::parse($akt->waktu)->diffForHumans() : '-' }}</span>
                                    &bull; <span>{{ $akt->keterangan }}</span>
                                </div>
                            </div>
                        </div>
                    @empty
                        <div class="text-center py-4 text-body-secondary small">
                            Belum ada riwayat aktivitas terbaru.
                        </div>
                    @endforelse
                </div>
                <footer class="card-footer bg-white border-top-0 pt-0 pb-4 px-4 mt-auto">
                    <button type="button" 
                            class="btn btn-sm btn-outline-primary w-100 py-2 d-inline-flex align-items-center justify-content-center gap-2 fw-semibold rounded-3 shadow-xs" 
                            style="font-size: 0.825rem;"
                            data-bs-toggle="modal" 
                            data-bs-target="#modalLogAktivitasAdmin">
                        <i class="bi bi-clock-history"></i>
                        <span>Lihat Semua Aktivitas Admin</span>
                    </button>
                </footer>
            </article>
        </div>
    </section>

    <!-- Tabel Unit Disewa Terkini -->
    <section id="sectionUnitDisewa" aria-label="Unit Yang Sedang Disewa" class="card shadow-sm border rounded-3 overflow-hidden mb-4">
        <header class="card-header bg-white py-3 px-4 d-flex justify-content-between align-items-center flex-wrap gap-2 border-bottom">
            <div>
                <div class="d-flex align-items-center gap-2">
                    <h2 class="h6 fw-bold text-dark mb-0">Unit Yang Sedang Disewa</h2>
                    <span class="badge bg-primary text-white rounded-pill px-2.5 py-0.5 fw-semibold" style="font-size: 0.72rem;">
                        {{ number_format($unitDisewaList->total()) }} Unit Aktif
                    </span>
                </div>
                <p class="small text-body-secondary mb-0 mt-0.5">Perangkat aktif yang terpasang di site operasional mitra korporat.</p>
            </div>
            <a href="{{ route('admin.units.index', ['status_unit' => 'Disewa']) }}" class="btn btn-sm btn-outline-primary rounded-3 fw-semibold px-3 py-1.5 d-inline-flex align-items-center gap-1.5 shadow-xs" style="font-size: 0.8rem;">
                <span>Kelola Seluruh Unit</span>
                <i class="bi bi-arrow-right"></i>
            </a>
        </header>

        <div class="tera-table-container">
            <table class="table tera-floating-table align-middle mb-0">
                <thead>
                    <tr>
                        <th class="ps-3" style="min-width: 240px;">Unit &amp; Tipe</th>
                        <th style="min-width: 140px;">Kode Unit</th>
                        <th style="min-width: 220px;">Mitra Klien</th>
                        <th style="min-width: 180px;">Lokasi Site</th>
                        <th style="min-width: 150px;">Estimasi Kembali</th>
                        <th class="pe-3 text-end" style="min-width: 100px;">Status</th>
                    </tr>
                </thead>
                <tbody>
                    @forelse($unitDisewaList as $u)
                        <tr>
                            <td class="ps-4">
                                <div class="d-flex align-items-center gap-3">
                                    <div class="rounded-3 border bg-white d-flex align-items-center justify-content-center flex-shrink-0 overflow-hidden shadow-2xs p-1" style="width: 48px; height: 48px;">
                                        @if($u->gambar)
                                            <img src="{{ $u->gambar_url }}" alt="{{ $u->nama_unit }}" class="w-100 h-100 object-fit-contain" style="object-position: center;">
                                        @else
                                            <i class="bi bi-broadcast text-secondary fs-5"></i>
                                        @endif
                                    </div>
                                    <div>
                                        <div class="fw-bold text-dark" style="font-size: 0.86rem;">{{ $u->nama_unit }}</div>
                                        <small class="text-secondary font-monospace" style="font-size: 0.75rem;">{{ $u->merk }} &bull; {{ $u->kategori }}</small>
                                    </div>
                                </div>
                            </td>
                            <td>
                                <span class="badge bg-light text-dark border font-monospace px-2.5 py-1" style="font-size: 0.78rem;">{{ $u->kode_unit }}</span>
                            </td>
                            <td>
                                <div class="fw-semibold text-dark" style="font-size: 0.85rem;">{{ $u->klien_aktif ?: 'Perusahaan Mitra' }}</div>
                            </td>
                            <td class="text-body-secondary" style="font-size: 0.83rem;">
                                <i class="bi bi-geo-alt text-danger me-1"></i>{{ $u->lokasi ?: 'Site Operasional' }}
                            </td>
                            <td class="text-body-secondary text-nowrap" style="font-size: 0.83rem;">
                                <i class="bi bi-calendar3 me-1 text-secondary"></i>{{ $u->tgl_kembali ? \Carbon\Carbon::parse($u->tgl_kembali)->format('d M Y') : 'Kontrak Berjalan' }}
                            </td>
                            <td class="pe-4 text-end">
                                <span class="badge bg-primary-subtle text-primary border border-primary-subtle rounded-pill px-2.5 py-1 fw-semibold" style="font-size: 0.75rem;">
                                    <span class="rounded-circle bg-primary me-1" style="width: 6px; height: 6px; display: inline-block;"></span>
                                    @if((int) ($u->stok ?? 0) > 0 && (int) ($u->stok_disewa ?? 0) > 0)
                                        Disewa {{ $u->stok_disewa }}/{{ $u->stok_total }}
                                    @else
                                        Disewa
                                    @endif
                                </span>
                            </td>
                        </tr>
                    @empty
                        <tr>
                            <td colspan="6" class="text-center py-5 text-body-secondary">
                                <i class="bi bi-broadcast fs-2 d-block mb-2 text-muted"></i>
                                <span class="fw-medium">Tidak ada unit yang sedang disewa saat ini.</span>
                            </td>
                        </tr>
                    @endforelse
                </tbody>
            </table>
        </div>

        <!-- Pagination Unit Disewa -->
        <div class="card-footer bg-white p-3 border-top">
            {{ $unitDisewaList->links('partials.admin-pagination', ['label' => 'unit disewa', 'perPageParam' => 'per_page_unit']) }}
        </div>
    </section>

</div>

<!-- ======================================================== -->
<!-- MODAL AUDIT TRAIL & SEMUA AKTIVITAS ADMIN                -->
<!-- ======================================================== -->
<div class="modal fade" id="modalLogAktivitasAdmin" tabindex="-1" aria-labelledby="modalLogAktivitasAdminLabel" aria-hidden="true">
    <div class="modal-dialog modal-lg modal-dialog-centered modal-dialog-scrollable" style="max-width: min(680px, calc(100vw - 1rem));">
        <div class="modal-content border-0 shadow-lg rounded-4 overflow-hidden">
            <!-- Modal Header (Biru Sidebar TERA #00174B, High Contrast & Modern) -->
            <div class="modal-header text-white p-3 px-3 px-sm-4 d-flex align-items-start align-items-sm-center justify-content-between gap-2" style="background-color: #00174B; border-bottom: 1px solid rgba(255, 255, 255, 0.12);">
                <div class="d-flex align-items-center min-w-0" style="gap: 12px;">
                    <div class="rounded-3 d-flex align-items-center justify-content-center flex-shrink-0" style="width: 40px; height: 40px; font-size: 1.15rem; background-color: #2563eb; color: #ffffff; box-shadow: 0 2px 8px rgba(37, 99, 235, 0.45);">
                        <i class="bi bi-clock-history"></i>
                    </div>
                    <div class="min-w-0">
                        <div class="d-flex align-items-center flex-wrap" style="gap: 8px;">
                            <h5 class="modal-title fw-bold text-white mb-0" id="modalLogAktivitasAdminLabel" style="font-size: 0.98rem;">
                                Audit Trail &amp; Log Aktivitas Admin
                            </h5>
                        </div>
                        <p class="small mb-0 mt-1" style="color: #cbd5e1; font-size: 0.78rem; line-height: 1.35;">
                            Riwayat lengkap tindakan administratif, modul transaksi kontrak sewa, dan status unit.
                        </p>
                    </div>
                </div>
                <button type="button" class="btn-close btn-close-white shadow-none flex-shrink-0 mt-1 mt-sm-0" data-bs-dismiss="modal" aria-label="Tutup"></button>
            </div>

            <!-- Toolbar Search & Filter Modal -->
            <div class="p-3 bg-light border-bottom d-flex flex-column flex-shrink-0" style="gap: 10px;">
                <div class="position-relative w-100">
                    <i class="bi bi-search position-absolute top-50 start-0 translate-middle-y ms-3 text-secondary" style="font-size: 0.85rem;"></i>
                    <input type="text" id="searchLogInput" class="form-control form-control-sm rounded-3 ps-5 bg-white shadow-2xs" placeholder="Cari aktivitas, admin, kontrak..." style="font-size: 0.82rem; height: 38px; border-color: #cbd5e1;">
                </div>
                <div class="d-flex align-items-center flex-wrap" style="gap: 6px;">
                    <span class="small fw-bold text-dark me-1 d-inline-flex align-items-center" style="font-size: 0.76rem;">
                        <i class="bi bi-funnel-fill text-primary" style="margin-right: 5px;"></i>Filter:
                    </span>
                    <button type="button" class="btn btn-sm btn-primary filter-log-btn active rounded-pill px-3 py-1.5 fw-semibold d-inline-flex align-items-center shadow-xs" data-filter="all" style="font-size: 0.74rem;">
                        <i class="bi bi-grid-fill" style="margin-right: 5px;"></i>Semua ({{ count($allAdminLogs) }})
                    </button>
                    <button type="button" class="btn btn-sm bg-white text-primary border border-primary-subtle filter-log-btn rounded-pill px-3 py-1.5 fw-semibold d-inline-flex align-items-center" data-filter="transaksi" style="font-size: 0.74rem;">
                        <i class="bi bi-receipt" style="margin-right: 5px;"></i>Transaksi &amp; Kontrak
                    </button>
                    <button type="button" class="btn btn-sm bg-white filter-log-btn rounded-pill px-3 py-1.5 fw-semibold d-inline-flex align-items-center" data-filter="unit" style="font-size: 0.74rem; color: #92400e; border: 1px solid #f59e0b;">
                        <i class="bi bi-broadcast" style="margin-right: 5px;"></i>Inventaris Unit
                    </button>
                </div>
            </div>

            <!-- Modal Body with Activity Cards -->
            <div class="modal-body p-3 p-md-4" style="background-color: #f8fafc; overflow-y: auto; -webkit-overflow-scrolling: touch;">
                <div class="d-flex flex-column" id="adminLogList" style="gap: 12px;">
                    @forelse($allAdminLogs as $log)
                        <div class="admin-log-card border rounded-3 p-3 bg-white transition-all admin-log-item"
                             data-tipe="{{ $log->tipe }}"
                             data-search="{{ strtolower($log->judul . ' ' . $log->deskripsi . ' ' . $log->referensi . ' ' . $log->user_nama . ' ' . $log->tipe_label) }}"
                             style="box-shadow: 0 1px 4px rgba(0,0,0,0.05); min-width: 0; overflow-wrap: anywhere;">
                            
                            <!-- Header Row: User Info, Role, Category Badge, Timestamp -->
                            <div class="d-flex flex-wrap justify-content-between align-items-start align-items-sm-center pb-2 mb-2 border-bottom" style="gap: 8px;">
                                <div class="d-flex align-items-center flex-wrap min-w-0" style="gap: 6px;">
                                    <!-- Avatar Initials -->
                                    <span class="rounded-circle d-inline-flex align-items-center justify-content-center fw-bold flex-shrink-0 shadow-2xs"
                                          style="width: 30px; height: 30px; background-color: {{ $log->avatar_bg }}; color: {{ $log->avatar_color }}; font-size: 0.72rem;">
                                        {{ strtoupper(substr($log->user_nama, 0, 2)) }}
                                    </span>
                                    
                                    <!-- User Name -->
                                    <span class="fw-bold text-dark text-break" style="font-size: 0.84rem;">{{ $log->user_nama }}</span>
                                    
                                    <!-- Role Badge -->
                                    <span class="badge bg-light text-secondary border rounded-pill px-2 py-0.5 d-inline-flex align-items-center" style="font-size: 0.67rem;">
                                        <i class="bi bi-person-badge text-primary" style="margin-right: 4px;"></i>
                                        <span>{{ $log->user_role }}</span>
                                    </span>
                                    
                                    <!-- Category Badge -->
                                    <span class="badge {{ $log->badge }} rounded-pill px-2 py-0.5 d-inline-flex align-items-center" style="font-size: 0.67rem;">
                                        <i class="bi {{ $log->icon }}" style="margin-right: 4px;"></i>
                                        <span>{{ $log->tipe_label }}</span>
                                    </span>
                                </div>

                                <!-- Timestamp -->
                                <div class="small text-secondary d-inline-flex flex-wrap align-items-center ms-sm-auto" style="font-size: 0.72rem; gap: 4px;">
                                    <i class="bi bi-clock-history text-primary" style="margin-right: 2px;"></i>
                                    <span class="fw-semibold text-dark">{{ $log->waktu ? \Carbon\Carbon::parse($log->waktu)->translatedFormat('d M Y, H:i') : '-' }}</span>
                                    <span class="text-body-tertiary">({{ $log->waktu ? \Carbon\Carbon::parse($log->waktu)->diffForHumans() : '-' }})</span>
                                </div>
                            </div>

                            <!-- Body: Action Title, Description & Reference -->
                            <div class="pt-1">
                                <div class="fw-bold text-dark mb-1 d-flex align-items-start" style="font-size: 0.85rem; gap: 7px;">
                                    <i class="bi bi-check-circle-fill text-success flex-shrink-0 mt-1" style="font-size: 0.8rem;"></i>
                                    <span class="text-break">{{ $log->judul }}</span>
                                </div>
                                
                                <p class="text-secondary small mb-2 ps-0 ps-sm-4 text-break" style="font-size: 0.81rem; line-height: 1.5;">
                                    {{ $log->deskripsi }}
                                </p>

                                @if(!empty($log->referensi))
                                    <div class="ps-0 ps-sm-4">
                                        <span class="badge bg-light text-dark border font-monospace px-2 py-1 d-inline-flex align-items-center text-wrap text-start" style="font-size: 0.71rem; max-width: 100%; word-break: break-word;">
                                            <i class="bi bi-link-45deg text-primary flex-shrink-0" style="margin-right: 4px; font-size: 0.88rem;"></i>
                                            <span>{{ $log->referensi }}</span>
                                        </span>
                                    </div>
                                @endif
                            </div>
                        </div>
                    @empty
                        <div class="text-center py-5 text-body-secondary bg-white rounded-3 border">
                            <i class="bi bi-clock-history fs-1 d-block mb-2 text-muted opacity-50"></i>
                            <span class="fw-medium">Belum ada riwayat aktivitas admin yang tercatat.</span>
                        </div>
                    @endforelse
                </div>

                <!-- Empty State for Live Search -->
                <div id="emptyLogState" class="text-center py-5 text-body-secondary bg-white rounded-3 border" style="display: none;">
                    <i class="bi bi-search fs-2 d-block mb-2 text-muted opacity-50"></i>
                    <span class="fw-medium">Tidak ada aktivitas admin yang cocok dengan pencarian atau filter Anda.</span>
                </div>
            </div>

            <!-- Modal Footer -->
            <div class="modal-footer bg-light p-2.5 px-3 px-sm-4 d-flex flex-wrap justify-content-between align-items-center gap-2">
                <span class="small text-secondary d-flex align-items-center" style="font-size: 0.76rem;">
                    <i class="bi bi-info-circle-fill text-primary flex-shrink-0" style="margin-right: 6px;"></i>
                    <span>Menampilkan {{ count($allAdminLogs) }} aktivitas admin terkini.</span>
                </span>
                <button type="button" class="btn btn-sm btn-secondary px-3 py-1.5 rounded-3 fw-semibold shadow-xs" data-bs-dismiss="modal">
                    Tutup
                </button>
            </div>
        </div>
    </div>
</div>
        </div>
    </div>
</div>

@push('scripts')
<script>
document.addEventListener("DOMContentLoaded", function () {
    const canvas = document.getElementById('revenueChart');
    if (canvas) {
        const ctx = canvas.getContext('2d');
        const chartLabels = @json($chartLabels ?? []);
        const chartDataJuta = @json($chartDataJuta ?? []);
        const chartDataRaw = @json($chartDataRaw ?? []);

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
                labels: chartLabels,
                datasets: [{
                    label: 'Billing & Penerimaan Sewa',
                    data: chartDataJuta,
                    borderColor: '#2563eb',
                    backgroundColor: '#2563eb',
                    borderWidth: 2.5,
                    tension: 0,
                    fill: false,
                    pointBackgroundColor: '#2563eb',
                    pointBorderColor: '#ffffff',
                    pointBorderWidth: 2,
                    pointRadius: 4.5,
                    pointHoverRadius: 6.5,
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
                            label: function(context) {
                                const valRaw = chartDataRaw[context.dataIndex] ?? (context.parsed.y * 1000000);
                                const exact = 'Rp ' + Math.round(Number(valRaw) || 0).toLocaleString('id-ID');
                                return Math.abs(Number(valRaw) || 0) >= 1000000
                                    ? exact + ' (' + formatRupiahRingkas(valRaw, false) + ')'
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
    }

    // Live Search & Filter Modal Log Admin
    const searchLogInput = document.getElementById('searchLogInput');
    const logItems = document.querySelectorAll('.admin-log-item');
    const emptyLogState = document.getElementById('emptyLogState');
    const filterLogBtns = document.querySelectorAll('.filter-log-btn');
    let activeLogFilter = 'all';

    function filterAdminLogs() {
        const query = searchLogInput ? searchLogInput.value.toLowerCase().trim() : '';
        let visibleCount = 0;

        logItems.forEach(item => {
            const itemType = item.getAttribute('data-tipe');
            const itemSearch = item.getAttribute('data-search') || '';
            const matchFilter = (activeLogFilter === 'all' || itemType === activeLogFilter);
            const matchQuery = !query || itemSearch.includes(query);

            if (matchFilter && matchQuery) {
                item.style.display = '';
                visibleCount++;
            } else {
                item.style.display = 'none';
            }
        });

        if (emptyLogState) {
            emptyLogState.style.display = (visibleCount === 0) ? '' : 'none';
        }
    }

    if (searchLogInput) {
        searchLogInput.addEventListener('input', filterAdminLogs);
    }

    filterLogBtns.forEach(btn => {
        btn.addEventListener('click', function() {
            filterLogBtns.forEach(b => {
                b.classList.remove('active');
                const f = b.getAttribute('data-filter');
                if (f === 'all') {
                    b.className = 'btn btn-sm bg-white text-dark border filter-log-btn rounded-pill px-3 py-1.5 fw-semibold d-inline-flex align-items-center';
                    b.style.cssText = 'font-size: 0.74rem;';
                } else if (f === 'transaksi') {
                    b.className = 'btn btn-sm bg-white text-primary border border-primary-subtle filter-log-btn rounded-pill px-3 py-1.5 fw-semibold d-inline-flex align-items-center';
                    b.style.cssText = 'font-size: 0.74rem;';
                } else if (f === 'unit') {
                    b.className = 'btn btn-sm bg-white filter-log-btn rounded-pill px-3 py-1.5 fw-semibold d-inline-flex align-items-center';
                    b.style.cssText = 'font-size: 0.74rem; color: #92400e; border: 1px solid #f59e0b;';
                }
            });

            this.classList.add('active');
            const curFilter = this.getAttribute('data-filter');
            this.style.cssText = 'font-size: 0.74rem;';
            if (curFilter === 'all') {
                this.className = 'btn btn-sm btn-primary filter-log-btn active rounded-pill px-3 py-1.5 fw-semibold d-inline-flex align-items-center shadow-xs';
            } else if (curFilter === 'transaksi') {
                this.className = 'btn btn-sm btn-primary filter-log-btn active rounded-pill px-3 py-1.5 fw-semibold text-white d-inline-flex align-items-center shadow-xs';
            } else if (curFilter === 'unit') {
                this.className = 'btn btn-sm btn-warning filter-log-btn active rounded-pill px-3 py-1.5 fw-semibold text-dark d-inline-flex align-items-center shadow-xs';
            }

            activeLogFilter = curFilter;
            filterAdminLogs();
        });
    });
});
</script>
@endpush
@endsection
