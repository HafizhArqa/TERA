@extends('layouts.admin')

@section('title', 'Ajukan Transaksi - Sewa / Rental')

@push('styles')
<style>
/* Custom Layout & Typography */
.breadcrumb-nav {
    font-size: 0.82rem;
    color: #64748b;
    margin-bottom: 0.5rem;
}
.breadcrumb-nav a {
    color: #64748b;
    text-decoration: none;
}
.breadcrumb-nav a:hover {
    color: #2563eb;
}

/* Numbered Section Circle */
.section-number {
    width: 28px;
    height: 28px;
    border-radius: 50%;
    background-color: #2563eb;
    color: #ffffff;
    display: inline-flex;
    align-items: center;
    justify-content: center;
    font-weight: 700;
    font-size: 0.85rem;
    margin-right: 0.65rem;
    flex-shrink: 0;
}
.section-header-title {
    font-size: 0.95rem;
    font-weight: 800;
    color: #0f172a;
    letter-spacing: -0.2px;
    text-transform: uppercase;
}

/* Choice Cards (Type, Duration, Site Scope) */
.choice-card {
    border: 1.5px solid #e2e8f0;
    border-radius: 14px;
    padding: 1.15rem;
    background: #ffffff;
    cursor: pointer;
    transition: all 0.2s cubic-bezier(0.4, 0, 0.2, 1);
    position: relative;
    height: 100%;
}
.choice-card:hover {
    border-color: #93c5fd;
    transform: translateY(-2px);
    box-shadow: 0 6px 18px rgba(37, 99, 235, 0.08);
}
.choice-card.active {
    border-color: #2563eb;
    background-color: #f8faff;
    box-shadow: 0 4px 14px rgba(37, 99, 235, 0.12);
}
.choice-card.active::after {
    content: "\F26E";
    font-family: "bootstrap-icons";
    position: absolute;
    top: 10px;
    right: 12px;
    color: #2563eb;
    font-size: 1.1rem;
    font-weight: bold;
}

/* ── Model Tier Switcher Cards (Section 1: Minimalist, Eye-Catching) ── */
.model-tier-card {
    border: 2px solid #e2e8f0;
    border-radius: 16px;
    padding: 1.25rem 1.35rem;
    background: #ffffff;
    cursor: pointer;
    transition: all 0.22s cubic-bezier(0.4, 0, 0.2, 1);
    position: relative;
    height: 100%;
    display: flex;
    flex-direction: column;
    justify-content: space-between;
}
.model-tier-card:hover {
    border-color: #93c5fd;
    transform: translateY(-2px);
    box-shadow: 0 8px 24px rgba(37, 99, 235, 0.08);
}
.model-tier-card.active {
    border-color: #2563eb !important;
    background-color: #eff6ff !important;
    box-shadow: 0 6px 20px rgba(37, 99, 235, 0.14) !important;
}
.model-tier-icon {
    width: 44px;
    height: 44px;
    border-radius: 12px;
    display: flex;
    align-items: center;
    justify-content: center;
    font-size: 1.25rem;
    flex-shrink: 0;
    transition: all 0.2s ease;
    background: #f1f5f9;
    color: #475569;
}
.model-tier-card.active .model-tier-icon {
    background: #2563eb !important;
    color: #ffffff !important;
    box-shadow: 0 4px 12px rgba(37, 99, 235, 0.28) !important;
}
.model-tier-title {
    font-size: 1.05rem;
    font-weight: 750;
    color: #0f172a;
    line-height: 1.2;
    transition: color 0.18s ease;
}
.model-tier-card.active .model-tier-title {
    color: #1d4ed8;
}
.model-tier-sub {
    font-size: 0.76rem;
    color: #64748b;
    font-weight: 500;
    margin-top: 0.2rem;
}
.model-tier-radio {
    width: 22px;
    height: 22px;
    border-radius: 50%;
    border: 2px solid #cbd5e1;
    display: flex;
    align-items: center;
    justify-content: center;
    font-size: 0.75rem;
    color: transparent;
    transition: all 0.2s ease;
    flex-shrink: 0;
}
.model-tier-card.active .model-tier-radio {
    border-color: #2563eb;
    background: #2563eb;
    color: #ffffff;
    box-shadow: 0 2px 6px rgba(37, 99, 235, 0.35);
}
.model-tier-perks {
    display: flex;
    flex-direction: column;
    gap: 0.45rem;
    padding-top: 0.85rem;
    margin-top: 0.85rem;
    border-top: 1px solid #f1f5f9;
}
.model-tier-card.active .model-tier-perks {
    border-top-color: #dbeafe;
}
.model-tier-item {
    font-size: 0.8rem;
    font-weight: 500;
    color: #334155;
    display: flex;
    align-items: center;
    gap: 0.5rem;
}
.model-tier-item i {
    font-size: 0.95rem;
    color: #2563eb !important;
    flex-shrink: 0;
}

/* ── Scope Choice Cards (Section 4) ── */
.scope-choice-card {
    border: 1.5px solid #e2e8f0;
    border-radius: 12px;
    padding: 1.1rem 1.25rem;
    background: #ffffff;
    cursor: pointer;
    transition: all 0.2s cubic-bezier(0.4, 0, 0.2, 1);
    position: relative;
    height: 100%;
}
.scope-choice-card:hover {
    border-color: #93c5fd;
    transform: translateY(-2px);
    box-shadow: 0 4px 14px rgba(37, 99, 235, 0.08);
}
.scope-choice-card.active {
    border-color: #2563eb !important;
    background: #f0f7ff !important;
    box-shadow: 0 4px 14px rgba(37, 99, 235, 0.12) !important;
}
.scope-choice-card .scope-icon-box {
    width: 44px;
    height: 44px;
    border-radius: 12px;
    display: flex;
    align-items: center;
    justify-content: center;
    font-size: 1.25rem;
    background: #f1f5f9;
    color: #475569;
    flex-shrink: 0;
    margin-right: 16px !important;
    transition: all 0.2s ease;
}
.scope-choice-card.active .scope-icon-box {
    background: #2563eb !important;
    color: #ffffff !important;
}
.scope-choice-card .scope-title {
    font-weight: 700;
    color: #1e293b;
    font-size: 0.95rem;
    margin-bottom: 2px;
    line-height: 1.2;
}
.scope-choice-card.active .scope-title {
    color: #1d4ed8 !important;
}
.scope-choice-card .scope-desc {
    font-size: 0.75rem;
    color: #64748b;
    line-height: 1.2;
}

/* ── Contract Estimate Box (Section 3) ── */
.contract-estimate-box {
    background: #f8fafc;
    border: 1.5px solid #e2e8f0;
    border-radius: 14px;
    padding: 1.25rem 1.35rem;
}
.estimate-icon-badge {
    width: 32px;
    height: 32px;
    border-radius: 8px;
    background: #eff6ff;
    color: #2563eb;
    display: flex;
    align-items: center;
    justify-content: center;
    font-size: 1rem;
    flex-shrink: 0;
}
.estimate-metric-card {
    background: #ffffff;
    border: 1px solid #e2e8f0;
    border-radius: 10px;
    padding: 0.75rem 0.9rem;
    height: 100%;
    transition: all 0.2s ease;
}
.estimate-metric-card:hover {
    border-color: #cbd5e1;
    box-shadow: 0 2px 6px rgba(0, 0, 0, 0.03);
}
.estimate-metric-card .metric-label {
    font-size: 0.72rem;
    font-weight: 600;
    color: #64748b;
    text-transform: uppercase;
    letter-spacing: 0.3px;
    margin-bottom: 0.25rem;
}
.estimate-metric-card .metric-value {
    font-size: 0.95rem;
    font-weight: 700;
    line-height: 1.2;
}
.estimate-total-banner {
    background: #eff6ff;
    border: 1.5px solid #bfdbfe;
    border-radius: 10px;
    padding: 0.85rem 1.15rem;
}
.total-icon-pill {
    width: 36px;
    height: 36px;
    border-radius: 10px;
    background: #ffffff;
    border: 1px solid #bfdbfe;
    display: flex;
    align-items: center;
    justify-content: center;
    font-size: 1.15rem;
    flex-shrink: 0;
}

/* Equipment Table */
.equipment-table {
    border-collapse: separate;
    border-spacing: 0;
}
.equipment-table thead th {
    background-color: #f8fafc;
    color: #475569;
    font-size: 0.72rem;
    font-weight: 700;
    text-transform: uppercase;
    letter-spacing: 0.5px;
    padding: 0.75rem 0.85rem;
    border-bottom: 1.5px solid #e2e8f0;
}
.equipment-table tbody td {
    padding: 0.85rem;
    vertical-align: middle;
    border-bottom: 1px solid #f1f5f9;
    font-size: 0.84rem;
}

/* Summary Box in Section 2 */
.summary-subbox {
    background-color: #f8fafc;
    border-radius: 12px;
    border: 1px solid #e2e8f0;
    padding: 1rem 1.25rem;
}

/* Sticky Right Column Summary */
.sticky-sidebar-card {
    position: sticky;
    top: 86px;
    z-index: 1020;
}
.summary-main-card {
    background: #ffffff;
    border-radius: 16px;
    border: 1.5px solid #e2e8f0;
    box-shadow: 0 10px 30px rgba(15, 23, 42, 0.06);
    padding: 1.5rem;
    overflow: hidden;
    word-break: break-word;
}

.summary-main-card .d-flex.justify-content-between {
    gap: 0.65rem;
    align-items: flex-start;
}

.summary-main-card .d-flex.justify-content-between > span:first-child {
    flex-shrink: 0;
    max-width: 50%;
}

.summary-main-card .d-flex.justify-content-between > strong,
.summary-main-card .d-flex.justify-content-between > span:last-child {
    text-align: right;
    word-break: break-word;
    overflow-wrap: anywhere;
    min-width: 0;
}

.tera-card {
    background: #ffffff;
    border: 1px solid #e2e8f0;
    border-radius: 16px;
    box-shadow: 0 4px 20px rgba(15, 23, 42, 0.04);
    overflow: hidden;
    max-width: 100%;
    min-width: 0;
}

/* Corporate Radio Items */
.corporate-select-item {
    border: 1.5px solid #e2e8f0;
    border-radius: 14px;
    padding: 1.15rem;
    background: #ffffff;
    cursor: pointer;
    margin-bottom: 0.75rem;
    transition: all 0.18s ease;
}
.corporate-select-item:hover {
    border-color: #93c5fd;
    background: #fbfdff;
}
.corporate-select-item.selected {
    border-color: #2563eb;
    background: #f8faff;
    box-shadow: 0 4px 14px rgba(37, 99, 235, 0.08);
}
</style>
@endpush

@section('content')
<div class="container-fluid px-0">

    <!-- Breadcrumbs -->
    <nav class="breadcrumb-nav">
        <a href="{{ route('admin.dashboard') }}">Dashboard</a> &gt; 
        <a href="{{ route('admin.transaksi.index') }}">Transaksi Penyewaan</a> &gt; 
        <span class="text-dark fw-semibold" id="pageBreadcrumbTitle">Ajukan Transaksi - Sewa / Rental</span>
    </nav>

    <!-- Page Title Header -->
    <div class="d-flex justify-content-between align-items-center mb-4 flex-wrap gap-2">
        <div>
            <h1 class="page-title mb-1" id="pageMainHeading">Ajukan Transaksi - Sewa / Rental</h1>
            <p class="page-subtitle mb-0" id="pageSubtitle">Penyewaan perangkat radio telekomunikasi &amp; SLA operasional lapangan.</p>
        </div>
        <div>
            <span class="badge rounded-pill px-3 py-2 fw-semibold" style="background:#eff6ff; color:#1d4ed8; font-size:0.78rem;">
                <i class="bi bi-person-check-fill me-1"></i> Mode Admin: {{ auth()->user()->nama ?: auth()->user()->username }}
            </span>
        </div>
    </div>

    <!-- Alert Container for Quick Add Feedback -->
    <div id="alertFeedbackContainer"></div>

    <form method="POST" action="{{ route('admin.transaksi.store') }}" id="formAjukanTransaksi">
        @csrf
        <input type="hidden" name="tipe_pengadaan" id="inputTipePengadaan" value="Sewa">
        <input type="hidden" name="sumber_transaksi" value="Admin">

        <div class="row g-4">
            <!-- ═════════════════════════════════════════════════════════
                 KOLOM KIRI: FORM SEKSI 1 s/d 8
            ═════════════════════════════════════════════════════════ -->
            <div class="col-12 col-xl-8">

                <!-- ── 1. PILIH TIPE TRANSAKSI PENGADAAN (Minimalist & Eye-Catching) ── -->
                <div class="tera-card p-4 mb-4">
                    <div class="d-flex align-items-center justify-content-between mb-3">
                        <div class="d-flex align-items-center">
                            <span class="section-number">1</span>
                            <span class="section-header-title">Pilih Model Transaksi</span>
                        </div>
                        <span class="badge bg-light text-secondary border rounded-pill px-2.5 py-1" style="font-size:0.72rem;">Model Transaksi</span>
                    </div>

                    <div class="row g-3">
                        <!-- Opsi 1: Jual Lepas -->
                        <div class="col-12 col-md-6">
                            <div class="model-tier-card" id="cardTipeJual" onclick="selectTipeTransaksi('Jual Lepas')">
                                <div class="d-flex align-items-center justify-content-between">
                                    <div class="d-flex align-items-center gap-3">
                                        <div class="model-tier-icon">
                                            <i class="bi bi-box-seam-fill"></i>
                                        </div>
                                        <div>
                                            <div class="model-tier-title">Jual Lepas</div>
                                            <div class="model-tier-sub">Beli Putus • Pengadaan Unit</div>
                                        </div>
                                    </div>
                                    <div class="model-tier-radio">
                                        <i class="bi bi-check-lg"></i>
                                    </div>
                                </div>

                                <div class="model-tier-perks">
                                    <div class="model-tier-item">
                                        <i class="bi bi-check-circle-fill"></i>
                                        <span>Hak milik permanen 100%</span>
                                    </div>
                                    <div class="model-tier-item">
                                        <i class="bi bi-check-circle-fill"></i>
                                        <span>Faktur Pajak PPN 11% + Ongkir</span>
                                    </div>
                                    <div class="model-tier-item">
                                        <i class="bi bi-check-circle-fill"></i>
                                        <span>Garansi resmi pabrik 1 tahun</span>
                                    </div>
                                </div>
                            </div>
                        </div>

                        <!-- Opsi 2: Sewa / Rental (Default Aktif) -->
                        <div class="col-12 col-md-6">
                            <div class="model-tier-card active" id="cardTipeSewa" onclick="selectTipeTransaksi('Sewa')">
                                <div class="d-flex align-items-center justify-content-between">
                                    <div class="d-flex align-items-center gap-3">
                                        <div class="model-tier-icon">
                                            <i class="bi bi-arrow-repeat"></i>
                                        </div>
                                        <div>
                                            <div class="d-flex align-items-center gap-2">
                                                <span class="model-tier-title">Sewa / Rental</span>
                                                <span class="badge bg-primary-subtle text-primary border border-primary-subtle rounded-pill px-2 py-0.5 fw-bold" style="font-size:0.68rem;">Populer</span>
                                            </div>
                                            <div class="model-tier-sub">Langganan • Full Managed B2B</div>
                                        </div>
                                    </div>
                                    <div class="model-tier-radio">
                                        <i class="bi bi-check-lg"></i>
                                    </div>
                                </div>

                                <div class="model-tier-perks">
                                    <div class="model-tier-item">
                                        <i class="bi bi-check-circle-fill"></i>
                                        <span>Sewa fleksibel 12 s/d 60 bulan</span>
                                    </div>
                                    <div class="model-tier-item">
                                        <i class="bi bi-check-circle-fill"></i>
                                        <span>Garansi SLA 99.5% &amp; free maintenance</span>
                                    </div>
                                    <div class="model-tier-item">
                                        <i class="bi bi-check-circle-fill"></i>
                                        <span>Dipotong PPh 23 (2%) bebas PPN</span>
                                    </div>
                                </div>
                            </div>
                        </div>
                    </div>
                </div>

                <!-- ── 2. PERANGKAT TELEKOMUNIKASI & PERALATAN YANG DIBUTUHKAN ── -->
                <div class="tera-card p-4 mb-4">
                    <div class="d-flex justify-content-between align-items-center mb-3 flex-wrap gap-2">
                        <div class="d-flex align-items-center">
                            <span class="section-number">2</span>
                            <div class="section-header-title">Perangkat Telekomunikasi &amp; Peralatan Yang Dibutuhkan</div>
                        </div>
                        <span class="badge rounded-pill bg-primary-subtle text-primary fw-bold px-3 py-2" id="badgeTotalTerpilih" style="font-size:0.75rem;">
                            Total Terpilih: 0 Item (0 Unit)
                        </span>
                    </div>

                    <!-- Tabel Item Terpilih -->
                    <div class="table-responsive rounded-3 border mb-3">
                        <table class="table equipment-table align-middle mb-0" id="tableDaftarItem">
                            <thead>
                                <tr>
                                    <th style="width: 40px;" class="ps-3 text-center">No</th>
                                    <th>Nama Perangkat &amp; Spesifikasi</th>
                                    <th style="width: 75px;" class="text-center">Qty</th>
                                    <th style="width: 80px;" class="text-center">Satuan</th>
                                    <th style="width: 160px;" class="text-end" id="colHeaderTarif">Tarif Sewa/Unit/Bln</th>
                                    <th style="width: 170px;" class="text-end" id="colHeaderTotal">Total Sewa/Bulan</th>
                                    <th style="width: 45px;" class="text-center pe-3">Aksi</th>
                                </tr>
                            </thead>
                            <tbody id="equipmentTableBody">
                                <!-- Baris item dirender secara dinamis via JavaScript -->
                            </tbody>
                        </table>
                    </div>

                    <!-- ═════════════════════════════════════════════════════════
                         SUBTOTAL FORM SECTION 2 — KHUSUS SEWA / RENTAL
                         Parameter: PPh 23 (2%) ADA, PPN & Biaya Antar Barang TIDAK ADA
                    ═════════════════════════════════════════════════════════ -->
                    <div class="summary-subbox mb-3" id="boxSubtotalSewa">
                        <div class="d-flex justify-content-between align-items-center mb-2" style="font-size:0.84rem;">
                            <span class="text-secondary" id="labelSubTotalSewa">Sub Total Tarif Sewa Unit / Bulan:</span>
                            <span class="fw-bold text-dark" id="displaySubTotalSewa">Rp 0</span>
                        </div>
                        <div class="d-flex justify-content-between align-items-center mb-2 text-danger gap-2 flex-wrap" style="font-size:0.84rem;" id="rowBiayaSLA">
                            <span class="text-danger d-inline-flex align-items-center gap-2">
                                <span>Potongan Penalti SLA:</span>
                                <span class="input-group input-group-sm" style="width: 112px;">
                                    <span class="input-group-text bg-white text-secondary px-2" style="font-size: 0.72rem;">SLA</span>
                                    <input type="number" id="inputSlaPersenCreate" class="form-control form-control-sm text-center fw-bold text-primary px-1" value="100" min="50" max="100" step="0.5" oninput="recalculateAll()" title="Persentase SLA Kontrak (%)">
                                    <span class="input-group-text bg-white text-secondary px-1" style="font-size: 0.72rem;">%</span>
                                </span>
                            </span>
                            <span class="fw-bold text-danger" id="displayBiayaSLA">-0% (-Rp 0 / bln)</span>
                        </div>
                        <div class="d-flex justify-content-between align-items-center mb-2 text-danger" style="font-size:0.84rem;" id="rowBiayaPPh">
                            <span class="text-danger">Potongan PPh 23 (Sewa 2%):</span>
                            <span class="fw-bold text-danger" id="displayBiayaPPh">-Rp 0</span>
                        </div>
                        <div class="d-flex justify-content-between align-items-center mb-2" style="font-size:0.84rem;">
                            <span class="text-secondary">Biaya One-Time Charge (OTC) Bebas Biaya:</span>
                            <span class="fw-bold text-dark" id="displayBiayaOTC">Rp 0</span>
                        </div>
                        <hr class="my-2 border-secondary border-opacity-25">
                        <div class="d-flex justify-content-between align-items-center mb-1" style="font-size:0.88rem;" id="rowTagihanBulan1">
                            <span class="fw-bold text-dark">Total Estimasi Tagihan Rutin Bulanan (Dipotong PPh 23):</span>
                            <span class="fw-bold text-primary fs-6" id="displayTagihanBulanPertama">Rp 0</span>
                        </div>
                        <div class="d-flex justify-content-between align-items-center" style="font-size:0.82rem;" id="rowTagihanRutin">
                            <span class="text-muted">Total Tagihan Bruto per Bulan:</span>
                            <span class="fw-bold text-success" id="displayTagihanRutinBulanan">Rp 0 / bln</span>
                        </div>
                    </div>

                    <!-- ═════════════════════════════════════════════════════════
                         SUBTOTAL FORM SECTION 2 — KHUSUS JUAL LEPAS
                         Parameter: PPN 11% & Biaya Antar Barang ADA, PPh 23 TIDAK ADA
                    ═════════════════════════════════════════════════════════ -->
                    <div class="summary-subbox mb-3" id="boxSubtotalJual" style="display: none;">
                        <div class="d-flex justify-content-between align-items-center mb-2" style="font-size:0.84rem;">
                            <span class="text-secondary">Sub Total Nilai Perangkat:</span>
                            <span class="fw-bold text-dark" id="jualDisplaySubTotal">Rp 0</span>
                        </div>
                        <div class="d-flex justify-content-between align-items-center mb-2 text-danger" style="font-size:0.84rem;" id="rowBiayaDiskonJual">
                            <span class="text-danger">Potongan Diskon Khusus:</span>
                            <span class="fw-bold text-danger" id="displayBiayaDiskonJual">-Rp 0</span>
                        </div>
                        <div class="d-flex justify-content-between align-items-center mb-2" style="font-size:0.84rem;">
                            <span class="text-secondary">Pajak Pertambahan Nilai (PPN 11%):</span>
                            <span class="fw-bold text-dark" id="jualDisplayPPN">Rp 0</span>
                        </div>
                        <div class="d-flex justify-content-between align-items-center mb-2" style="font-size:0.84rem;">
                            <span class="text-secondary">Biaya Antar Barang (Logistik):</span>
                            <span class="fw-bold text-dark" id="jualDisplayPengiriman">Rp 0</span>
                        </div>
                        <hr class="my-2 border-secondary border-opacity-25">
                        <div class="d-flex justify-content-between align-items-center mb-1" style="font-size:0.88rem;">
                            <span class="fw-bold text-dark">Total Tagihan Pembayaran (Incl PPN &amp; Ongkir):</span>
                            <span class="fw-bold text-primary fs-6" id="jualDisplayTotalTagihan">Rp 0</span>
                        </div>
                        <div class="d-flex justify-content-between align-items-center" style="font-size:0.82rem;">
                            <span class="text-muted">Total Nilai Transaksi (Excl PPN):</span>
                            <span class="fw-bold text-success" id="jualDisplayTotalExcl">Rp 0</span>
                        </div>
                    </div>

                    <!-- Form Tambah Perangkat dari Kelola Data Unit (100% Sinkron Database) -->
                    <div class="p-3 rounded-3 bg-light border">
                        <div class="d-flex justify-content-between align-items-center flex-wrap gap-1 mb-2">
                            <div class="fw-bold text-dark small">
                                <i class="bi bi-plus-circle text-primary me-1"></i>+ Pilih Perangkat dari Kelola Data Unit (Stok Real-Time)
                            </div>
                            <a href="{{ route('admin.units.index') }}" target="_blank" class="small text-primary text-decoration-none fw-semibold" style="font-size: 0.74rem;">
                                <i class="bi bi-box-seam me-1"></i>Buka Kelola Data Unit
                            </a>
                        </div>
                        <div class="row g-2 align-items-end">
                            <div class="col-12 col-md-7">
                                <label class="form-label small text-muted mb-1">Pilih Perangkat (Tersinkronisasi dengan Kelola Data Unit):</label>
                                <select id="selectInventarisPerangkat" class="form-select form-select-sm rounded-3">
                                    <option value="">— Pilih perangkat dari Kelola Data Unit —</option>
                                    @php
                                        $publicUnitsGrouped = ($availableUnits ?? collect())
                                            ->filter(fn ($u) => !$u->is_internal)
                                            ->groupBy(fn ($u) => $u->kategori ?: 'Lainnya');
                                        $internalUnitsList = ($availableUnits ?? collect())
                                            ->filter(fn ($u) => (bool) $u->is_internal && (int) $u->stok > 0);
                                    @endphp
                                    @foreach($publicUnitsGrouped as $katNama => $katUnits)
                                        <optgroup label="{{ $katNama }}">
                                            @foreach($katUnits as $u)
                                                @php $stokReady = max(0, (int) $u->stok); @endphp
                                                <option value="{{ $u->id_unit }}"
                                                        data-kode="{{ $u->kode_unit }}"
                                                        data-nama="{{ $u->nama_unit }}"
                                                        data-spek="{{ $u->merk }} &bull; {{ $u->kategori }} ({{ $u->kode_unit }})"
                                                        data-sewa="{{ (float) $u->harga_sewa }}"
                                                        data-jual="{{ (float) ($u->harga_jual ?: ($u->harga_sewa * 24)) }}"
                                                        data-stok="{{ $stokReady }}"
                                                        {{ $stokReady <= 0 ? 'disabled' : '' }}>
                                                    {{ $u->nama_unit }} ({{ $u->kode_unit }}) — [Stok: {{ $stokReady }}/{{ (int) ($u->stok_total ?: $stokReady) }}] &bull; Rp {{ number_format($u->harga_sewa, 0, ',', '.') }}/bln{{ $stokReady <= 0 ? ' (HABIS)' : '' }}
                                                </option>
                                            @endforeach
                                        </optgroup>
                                    @endforeach
                                    @if($internalUnitsList->isNotEmpty())
                                        <optgroup label="Unit Khusus Internal / Adendum">
                                            @foreach($internalUnitsList as $u)
                                                @php $stokReady = max(0, (int) $u->stok); @endphp
                                                <option value="{{ $u->id_unit }}"
                                                        data-kode="{{ $u->kode_unit }}"
                                                        data-nama="{{ $u->nama_unit }}"
                                                        data-spek="{{ $u->merk }} &bull; {{ $u->kategori }} ({{ $u->kode_unit }})"
                                                        data-sewa="{{ (float) $u->harga_sewa }}"
                                                        data-jual="{{ (float) ($u->harga_jual ?: ($u->harga_sewa * 24)) }}"
                                                        data-stok="{{ $stokReady }}">
                                                    {{ $u->nama_unit }} ({{ $u->kode_unit }}) — [Stok: {{ $stokReady }}/{{ (int) ($u->stok_total ?: $stokReady) }}] &bull; Rp {{ number_format($u->harga_sewa, 0, ',', '.') }}/bln
                                                </option>
                                            @endforeach
                                        </optgroup>
                                    @endif
                                </select>
                            </div>
                            <div class="col-6 col-md-2">
                                <label class="form-label small text-muted mb-1">Kuantitas (Qty):</label>
                                <input type="number" id="inputItemQty" class="form-control form-control-sm rounded-3 text-center" value="1" min="1">
                            </div>
                            <div class="col-6 col-md-3">
                                <button type="button" class="btn btn-sm btn-primary rounded-3 w-100 fw-semibold" onclick="tambahPerangkatKeDaftar()">
                                    <i class="bi bi-plus-lg me-1"></i>Tambahkan
                                </button>
                            </div>
                        </div>
                    </div>
                </div>

                <!-- ── 3. DURASI & SKEMA JANGKA WAKTU SEWA / KONTRAK ── -->
                <div class="tera-card p-4 mb-4" id="sectionDurasiKontrak">
                    <div class="d-flex align-items-center justify-content-between mb-3 flex-wrap gap-2">
                        <div class="d-flex align-items-center">
                            <span class="section-number">3</span>
                            <div class="section-header-title mb-0">Durasi &amp; Skema Jangka Waktu Sewa / Kontrak</div>
                        </div>
                        <span class="badge bg-primary-subtle text-primary border border-primary-subtle px-3 py-2 rounded-pill small fw-semibold" id="badgeDurasiOtomatis">
                            <i class="bi bi-clock-history me-1"></i>Durasi Aktif: <span id="textDurasiAktifHeader">36 Bulan (3 Tahun)</span>
                        </span>
                    </div>

                    <div class="row g-2 mb-3">
                        <!-- 6 Bulan -->
                        <div class="col-6 col-md">
                            <div class="choice-card" id="durCard6" onclick="selectDurasiSewa(0.5, 6)">
                                <div class="fw-bold text-dark fs-6 mb-1">6 Bulan</div>
                                <div class="text-muted small" style="font-size:0.75rem;">Semester</div>
                                <div class="badge bg-light text-secondary border mt-2 small" style="font-size:0.68rem;">Min. 6 Bln</div>
                            </div>
                        </div>

                        <!-- 12 Bulan -->
                        <div class="col-6 col-md">
                            <div class="choice-card" id="durCard12" onclick="selectDurasiSewa(1, 12)">
                                <div class="fw-bold text-dark fs-6 mb-1">12 Bulan</div>
                                <div class="text-muted small" style="font-size:0.75rem;">1 Tahun</div>
                                <div class="badge bg-light text-secondary border mt-2 small" style="font-size:0.68rem;">Kontrak Pilot</div>
                            </div>
                        </div>

                        <!-- 24 Bulan -->
                        <div class="col-6 col-md">
                            <div class="choice-card" id="durCard24" onclick="selectDurasiSewa(2, 24)">
                                <div class="fw-bold text-dark fs-6 mb-1">24 Bulan</div>
                                <div class="text-muted small" style="font-size:0.75rem;">2 Tahun</div>
                                <div class="badge bg-light text-secondary border mt-2 small" style="font-size:0.68rem;">Standar 2 Thn</div>
                            </div>
                        </div>

                        <!-- 36 Bulan (Default) -->
                        <div class="col-6 col-md">
                            <div class="choice-card active" id="durCard36" onclick="selectDurasiSewa(3, 36)">
                                <div class="fw-bold text-primary fs-6 mb-1">36 Bulan</div>
                                <div class="text-primary small fw-semibold" style="font-size:0.75rem;">3 Tahun</div>
                                <div class="badge bg-primary-subtle text-primary mt-2 small" style="font-size:0.68rem;">Paling Diminati</div>
                            </div>
                        </div>

                        <!-- 60 Bulan -->
                        <div class="col-6 col-md">
                            <div class="choice-card" id="durCard60" onclick="selectDurasiSewa(5, 60)">
                                <div class="fw-bold text-dark fs-6 mb-1">60 Bulan</div>
                                <div class="text-muted small" style="font-size:0.75rem;">5 Tahun</div>
                                <div class="badge bg-light text-secondary border mt-2 small" style="font-size:0.68rem;">Strategis 5 Thn</div>
                            </div>
                        </div>
                    </div>

                    <input type="hidden" name="durasi_tahun" id="inputDurasiTahun" value="3">
                    <input type="hidden" name="durasi_bulan" id="inputCustomBulan" value="36">

                    <!-- Rincian Biaya Kontrak Durasi Terpilih -->
                    <div class="contract-estimate-box mb-0">
                        <div class="d-flex align-items-center justify-content-between mb-3 flex-wrap gap-2">
                            <div class="d-flex align-items-center gap-2">
                                <div class="estimate-icon-badge">
                                    <i class="bi bi-calculator"></i>
                                </div>
                                <span class="fw-bold text-dark fs-6" id="titleRincianDurasi">Estimasi Biaya Kontrak Sewa (36 Bulan)</span>
                            </div>
                            <span class="badge bg-white text-secondary border px-2.5 py-1 small fw-semibold" style="font-size:0.72rem;">
                                <i class="bi bi-shield-check text-success me-1"></i>SLA Guaranteed 99.5%
                            </span>
                        </div>

                        <div class="row g-2.5 mb-3">
                            <div class="col-6 col-md-3">
                                <div class="estimate-metric-card">
                                    <div class="metric-label">Sewa Unit / Bln</div>
                                    <div class="metric-value text-dark" id="rincianSewaBulanan">Rp 0</div>
                                </div>
                            </div>
                            <div class="col-6 col-md-3">
                                <div class="estimate-metric-card">
                                    <div class="metric-label">Penalti SLA</div>
                                    <div class="metric-value text-danger" id="rincianSLABulanan">-0%</div>
                                </div>
                            </div>
                            <div class="col-6 col-md-3">
                                <div class="estimate-metric-card">
                                    <div class="metric-label">Subtotal Bulanan</div>
                                    <div class="metric-value text-dark" id="rincianTotalBulanan">Rp 0 / bln</div>
                                </div>
                            </div>
                            <div class="col-6 col-md-3">
                                <div class="estimate-metric-card">
                                    <div class="metric-label">Biaya OTC (Awal)</div>
                                    <div class="metric-value text-success" id="rincianOTC">Rp 0</div>
                                </div>
                            </div>
                        </div>

                        <div class="estimate-total-banner d-flex justify-content-between align-items-center flex-wrap gap-2">
                            <div class="d-flex align-items-center gap-2.5">
                                <div class="total-icon-pill">
                                    <i class="bi bi-wallet2 text-primary"></i>
                                </div>
                                <div>
                                    <div class="fw-bold text-dark fs-6" id="labelTotalNilaiDurasi">Total Nilai Kontrak (36 Bulan):</div>
                                    <div class="text-muted small" style="font-size:0.72rem;">Estimasi komitmen sewa bruto sebelum PPh 23</div>
                                </div>
                            </div>
                            <div class="text-end">
                                <span class="fw-bold fs-4 text-primary" id="rincianTotalNilaiKontrak">Rp 0</span>
                            </div>
                        </div>
                    </div>
                </div>

                <!-- Hidden input skema pembayaran default untuk Jual Lepas (Cash 100% Lunas) -->
                <input type="hidden" name="skema_pembayaran" id="inputSkemaPembayaran" value="Cash 100%">

                <!-- ── 4. LOKASI SITE & LINGKUP OPERASIONAL (Untuk Sewa) ── -->
                <div class="tera-card p-4 mb-4" id="sectionScopeSite">
                    <div class="d-flex align-items-center mb-3">
                        <span class="section-number">4</span>
                        <div class="section-header-title" id="sec4Title">Lokasi Site &amp; Lingkup Operasional Penyewaan</div>
                    </div>

                    <div class="row g-3 mb-3">
                        <div class="col-12 col-md-4">
                            <div class="scope-choice-card active" id="cardScopeSiteBaru" onclick="selectLingkupOperasional('Site Baru')">
                                <div class="d-flex align-items-center">
                                    <div class="scope-icon-box">
                                        <i class="bi bi-broadcast"></i>
                                    </div>
                                    <div>
                                        <div class="scope-title">Site Baru</div>
                                        <div class="scope-desc">Full Deployment</div>
                                    </div>
                                </div>
                            </div>
                        </div>
                        <div class="col-12 col-md-4">
                            <div class="scope-choice-card" id="cardScopeSiteEksisting" onclick="selectLingkupOperasional('Site Eksisting')">
                                <div class="d-flex align-items-center">
                                    <div class="scope-icon-box">
                                        <i class="bi bi-hdd-stack"></i>
                                    </div>
                                    <div>
                                        <div class="scope-title">Site Eksisting</div>
                                        <div class="scope-desc">Penambahan Unit</div>
                                    </div>
                                </div>
                            </div>
                        </div>
                        <div class="col-12 col-md-4">
                            <div class="scope-choice-card" id="cardScopeMobile" onclick="selectLingkupOperasional('Mobile Fleet')">
                                <div class="d-flex align-items-center">
                                    <div class="scope-icon-box">
                                        <i class="bi bi-truck"></i>
                                    </div>
                                    <div>
                                        <div class="scope-title">Mobile Fleet</div>
                                        <div class="scope-desc">Temporary / Portabel</div>
                                    </div>
                                </div>
                            </div>
                        </div>
                    </div>

                    <!-- Input Nama Titik Lokasi Site -->
                    <div>
                        <label class="form-label fw-semibold small">Titik Lokasi Site Pemasangan &amp; Area Operasional <span class="text-danger">*</span></label>
                        <input type="text" name="lokasi_site" id="inputLokasiSite" class="form-control rounded-3" required
                               placeholder="Contoh: Menara Repeater Bukit Asam Site 02, Muara Enim, Sumatera Selatan"
                               value="">
                    </div>
                </div>

                <!-- ── 3. BIAYA ANTAR BARANG / LOGISTIK DINAMIS (Tampil Saat Jual Lepas Terpilih) ── -->
                <div class="tera-card p-4 mb-4" id="sectionLogistikJualLepas" style="display: none;">
                    <div class="d-flex align-items-center mb-3">
                        <span class="section-number" id="secLogistikNum">3</span>
                        <div class="section-header-title">Biaya Antar Barang (Logistik Dinamis)</div>
                        <span class="badge rounded-pill bg-light text-primary border ms-auto small fw-semibold" style="font-size:0.75rem;">Tarif Dinamis</span>
                    </div>

                    <p class="text-muted small mb-3">
                        Masukkan tarif riil ekspedisi atau isi <strong>0</strong> jika bebas ongkir / diambil langsung di gudang.
                    </p>

                    <!-- Input Biaya Antar Barang Dinamis (Dapat Berubah-Ubah) -->
                    <div class="p-3 bg-light rounded-3 border">
                        <div class="row align-items-center g-3">
                            <div class="col-12 col-md-5">
                                <label class="form-label small fw-bold text-dark mb-0">
                                    <i class="bi bi-truck text-primary me-2 fs-5 align-middle"></i>Biaya Antar Barang (Logistik) <span class="text-danger">*</span>
                                </label>
                            </div>
                            <div class="col-12 col-md-7">
                                <div class="input-group">
                                    <span class="input-group-text bg-white fw-bold text-secondary">Rp</span>
                                    <input type="number" name="biaya_pengiriman" id="inputBiayaPengiriman" class="form-control form-control-lg fw-bold text-dark" value="0" min="0" step="50000" placeholder="0" oninput="updateBiayaPengirimanDinamis(this.value)">
                                </div>
                            </div>
                        </div>
                    </div>
                    <input type="hidden" name="metode_pengiriman" id="hiddenMetodePengiriman" value="Logistik Dinamis">
                </div>

                <!-- ── 5. ENTITAS KORPORAT & IDENTITAS MITRA PENYEWA ── -->
                <div class="tera-card p-4 mb-4">
                    <div class="d-flex justify-content-between align-items-center mb-3 flex-wrap gap-2">
                        <div class="d-flex align-items-center">
                            <span class="section-number" id="secPelangganNum">5</span>
                            <div class="section-header-title">Entitas Korporat &amp; Identitas Mitra Penyewa (Pelanggan)</div>
                        </div>
                        <button type="button" class="btn btn-outline-primary btn-sm rounded-pill px-3 py-1 fw-semibold"
                                data-bs-toggle="modal" data-bs-target="#modalQuickAddPelanggan">
                            <i class="bi bi-plus-lg me-1"></i>+ Daftarkan Mitra Korporat / PT Baru
                        </button>
                    </div>

                    <div id="corporateListContainer">
                        @foreach($availablePelanggan ?? [] as $idx => $plg)
                            <div class="corporate-select-item {{ $idx === 0 ? 'selected' : '' }}" 
                                 id="corpItem{{ $plg->id_pelanggan }}"
                                 onclick="pilihEntitasPelanggan({{ $plg->id_pelanggan }}, '{{ addslashes($plg->nama_perusahaan) }}', '{{ $plg->npwp }}', '{{ $plg->pic_nama }}', '{{ $plg->pic_jabatan }}', '{{ $plg->pic_telepon }}', '{{ $plg->pic_email }}', '{{ addslashes($plg->alamat_kantor) }}')">
                                <div class="d-flex align-items-start gap-3">
                                    <input class="form-check-input mt-1" type="radio" name="id_pelanggan" 
                                           id="radioPelanggan{{ $plg->id_pelanggan }}" value="{{ $plg->id_pelanggan }}" 
                                           {{ $idx === 0 ? 'checked' : '' }}>
                                    <div class="flex-grow-1">
                                        <div class="d-flex justify-content-between align-items-center flex-wrap">
                                            <div class="fw-bold text-dark fs-6">{{ $plg->nama_perusahaan }}</div>
                                            <span class="badge rounded-pill bg-success-subtle text-success small" style="font-size:0.7rem;">Verified B2B Partner</span>
                                        </div>
                                        <div class="small text-muted mb-2 font-monospace">
                                            NPWP: {{ $plg->npwp ?: '01.345.678.9-721.000' }} &bull; Status: {{ $plg->status_aktif }}
                                        </div>
                                        <div class="p-2 rounded-3 bg-light small text-secondary">
                                            <div class="mb-1"><i class="bi bi-person-fill text-primary me-1"></i>PIC Procurement: <strong>{{ $plg->pic_nama }}</strong> ({{ $plg->pic_jabatan ?: 'Manager Procurement' }})</div>
                                            <div class="mb-1"><i class="bi bi-phone me-1"></i>Telepon: {{ $plg->pic_telepon }} &bull; <i class="bi bi-envelope me-1"></i>Email: {{ $plg->pic_email }}</div>
                                            <div><i class="bi bi-geo-alt me-1"></i>Alamat: {{ $plg->alamat_kantor ?: 'Gedung Wisma 46 Kota BNI, Jakarta Pusat' }}</div>
                                        </div>
                                    </div>
                                </div>
                            </div>
                        @endforeach
                    </div>
                </div>

                <!-- ── 6. JADWAL PENGIRIMAN, INSTALASI & COMMISSIONING (ATP) ── -->
                <div class="tera-card p-4 mb-4">
                    <div class="d-flex align-items-center mb-3">
                        <span class="section-number" id="secJadwalNum">6</span>
                        <div class="section-header-title">Jadwal Pengiriman, Instalasi &amp; Commissioning (ATP)</div>
                    </div>

                    <div class="row g-3">
                        <div class="col-12 col-md-6 d-flex flex-column">
                            <label for="inputTglMulai" class="form-label fw-semibold small d-flex justify-content-between align-items-start gap-2 mb-2 flex-grow-1">
                                <span>Tanggal Pengiriman &amp; Mulai Instalasi <span class="text-danger">*</span></span>
                                <span class="badge bg-light text-secondary border text-nowrap flex-shrink-0" style="font-size:0.7rem;">Mulai Kontrak</span>
                            </label>
                            <input type="date" name="tgl_mulai" id="inputTglMulai" class="form-control rounded-3 mt-auto" required 
                                   value="{{ old('tgl_mulai', date('Y-m-d')) }}" onchange="onTglMulaiChanged()">
                        </div>

                        <div class="col-12 col-md-6 d-flex flex-column">
                            <label for="inputTglSelesai" class="form-label fw-semibold small d-flex justify-content-between align-items-start gap-2 mb-2 flex-grow-1">
                                <span>Target Selesai Masa Sewa Kontrak <span class="text-danger">*</span></span>
                                <span class="badge bg-primary-subtle text-primary border border-primary-subtle text-nowrap flex-shrink-0" id="badgeHitungOtomatis" style="font-size:0.7rem;">
                                    <i class="bi bi-magic me-1"></i>Otomatis Tersinkron
                                </span>
                            </label>
                            <input type="date" name="tgl_selesai" id="inputTglSelesai" class="form-control rounded-3 mt-auto" required 
                                   value="{{ old('tgl_selesai') }}" onchange="onTglSelesaiChanged()">
                        </div>

                        <div class="col-12 d-none" id="helpTglSelesaiWrap">
                            <div class="form-text small text-muted mt-0" id="helpTglSelesai"></div>
                        </div>

                        <div class="col-12 col-md-6 d-flex flex-column">
                            <label for="inputTargetATP" class="form-label fw-semibold small d-flex justify-content-between align-items-start gap-2 mb-2 flex-grow-1">
                                <span>Target Uji Terima Commissioning (BAP / ATP)</span>
                                <span class="badge bg-light text-secondary border text-nowrap flex-shrink-0" style="font-size:0.7rem;">+9 Hari Mulai</span>
                            </label>
                            <input type="date" id="inputTargetATP" class="form-control rounded-3 mt-auto" oninput="this.dataset.manualEdited='1'">
                        </div>

                        <div class="col-12 col-md-6 d-flex flex-column" id="wrapStatusPermohonanSewa">
                            <label for="selectStatusPermohonan" class="form-label fw-semibold small d-flex justify-content-between align-items-start gap-2 mb-2 flex-grow-1">
                                <span>Status Awal di Tabel Permohonan Sewa <span class="text-danger">*</span></span>
                                <span class="badge bg-primary-subtle text-primary border border-primary-subtle text-nowrap flex-shrink-0" style="font-size:0.7rem;">Tender</span>
                            </label>
                            <select name="status_permohonan" id="selectStatusPermohonan" class="form-select rounded-3 mt-auto">
                                <option value="Baru" selected>Baru (Masuk Daftar Tender / Menunggu Pemenang)</option>
                                <option value="Ditinjau">Ditinjau (Sedang Evaluasi Dokumen Tender)</option>
                                <option value="Penawaran">Penawaran (Surat Penawaran Dikirim ke Klien)</option>
                            </select>
                        </div>

                        <div class="col-12 col-md-6 d-flex flex-column d-none" id="wrapStatusKontrakJual">
                            <label for="selectStatusKontrak" class="form-label fw-semibold small d-flex justify-content-between align-items-start gap-2 mb-2 flex-grow-1">
                                <span>Status Transaksi Jual Lepas <span class="text-danger">*</span></span>
                                <span class="badge bg-light text-secondary border text-nowrap flex-shrink-0" style="font-size:0.7rem;">Outright</span>
                            </label>
                            <select name="status_kontrak" id="selectStatusKontrak" class="form-select rounded-3 mt-auto">
                                <option value="Aktif" selected>Aktif (Stok Langsung Disesuaikan)</option>
                                <option value="Menunggu">Menunggu (Fase Draft / Persiapan)</option>
                                <option value="Berakhir">Berakhir (Selesai)</option>
                                <option value="Dibatalkan">Dibatalkan</option>
                            </select>
                        </div>

                        <div class="col-12" id="infoStatusPermohonanSewa">
                            <div class="d-flex align-items-center gap-2 px-3 py-2 rounded-3 bg-primary-subtle bg-opacity-50 border border-primary-subtle text-primary small" style="font-size: 0.76rem;">
                                <i class="bi bi-trophy-fill flex-shrink-0"></i>
                                <span>Transaksi Sewa akan masuk ke tabel <strong>Permohonan Sewa Masuk</strong> terlebih dahulu untuk penentuan Pemenang Tender.</span>
                            </div>
                        </div>
                    </div>
                </div>

                <!-- ── 7. DATA PENANGGUNG JAWAB TEKNIS (PIC LAPANGAN & SITE) ── -->
                <div class="tera-card p-4 mb-4">
                    <div class="d-flex align-items-center mb-3">
                        <span class="section-number" id="secPICNum">7</span>
                        <div class="section-header-title">Data Penanggung Jawab Teknis &amp; Dokumen Kontrak</div>
                    </div>

                    <div class="row g-3">
                        <div class="col-12 col-md-6 d-flex flex-column">
                            <label for="inputNomorKontrak" class="form-label fw-semibold small mb-2 flex-grow-1">Nomor Kontrak Perjanjian (Contract No.)</label>
                            <input type="text" name="nomor_kontrak" id="inputNomorKontrak" class="form-control rounded-3 font-monospace mt-auto" 
                                   placeholder="Contoh: TERA/KONT/202611/0001 (Kosongkan untuk otomatis)"
                                   value="">
                        </div>
                        <div class="col-12 col-md-6 d-flex flex-column">
                            <label for="inputPicTeknis" class="form-label fw-semibold small mb-2 flex-grow-1">Nama PIC Lapangan &amp; Administrasi Kontrak <span class="text-danger">*</span></label>
                            <input type="text" name="pic_lapangan" id="inputPicTeknis" class="form-control rounded-3 mt-auto" required 
                                   placeholder="Contoh: Bpk. Wahyu Sudrajat (Site Telecom Lead)"
                                   value="">
                        </div>
                        <div class="col-12 col-md-6 d-flex flex-column">
                            <label for="inputKontakTeknis" class="form-label fw-semibold small mb-2 flex-grow-1">Nomor WhatsApp / Radio Lapangan <span class="text-danger">*</span></label>
                            <input type="text" name="kontak_pic" id="inputKontakTeknis" class="form-control rounded-3 mt-auto" required 
                                   placeholder="+62 813-8899-7766"
                                   value="">
                        </div>
                        <div class="col-12 col-md-6 d-flex flex-column">
                            <label class="form-label fw-semibold small mb-2 flex-grow-1">Penandatangan Pihak Kontraktor (PT. Utama Telekomindo)</label>
                            <input type="text" class="form-control rounded-3 bg-light text-muted mt-auto" readonly 
                                   value="Wakhyudi (Director)">
                        </div>
                        <div class="col-12">
                            <label for="inputJudulProyek" class="form-label fw-semibold small mb-2">Judul Proyek / Kebutuhan Kontrak <span class="text-danger">*</span></label>
                            <input type="text" name="judul_proyek" id="inputJudulProyek" class="form-control rounded-3 fw-semibold" required 
                                   placeholder="Contoh: Pengadaan &amp; Sewa Sistem Repeater Motorola SLR 5300 Tambang Batubara (4 Site)"
                                   value="">
                        </div>
                        <div class="col-12">
                            <label for="inputCatatanTransaksi" class="form-label fw-semibold small mb-2">Catatan Alur Transaksi &amp; Instruksi Khusus</label>
                            <textarea name="catatan" id="inputCatatanTransaksi" class="form-control rounded-3" rows="3"
                                      placeholder="Tambahkan klausul khusus tender, nomor dokumen tender klien, atau instruksi perizinan ISR SDPPI…"></textarea>
                        </div>
                    </div>
                </div>

                <!-- ── 8. LEGALITAS, PERSETUJUAN KONTRAK & KETENTUAN SLA ── -->
                <div class="tera-card p-4 mb-4">
                    <div class="d-flex align-items-center mb-3">
                        <span class="section-number" id="secLegalitasNum">8</span>
                        <div class="section-header-title" id="sec8HeaderTitle">Legalitas, Persetujuan Kontrak &amp; Ketentuan SLA</div>
                    </div>

                    <div class="p-3 rounded-3 bg-light border small text-secondary mb-3" id="sec8BoxTerms">
                        <div class="fw-bold text-dark mb-1" id="sec8TermsTitle">Ketentuan Pokok Service Level Agreement (SLA 99,5%):</div>
                        <ul class="mb-2 ps-3" id="sec8TermsList">
                            <li>PT Utama Telekomindo menjamin ketersediaan sinyal radio (uptime) minimal 99,5% setiap bulan.</li>
                            <li>Pembayaran sewa bulanan dikenakan pemotongan PPh 23 (2%) tanpa PPN dan tanpa biaya antar barang.</li>
                            <li>Apabila uptime aktual di bawah target SLA, penalti dihitung sebagai persentase dari tagihan sewa bulanan, sebesar (100% dikurangi uptime aktual).</li>
                            <li>Potongan penalti diterapkan pada tagihan sewa bulan berikutnya berdasarkan laporan uptime bulanan.</li>
                            <li>Perizinan frekuensi resmi (Izin Stasiun Radio / ISR SDPPI) difasilitasi oleh TERA atas nama klien sesuai ketentuan regulasi Kominfo.</li>
                        </ul>
                    </div>

                    <div class="form-check">
                        <input class="form-check-input" type="checkbox" id="checkPersetujuanLegal" required checked>
                        <label class="form-check-label small fw-semibold text-dark" for="checkPersetujuanLegal" id="sec8CheckLabel">
                            Saya menyatakan bahwa data yang diisikan benar dan mewakili PT Utama Telekomindo dalam pembuatan transaksi kontrak sewa B2B ini.
                        </label>
                    </div>
                </div>

            </div>

            <!-- ═════════════════════════════════════════════════════════
                 KOLOM KANAN: STICKY SIDEBAR RINGKASAN & AKSI
            ═════════════════════════════════════════════════════════ -->
            <div class="col-12 col-xl-4">
                <div class="sticky-sidebar-card">

                    <!-- Hidden fields to submit to controller (Shared Inputs) -->
                    <input type="hidden" name="unit_terpasang" id="hiddenUnitTerpasang" value="0">
                    <input type="hidden" name="nilai_kontrak" id="hiddenNilaiKontrak" value="0">
                    <input type="hidden" name="biaya_otc" id="hiddenBiayaOTC" value="0">
                    <input type="hidden" name="biaya_pengiriman" id="hiddenBiayaPengiriman" value="2500000">
                    <input type="hidden" name="items_json" id="hiddenItemsJson" value="[]">
                    <input type="hidden" name="nilai_dp" id="hiddenNilaiDP" value="0">
                    <input type="hidden" name="angsuran_bulanan" id="hiddenAngsuranBulanan" value="0">
                    <input type="hidden" name="metode_pengiriman" id="hiddenMetodePengiriman" value="Kargo Darat/Laut">

                    <!-- ═════════════════════════════════════════════════════════
                         KARTU 1: RINGKASAN ESTIMASI TRANSAKSI — SEWA / RENTAL
                         Aturan: PPh 23 (2%) ADA, PPN 11% & Biaya Pengiriman TIDAK ADA
                    ═════════════════════════════════════════════════════════ -->
                    <div class="summary-main-card mb-3" id="cardRingkasanSewa">
                        <div class="d-flex justify-content-between align-items-center mb-3">
                            <span class="fw-bold text-dark small text-uppercase" style="letter-spacing:0.5px;">Ringkasan Estimasi Transaksi</span>
                            <span class="badge rounded-pill bg-primary px-3 py-1 fw-bold" style="font-size:0.7rem;">SEWA / RENTAL</span>
                        </div>

                        <!-- Parameter Rincian Sidebar Khusus Sewa -->
                        <div class="d-flex flex-column gap-2 small text-secondary pb-3 border-bottom">
                            <div class="d-flex justify-content-between">
                                <span>Jenis Transaksi:</span>
                                <strong class="text-dark" id="sewaSbJenisTransaksi">Sewa / Rental Operasional 36 Bulan</strong>
                            </div>
                            <div class="d-flex justify-content-between">
                                <span>Total Perangkat Terpilih:</span>
                                <strong class="text-dark" id="sewaSbTotalUnit">0 Item (0 Unit)</strong>
                            </div>
                            
                            <!-- Khusus Sewa: OTC & SLA -->
                            <div class="d-flex justify-content-between">
                                <span>Biaya One-Time Charge (OTC):</span>
                                <strong class="text-dark" id="sewaSbNilaiOTC">Rp 0</strong>
                            </div>
                            <div class="d-flex justify-content-between text-danger">
                                <span class="text-danger">Potongan Penalti SLA:</span>
                                <strong class="text-danger" id="sewaSbNilaiSLA">-0%</strong>
                            </div>

                            <!-- Tarif Sewa Bulanan -->
                            <div class="d-flex justify-content-between">
                                <span>Tarif Sewa Unit Bulanan:</span>
                                <strong class="text-dark" id="sewaSbNilaiSewaPokok">Rp 0</strong>
                            </div>

                            <!-- Tagihan Rutin Bulanan -->
                            <div class="d-flex justify-content-between pt-1 border-top">
                                <span class="fw-semibold text-dark">Total Tagihan Rutin Bulanan:</span>
                                <strong class="text-success" id="sewaSbNilaiRutinBulanan">Rp 0 / bln</strong>
                            </div>

                            <!-- PPh 23 HANYA ADA DI TRANSAKSI SEWA -->
                            <div class="d-flex justify-content-between text-danger">
                                <span class="text-danger">Potongan PPh 23 (Sewa 2%):</span>
                                <strong class="text-danger" id="sewaSbNilaiPPh">-Rp 0</strong>
                            </div>

                            <!-- Tagihan Pertama Sewa -->
                            <div class="d-flex justify-content-between pt-1 border-top">
                                <span class="fw-semibold text-dark">Total Tagihan Pertama (Dipotong PPh 23):</span>
                                <strong class="text-primary fs-6" id="sewaSbNilaiBulanPertama">Rp 0</strong>
                            </div>
                        </div>

                        <!-- Grand Total Highlight Sewa -->
                        <div class="py-3 text-center border-bottom">
                            <div class="text-muted small text-uppercase fw-semibold" style="font-size:0.7rem;" id="sewaSbLabelGrandTotal">
                                TOTAL KONTRAK SEWA 3 TAHUN
                            </div>
                            <div class="fw-bold text-dark fs-3 mt-1" style="letter-spacing:-0.5px;" id="sewaSbDisplayGrandTotal">
                                Rp 0
                            </div>
                            <div class="text-success small fw-semibold" id="sewaSbDisplayGrandTotalPPN">
                                Rp 0 (Nett setelah potong PPh 23)
                            </div>
                        </div>

                        <!-- Tombol Submit & Unduh Sewa -->
                        <div class="d-flex flex-column gap-2 mt-3">
                            <div class="alert alert-info py-2 px-3 small border-0 rounded-3 mb-1" style="font-size: 0.74rem;">
                                <i class="bi bi-trophy-fill text-primary me-1"></i>
                                Pengajuan sewa akan masuk ke <strong>Tabel Permohonan Sewa</strong> terlebih dahulu untuk penentuan pemenang tender.
                            </div>
                            <button type="submit" class="btn btn-primary rounded-3 py-2 fw-bold shadow-sm d-flex align-items-center justify-content-center gap-2" id="btnSubmitSewa">
                                <i class="bi bi-send-fill"></i>
                                <span>Simpan ke Permohonan Sewa</span>
                            </button>
                            <button type="button" class="btn btn-outline-secondary rounded-3 py-2 fw-semibold d-flex align-items-center justify-content-center gap-2" onclick="window.print()">
                                <i class="bi bi-file-earmark-pdf"></i>
                                <span>Unduh Estimasi Penawaran (PDF)</span>
                            </button>
                        </div>
                    </div>

                    <!-- ═════════════════════════════════════════════════════════
                         KARTU 2: RINGKASAN ESTIMASI TRANSAKSI — JUAL LEPAS
                         Aturan: PPN 11% & Biaya Pengiriman ADA, PPh 23 & OTC TIDAK ADA
                    ═════════════════════════════════════════════════════════ -->
                    <div class="summary-main-card mb-3" id="cardRingkasanJual" style="display: none;">
                        <div class="d-flex justify-content-between align-items-center mb-3">
                            <span class="fw-bold text-dark small text-uppercase" style="letter-spacing:0.5px;">Ringkasan Estimasi Transaksi</span>
                            <span class="badge rounded-pill bg-primary px-3 py-1 fw-bold" id="badgeSidebarTipeJual" style="font-size:0.7rem;">JUAL LEPAS</span>
                        </div>

                        <!-- Parameter Rincian Sidebar Khusus Jual Lepas -->
                        <div class="d-flex flex-column gap-2 small text-secondary pb-3 border-bottom">
                            <div class="d-flex justify-content-between">
                                <span>Jenis Transaksi:</span>
                                <strong class="text-dark" id="jualSbJenisTransaksi">Pengadaan Jual Lepas Tunai (Asset Sale)</strong>
                            </div>
                            <div class="d-flex justify-content-between">
                                <span>Total Perangkat Terpilih:</span>
                                <strong class="text-dark" id="jualSbTotalUnit">0 Item (0 Unit)</strong>
                            </div>

                            <!-- Nilai Pokok Perangkat -->
                            <div class="d-flex justify-content-between">
                                <span>Nilai Pokok Perangkat:</span>
                                <strong class="text-dark" id="jualSbNilaiPokok">Rp 0</strong>
                            </div>

                            <!-- Potongan Diskon Khusus (Teks Merah) -->
                            <div class="d-flex justify-content-between text-danger">
                                <span class="text-danger">Potongan Diskon Khusus:</span>
                                <strong class="text-danger" id="jualSbNilaiDiskon">-Rp 0</strong>
                            </div>

                            <!-- Sub Total Nilai Perangkat -->
                            <div class="d-flex justify-content-between pt-1 border-top">
                                <span class="fw-semibold text-dark">Sub Total Nilai Perangkat:</span>
                                <strong class="text-success" id="jualSbNilaiSubtotal">Rp 0</strong>
                            </div>

                            <!-- PPN 11% HANYA ADA DI JUAL LEPAS -->
                            <div class="d-flex justify-content-between">
                                <span>Pajak Pertambahan Nilai (PPN 11%):</span>
                                <strong class="text-dark" id="jualSbNilaiPPN">Rp 0</strong>
                            </div>

                            <!-- BIAYA ANTAR BARANG DINAMIS HANYA ADA DI JUAL LEPAS -->
                            <div class="d-flex justify-content-between">
                                <span>Biaya Antar Barang (Logistik):</span>
                                <strong class="text-dark" id="jualSbNilaiPengiriman">Rp 0</strong>
                            </div>

                            <!-- Total Tagihan Jual Lepas -->
                            <div class="d-flex justify-content-between pt-1 border-top">
                                <span class="fw-semibold text-dark">Total Tagihan Pembayaran (Incl PPN &amp; Ongkir):</span>
                                <strong class="text-primary fs-6" id="jualSbNilaiTotalTagihan">Rp 0</strong>
                            </div>
                        </div>

                        <!-- Grand Total Highlight Jual Lepas -->
                        <div class="py-3 text-center border-bottom">
                            <div class="text-muted small text-uppercase fw-semibold" style="font-size:0.7rem;" id="jualSbLabelGrandTotal">
                                TOTAL NILAI TRANSAKSI JUAL LEPAS (EXCL. PPN)
                            </div>
                            <div class="fw-bold text-dark fs-3 mt-1" style="letter-spacing:-0.5px;" id="jualSbDisplayGrandTotalExcl">
                                Rp 0
                            </div>
                            <div class="text-success small fw-semibold" id="jualSbDisplayGrandTotalIncl">
                                Rp 0 (Incl. PPN &amp; Ongkir)
                            </div>
                        </div>

                        <!-- Tombol Submit & Unduh Jual Lepas -->
                        <div class="d-flex flex-column gap-2 mt-3">
                            <button type="submit" class="btn btn-primary rounded-3 py-2 fw-bold shadow-sm d-flex align-items-center justify-content-center gap-2" id="btnSubmitJual">
                                <i class="bi bi-send-fill"></i>
                                <span>Ajukan Transaksi Jual Lepas Sekarang</span>
                            </button>
                            <button type="button" class="btn btn-outline-secondary rounded-3 py-2 fw-semibold d-flex align-items-center justify-content-center gap-2" onclick="window.print()">
                                <i class="bi bi-file-earmark-pdf"></i>
                                <span>Unduh Estimasi Penawaran (PDF)</span>
                            </button>
                        </div>
                    </div>

                    <!-- Ketentuan Sewa Card -->
                    <div class="tera-card p-3 mb-3 small">
                        <div class="fw-bold text-dark mb-2 d-flex align-items-center gap-2">
                            <i class="bi bi-shield-check text-primary"></i>
                            <span id="titleKetentuanCard">Ketentuan Sewa / Rental TERA</span>
                        </div>
                        <ul class="mb-0 ps-3 text-muted" style="font-size:0.75rem; line-height:1.45;" id="listKetentuan">
                            <li>Jangka waktu sewa minimal 12 bulan (1 tahun) untuk pelanggan korporat.</li>
                            <li>Pembayaran sewa bulanan dikenakan potongan PPh 23 (2%) tanpa PPN &amp; tanpa biaya antar barang.</li>
                            <li>Pembayaran sewa bulanan jatuh tempo selambat-lambatnya tanggal 10 setiap bulan.</li>
                            <li>Penggantian unit rusak (replacement) dijamin dalam 1x24 jam (Jawa) &amp; 2x24 jam (Luar Jawa).</li>
                            <li>Seluruh unit diasuransikan terhadap kerusakan petir dan risiko operasional site.</li>
                        </ul>
                    </div>

                    <!-- Bantuan Sales Specialist Card -->
                    <div class="tera-card p-3 text-center">
                        <div class="d-flex align-items-center justify-content-center gap-2 mb-1">
                            <div class="rounded-circle bg-primary text-white d-flex align-items-center justify-content-center fw-bold" style="width:32px;height:32px;font-size:0.8rem;">
                                T
                            </div>
                            <div class="text-start">
                                <div class="fw-bold text-dark small">Bantuan &amp; Konsultasi Sales TERA</div>
                                <div class="text-muted" style="font-size:0.7rem;">PT Utama Telekomindo &bull; Enterprise Division</div>
                            </div>
                        </div>
                        <div class="small text-muted mt-2" style="font-size:0.75rem;">
                            Hubungi: <strong>sales@tera.co.id</strong> | Hotline: <strong>(021) 5290-8800</strong>
                        </div>
                    </div>

                </div>
            </div>
        </div>
    </form>
</div>

<!-- ═════════════════════════════════════════════════════════
     MODAL: QUICK ADD PELANGGAN BARU (PT/CV)
═════════════════════════════════════════════════════════ -->
<div class="modal fade" id="modalQuickAddPelanggan" tabindex="-1" aria-hidden="true">
    <div class="modal-dialog modal-dialog-centered modal-lg modal-dialog-scrollable">
        <div class="modal-content rounded-4 border-0 shadow-lg">
            <div class="modal-header border-0 px-4 pt-4 pb-2">
                <div>
                    <h5 class="modal-title fw-bold text-dark mb-0">
                        <i class="bi bi-buildings-fill text-primary me-2"></i>Daftarkan Mitra Korporat / PT Baru
                    </h5>
                    <p class="text-muted small mb-0">Daftarkan entitas klien secara instan tanpa kehilangan data transaksi yang sedang diisi.</p>
                </div>
                <button type="button" class="btn-close" data-bs-dismiss="modal"></button>
            </div>
            <form id="formQuickAddPelanggan" onsubmit="submitQuickAddPelanggan(event)">
                @csrf
                <div class="modal-body px-4 py-2">
                    <div class="row g-3">
                        <div class="col-12">
                            <label class="form-label fw-semibold small">Nama Perusahaan Legal (PT/CV) <span class="text-danger">*</span></label>
                            <input type="text" name="nama_perusahaan" class="form-control rounded-3" required
                                   placeholder="Contoh: PT Kalimantan Batubara Perkasa">
                        </div>
                        <div class="col-md-6">
                            <label class="form-label fw-semibold small">NPWP Badan Usaha</label>
                            <input type="text" name="npwp" class="form-control rounded-3"
                                   placeholder="01.234.567.8-901.000">
                        </div>
                        <div class="col-md-6">
                            <label class="form-label fw-semibold small">Status Keaktifan</label>
                            <select name="status_aktif" class="form-select rounded-3" required>
                                <option value="Aktif" selected>Aktif</option>
                                <option value="Tidak Aktif">Tidak Aktif</option>
                            </select>
                        </div>
                        <div class="col-12">
                            <label class="form-label fw-semibold small">Alamat Domisili Kantor Pusat</label>
                            <textarea name="alamat_kantor" class="form-control rounded-3" rows="2"
                                      placeholder="Jl. HR Rasuna Said Blok X-5 Kav. 12, Jakarta Selatan"></textarea>
                        </div>
                        <div class="col-12">
                            <div class="fw-semibold small text-dark mt-2 mb-1 border-top pt-2">
                                <i class="bi bi-person-circle text-primary me-1"></i>Kontak Person In Charge (PIC)
                            </div>
                        </div>
                        <div class="col-md-6">
                            <label class="form-label fw-semibold small">Nama PIC Procurement / Site <span class="text-danger">*</span></label>
                            <input type="text" name="pic_nama" class="form-control rounded-3" required
                                   placeholder="Contoh: Bpk. H. Rahmat Hidayat, S.T.">
                        </div>
                        <div class="col-md-6">
                            <label class="form-label fw-semibold small">Jabatan PIC</label>
                            <input type="text" name="pic_jabatan" class="form-control rounded-3"
                                   placeholder="Manager Procurement &amp; Logistik">
                        </div>
                        <div class="col-md-6">
                            <label class="form-label fw-semibold small">Nomor Telepon / WhatsApp <span class="text-danger">*</span></label>
                            <input type="text" name="pic_telepon" class="form-control rounded-3" required
                                   placeholder="+62 812-3456-7890">
                        </div>
                        <div class="col-md-6">
                            <label class="form-label fw-semibold small">Email Resmi PIC <span class="text-danger">*</span></label>
                            <input type="email" name="pic_email" class="form-control rounded-3" required
                                   placeholder="procurement@kalimantanbatubara.co.id">
                        </div>
                    </div>
                </div>
                <div class="modal-footer border-0 px-4 pb-4 pt-2 gap-2">
                    <button type="button" class="btn btn-light border rounded-3 px-4 fw-semibold" data-bs-dismiss="modal">Batal</button>
                    <button type="submit" class="btn btn-primary rounded-3 px-5 fw-semibold" id="btnSubmitQuickAdd">
                        <i class="bi bi-check-lg me-1"></i>Simpan &amp; Pilih Pelanggan
                    </button>
                </div>
            </form>
        </div>
    </div>
</div>

@push('scripts')
<script>
// ═════════════════════════════════════════════════════════
// DATA DEFAULT & VARIABEL GLOBAL (SEWA & JUAL LEPAS)
// ═════════════════════════════════════════════════════════
let itemsList = [];
let currentTipeTransaksi = 'Sewa'; // Hanya 2 Tipe: 'Sewa' & 'Jual Lepas'
let currentDurasiTahun = 3;        // 1, 2, 3, 5
let currentDurasiBulan = 36;
let biayaOTC = 0;                  // One-Time Charge SELALU 0 untuk Sewa
let biayaPengiriman = 0;           // Biaya Antar Barang Dinamis (Khusus Jual Lepas, default netral Rp 0)
const TARGET_UPTIME_SLA = 99.5;

function hitungPersentasePenaltiSLA(uptimeAktual) {
    const uptime = Math.max(0, Math.min(100, Number(uptimeAktual) || 0));
    return uptime < TARGET_UPTIME_SLA ? Number((100 - uptime).toFixed(2)) : 0;
}

// ═════════════════════════════════════════════════════════
// RENDER TABEL & KALKULATOR TOTAL
// ═════════════════════════════════════════════════════════
function renderTableItems() {
    const tbody = document.getElementById('equipmentTableBody');
    tbody.innerHTML = '';

    let subTotalSewaBulanan = 0;
    let subTotalJualLepas = 0;
    let totalUnitCount = 0;

    if (itemsList.length === 0) {
        tbody.innerHTML = `
            <tr>
                <td colspan="7" class="text-center py-4 text-muted">
                    <i class="bi bi-inbox fs-3 d-block mb-1 text-secondary opacity-50"></i>
                    <div class="fw-semibold">Belum ada perangkat dalam daftar</div>
                    <small>Silakan pilih jenis radio di atas dan klik tombol "<strong>Tambahkan</strong>".</small>
                </td>
            </tr>
        `;
    }

    itemsList.forEach((item, index) => {
        totalUnitCount += parseInt(item.qty);
        const totalSewaItem = item.qty * item.tarifSewa;
        const totalJualItem = item.qty * item.hargaJual;

        subTotalSewaBulanan += totalSewaItem;
        subTotalJualLepas += totalJualItem;

        const isSewa = (currentTipeTransaksi === 'Sewa');
        const unitRate = isSewa ? item.tarifSewa : item.hargaJual;
        const totalRate = isSewa ? totalSewaItem : totalJualItem;

        const tr = document.createElement('tr');
        tr.innerHTML = `
            <td class="ps-3 text-center text-muted text-nowrap">${index + 1}</td>
            <td style="min-width: 180px; max-width: 280px;">
                <div class="fw-bold text-dark text-truncate" style="font-size:0.86rem;" title="${item.nama}">${item.nama}</div>
                <div class="text-muted text-truncate" style="font-size:0.72rem; line-height:1.25;" title="${item.spek}">${item.spek}</div>
            </td>
            <td class="text-center fw-bold text-nowrap">${item.qty}</td>
            <td class="text-center text-secondary text-nowrap">${item.satuan}</td>
            <td class="text-end fw-semibold text-nowrap">Rp ${unitRate.toLocaleString('id-ID')}</td>
            <td class="text-end fw-bold text-dark text-nowrap">Rp ${totalRate.toLocaleString('id-ID')}</td>
            <td class="text-center pe-3 text-nowrap">
                <button type="button" class="btn btn-sm btn-link text-danger p-0" title="Hapus Item" onclick="hapusItemPerangkat(${index})">
                    <i class="bi bi-trash3"></i>
                </button>
            </td>
        `;
        tbody.appendChild(tr);
    });

    document.getElementById('badgeTotalTerpilih').textContent = `Total Terpilih: ${itemsList.length} Item (${totalUnitCount} Unit)`;
    document.getElementById('hiddenUnitTerpasang').value = totalUnitCount;

    // Direct routing kalkulasi: Sewa atau Jual Lepas
    if (currentTipeTransaksi === 'Sewa') {
        renderKalkulasiSewa(subTotalSewaBulanan, totalUnitCount);
    } else {
        renderKalkulasiJual(subTotalJualLepas, totalUnitCount);
    }
}

// ═════════════════════════════════════════════════════════
// 1. KALKULASI SEWA / RENTAL
// Aturan:
// - OTC = 0
// - PPh 23 (2%) HANYA ada di Sewa
// - TIDAK ADA PPN 11% & TIDAK ADA Biaya Antar Barang
// - Tagihan sama persis per bulannya
// ═════════════════════════════════════════════════════════
function renderKalkulasiSewa(subTotalSewaBulanan, totalUnitCount) {
    biayaOTC = 0; // Selalu 0 sesuai instruksi

    // Tampilkan kartu Sewa, sembunyikan kartu Jual Lepas
    const cardSewa = document.getElementById('cardRingkasanSewa');
    const cardJual = document.getElementById('cardRingkasanJual');
    if (cardSewa) cardSewa.style.display = 'block';
    if (cardJual) cardJual.style.display = 'none';

    // Tampilkan subbox Section 2 Sewa, sembunyikan subbox Jual Lepas
    const boxSewa = document.getElementById('boxSubtotalSewa');
    const boxJual = document.getElementById('boxSubtotalJual');
    if (boxSewa) boxSewa.style.display = 'block';
    if (boxJual) boxJual.style.display = 'none';

    const slaInputEl = document.getElementById('inputSlaPersenCreate');
    const slaPersenVal = slaInputEl ? Math.max(50, Math.min(100, parseFloat(slaInputEl.value) || 100)) : 100;
    const persenPenaltiSLA = Math.round(Math.max(0, 100 - slaPersenVal) * 10) / 10;
    const potonganSLABulanan = Math.round(subTotalSewaBulanan * (persenPenaltiSLA / 100));
    const totalRutinBulanan = Math.max(0, subTotalSewaBulanan - potonganSLABulanan);
    const pph23Bulanan = Math.round(totalRutinBulanan * 0.02); // Potongan PPh 23 (2%)
    
    // Tagihan Bersih Bulanan (Sama persis per bulannya: Bulan 1 s/d selesai)
    const tagihanBulananNett = totalRutinBulanan - pph23Bulanan;
    const totalKontrakBruto = totalRutinBulanan * currentDurasiBulan;
    const totalPPhKontrak = pph23Bulanan * currentDurasiBulan;
    const grandTotalNett = totalKontrakBruto - totalPPhKontrak;

    // Form Section 2 Display
    const elSubSewa = document.getElementById('displaySubTotalSewa');
    if (elSubSewa) elSubSewa.textContent = 'Rp ' + subTotalSewaBulanan.toLocaleString('id-ID');
    const elBiayaSLA = document.getElementById('displayBiayaSLA');
    if (elBiayaSLA) elBiayaSLA.textContent = '-' + persenPenaltiSLA.toLocaleString('id-ID') + '% (-Rp ' + potonganSLABulanan.toLocaleString('id-ID') + ' / bln)';
    const elBiayaPPh = document.getElementById('displayBiayaPPh');
    if (elBiayaPPh) elBiayaPPh.textContent = '-Rp ' + pph23Bulanan.toLocaleString('id-ID');
    const elBiayaOTC = document.getElementById('displayBiayaOTC');
    if (elBiayaOTC) elBiayaOTC.textContent = 'Rp 0';
    const elTagihan1 = document.getElementById('displayTagihanBulanPertama');
    if (elTagihan1) elTagihan1.textContent = 'Rp ' + tagihanBulananNett.toLocaleString('id-ID');
    const elTagihanRutin = document.getElementById('displayTagihanRutinBulanan');
    if (elTagihanRutin) elTagihanRutin.textContent = 'Rp ' + totalRutinBulanan.toLocaleString('id-ID') + ' / bln (Bruto)';

    // Form Section 3 (Durasi Box)
    const elTitleDur = document.getElementById('titleRincianDurasi');
    if (elTitleDur) elTitleDur.textContent = `Estimasi Biaya Kontrak Sewa (${currentDurasiBulan} Bulan)`;
    const elRincianSewa = document.getElementById('rincianSewaBulanan');
    if (elRincianSewa) elRincianSewa.textContent = 'Rp ' + subTotalSewaBulanan.toLocaleString('id-ID');
    const elRincianSLA = document.getElementById('rincianSLABulanan');
    if (elRincianSLA) elRincianSLA.textContent = '-' + persenPenaltiSLA.toLocaleString('id-ID') + '% (-Rp ' + potonganSLABulanan.toLocaleString('id-ID') + ')';
    const elRincianTotal = document.getElementById('rincianTotalBulanan');
    if (elRincianTotal) elRincianTotal.textContent = 'Rp ' + totalRutinBulanan.toLocaleString('id-ID') + ' / bln';
    const elRincianOTC = document.getElementById('rincianOTC');
    if (elRincianOTC) elRincianOTC.textContent = 'Rp 0';
    const elLabelDur = document.getElementById('labelTotalNilaiDurasi');
    if (elLabelDur) elLabelDur.textContent = `Total Nilai Kontrak (${currentDurasiBulan} Bulan):`;
    const elTotalNilai = document.getElementById('rincianTotalNilaiKontrak');
    if (elTotalNilai) elTotalNilai.textContent = 'Rp ' + totalKontrakBruto.toLocaleString('id-ID');

    // Sidebar Ringkasan Khusus SEWA (PPh 23 ADA, PPN 11% & BIAYA PENGIRIMAN TIDAK ADA)
    const elJenis = document.getElementById('sewaSbJenisTransaksi');
    if (elJenis) elJenis.textContent = `Sewa / Rental Operasional ${currentDurasiBulan} Bulan`;
    
    const elUnit = document.getElementById('sewaSbTotalUnit');
    if (elUnit) elUnit.textContent = `${itemsList.length} Item (${totalUnitCount} Unit)`;
    
    const elOTC = document.getElementById('sewaSbNilaiOTC');
    if (elOTC) elOTC.textContent = 'Rp 0';
    
    const elSLA = document.getElementById('sewaSbNilaiSLA');
    if (elSLA) elSLA.textContent = '-' + persenPenaltiSLA.toLocaleString('id-ID') + '% (-Rp ' + potonganSLABulanan.toLocaleString('id-ID') + ')';
    
    const elSewaPokok = document.getElementById('sewaSbNilaiSewaPokok');
    if (elSewaPokok) elSewaPokok.textContent = 'Rp ' + subTotalSewaBulanan.toLocaleString('id-ID');
    
    const elRutin = document.getElementById('sewaSbNilaiRutinBulanan');
    if (elRutin) elRutin.textContent = 'Rp ' + totalRutinBulanan.toLocaleString('id-ID') + ' / bln';
    
    const elPPh = document.getElementById('sewaSbNilaiPPh');
    if (elPPh) elPPh.textContent = '-Rp ' + pph23Bulanan.toLocaleString('id-ID');
    
    const elBulan1 = document.getElementById('sewaSbNilaiBulanPertama');
    if (elBulan1) elBulan1.textContent = 'Rp ' + tagihanBulananNett.toLocaleString('id-ID');
    
    const elLabelTotal = document.getElementById('sewaSbLabelGrandTotal');
    if (elLabelTotal) elLabelTotal.textContent = `TOTAL KONTRAK SEWA ${currentDurasiTahun} TAHUN`;
    
    const elTotalBruto = document.getElementById('sewaSbDisplayGrandTotal');
    if (elTotalBruto) elTotalBruto.textContent = 'Rp ' + totalKontrakBruto.toLocaleString('id-ID');
    
    const elTotalNett = document.getElementById('sewaSbDisplayGrandTotalPPN');
    if (elTotalNett) elTotalNett.textContent = 'Rp ' + grandTotalNett.toLocaleString('id-ID') + ' (Nett setelah potong PPh 23)';

    // Hidden Inputs ke Controller
    const elHiddenNilai = document.getElementById('hiddenNilaiKontrak');
    if (elHiddenNilai) elHiddenNilai.value = totalKontrakBruto;
    const elHiddenOTC = document.getElementById('hiddenBiayaOTC');
    if (elHiddenOTC) elHiddenOTC.value = 0;
}

// ═════════════════════════════════════════════════════════
// 2. KALKULASI JUAL LEPAS
// Aturan:
// - PPN 11% & Biaya Antar Barang (Logistik) ADA
// - Biaya Antar Barang Dinamis (bisa berubah-ubah nominalnya)
// - TIDAK ADA PPh 23, OTC, atau Penalti SLA
// ═════════════════════════════════════════════════════════
function renderKalkulasiJual(subTotalJualLepas, totalUnitCount) {
    // Tampilkan kartu Jual Lepas, sembunyikan kartu Sewa
    const cardSewa = document.getElementById('cardRingkasanSewa');
    const cardJual = document.getElementById('cardRingkasanJual');
    if (cardSewa) cardSewa.style.display = 'none';
    if (cardJual) cardJual.style.display = 'block';

    // Tampilkan subbox Section 2 Jual Lepas, sembunyikan subbox Sewa
    const boxSewa = document.getElementById('boxSubtotalSewa');
    const boxJual = document.getElementById('boxSubtotalJual');
    if (boxSewa) boxSewa.style.display = 'none';
    if (boxJual) boxJual.style.display = 'block';

    const ppn11 = Math.round(subTotalJualLepas * 0.11);
    const grandTotalExclPPN = subTotalJualLepas + biayaPengiriman;
    const grandTotalInclPPN = subTotalJualLepas + ppn11 + biayaPengiriman;

    // Form Section 2 Display Khusus Jual Lepas
    const elJualSub = document.getElementById('jualDisplaySubTotal');
    if (elJualSub) elJualSub.textContent = 'Rp ' + subTotalJualLepas.toLocaleString('id-ID');
    const elDiskonForm = document.getElementById('displayBiayaDiskonJual');
    if (elDiskonForm) elDiskonForm.textContent = '-Rp 0';
    const elJualPPN = document.getElementById('jualDisplayPPN');
    if (elJualPPN) elJualPPN.textContent = 'Rp ' + ppn11.toLocaleString('id-ID');
    const elJualKirim = document.getElementById('jualDisplayPengiriman');
    if (elJualKirim) elJualKirim.textContent = 'Rp ' + biayaPengiriman.toLocaleString('id-ID');
    const elJualTagihan = document.getElementById('jualDisplayTotalTagihan');
    if (elJualTagihan) elJualTagihan.textContent = 'Rp ' + grandTotalInclPPN.toLocaleString('id-ID');
    const elJualExcl = document.getElementById('jualDisplayTotalExcl');
    if (elJualExcl) elJualExcl.textContent = 'Rp ' + grandTotalExclPPN.toLocaleString('id-ID');

    // Sidebar Ringkasan Khusus JUAL LEPAS (PPN 11% & ONGKIR ADA, PPh 23 & OTC TIDAK ADA)
    const elJenis = document.getElementById('jualSbJenisTransaksi');
    if (elJenis) elJenis.textContent = `Pengadaan Jual Lepas Tunai (Asset Sale)`;
    
    const elUnit = document.getElementById('jualSbTotalUnit');
    if (elUnit) elUnit.textContent = `${itemsList.length} Item (${totalUnitCount} Unit)`;
    
    const elPokok = document.getElementById('jualSbNilaiPokok');
    if (elPokok) elPokok.textContent = 'Rp ' + subTotalJualLepas.toLocaleString('id-ID');

    const elDiskon = document.getElementById('jualSbNilaiDiskon');
    if (elDiskon) elDiskon.textContent = '-Rp 0';

    const elSubtotal = document.getElementById('jualSbNilaiSubtotal');
    if (elSubtotal) elSubtotal.textContent = 'Rp ' + subTotalJualLepas.toLocaleString('id-ID');
    
    const elPPN = document.getElementById('jualSbNilaiPPN');
    if (elPPN) elPPN.textContent = 'Rp ' + ppn11.toLocaleString('id-ID');
    
    const elKirim = document.getElementById('jualSbNilaiPengiriman');
    if (elKirim) elKirim.textContent = 'Rp ' + biayaPengiriman.toLocaleString('id-ID');
    
    const elTotalTagihan = document.getElementById('jualSbNilaiTotalTagihan');
    if (elTotalTagihan) elTotalTagihan.textContent = 'Rp ' + grandTotalInclPPN.toLocaleString('id-ID');
    
    const elLabelTotal = document.getElementById('jualSbLabelGrandTotal');
    if (elLabelTotal) elLabelTotal.textContent = `TOTAL NILAI TRANSAKSI JUAL LEPAS (EXCL. PPN)`;
    
    const elTotalExcl = document.getElementById('jualSbDisplayGrandTotalExcl');
    if (elTotalExcl) elTotalExcl.textContent = 'Rp ' + grandTotalExclPPN.toLocaleString('id-ID');
    
    const elTotalIncl = document.getElementById('jualSbDisplayGrandTotalIncl');
    if (elTotalIncl) elTotalIncl.textContent = 'Rp ' + grandTotalInclPPN.toLocaleString('id-ID') + ' (Incl. PPN & Ongkir)';

    // Hidden Inputs ke Controller
    const elHiddenNilai = document.getElementById('hiddenNilaiKontrak');
    if (elHiddenNilai) elHiddenNilai.value = grandTotalInclPPN;
    const elHiddenOTC = document.getElementById('hiddenBiayaOTC');
    if (elHiddenOTC) elHiddenOTC.value = 0;
    const hiddenBiayaKirim = document.getElementById('hiddenBiayaPengiriman');
    if (hiddenBiayaKirim) hiddenBiayaKirim.value = biayaPengiriman;
}

// ═════════════════════════════════════════════════════════
// UPDATE BIAYA PENGIRIMAN DINAMIS (JUAL LEPAS)
// ═════════════════════════════════════════════════════════
function updateBiayaPengirimanDinamis(val) {
    biayaPengiriman = Math.max(0, parseFloat(val) || 0);
    const hiddenEl = document.getElementById('hiddenBiayaPengiriman');
    if (hiddenEl) hiddenEl.value = biayaPengiriman;

    renderTableItems();
}

// ═════════════════════════════════════════════════════════
// INTERAKSI PILIH TIPE TRANSAKSI (Sewa / Jual Lepas)
// ═════════════════════════════════════════════════════════
function selectTipeTransaksi(tipe) {
    currentTipeTransaksi = tipe;
    const inputTipe = document.getElementById('inputTipePengadaan');
    if (inputTipe) inputTipe.value = tipe;

    const cardJualEl = document.getElementById('cardTipeJual');
    const cardSewaEl = document.getElementById('cardTipeSewa');
    if (cardJualEl) cardJualEl.classList.remove('active');
    if (cardSewaEl) cardSewaEl.classList.remove('active');

    const secDurasi = document.getElementById('sectionDurasiKontrak');
    const secScopeSite = document.getElementById('sectionScopeSite');
    const secLogistikJual = document.getElementById('sectionLogistikJualLepas');
    const rowSLA = document.getElementById('rowBiayaSLA');
    const rowPPh = document.getElementById('rowBiayaPPh');
    const rowDiskonJual = document.getElementById('rowBiayaDiskonJual');
    const rowRutin = document.getElementById('rowTagihanRutin');
    const colTarif = document.getElementById('colHeaderTarif');
    const colTotal = document.getElementById('colHeaderTotal');
    const labelSub = document.getElementById('labelSubTotalSewa');
    const btnSubmit = document.getElementById('btnSubmitLabel');
    const titleBread = document.getElementById('pageBreadcrumbTitle');
    const titleHead = document.getElementById('pageMainHeading');

    const secPelangganNum = document.getElementById('secPelangganNum');
    const secJadwalNum = document.getElementById('secJadwalNum');
    const secPICNum = document.getElementById('secPICNum');
    const secLegalitasNum = document.getElementById('secLegalitasNum');

    const titleKetentuan = document.getElementById('titleKetentuanCard');
    const listKetentuan = document.getElementById('listKetentuan');
    const sec8Title = document.getElementById('sec8HeaderTitle');
    const sec8TermsTitle = document.getElementById('sec8TermsTitle');
    const sec8TermsList = document.getElementById('sec8TermsList');
    const sec8CheckLabel = document.getElementById('sec8CheckLabel');

    const cardSewa = document.getElementById('cardRingkasanSewa');
    const cardJual = document.getElementById('cardRingkasanJual');
    const boxSewa = document.getElementById('boxSubtotalSewa');
    const boxJual = document.getElementById('boxSubtotalJual');

    if (tipe === 'Jual Lepas') {
        if (cardJualEl) cardJualEl.classList.add('active');
        if (cardSewa) cardSewa.style.display = 'none';
        if (cardJual) cardJual.style.display = 'block';

        if (boxSewa) boxSewa.style.display = 'none';
        if (boxJual) boxJual.style.display = 'block';

        if (secDurasi) secDurasi.style.display = 'none';
        if (secScopeSite) secScopeSite.style.display = 'none';
        if (secLogistikJual) secLogistikJual.style.display = 'block';
        const wrapStSewa = document.getElementById('wrapStatusPermohonanSewa');
        const infoStSewa = document.getElementById('infoStatusPermohonanSewa');
        const wrapStJual = document.getElementById('wrapStatusKontrakJual');
        if (wrapStSewa) wrapStSewa.classList.add('d-none');
        if (infoStSewa) infoStSewa.classList.add('d-none');
        if (wrapStJual) wrapStJual.classList.remove('d-none');
        const locInputJual = document.getElementById('inputLokasiSite');
        if (locInputJual) locInputJual.required = false;

        if (secPelangganNum) secPelangganNum.textContent = '4';
        if (secJadwalNum) secJadwalNum.textContent = '5';
        if (secPICNum) secPICNum.textContent = '6';
        if (secLegalitasNum) secLegalitasNum.textContent = '7';

        if (rowSLA) rowSLA.style.display = 'none';
        if (rowPPh) rowPPh.style.display = 'none';
        if (rowDiskonJual) rowDiskonJual.style.display = 'flex';
        if (rowRutin) rowRutin.style.display = 'none';
        if (colTarif) colTarif.textContent = 'Harga Satuan Unit';
        if (colTotal) colTotal.textContent = 'Total Harga';
        if (labelSub) labelSub.textContent = 'Sub Total Nilai Perangkat:';
        if (btnSubmit) btnSubmit.textContent = 'Ajukan Transaksi Jual Lepas Sekarang';
        if (titleBread) titleBread.textContent = 'Ajukan Transaksi - Jual Lepas';
        if (titleHead) titleHead.textContent = 'Ajukan Transaksi - Jual Lepas';
        const subTitleEl = document.getElementById('pageSubtitle');
        if (subTitleEl) subTitleEl.textContent = 'Pengadaan & pembelian unit perangkat radio telekomunikasi korporat.';
        const inputDurasi = document.getElementById('inputDurasiTahun');
        if (inputDurasi) inputDurasi.value = 1;

        if (titleKetentuan) titleKetentuan.textContent = 'Informasi Penting Jual Lepas';
        if (listKetentuan) {
            listKetentuan.innerHTML = `
                <li>Unit radio telekomunikasi dijamin 100% baru &amp; original bersertifikasi resmi SDPPI Kominfo.</li>
                <li>Biaya antar barang (logistik) bersifat dinamis dan disesuaikan berdasarkan tarif ekspedisi aktual atau kesepakatan pengiriman.</li>
                <li>Faktur Pajak resmi (PPN 11%) diterbitkan atas nama entitas PT/CV klien sesuai NPWP terdaftar (Tanpa potongan PPh 23).</li>
                <li>Garansi resmi suku cadang &amp; servis berlaku 1 tahun di service center resmi TERA.</li>
            `;
        }
        if (sec8Title) sec8Title.textContent = 'Legalitas, Persetujuan Transaksi & Ketentuan Garansi Unit';
        if (sec8TermsTitle) sec8TermsTitle.textContent = 'Ketentuan Pokok Pengadaan Jual Lepas Perangkat Radio:';
        if (sec8TermsList) {
            sec8TermsList.innerHTML = `
                <li>Hak kepemilikan aset perangkat radio telekomunikasi beralih penuh kepada pihak pembeli setelah pelunasan pembayaran 100% diterima.</li>
                <li>Garansi pabrik resmi (factory warranty) berlaku selama 1 (satu) tahun kalender terhitung sejak tanggal Berita Acara Serah Terima (BAST).</li>
                <li>Pembeli tidak dikenakan kewajiban tagihan sewa bulanan dan tidak dikenakan pemotongan PPh 23.</li>
            `;
        }
        if (sec8CheckLabel) sec8CheckLabel.textContent = 'Saya menyatakan bahwa data yang diisikan benar dan mewakili PT Utama Telekomindo dalam pembuatan transaksi jual lepas perangkat telekomunikasi ini.';

    } else {
        if (cardSewaEl) cardSewaEl.classList.add('active');
        if (cardSewa) cardSewa.style.display = 'block';
        if (cardJual) cardJual.style.display = 'none';

        if (boxSewa) boxSewa.style.display = 'block';
        if (boxJual) boxJual.style.display = 'none';

        if (secDurasi) secDurasi.style.display = 'block';
        if (secScopeSite) secScopeSite.style.display = 'block';
        if (secLogistikJual) secLogistikJual.style.display = 'none';
        const wrapStSewa2 = document.getElementById('wrapStatusPermohonanSewa');
        const infoStSewa2 = document.getElementById('infoStatusPermohonanSewa');
        const wrapStJual2 = document.getElementById('wrapStatusKontrakJual');
        if (wrapStSewa2) wrapStSewa2.classList.remove('d-none');
        if (infoStSewa2) infoStSewa2.classList.remove('d-none');
        if (wrapStJual2) wrapStJual2.classList.add('d-none');
        const locInputSewa = document.getElementById('inputLokasiSite');
        if (locInputSewa) locInputSewa.required = true;

        if (secPelangganNum) secPelangganNum.textContent = '5';
        if (secJadwalNum) secJadwalNum.textContent = '6';
        if (secPICNum) secPICNum.textContent = '7';
        if (secLegalitasNum) secLegalitasNum.textContent = '8';

        if (rowSLA) rowSLA.style.display = 'flex';
        if (rowPPh) rowPPh.style.display = 'flex';
        if (rowDiskonJual) rowDiskonJual.style.display = 'none';
        if (rowRutin) rowRutin.style.display = 'flex';
        if (colTarif) colTarif.textContent = 'Tarif Sewa/Unit/Bln';
        if (colTotal) colTotal.textContent = 'Total Sewa/Bulan';
        if (labelSub) labelSub.textContent = 'Sub Total Tarif Sewa Unit / Bulan:';
        if (btnSubmit) btnSubmit.textContent = 'Ajukan Transaksi Sewa Sekarang';
        if (titleBread) titleBread.textContent = 'Ajukan Transaksi - Sewa / Rental';
        if (titleHead) titleHead.textContent = 'Ajukan Transaksi - Sewa / Rental';
        const subTitleElSewa = document.getElementById('pageSubtitle');
        if (subTitleElSewa) subTitleElSewa.textContent = 'Penyewaan perangkat radio telekomunikasi & SLA operasional lapangan.';
        const inputDurasi = document.getElementById('inputDurasiTahun');
        if (inputDurasi) inputDurasi.value = currentDurasiTahun;

        if (titleKetentuan) titleKetentuan.textContent = 'Ketentuan Sewa / Rental TERA';
        if (listKetentuan) {
            listKetentuan.innerHTML = `
                <li>Jangka waktu sewa minimal 12 bulan (1 tahun) untuk pelanggan korporat.</li>
                <li>Biaya One-Time Charge (OTC) adalah Rp 0 (bebas biaya instalasi &amp; perizinan).</li>
                <li>Pembayaran sewa bulanan dikenakan pemotongan PPh 23 (2%) tanpa PPN dan tanpa biaya antar barang.</li>
                <li>Besaran tagihan sama persis setiap bulannya dari bulan pertama hingga akhir masa sewa.</li>
                <li>Penggantian unit rusak (replacement) dijamin dalam 1x24 jam (Jawa) &amp; 2x24 jam (Luar Jawa).</li>
                <li>Seluruh unit diasuransikan terhadap kerusakan petir dan risiko operasional site.</li>
            `;
        }
        if (sec8Title) sec8Title.textContent = 'Legalitas, Persetujuan Kontrak & Ketentuan SLA';
        if (sec8TermsTitle) sec8TermsTitle.textContent = 'Ketentuan Pokok Service Level Agreement (SLA 99,5%):';
        if (sec8TermsList) {
            sec8TermsList.innerHTML = `
                <li>PT Utama Telekomindo menjamin ketersediaan sinyal radio (uptime) minimal 99,5% setiap bulan.</li>
                <li>Pembayaran sewa bulanan dikenakan pemotongan PPh 23 (2%) tanpa PPN dan tanpa biaya antar barang. Tagihan sama setiap bulannya.</li>
                <li>Apabila uptime aktual di bawah target SLA, penalti dihitung sebagai persentase dari tagihan sewa bulanan, sebesar (100% dikurangi uptime aktual).</li>
                <li>Potongan penalti diterapkan pada tagihan sewa bulan berikutnya berdasarkan laporan uptime bulanan.</li>
                <li>Perizinan frekuensi resmi (Izin Stasiun Radio / ISR SDPPI) difasilitasi oleh TERA atas nama klien sesuai ketentuan regulasi Kominfo.</li>
            `;
        }
        if (sec8CheckLabel) sec8CheckLabel.textContent = 'Saya menyatakan bahwa data yang diisikan benar dan mewakili PT Utama Telekomindo dalam pembuatan transaksi kontrak sewa B2B ini.';
    }

    renderTableItems();
}


// ═════════════════════════════════════════════════════════
// OTOMASI DURASI SEWA & KALKULASI TANGGAL KONTRAK
// ═════════════════════════════════════════════════════════
function formatTglIndo(tglStr) {
    if (!tglStr) return '—';
    const parts = tglStr.split('-');
    if (parts.length < 3) return tglStr;
    const bulanIndo = ['Januari', 'Februari', 'Maret', 'April', 'Mei', 'Juni', 'Juli', 'Agustus', 'September', 'Oktober', 'November', 'Desember'];
    const d = parseInt(parts[2], 10);
    const m = bulanIndo[parseInt(parts[1], 10) - 1] || parts[1];
    const y = parts[0];
    return `${d} ${m} ${y}`;
}

function calculateEndDate(startDateStr, months) {
    if (!startDateStr || !months) return '';
    const parts = startDateStr.split('-');
    if (parts.length < 3) return '';
    let y = parseInt(parts[0], 10);
    let m = parseInt(parts[1], 10) - 1;
    let d = parseInt(parts[2], 10);

    let targetMonth = m + months;
    let targetYear = y + Math.floor(targetMonth / 12);
    targetMonth = targetMonth % 12;
    if (targetMonth < 0) {
        targetMonth += 12;
        targetYear -= 1;
    }

    // Standard B2B kontrak: tgl mulai + N bulan minus 1 hari (cth: 01 Agust 2026 s/d 31 Juli 2029)
    let end = new Date(Date.UTC(targetYear, targetMonth, d));
    end.setUTCDate(end.getUTCDate() - 1);

    const outY = end.getUTCFullYear();
    const outM = String(end.getUTCMonth() + 1).padStart(2, '0');
    const outD = String(end.getUTCDate()).padStart(2, '0');
    return `${outY}-${outM}-${outD}`;
}

function calculateATPDate(startDateStr) {
    if (!startDateStr) return '';
    const parts = startDateStr.split('-');
    if (parts.length < 3) return '';
    let y = parseInt(parts[0], 10);
    let m = parseInt(parts[1], 10) - 1;
    let d = parseInt(parts[2], 10);

    // Target ATP sekitar +9 hari setelah mulai mobilisasi
    let atp = new Date(Date.UTC(y, m, d + 9));
    const outY = atp.getUTCFullYear();
    const outM = String(atp.getUTCMonth() + 1).padStart(2, '0');
    const outD = String(atp.getUTCDate()).padStart(2, '0');
    return `${outY}-${outM}-${outD}`;
}

function selectDurasiSewaBulan(bulan, autoUpdateEndDate = true) {
    bulan = parseInt(bulan) || 12;
    if (bulan < 6) bulan = 6;
    if (bulan > 60) bulan = 60;
    currentDurasiBulan = bulan;
    currentDurasiTahun = Math.max(1, Math.round(bulan / 12));

    const inputDurasi = document.getElementById('inputDurasiTahun');
    if (inputDurasi) inputDurasi.value = currentDurasiTahun;

    const customInput = document.getElementById('inputCustomBulan');
    if (customInput && parseInt(customInput.value) !== bulan) {
        customInput.value = bulan;
    }

    // Update active state di choice cards (6, 12, 24, 36, 60)
    ['durCard6', 'durCard12', 'durCard24', 'durCard36', 'durCard60'].forEach(id => {
        const el = document.getElementById(id);
        if (el) el.classList.remove('active');
    });
    if (bulan === 6 && document.getElementById('durCard6')) document.getElementById('durCard6').classList.add('active');
    if (bulan === 12 && document.getElementById('durCard12')) document.getElementById('durCard12').classList.add('active');
    if (bulan === 24 && document.getElementById('durCard24')) document.getElementById('durCard24').classList.add('active');
    if (bulan === 36 && document.getElementById('durCard36')) document.getElementById('durCard36').classList.add('active');
    if (bulan === 60 && document.getElementById('durCard60')) document.getElementById('durCard60').classList.add('active');

    // Update active state di preset buttons
    document.querySelectorAll('.quick-dur-btn').forEach(btn => {
        const m = parseInt(btn.dataset.months);
        if (m === bulan) {
            btn.classList.add('btn-primary', 'active');
            btn.classList.remove('btn-outline-secondary');
        } else {
            btn.classList.remove('btn-primary', 'active');
            btn.classList.add('btn-outline-secondary');
        }
    });

    // Update badge info durasi di header section 3
    const textHeader = document.getElementById('textDurasiAktifHeader');
    if (textHeader) {
        const tahunFormatted = (bulan % 12 === 0) ? (bulan / 12) : (bulan / 12).toFixed(1);
        textHeader.textContent = `${bulan} Bulan (${tahunFormatted} Tahun)`;
    }

    if (autoUpdateEndDate) {
        updateSelesaiDateByDuration();
    } else {
        updateHelpTglSelesai();
    }

    renderTableItems();
}

function selectDurasiSewa(tahun, bulan) {
    selectDurasiSewaBulan(bulan, true);
}

function onCustomBulanInput(val) {
    const bulan = parseInt(val);
    if (!isNaN(bulan) && bulan >= 6) {
        selectDurasiSewaBulan(Math.min(60, bulan), true);
    }
}

function updateSelesaiDateByDuration() {
    if (currentTipeTransaksi === 'Jual Lepas') {
        const tglMulai = document.getElementById('inputTglMulai').value;
        if (tglMulai) {
            document.getElementById('inputTglSelesai').value = tglMulai;
        }
        return;
    }

    const tglMulai = document.getElementById('inputTglMulai').value;
    if (!tglMulai) return;

    const endDateStr = calculateEndDate(tglMulai, currentDurasiBulan);
    document.getElementById('inputTglSelesai').value = endDateStr;

    // Auto set target ATP (+9 hari)
    const atpStr = calculateATPDate(tglMulai);
    const atpInput = document.getElementById('inputTargetATP');
    if (atpInput && !atpInput.dataset.manualEdited) {
        atpInput.value = atpStr;
    }

    updateHelpTglSelesai();

    const badgeAuto = document.getElementById('badgeHitungOtomatis');
    if (badgeAuto) {
        badgeAuto.className = 'badge bg-primary-subtle text-primary border border-primary-subtle';
        badgeAuto.innerHTML = `<i class="bi bi-magic me-1"></i>Otomatis Tersinkron`;
    }
}

function updateHelpTglSelesai() {
    const helpEl = document.getElementById('helpTglSelesai');
    if (helpEl) {
        helpEl.innerHTML = '';
    }
}

function onTglMulaiChanged() {
    updateSelesaiDateByDuration();
    renderTableItems();
}

function onTglSelesaiChanged() {
    if (currentTipeTransaksi === 'Jual Lepas') return;

    const tglMulai = document.getElementById('inputTglMulai').value;
    const tglSelesai = document.getElementById('inputTglSelesai').value;
    if (!tglMulai || !tglSelesai) return;

    const start = new Date(tglMulai + 'T00:00:00');
    const end = new Date(tglSelesai + 'T00:00:00');

    if (end < start) {
        alert('Tanggal selesai sewa tidak boleh sebelum tanggal mulai!');
        updateSelesaiDateByDuration();
        return;
    }

    // Hitung selisih bulan inklusif secara otomatis
    let months = (end.getFullYear() - start.getFullYear()) * 12 + (end.getMonth() - start.getMonth());
    const dayDiff = (end.getDate() - start.getDate()) + 1;
    if (dayDiff >= 20 || (end.getDate() >= 28 && start.getDate() === 1)) {
        months += 1;
    }
    months = Math.max(1, months);

    // Update durasi tanpa menimpa tgl_selesai
    selectDurasiSewaBulan(months, false);

    const badgeAuto = document.getElementById('badgeHitungOtomatis');
    if (badgeAuto) {
        badgeAuto.className = 'badge bg-success-subtle text-success border border-success-subtle';
        badgeAuto.innerHTML = `<i class="bi bi-check-lg me-1"></i>Terdeteksi ${months} Bulan`;
    }
}

// ═════════════════════════════════════════════════════════
// INTERAKSI LINGKUP SITE & PELANGGAN
// ═════════════════════════════════════════════════════════
function selectLingkupOperasional(scope) {
    ['cardScopeSiteBaru', 'cardScopeSiteEksisting', 'cardScopeMobile'].forEach(id => {
        document.getElementById(id).classList.remove('active');
    });

    if (scope === 'Site Baru') {
        document.getElementById('cardScopeSiteBaru').classList.add('active');
        document.getElementById('inputLokasiSite').value = 'Menara Repeater Bukit Asam Site 02, Muara Enim, Sumatera Selatan';
    } else if (scope === 'Site Eksisting') {
        document.getElementById('cardScopeSiteEksisting').classList.add('active');
        document.getElementById('inputLokasiSite').value = 'Penambahan Menara BTS Eksisting Site Cikarang';
    } else {
        document.getElementById('cardScopeMobile').classList.add('active');
        document.getElementById('inputLokasiSite').value = 'Temporary Mobile Fleet Operasional Tambang';
    }
}

function pilihEntitasPelanggan(id, nama, npwp, pic, jabatan, telp, email, alamat) {
    document.querySelectorAll('.corporate-select-item').forEach(el => el.classList.remove('selected'));
    const itemEl = document.getElementById('corpItem' + id);
    if (itemEl) itemEl.classList.add('selected');

    const radio = document.getElementById('radioPelanggan' + id);
    if (radio) radio.checked = true;
}

// ═════════════════════════════════════════════════════════
// TAMBAH & HAPUS PERANGKAT DARI DAFTAR
// ═════════════════════════════════════════════════════════
function tambahPerangkatKeDaftar() {
    const sel = document.getElementById('selectInventarisPerangkat');
    const qtyInput = document.getElementById('inputItemQty');

    if (!sel.value) {
        alert('Silakan pilih perangkat dari Kelola Data Unit terlebih dahulu.');
        return;
    }

    const opt = sel.options[sel.selectedIndex];
    const idUnit = parseInt(sel.value, 10);
    if (isNaN(idUnit) || idUnit <= 0) {
        alert('Perangkat wajib berasal dari daftar inventaris Kelola Data Unit.');
        return;
    }

    const kode = opt.dataset.kode || '';
    const nama = opt.dataset.nama || opt.text;
    const spek = opt.dataset.spek || 'Perangkat Radio Telekomunikasi TERA';
    const sewa = parseFloat(opt.dataset.sewa) || 0;
    const jual = parseFloat(opt.dataset.jual) || (sewa * 24);
    const qty = Math.max(1, parseInt(qtyInput.value, 10) || 1);
    const stokTersedia = parseInt(opt.dataset.stok, 10);

    // Hitung total kuantitas kumulatif untuk unit yang sama di tabel agar tidak melebihi stok Kelola Data Unit
    const existingIdx = itemsList.findIndex(item => parseInt(item.id_unit, 10) === idUnit);
    const currentQtyInList = existingIdx >= 0 ? parseInt(itemsList[existingIdx].qty, 10) : 0;
    const combinedQty = currentQtyInList + qty;

    if (!isNaN(stokTersedia)) {
        if (stokTersedia <= 0) {
            alert(`Perhatian: Stok untuk "${nama}" saat ini habis (0 unit tersedia di Kelola Data Unit).`);
            return;
        }
        if (combinedQty > stokTersedia) {
            alert(`Perhatian: Total kuantitas "${nama}" (${combinedQty} unit) melebihi stok tersedia di Kelola Data Unit (${stokTersedia} unit).`);
            return;
        }
    }

    if (existingIdx >= 0) {
        itemsList[existingIdx].qty = combinedQty;
    } else {
        itemsList.push({
            id_unit: idUnit,
            kode: kode,
            nama: nama,
            spek: spek,
            qty: qty,
            satuan: 'Unit',
            tarifSewa: sewa,
            hargaJual: jual
        });
    }

    sel.value = '';
    qtyInput.value = 1;

    renderTableItems();
}

function hapusItemPerangkat(idx) {
    itemsList.splice(idx, 1);
    renderTableItems();
}

// ═════════════════════════════════════════════════════════
// AJAX QUICK ADD PELANGGAN BARU (PT/CV)
// ═════════════════════════════════════════════════════════
function submitQuickAddPelanggan(e) {
    e.preventDefault();
    const form = document.getElementById('formQuickAddPelanggan');
    const btn = document.getElementById('btnSubmitQuickAdd');

    btn.disabled = true;
    btn.innerHTML = '<span class="spinner-border spinner-border-sm me-2"></span>Mendaftarkan...';

    const formData = new FormData(form);

    fetch("{{ route('admin.pelanggan.store') }}", {
        method: 'POST',
        headers: {
            'X-CSRF-TOKEN': document.querySelector('meta[name="csrf-token"]').content,
            'Accept': 'application/json',
            'X-Requested-With': 'XMLHttpRequest'
        },
        body: formData
    })
    .then(r => r.json())
    .then(data => {
        btn.disabled = false;
        btn.innerHTML = '<i class="bi bi-check-lg me-1"></i>Simpan &amp; Pilih Pelanggan';

        if (data.success && data.pelanggan) {
            const p = data.pelanggan;
            const container = document.getElementById('corporateListContainer');

            const newDiv = document.createElement('div');
            newDiv.className = 'corporate-select-item selected';
            newDiv.id = 'corpItem' + p.id_pelanggan;
            newDiv.onclick = function() {
                pilihEntitasPelanggan(p.id_pelanggan, p.nama_perusahaan, p.npwp, p.pic_nama, p.pic_jabatan, p.pic_telepon, p.pic_email, p.alamat_kantor);
            };

            newDiv.innerHTML = `
                <div class="d-flex align-items-start gap-3">
                    <input class="form-check-input mt-1" type="radio" name="id_pelanggan" 
                           id="radioPelanggan${p.id_pelanggan}" value="${p.id_pelanggan}" checked>
                    <div class="flex-grow-1">
                        <div class="d-flex justify-content-between align-items-center flex-wrap">
                            <div class="fw-bold text-dark fs-6">${p.nama_perusahaan}</div>
                            <span class="badge rounded-pill bg-success-subtle text-success small" style="font-size:0.7rem;">Verified B2B Partner</span>
                        </div>
                        <div class="small text-muted mb-2 font-monospace">
                            NPWP: ${p.npwp || '—'} &bull; Status: ${p.status_aktif}
                        </div>
                        <div class="p-2 rounded-3 bg-light small text-secondary">
                            <div class="mb-1"><i class="bi bi-person-fill text-primary me-1"></i>PIC Procurement: <strong>${p.pic_nama}</strong> (${p.pic_jabatan || 'Manager'})</div>
                            <div class="mb-1"><i class="bi bi-phone me-1"></i>Telepon: ${p.pic_telepon} &bull; <i class="bi bi-envelope me-1"></i>Email: ${p.pic_email}</div>
                            <div><i class="bi bi-geo-alt me-1"></i>Alamat: ${p.alamat_kantor || '—'}</div>
                        </div>
                    </div>
                </div>
            `;

            document.querySelectorAll('.corporate-select-item').forEach(el => el.classList.remove('selected'));
            container.prepend(newDiv);

            const modal = bootstrap.Modal.getInstance(document.getElementById('modalQuickAddPelanggan'));
            if (modal) modal.hide();
            form.reset();

            const existingQuickToast = document.getElementById('quickAddCustomerOverlay');
            if (existingQuickToast) existingQuickToast.remove();

            const overlayWrap = document.createElement('div');
            overlayWrap.id = 'quickAddCustomerOverlay';
            overlayWrap.setAttribute('aria-live', 'polite');
            overlayWrap.style.cssText = 'position: fixed; top: 1.15rem; left: 50%; transform: translateX(-50%); z-index: 1090; width: min(500px, calc(100vw - 2rem)); pointer-events: none;';
            overlayWrap.innerHTML = `
                <div class="d-flex align-items-center gap-3 p-3 px-4 rounded-4" role="status"
                     style="pointer-events: auto; background: #ffffff; background-image: none; border: 1px solid #a7f3d0; box-shadow: 0 18px 40px -12px rgba(15, 23, 42, 0.18), 0 4px 12px -4px rgba(15, 23, 42, 0.08); transition: opacity 0.24s ease, transform 0.24s ease;">
                    <div class="d-inline-flex align-items-center justify-content-center rounded-3 flex-shrink-0"
                         style="width: 38px; height: 38px; background-color: #ecfdf5; border: 1px solid #a7f3d0; color: #059669;">
                        <i class="bi bi-check-circle-fill fs-5"></i>
                    </div>
                    <div class="flex-grow-1 min-w-0">
                        <div class="fw-bold text-dark" style="font-size: 0.875rem; line-height: 1.3; margin-bottom: 0.15rem;">Berhasil</div>
                        <div class="small text-secondary" style="font-size: 0.815rem; line-height: 1.45;">Mitra korporat <strong>${p.nama_perusahaan}</strong> didaftarkan dan langsung terpilih pada transaksi ini.</div>
                    </div>
                    <button type="button" onclick="this.closest('#quickAddCustomerOverlay').remove()" aria-label="Tutup"
                            style="width: 28px; height: 28px; border-radius: 8px; border: none; background: rgba(15,23,42,0.05); color: #64748b; display: inline-flex; align-items: center; justify-content: center; flex-shrink: 0; cursor: pointer;">
                        <i class="bi bi-x-lg" style="font-size: 0.82rem;"></i>
                    </button>
                </div>
            `;
            document.body.appendChild(overlayWrap);
            setTimeout(() => {
                const el = document.getElementById('quickAddCustomerOverlay');
                if (el) el.remove();
            }, 6000);
        }
    })
    .catch(() => {
        btn.disabled = false;
        btn.innerHTML = '<i class="bi bi-check-lg me-1"></i>Simpan &amp; Pilih Pelanggan';
        alert('Gagal mendaftarkan pelanggan baru. Silakan periksa kembali isian form.');
    });
}

// ═════════════════════════════════════════════════════════
// SYNC DATA SEBELUM FORM SUBMIT
// ═════════════════════════════════════════════════════════
function syncBeforeSubmit() {
    if (!itemsList || itemsList.length === 0) {
        alert('Mohon tambahkan minimal 1 item perangkat pada tabel sebelum mengajukan transaksi.');
        const sel = document.getElementById('selectInventarisPerangkat');
        if (sel) sel.focus();
        return false;
    }
    const hiddenItems = document.getElementById('hiddenItemsJson');
    if (hiddenItems) hiddenItems.value = JSON.stringify(itemsList);
    return true; 
}

// Inisialisasi awal saat DOM siap
document.addEventListener('DOMContentLoaded', function () {
    const inputMulai = document.getElementById('inputTglMulai');
    if (inputMulai && !inputMulai.value) {
        inputMulai.value = new Date().toISOString().split('T')[0];
    }
    updateSelesaiDateByDuration();
    renderTableItems();
    const formEl = document.getElementById('formAjukanTransaksi');
    if (formEl) {
        formEl.addEventListener('submit', function(e) {
            if (!syncBeforeSubmit()) {
                e.preventDefault();
                return false;
            }
        });
    }
});
</script>
@endpush

@endsection
