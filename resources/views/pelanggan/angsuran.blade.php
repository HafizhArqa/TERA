@extends('layouts.pelanggan')

@section('title', 'Tracking Angsuran & Tagihan - TERA Client Portal')

@section('content')
    @php
        $paidCount = $allInvoices->where('status_bayar', 'Lunas')->count();
        $unpaidTotalCount = $allInvoices->where('status_bayar', '!=', 'Lunas')->count();
        $isProfileComplete = empty(\App\Services\ClientPortalService::getIncompleteProfileFields($activePelanggan ?? null));
        $hasActiveInstallments = $unpaidTotalCount > 0;
    @endphp

    <!-- Clean Page Header -->
    <div class="cp-page-header">
        <div>
            <h1 class="cp-page-title">Tracking Angsuran</h1>
            <p class="cp-page-subtitle">Pantau faktur tagihan kontrak, tanggal jatuh tempo, dan unggah bukti pembayaran Anda.</p>
        </div>
        <a href="{{ route('pelanggan.penyewaan.history') }}" class="btn btn-outline-primary rounded-pill px-3.5 py-2 fw-semibold">
            <i class="bi bi-clock-history me-1"></i> Riwayat Transaksi
        </a>
    </div>

    <!-- 4 Metric Cards (Desain Unified Blue Solid Identik dengan Admin TERA) -->
    <section class="row g-3 mb-4" aria-label="Ringkasan Tagihan">
        <div class="col-12 col-sm-6 col-xl-3">
            <a href="{{ route('pelanggan.angsuran.index', ['status' => 'Semua']) }}#sectionDaftarTagihanPelanggan" class="card h-100 kpi-card-blue-solid shadow-sm text-decoration-none">
                <div class="card-body p-4 d-flex flex-column justify-content-between">
                    <div class="d-flex justify-content-between align-items-start mb-3">
                        <span class="kpi-icon-blue-solid">
                            <i class="bi bi-receipt-cutoff"></i>
                        </span>
                        <span class="kpi-badge-blue-solid">
                            {{ $allInvoices->count() }} Invoice
                        </span>
                    </div>
                    <div>
                        <h2 class="small text-body-secondary fw-semibold mb-1">Total Tagihan</h2>
                        <p class="h3 fw-bold text-dark mb-1" title="Rp {{ number_format($totalNilaiTagihan, 0, ',', '.') }}">
                            {{ \App\Helpers\CurrencyHelper::formatRingkas($totalNilaiTagihan) }}
                        </p>
                        <small class="text-secondary fw-medium d-inline-flex align-items-center" style="font-size: 0.75rem;">
                            <i class="bi bi-layers me-1"></i>Rp {{ number_format($totalNilaiTagihan, 0, ',', '.') }}
                        </small>
                    </div>
                </div>
            </a>
        </div>

        <div class="col-12 col-sm-6 col-xl-3">
            <a href="{{ route('pelanggan.angsuran.index', ['status' => 'Lunas']) }}#sectionDaftarTagihanPelanggan" class="card h-100 kpi-card-blue-solid shadow-sm text-decoration-none">
                <div class="card-body p-4 d-flex flex-column justify-content-between">
                    <div class="d-flex justify-content-between align-items-start mb-3">
                        <span class="kpi-icon-blue-solid">
                            <i class="bi bi-check-circle-fill"></i>
                        </span>
                        <span class="kpi-badge-blue-solid">
                            {{ $paidCount }} Lunas
                        </span>
                    </div>
                    <div>
                        <h2 class="small text-body-secondary fw-semibold mb-1">Sudah Dibayar</h2>
                        <p class="h3 fw-bold text-dark mb-1" title="Rp {{ number_format($totalTerbayar, 0, ',', '.') }}">
                            {{ \App\Helpers\CurrencyHelper::formatRingkas($totalTerbayar) }}
                        </p>
                        <small class="text-secondary fw-medium d-inline-flex align-items-center" style="font-size: 0.75rem;">
                            <i class="bi bi-shield-check me-1"></i>Rp {{ number_format($totalTerbayar, 0, ',', '.') }}
                        </small>
                    </div>
                </div>
            </a>
        </div>

        <div class="col-12 col-sm-6 col-xl-3">
            <a href="{{ route('pelanggan.angsuran.index', ['status' => 'Belum Lunas']) }}#sectionDaftarTagihanPelanggan" class="card h-100 kpi-card-blue-solid shadow-sm text-decoration-none">
                <div class="card-body p-4 d-flex flex-column justify-content-between">
                    <div class="d-flex justify-content-between align-items-start mb-3">
                        <span class="kpi-icon-blue-solid">
                            <i class="bi bi-wallet2"></i>
                        </span>
                        <span class="kpi-badge-blue-solid">
                            {{ $unpaidTotalCount }} Aktif
                        </span>
                    </div>
                    <div>
                        <h2 class="small text-body-secondary fw-semibold mb-1">Sisa Tagihan</h2>
                        <p class="h3 fw-bold text-dark mb-1" title="Rp {{ number_format($totalSisaTagihan, 0, ',', '.') }}">
                            {{ \App\Helpers\CurrencyHelper::formatRingkas($totalSisaTagihan) }}
                        </p>
                        <small class="text-secondary fw-medium d-inline-flex align-items-center" style="font-size: 0.75rem;">
                            <i class="bi bi-cash-coin me-1"></i>Rp {{ number_format($totalSisaTagihan, 0, ',', '.') }}
                        </small>
                    </div>
                </div>
            </a>
        </div>

        <div class="col-12 col-sm-6 col-xl-3">
            <a href="{{ route('pelanggan.angsuran.index', ['status' => 'Belum Lunas']) }}#sectionDaftarTagihanPelanggan" class="card h-100 kpi-card-blue-solid shadow-sm text-decoration-none">
                <div class="card-body p-4 d-flex flex-column justify-content-between">
                    <div class="d-flex justify-content-between align-items-start mb-3">
                        <span class="kpi-icon-blue-solid">
                            <i class="bi bi-bell-fill"></i>
                        </span>
                        <span class="kpi-badge-blue-solid">
                            H-7 Tempo
                        </span>
                    </div>
                    <div>
                        <h2 class="small text-body-secondary fw-semibold mb-1">Jatuh Tempo H-7</h2>
                        <p class="h3 fw-bold text-dark mb-1">{{ $tagihanMendekatiAtauLewat }}</p>
                        <small class="text-secondary fw-medium d-inline-flex align-items-center" style="font-size: 0.75rem;">
                            <i class="bi bi-clock-history me-1"></i>Mendekati / lewat tempo
                        </small>
                    </div>
                </div>
            </a>
        </div>
    </section>

    <!-- Compact Official Bank Info Strip (Hanya tampil jika profil lengkap DAN memiliki tagihan angsuran aktif) -->
    @if($isProfileComplete && $hasActiveInstallments)
        <div class="cp-notice-strip info">
            <div class="d-flex align-items-center gap-3">
                <span class="cp-kpi-icon blue"><i class="bi bi-bank"></i></span>
                <div>
                    <div class="fw-bold text-dark small">Rekening Resmi Pembayaran &bull; a.n. PT Utama Telekomindo</div>
                    <div class="text-muted" style="font-size: 0.76rem;">Klik ikon salin untuk menyalin nomor rekening tujuan transfer.</div>
                </div>
            </div>
            <div class="d-flex flex-wrap align-items-center gap-2">
                <span class="cp-bank-chip">
                    <span class="text-muted">Mandiri</span>
                    <strong class="font-monospace">123-00-0987654-1</strong>
                    <button type="button" onclick="copyBankNumber('1230009876541', this)" title="Salin Rekening Mandiri">
                        <i class="bi bi-copy"></i>
                    </button>
                </span>
                <span class="cp-bank-chip">
                    <span class="text-muted">BCA</span>
                    <strong class="font-monospace">789-0123-456</strong>
                    <button type="button" onclick="copyBankNumber('7890123456', this)" title="Salin Rekening BCA">
                        <i class="bi bi-copy"></i>
                    </button>
                </span>
            </div>
        </div>
    @elseif(!$isProfileComplete)
        <div class="cp-notice-strip warn">
            <div class="d-flex align-items-center gap-3">
                <span class="cp-kpi-icon amber"><i class="bi bi-shield-lock-fill"></i></span>
                <div>
                    <div class="fw-bold text-dark small">Informasi Rekening Resmi Dilindungi</div>
                    <div class="text-secondary" style="font-size: 0.78rem;">
                        Demi keamanan transaksi, nomor rekening resmi pembayaran hanya ditampilkan setelah data profil perusahaan &amp; NPWP Anda lengkap.
                    </div>
                </div>
            </div>
            <a href="{{ route('profile.edit') }}" class="btn btn-warning btn-sm text-dark fw-semibold rounded-pill px-3 py-1.5 text-nowrap">
                Lengkapi Profil &amp; NPWP <i class="bi bi-arrow-right ms-1"></i>
            </a>
        </div>
    @endif

    <!-- Invoices Table Card (Admin-Identical Tabbed Header + Spaced Floating Rows) -->
    <section id="sectionDaftarTagihanPelanggan" class="card cp-admin-table-card" aria-label="Daftar Faktur Tagihan">
        <header class="card-header bg-white p-3 px-4 border-bottom">
            <div class="d-flex flex-column flex-lg-row justify-content-between align-items-lg-center gap-3 pb-3 border-bottom">
                <div class="d-flex align-items-center gap-3">
                    <span class="kpi-icon-blue-solid" style="width: 40px; height: 40px; font-size: 1.1rem;">
                        <i class="bi bi-receipt-cutoff"></i>
                    </span>
                    <div>
                        <div class="d-flex align-items-center gap-2">
                            <h2 class="h6 fw-bold text-dark mb-0">Daftar Faktur &amp; Tagihan Angsuran</h2>
                            <span class="badge bg-primary text-white rounded-pill px-2.5 py-1 fw-semibold" style="font-size: 0.72rem;">
                                {{ $invoices->count() }} Faktur
                            </span>
                        </div>
                        <p class="text-body-secondary small mb-0 mt-0.5">Jadwal pembayaran kontrak sewa, status verifikasi admin, dan unggah bukti transfer.</p>
                    </div>
                </div>

                <form action="{{ route('pelanggan.angsuran.index') }}" method="GET" class="d-flex align-items-center gap-2 flex-wrap cp-admin-filter-group m-0">
                    <input type="hidden" name="status" value="{{ $statusFilter }}">
                    <div class="input-group input-group-sm" style="min-width: 230px;">
                        <span class="input-group-text border-end-0"><i class="bi bi-search"></i></span>
                        <input type="text" name="search" value="{{ $search }}" class="form-control form-control-sm border-start-0 ps-1" placeholder="Cari No. Invoice, kontrak, periode...">
                        @if(!empty($search))
                            <a href="{{ route('pelanggan.angsuran.index', ['status' => $statusFilter]) }}" class="btn btn-sm btn-outline-secondary border-start-0" title="Hapus Pencarian"><i class="bi bi-x"></i></a>
                        @endif
                    </div>
                    @if(!empty($search) || $statusFilter !== 'Semua')
                        <a href="{{ route('pelanggan.angsuran.index') }}" class="btn btn-sm btn-outline-danger rounded-3"><i class="bi bi-x-circle me-1"></i>Reset</a>
                    @endif
                </form>
            </div>

            <!-- Status Filter Pills (Identik dengan Category Pills Admin) -->
            <div class="category-pills-wrap pt-3 pb-1">
                <span class="small fw-bold text-dark me-1 text-nowrap d-inline-flex align-items-center gap-1.5" style="font-size: 0.78rem;">
                    <i class="bi bi-funnel-fill text-primary"></i>Status:
                </span>
                @foreach(['Semua', 'Belum Lunas', 'Menunggu Verifikasi', 'Lunas'] as $st)
                    @php
                        $stIcon = match($st) {
                            'Semua' => 'bi-grid-fill',
                            'Belum Lunas' => 'bi-exclamation-circle-fill',
                            'Menunggu Verifikasi' => 'bi-hourglass-split',
                            'Lunas' => 'bi-check-circle-fill',
                            default => 'bi-tag-fill',
                        };
                    @endphp
                    <a href="{{ route('pelanggan.angsuran.index', ['status' => $st, 'search' => $search]) }}"
                       class="category-tab-btn {{ $statusFilter === $st ? 'active' : '' }}">
                        <i class="bi {{ $stIcon }}"></i><span>{{ $st }}</span>
                    </a>
                @endforeach
            </div>
        </header>

        <div class="tera-table-container">
            <table class="table tera-floating-table align-middle mb-0">
                <thead>
                    <tr>
                        <th class="ps-3">Invoice</th>
                        <th>Kontrak &amp; Periode</th>
                        <th>Jatuh Tempo</th>
                        <th>Tagihan</th>
                        <th>Status</th>
                        <th class="text-end pe-3">Aksi</th>
                    </tr>
                </thead>
                <tbody>
                    @forelse($invoices as $inv)
                        @php
                            $kontrak = $inv->kontrakSewa;
                            $req = $inv->rentalRequest;
                            $pel = $kontrak ? $kontrak->pelanggan : ($req ? $req->pelanggan : null);
                            $noKontrak = $kontrak ? $kontrak->nomor_kontrak : ($req ? $req->nomor_request : '—');
                            $targetReqId = $inv->id_request ?: ($kontrak ? $kontrak->id_request : null);

                            $isLunas = ($inv->status_bayar === 'Lunas');
                            $isOverdue = !$isLunas && $inv->tgl_jatuh_tempo && $inv->tgl_jatuh_tempo->isPast();
                            $statusTempoText = \App\Services\WhatsAppNotificationService::getTempoStatusText($inv);
                            $pendingDetails = $inv->detailPembayaran->where('status_verifikasi', 'Menunggu Verifikasi');
                            $pendingFirst = $pendingDetails->first();
                            $waConfirmUrl = \App\Services\ClientPortalService::generatePaymentWhatsAppUrl($inv, $inv->detailPembayaran->first());
                        @endphp
                        <tr>
                            <td class="ps-3">
                                <div class="fw-bold font-monospace text-dark small">{{ $inv->nomor_invoice }}</div>
                                <div class="mt-1">
                                    <span class="badge bg-light text-secondary border" style="font-size: 0.68rem;">{{ $inv->tipe ?: 'Bulanan' }}</span>
                                </div>
                            </td>

                            <td>
                                <div class="fw-bold text-primary font-monospace" style="font-size: 0.8rem;">{{ $noKontrak }}</div>
                                <div class="text-dark small mt-0.5">{{ $inv->periode_tagihan ?: 'Tagihan Kontrak' }}</div>
                            </td>

                            <td>
                                @if($inv->tgl_jatuh_tempo)
                                    <div class="fw-semibold small {{ $isOverdue ? 'text-danger' : 'text-dark' }}">
                                        <i class="bi bi-calendar3 text-secondary me-1"></i>{{ $inv->tgl_jatuh_tempo->format('d M Y') }}
                                    </div>
                                    @if(!$isLunas)
                                        <div class="{{ $isOverdue ? 'text-danger fw-semibold' : 'text-body-secondary' }} mt-0.5" style="font-size: 0.72rem;">
                                            {{ $statusTempoText }}
                                        </div>
                                    @else
                                        <div class="text-success mt-0.5" style="font-size: 0.72rem;"><i class="bi bi-check2-all me-1"></i>Tepat waktu</div>
                                    @endif
                                @else
                                    <span class="text-muted">—</span>
                                @endif
                            </td>

                            <td>
                                <div class="fw-bold small {{ $inv->sisa_tagihan > 0 ? 'text-dark' : 'text-success' }}">
                                    Rp {{ number_format($inv->sisa_tagihan > 0 ? $inv->sisa_tagihan : $inv->total_tagihan, 0, ',', '.') }}
                                </div>
                                <div class="text-body-secondary mt-0.5" style="font-size: 0.72rem;">
                                    @if($inv->sisa_tagihan > 0)
                                        Sisa dari Rp {{ number_format($inv->total_tagihan, 0, ',', '.') }}
                                    @else
                                        Terbayar lunas
                                    @endif
                                </div>
                                @if((float) ($inv->ppn_persen ?? 0) > 0 || (float) ($inv->pph23_persen ?? 0) > 0)
                                    <div class="d-flex flex-wrap gap-1 mt-1">
                                        <span class="badge bg-light text-secondary border" style="font-size: 0.63rem;">DPP Rp {{ number_format($inv->dpp_amount, 0, ',', '.') }}</span>
                                        @if((float) ($inv->ppn_persen ?? 0) > 0)
                                            <span class="badge bg-info-subtle text-info-emphasis border border-info-subtle" style="font-size: 0.63rem;">+PPN 11% (Rp {{ number_format((float) $inv->ppn_nominal, 0, ',', '.') }})</span>
                                        @endif
                                        @if((float) ($inv->pph23_persen ?? 0) > 0)
                                            <span class="badge bg-warning-subtle text-warning-emphasis border border-warning-subtle" style="font-size: 0.63rem;">-PPh 23 2% (Rp {{ number_format((float) $inv->pph23_nominal, 0, ',', '.') }})</span>
                                        @endif
                                    </div>
                                @endif
                            </td>

                            <td>
                                @if($isLunas)
                                    <span class="badge bg-success-subtle text-success-emphasis border border-success-subtle rounded-pill" style="font-size: 0.74rem;">
                                        <i class="bi bi-check-circle-fill text-success"></i><span>Lunas</span>
                                    </span>
                                    @if($inv->tgl_bayar)
                                        <div class="text-body-secondary mt-1" style="font-size: 0.7rem;">{{ $inv->tgl_bayar->format('d M Y') }}</div>
                                    @endif
                                @elseif($pendingFirst)
                                    <span class="badge bg-primary-subtle text-primary border border-primary-subtle rounded-pill" style="font-size: 0.74rem;">
                                        <i class="bi bi-hourglass-split text-primary"></i><span>Verifikasi Admin</span>
                                    </span>
                                    @if($pendingFirst->referensi_transfer)
                                        <div class="text-body-secondary font-monospace mt-1" style="font-size: 0.7rem;">{{ $pendingFirst->referensi_transfer }}</div>
                                    @endif
                                @else
                                    <span class="badge {{ $isOverdue ? 'bg-danger-subtle text-danger-emphasis border border-danger-subtle' : 'bg-warning-subtle text-warning-emphasis border border-warning-subtle' }} rounded-pill" style="font-size: 0.74rem;">
                                        <i class="bi {{ $isOverdue ? 'bi-exclamation-triangle-fill text-danger' : 'bi-clock-history text-warning' }}"></i><span>{{ $isOverdue ? 'Jatuh Tempo' : $inv->status_bayar }}</span>
                                    </span>
                                @endif
                            </td>

                            <td class="text-end pe-3">
                                <div class="d-flex align-items-center justify-content-end gap-2">
                                    @if(!$isLunas)
                                        <button type="button" class="action-btn action-btn-pay"
                                                onclick="openModalBayar({{ $inv->id_pembayaran }}, '{{ $inv->nomor_invoice }}', '{{ addslashes($inv->periode_tagihan ?: $inv->tipe) }}', {{ (float) ($inv->sisa_tagihan ?: $inv->total_tagihan) }}, '{{ addslashes($pel->nama_perusahaan ?? ($activePelanggan->nama_perusahaan ?? 'Mitra Klien')) }}', {{ (float) $inv->dpp_amount }}, {{ (float) ($inv->ppn_nominal ?? 0) }}, {{ (float) ($inv->pph23_nominal ?? 0) }}, {{ (float) ($inv->pph23_persen ?? 0) > 0 ? 'true' : 'false' }})">
                                            <i class="bi bi-upload"></i><span>Bayar</span>
                                        </button>
                                    @endif

                                    <a href="{{ $waConfirmUrl }}" target="_blank" class="action-btn action-btn-wa" title="Konfirmasi via WhatsApp Admin">
                                        <i class="bi bi-whatsapp"></i>
                                    </a>

                                    @if($targetReqId)
                                        <a href="{{ route('pelanggan.permintaan.show', $targetReqId) }}" class="action-btn action-btn-detail" title="Lihat Detail Proyek">
                                            <i class="bi bi-eye-fill"></i>
                                        </a>
                                    @endif
                                </div>
                            </td>
                        </tr>
                    @empty
                        <tr>
                            <td colspan="6" class="text-center py-5 text-body-secondary">
                                <i class="bi bi-receipt fs-2 d-block mb-2 opacity-50"></i>
                                Tidak ditemukan faktur tagihan yang sesuai dengan filter pencarian Anda.
                            </td>
                        </tr>
                    @endforelse
                </tbody>
            </table>
        </div>
    </section>

    <!-- Modal Konfirmasi Pembayaran & Auto Kode TRF -->
    <div class="modal fade" id="modalBayarAngsuran" tabindex="-1" aria-hidden="true">
        <div class="modal-dialog modal-dialog-centered">
            <div class="modal-content border-0 shadow-lg rounded-4 overflow-hidden">
                <div class="modal-header border-bottom px-4 py-3">
                    <div>
                        <h5 class="modal-title fw-bold text-dark fs-6 mb-0">Konfirmasi Pembayaran</h5>
                        <small class="text-muted">Invoice: <span id="bayarModalNoInv" class="fw-semibold text-primary font-monospace">—</span></small>
                    </div>
                    <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Close"></button>
                </div>

                <form id="formBayarAngsuran" action="#" method="POST" enctype="multipart/form-data">
                    @csrf
                    <div class="modal-body p-4">
                        <div class="cp-summary-box mb-3">
                            <div class="d-flex justify-content-between align-items-center">
                                <div>
                                    <div class="text-muted" style="font-size: 0.72rem;">Periode Tagihan</div>
                                    <div class="fw-semibold text-dark small" id="bayarModalPeriode">—</div>
                                </div>
                                <div class="text-end">
                                    <div class="text-muted" style="font-size: 0.72rem;">Total Tagihan Neto</div>
                                    <div class="fw-bold text-danger fs-5" id="bayarModalSisaText">Rp 0</div>
                                </div>
                            </div>
                            <div id="bayarModalTaxInfo" class="border-top mt-2 pt-2 d-flex flex-wrap justify-content-between gap-1 text-secondary" style="font-size: 0.73rem;">
                                <span>DPP: <strong id="bayarModalDppText">Rp 0</strong></span>
                                <span>PPN 11%: <strong id="bayarModalPpnText">Rp 0</strong></span>
                                <span class="text-danger">PPh 23 (2%): <strong id="bayarModalPphText">-Rp 0</strong></span>
                            </div>
                        </div>

                        <div class="p-2.5 rounded-3 bg-light border mb-3">
                            <div class="form-check mb-0">
                                <input class="form-check-input" type="checkbox" name="potong_pph23" value="1" id="bayarPotongPph23" onchange="recalcClientBayarPph23()">
                                <label class="form-check-label small fw-semibold text-dark" for="bayarPotongPph23">
                                    Dipotong Pajak PPh 23 (2%) saat transfer
                                </label>
                            </div>
                            <div id="bayarPphHintText" class="text-muted mt-1" style="font-size: 0.72rem;">
                                Centang jika pembayaran dipotong PPh 23 sebesar 2% dari DPP.
                            </div>
                        </div>

                        <div class="row g-3 mb-3">
                            <div class="col-6">
                                <label class="cp-form-label">Tanggal Transfer <span class="text-danger">*</span></label>
                                <input type="date" name="tanggal_bayar" class="form-control" value="{{ date('Y-m-d') }}" required>
                            </div>
                            <div class="col-6">
                                <label class="cp-form-label">Nominal (Rp) <span class="text-danger">*</span></label>
                                <input type="number" name="nominal_diterima" id="bayarInputNominal" class="form-control fw-bold text-primary" min="1000" required>
                            </div>
                        </div>

                        <div class="mb-3">
                            <label class="cp-form-label">Nama Pengirim / Perusahaan <span class="text-danger">*</span></label>
                            <input type="text" name="nama_pengirim" id="bayarInputPengirim" class="form-control" required>
                        </div>

                        <div class="row g-3 mb-3">
                            <div class="col-7">
                                <label class="cp-form-label">Rekening Tujuan <span class="text-danger">*</span></label>
                                <select name="bank_pengirim" class="form-select" required>
                                    @if($isProfileComplete)
                                        <option value="Transfer Bank Mandiri (123-00-0987654-1)">Bank Mandiri (123-00-0987654-1)</option>
                                        <option value="Transfer Bank BCA (789-0123-456)">Bank BCA (789-0123-456)</option>
                                    @else
                                        <option value="Transfer Bank Mandiri">Bank Mandiri (a.n. PT Utama Telekomindo)</option>
                                        <option value="Transfer Bank BCA">Bank BCA (a.n. PT Utama Telekomindo)</option>
                                    @endif
                                    <option value="Virtual Account / Transfer Antar Bank">Transfer Antar Bank</option>
                                </select>
                            </div>
                            <div class="col-5">
                                <label class="cp-form-label d-flex align-items-center justify-content-between">
                                    <span>Kode Ref TRF</span>
                                    <span class="badge bg-primary-subtle text-primary rounded-pill" style="font-size: 0.62rem;">Auto</span>
                                </label>
                                <div class="input-group">
                                    <input type="text" name="referensi_transfer" id="bayarInputRefTrf" class="form-control font-monospace fw-semibold text-primary bg-light" readonly value="{{ $autoTrfCode ?? '' }}">
                                    <button type="button" class="btn btn-outline-secondary btn-sm px-2" onclick="regenerateBayarTrf()" title="Generate Ulang Kode TRF">
                                        <i class="bi bi-arrow-clockwise"></i>
                                    </button>
                                </div>
                            </div>
                        </div>

                        <div class="mb-3">
                            <label class="cp-form-label">Unggah Bukti Transfer (JPG, PNG, PDF &bull; Maks. 2 MB)</label>
                            <input type="file" name="file_bukti_transfer" class="form-control" accept=".jpg,.jpeg,.png,.pdf" data-max-mb="2">
                        </div>

                        <div class="mb-0">
                            <label class="cp-form-label">Catatan (Opsional)</label>
                            <textarea name="catatan" class="form-control" rows="2" placeholder="Pembayaran angsuran bulan berjalan..."></textarea>
                        </div>
                    </div>

                    <div class="modal-footer bg-light border-top px-4 py-3 d-flex justify-content-between">
                        <button type="button" class="btn btn-light border rounded-pill px-3" data-bs-dismiss="modal">Batal</button>
                        <button type="submit" class="btn btn-primary rounded-pill px-4 fw-semibold">
                            <i class="bi bi-check2-circle me-1"></i> Kirim Bukti Pembayaran
                        </button>
                    </div>
                </form>
            </div>
        </div>
    </div>
@endsection

@push('scripts')
<script>
    const serverSuggestedTrf = @json($autoTrfCode ?? '');

    function copyBankNumber(num, btn) {
        if (navigator.clipboard) {
            navigator.clipboard.writeText(num);
        }
        const icon = btn.querySelector('i');
        if (icon) {
            icon.className = 'bi bi-check-lg text-success';
            setTimeout(() => { icon.className = 'bi bi-copy'; }, 1500);
        }
    }

    function buildAutoTrfCode() {
        const now = new Date();
        const ymd = now.getFullYear().toString()
            + String(now.getMonth() + 1).padStart(2, '0')
            + String(now.getDate()).padStart(2, '0');
        const suffix = String(Math.floor(1000 + Math.random() * 9000));
        return `TRF-${ymd}-${suffix}`;
    }

    function regenerateBayarTrf() {
        const el = document.getElementById('bayarInputRefTrf');
        if (el) el.value = buildAutoTrfCode();
    }

    let activeBayarState = { sisa: 0, dpp: 0, ppn: 0, pph: 0, alreadyPph: false };

    function recalcClientBayarPph23() {
        const chk = document.getElementById('bayarPotongPph23');
        const hint = document.getElementById('bayarPphHintText');
        const nomInput = document.getElementById('bayarInputNominal');
        const pphText = document.getElementById('bayarModalPphText');
        const sisaText = document.getElementById('bayarModalSisaText');
        if (!chk || !nomInput) return;

        if (activeBayarState.alreadyPph) {
            chk.checked = true;
            chk.disabled = true;
            if (hint) hint.textContent = 'Potongan PPh 23 (2%) sudah diterapkan oleh Admin pada tagihan ini.';
            if (pphText) pphText.textContent = '-Rp ' + Math.round(activeBayarState.pph).toLocaleString('id-ID');
            if (sisaText) sisaText.textContent = 'Rp ' + Math.round(activeBayarState.sisa).toLocaleString('id-ID');
            nomInput.value = Math.round(activeBayarState.sisa);
            return;
        }

        chk.disabled = false;
        const pph2 = Math.round(activeBayarState.dpp * 0.02);
        if (chk.checked) {
            const net = Math.max(0, Math.round(activeBayarState.sisa - pph2));
            if (pphText) pphText.textContent = '-Rp ' + pph2.toLocaleString('id-ID');
            if (sisaText) sisaText.textContent = 'Rp ' + net.toLocaleString('id-ID');
            if (hint) hint.textContent = `Dipotong PPh 23 (2% dari DPP): -Rp ${pph2.toLocaleString('id-ID')}. Total transfer menjadi Rp ${net.toLocaleString('id-ID')}.`;
            nomInput.value = net;
        } else {
            if (pphText) pphText.textContent = '-Rp 0';
            if (sisaText) sisaText.textContent = 'Rp ' + Math.round(activeBayarState.sisa).toLocaleString('id-ID');
            if (hint) hint.textContent = 'Centang jika pembayaran dipotong PPh 23 sebesar 2% dari DPP.';
            nomInput.value = Math.round(activeBayarState.sisa);
        }
    }

    function openModalBayar(idPembayaran, noInv, periode, sisaNominal, namaPengirim, dppAmount = 0, ppnNominal = 0, pphNominal = 0, alreadyPph = false) {
        const form = document.getElementById('formBayarAngsuran');
        form.action = `/pelanggan/angsuran/${idPembayaran}/bayar`;

        activeBayarState = {
            sisa: Number(sisaNominal) || 0,
            dpp: Number(dppAmount) > 0 ? Number(dppAmount) : (Number(sisaNominal) || 0),
            ppn: Number(ppnNominal) || 0,
            pph: Number(pphNominal) || 0,
            alreadyPph: Boolean(alreadyPph),
        };

        document.getElementById('bayarModalNoInv').textContent = noInv;
        document.getElementById('bayarModalPeriode').textContent = periode;
        document.getElementById('bayarModalDppText').textContent = 'Rp ' + Math.round(activeBayarState.dpp).toLocaleString('id-ID');
        document.getElementById('bayarModalPpnText').textContent = '+Rp ' + Math.round(activeBayarState.ppn).toLocaleString('id-ID');
        document.getElementById('bayarInputPengirim').value = namaPengirim;

        const chk = document.getElementById('bayarPotongPph23');
        if (chk) chk.checked = activeBayarState.alreadyPph;
        recalcClientBayarPph23();

        const trfInput = document.getElementById('bayarInputRefTrf');
        if (trfInput) {
            trfInput.value = serverSuggestedTrf || buildAutoTrfCode();
        }

        new bootstrap.Modal(document.getElementById('modalBayarAngsuran')).show();
    }
</script>
@endpush
