@extends('layouts.pelanggan')

@section('title', 'Tracking Transaksi ' . $requestData->nomor_request . ' - TERA Client Portal')

@section('content')
<div class="row g-4">
    <!-- Header with Back Button & Clean Action Controls -->
    <div class="col-12">
        <div class="cp-card p-4">
            <div class="mb-3">
                <a href="{{ route('pelanggan.penyewaan.history') }}" class="btn btn-sm btn-light border rounded-pill px-3 py-1.5 fw-semibold text-secondary d-inline-flex align-items-center gap-1.5 text-decoration-none">
                    <i class="bi bi-arrow-left"></i>
                    <span>Kembali ke Riwayat Transaksi</span>
                </a>
            </div>

            <div class="d-flex flex-column flex-xl-row justify-content-between align-items-start align-items-xl-center gap-3">
                <div class="min-w-0">
                    <h1 class="h4 fw-bold text-dark mb-1.5 lh-sm">
                        @if($requestData->kontrak)
                            Kontrak: <span class="text-primary font-monospace">{{ $requestData->kontrak->nomor_kontrak }}</span>
                        @else
                            Pengajuan: <span class="text-primary font-monospace">{{ $requestData->nomor_request }}</span>
                        @endif
                    </h1>
                    <div class="d-flex flex-wrap align-items-center gap-2 text-secondary" style="font-size: 0.82rem;">
                        <span class="d-inline-flex align-items-center gap-1">
                            <i class="bi bi-calendar3 text-muted"></i>
                            <span>Diajukan pada {{ $requestData->created_at->format('d M Y, H:i') }}</span>
                        </span>
                        <span class="text-muted">&bull;</span>
                        <span>
                            Tahap Saat Ini: <strong class="text-dark">{{ $requestData->tahap_proses }}</strong>
                        </span>
                    </div>
                </div>

                <div class="d-flex align-items-center gap-2 flex-wrap flex-shrink-0">
                    <a href="{{ $waOrderUrl }}" target="_blank" class="btn btn-success btn-sm rounded-pill px-3 py-2 fw-semibold shadow-sm d-inline-flex align-items-center gap-1.5">
                        <i class="bi bi-whatsapp"></i>
                        <span>Hubungi Admin via WA</span>
                    </a>
                    @if($requestData->kontrak || in_array($requestData->status, ['Menang', 'Instalasi', 'Aktif']))
                        <button type="button" class="btn btn-sm text-white rounded-pill px-3 py-2 fw-semibold shadow-sm d-inline-flex align-items-center gap-1.5" style="background-color: #00174B;" data-bs-toggle="modal" data-bs-target="#modalAjukanAddendum">
                            <i class="bi bi-file-earmark-plus"></i>
                            <span>Ajukan Addendum</span>
                        </button>
                        <button type="button" class="btn btn-sm btn-outline-secondary rounded-pill px-3 py-2 fw-semibold d-inline-flex align-items-center gap-1.5" data-bs-toggle="modal" data-bs-target="#modalPerpanjangDetail">
                            <i class="bi bi-arrow-repeat"></i>
                            <span>Perpanjang Sewa</span>
                        </button>
                    @else
                        <span class="btn btn-sm rounded-pill px-3 py-2 fw-semibold shadow-sm d-inline-flex align-items-center justify-content-center gap-1.5 pe-none"
                              style="background-color: #ffffff; color: #854d0e; border: 1.5px solid #eab308;">
                            <i class="bi bi-hourglass-split"></i>
                            <span>Menunggu Persetujuan Admin TERA</span>
                        </span>
                    @endif
                </div>
            </div>
        </div>
    </div>

    <!-- Interactive Stepper Progress Bar -->
    <div class="col-12">
        <div class="card card-custom p-4 shadow-sm bg-white border-0">
            <h6 class="fw-bold text-dark mb-4">
                <i class="bi bi-diagram-3-fill text-primary me-2"></i>Tracking Tahapan Proyek &amp; Sinkronisasi Admin TERA
            </h6>
            @php
                $stepIndex = $requestData->step_index;
            @endphp
            <div class="position-relative m-3">
                <div class="progress" style="height: 5px;">
                    <div class="progress-bar bg-primary" role="progressbar" style="width: {{ min(100, (($stepIndex - 1) / 4) * 100) }}%;"></div>
                </div>
                <div class="d-flex justify-content-between position-relative" style="margin-top: -18px;">
                    @php
                        $steps = [
                            1 => 'Pengajuan Masuk',
                            2 => 'Penawaran Admin',
                            3 => 'Deal & Kontrak',
                            4 => 'Instalasi Site',
                            5 => 'Aktif & Angsuran',
                        ];
                    @endphp
                    @foreach($steps as $num => $label)
                        <div class="text-center" style="width: 110px;">
                            <div class="rounded-circle d-flex align-items-center justify-content-center mx-auto {{ $stepIndex >= $num ? ($num == 5 && $stepIndex >= 5 ? 'bg-success text-white shadow' : 'bg-primary text-white shadow') : 'bg-light text-secondary border' }}" style="width: 34px; height: 34px; font-weight: 700; font-size: 0.85rem;">
                                @if($stepIndex > $num || ($num == 5 && $stepIndex >= 5))
                                    <i class="bi bi-check-lg"></i>
                                @else
                                    {{ $num }}
                                @endif
                            </div>
                            <div class="small fw-semibold mt-2 {{ $stepIndex >= $num ? 'text-primary' : 'text-muted' }}" style="font-size: 0.75rem;">
                                {{ $label }}
                            </div>
                        </div>
                    @endforeach
                </div>
            </div>
        </div>
    </div>

    <!-- Left Column (Col 8) -->
    <div class="col-lg-8">
        <!-- Rincian Perangkat yang Disewa / Dibeli -->
        <div class="card card-custom p-0 overflow-hidden shadow-sm mb-4 border-0">
            <div class="card-header bg-white py-3 px-4 border-bottom d-flex justify-content-between align-items-center">
                <h5 class="fw-bold mb-0 text-dark">
                    <i class="bi bi-box-seam text-primary me-2"></i>Daftar Perangkat Proyek ({{ $requestData->items->sum('jumlah') }} Unit)
                </h5>
                <span class="badge bg-primary-subtle text-primary rounded-pill px-3 py-1">
                    {{ $requestData->durasi_sewa_bulan }} Bulan
                </span>
            </div>
            <div class="tera-table-container">
                <table class="table tera-floating-table align-middle mb-0">
                    <thead>
                        <tr>
                            <th class="ps-3">Nama Perangkat Radio</th>
                            <th>Kode Unit</th>
                            <th>Harga Satuan / Bln</th>
                            <th class="text-center">Jumlah</th>
                            <th class="text-end pe-3">Subtotal / Bln</th>
                        </tr>
                    </thead>
                    <tbody>
                        @foreach($requestData->items as $item)
                            <tr>
                                <td class="ps-4 py-3">
                                    <div class="fw-bold text-dark">{{ $item->nama_unit_snapshot }}</div>
                                    <small class="text-muted">{{ $item->catatan ?: ($item->unit ? $item->unit->kategori : 'Telekomunikasi') }}</small>
                                    @if($item->addendum)
                                        <span class="badge bg-info-subtle text-info border ms-1" style="font-size: 0.65rem;">Addendum {{ $item->addendum->nomor_addendum }}</span>
                                    @endif
                                </td>
                                <td>
                                    <span class="badge bg-light text-secondary border font-monospace">{{ $item->kode_unit_snapshot ?: 'TERA-UNIT' }}</span>
                                </td>
                                <td>Rp {{ number_format($item->harga_sewa_snapshot, 0, ',', '.') }}</td>
                                <td class="text-center fw-bold">{{ $item->jumlah }} Unit</td>
                                <td class="text-end pe-4 fw-bold text-primary">Rp {{ number_format($item->subtotal_per_bulan, 0, ',', '.') }}</td>
                            </tr>
                        @endforeach
                    </tbody>
                    @php
                        $otcDisplay = (float) ($requestData->kontrak ? $requestData->kontrak->biaya_otc : ($requestData->biaya_otc ?? 0));
                        $slaPotonganDisplay = (float) ($requestData->kontrak->potongan_sla_nominal ?? 0);
                        $slaAktualDisplay = (float) ($requestData->kontrak->sla_persen_aktual ?? 100);
                        $nilaiDasarDisplay = (float) ($requestData->kontrak && ($requestData->kontrak->nilai_kontrak_dasar ?? 0) > 0
                            ? $requestData->kontrak->nilai_kontrak_dasar
                            : ($requestData->kontrak ? $requestData->kontrak->nilai_kontrak : $requestData->estimasi_total));
                        $bulananEfektif = (float) ($requestData->kontrak && $requestData->kontrak->angsuran_bulanan > 0
                            ? $requestData->kontrak->angsuran_bulanan
                            : $requestData->estimasi_nilai_bulanan);
                    @endphp
                    <tfoot class="table-light">
                        <tr>
                            <td colspan="4" class="ps-4 fw-bold">Estimasi Nilai Bulanan:</td>
                            <td class="text-end pe-4 fw-bold text-primary fs-6">
                                @if($slaAktualDisplay < 100 && $requestData->kontrak && ($requestData->kontrak->angsuran_bulanan_dasar ?? 0) > 0)
                                    <span class="text-muted text-decoration-line-through small fw-normal me-1">Rp {{ number_format($requestData->kontrak->angsuran_bulanan_dasar, 0, ',', '.') }}</span>
                                @endif
                                Rp {{ number_format($bulananEfektif, 0, ',', '.') }} / bln
                            </td>
                        </tr>
                        <tr>
                            <td colspan="4" class="ps-4 fw-semibold text-secondary">
                                Biaya Pemasangan Awal / OTC (One-Time Charge):
                                <span class="text-muted fw-normal small d-block" style="font-size: 0.72rem;">Sekali bayar di awal kontrak</span>
                            </td>
                            <td class="text-end pe-4 fw-bold">
                                @if($otcDisplay > 0)
                                    <span class="text-dark">Rp {{ number_format($otcDisplay, 0, ',', '.') }}</span>
                                    <span class="badge bg-warning-subtle rounded-pill d-block mt-1 ms-auto" style="font-size: 0.65rem; width: fit-content;">Ditagihkan di Awal Kontrak</span>
                                @elseif(!$requestData->kontrak || $requestData->kontrak->status_kontrak === 'Menunggu')
                                    <span class="badge bg-primary-subtle rounded-pill px-2 py-1 fw-semibold" style="font-size: 0.72rem;">Ditentukan Admin</span>
                                @else
                                    <span class="text-success small fw-semibold">Rp 0 (Bebas Biaya OTC)</span>
                                @endif
                            </td>
                        </tr>
                        @if(!empty($isSlaEligible) && !empty($contractSlaFinancial))
                            <tr>
                                <td colspan="4" class="ps-4 fw-semibold {{ $contractSlaFinancial['potongan_bulanan'] > 0 ? 'text-danger' : 'text-secondary' }}">
                                    Potongan Penalti SLA (SLA {{ number_format($contractSlaFinancial['sla_persen'], 1) }}%):
                                    <span class="text-muted fw-normal small d-block" style="font-size: 0.72rem;">Penalti -{{ number_format($contractSlaFinancial['penalti_persen'], 1) }}% dari tarif sewa bulanan</span>
                                </td>
                                <td class="text-end pe-4 fw-bold {{ $contractSlaFinancial['potongan_bulanan'] > 0 ? 'text-danger' : 'text-success' }}">
                                    @if($contractSlaFinancial['potongan_bulanan'] > 0)
                                        -Rp {{ number_format($contractSlaFinancial['potongan_bulanan'], 0, ',', '.') }} / bln
                                        <span class="d-block small fw-normal">Total: -Rp {{ number_format($contractSlaFinancial['potongan_total'], 0, ',', '.') }}</span>
                                    @else
                                        Rp 0 (-0%)
                                    @endif
                                </td>
                            </tr>
                        @endif
                        <tr>
                            <td colspan="4" class="ps-4 fw-bold text-dark">Total Nilai Kontrak ({{ $requestData->durasi_sewa_bulan }} Bulan):</td>
                            <td class="text-end pe-4 fw-bold text-success fs-5">
                                @if($slaAktualDisplay < 100 && $slaPotonganDisplay > 0)
                                    <span class="text-muted text-decoration-line-through small fw-normal me-1">Rp {{ number_format($nilaiDasarDisplay, 0, ',', '.') }}</span>
                                @endif
                                Rp {{ number_format($requestData->kontrak ? $requestData->kontrak->nilai_kontrak : $requestData->estimasi_total, 0, ',', '.') }}
                            </td>
                        </tr>
                    </tfoot>
                </table>
            </div>
        </div>

        <!-- Data Penawaran Resmi & Status Persetujuan Admin -->
        @if($requestData->penawaran)
            @php
                $isApprovedPenawaran = in_array($requestData->status, ['Menang', 'Instalasi', 'Aktif', 'Selesai']) || $requestData->penawaran->status_lelang === 'Menang';
                $isRejectedPenawaran = in_array($requestData->status, ['Dibatalkan', 'Kalah']) || $requestData->penawaran->status_lelang === 'Kalah';
                $penawaranPillCls = $isApprovedPenawaran
                    ? 'bg-success-subtle'
                    : ($isRejectedPenawaran ? 'bg-danger-subtle' : 'bg-warning-subtle');
                $penawaranPillIcon = $isApprovedPenawaran
                    ? 'bi-check-circle-fill'
                    : ($isRejectedPenawaran ? 'bi-x-circle-fill' : 'bi-hourglass-split');
                $penawaranPillText = $isApprovedPenawaran
                    ? 'Disetujui Admin PT Utama Telekomindo'
                    : ($isRejectedPenawaran ? 'Ditolak / Dibatalkan' : 'Menunggu Persetujuan Admin PT Utama Telekomindo');
                $penetapanLabel = $requestData->penawaran->status_lelang ?: 'Menunggu';
            @endphp
            <div id="cardPenawaranAdmin" class="card card-custom p-4 shadow-sm mb-4 {{ !empty($hasNewPenawaranUpdate) ? 'border border-primary' : 'border-0' }}">
                @if(!empty($hasNewPenawaranUpdate))
                    <div class="p-3 rounded-3 bg-light border border-primary-subtle small mb-3 d-flex align-items-center justify-content-between gap-2 flex-wrap">
                        <div class="d-flex align-items-center gap-2 text-dark">
                            <i class="bi bi-bell-fill text-primary"></i>
                            <span><strong>Penawaran Diperbarui Admin:</strong> {{ $penawaranNotifSummary ?: 'Rincian penawaran terbaru telah disimpan.' }}</span>
                        </div>
                        <span class="badge bg-primary-subtle rounded-pill px-2 py-1 fw-semibold" style="font-size: 0.68rem;">Pembaruan Baru</span>
                    </div>
                @endif
                <div class="d-flex justify-content-between align-items-center flex-wrap gap-2 pb-3 mb-3 border-bottom">
                    <div class="d-flex align-items-center gap-2">
                        <span class="kpi-icon-blue-solid flex-shrink-0" style="width: 36px; height: 36px; font-size: 1rem;">
                            <i class="bi bi-file-earmark-text-fill"></i>
                        </span>
                        <h5 class="fw-bold text-dark mb-0" style="font-size: 1.02rem;">
                            Status Permohonan Sewa &amp; Penawaran Admin
                        </h5>
                    </div>
                    <span class="badge {{ $penawaranPillCls }} rounded-pill px-3 py-2 fw-semibold d-inline-flex align-items-center gap-1.5" style="font-size: 0.76rem;">
                        <i class="bi {{ $penawaranPillIcon }}"></i>
                        <span>{{ $penawaranPillText }}</span>
                    </span>
                </div>

                <div class="p-3 rounded-3 bg-light border small mb-3 text-secondary d-flex align-items-start gap-2">
                    <i class="bi bi-info-circle-fill text-primary flex-shrink-0 mt-1"></i>
                    <span>
                        Pengajuan dari Portal Klien tercatat sebagai <strong>Permohonan Sewa</strong>. Persetujuan penyewaan dan penerbitan kontrak resmi sepenuhnya diverifikasi &amp; disetujui oleh <strong>Admin PT Utama Telekomindo</strong>.
                    </span>
                </div>

                <div class="row g-3">
                    <div class="col-sm-4">
                        <div class="p-3 rounded-3 bg-light border h-100 d-flex flex-column justify-content-between">
                            <small class="text-muted fw-medium d-block mb-1">Nomor Surat Penawaran</small>
                            <span class="fw-bold font-monospace text-dark" style="font-size: 0.9rem;">
                                {{ $requestData->penawaran->nomor_penawaran_resmi ?: $requestData->penawaran->nomor_penawaran }}
                            </span>
                        </div>
                    </div>
                    <div class="col-sm-4">
                        <div class="p-3 rounded-3 bg-light border h-100 d-flex flex-column justify-content-between">
                            <small class="text-muted fw-medium d-block mb-1">Nilai Penawaran Komersial</small>
                            <span class="fw-bold text-primary" style="font-size: 1.05rem;">
                                Rp {{ number_format($requestData->penawaran->nilai_penawaran_resmi ?: $requestData->penawaran->nilai_penawaran, 0, ',', '.') }}
                            </span>
                        </div>
                    </div>
                    <div class="col-sm-4">
                        <div class="p-3 rounded-3 bg-light border h-100 d-flex flex-column justify-content-between align-items-start">
                            <small class="text-muted fw-medium d-block mb-1">Status Penetapan</small>
                            <span class="badge {{ $penawaranPillCls }} rounded-pill px-3 py-1 fw-semibold d-inline-flex align-items-center gap-1" style="font-size: 0.76rem;">
                                <i class="bi {{ $penawaranPillIcon }}"></i>
                                <span>{{ $penetapanLabel }}</span>
                            </span>
                        </div>
                    </div>
                    @if(!empty($requestData->penawaran->catatan_penawaran))
                        <div class="col-12">
                            <div class="p-3 bg-light rounded-3 border small">
                                <strong class="text-dark">Catatan Admin TERA:</strong> {{ $requestData->penawaran->catatan_penawaran }}
                            </div>
                        </div>
                    @endif
                </div>
            </div>
        @endif

        <!-- Section Adendum Kontrak & Penyesuaian Unit -->
        @php
            $clientAddenda = $requestData->addenda;
            if ($requestData->kontrak && $requestData->kontrak->addenda) {
                $clientAddenda = $clientAddenda->concat($requestData->kontrak->addenda)->unique('id_addendum');
            }
        @endphp
        <div class="card card-custom p-0 overflow-hidden shadow-sm mb-4 border-0">
            <div class="card-header bg-white py-3 px-4 border-bottom d-flex justify-content-between align-items-center flex-wrap gap-2">
                <div>
                    <h5 class="fw-bold mb-0 text-dark">
                        <i class="bi bi-file-earmark-diff text-primary me-2"></i>Adendum &amp; Penyesuaian Kontrak ({{ $clientAddenda->count() }})
                    </h5>
                    <small class="text-muted">Perubahan masa sewa atau penambahan unit perangkat di tengah masa kontrak berjalan</small>
                </div>
                <button type="button" class="btn btn-sm text-white rounded-pill px-3 py-1.5 fw-semibold shadow-sm" style="background-color: #00174B;" data-bs-toggle="modal" data-bs-target="#modalAjukanAddendum">
                    <i class="bi bi-plus-circle me-1"></i> Ajukan Addendum Baru
                </button>
            </div>
            @if($clientAddenda->isEmpty())
                <div class="p-4 text-center text-muted small">
                    <i class="bi bi-file-earmark-diff display-6 text-secondary opacity-50 mb-2 d-block"></i>
                    Belum ada addendum yang diajukan untuk kontrak ini. Jika di lapangan Anda membutuhkan penambahan unit HT atau perpanjangan durasi sewa, silakan klik tombol <strong>"Ajukan Addendum Baru"</strong> di atas.
                </div>
            @else
                <div class="p-3 bg-light d-flex flex-column gap-3">
                    @foreach($clientAddenda as $idx => $cAdd)
                        <div class="card border rounded-3 p-3 bg-white shadow-xs">
                            <div class="d-flex justify-content-between align-items-start flex-wrap gap-2 mb-2 pb-2 border-bottom">
                                <div>
                                    <div class="d-flex align-items-center gap-2 mb-1 flex-wrap">
                                        <span class="badge bg-light text-dark border font-monospace fw-bold px-2 py-1">
                                            {{ $cAdd->nomor_addendum }}
                                        </span>
                                        <span class="fw-bold text-dark fs-6">{{ $cAdd->judul_addendum }}</span>
                                    </div>
                                    <small class="text-muted">
                                        <i class="bi bi-calendar-event me-1"></i>Mulai Efektif: <strong>{{ $cAdd->tanggal_efektif ? $cAdd->tanggal_efektif->format('d/m/Y') : '—' }}</strong> &bull; Durasi: <strong>{{ $cAdd->durasi_bulan }} Bulan</strong>
                                    </small>
                                </div>
                                <div>
                                    @if(in_array($cAdd->status_addendum, ['Menunggu Review', 'Diajukan Klien']))
                                        <span class="badge bg-warning text-dark border border-warning px-2.5 py-1 fw-bold">
                                            <i class="bi bi-clock-history me-1"></i>Menunggu Review Admin
                                        </span>
                                    @elseif($cAdd->status_addendum === 'Ditolak')
                                        <span class="badge bg-danger text-white px-2.5 py-1 fw-bold">
                                            <i class="bi bi-x-circle me-1"></i>Ditolak Admin
                                        </span>
                                    @else
                                        <span class="badge bg-success text-white px-2.5 py-1 fw-bold">
                                            <i class="bi bi-check-circle-fill me-1"></i>Disetujui &amp; Aktif
                                        </span>
                                    @endif
                                </div>
                            </div>
                            <div class="row g-2 small text-secondary">
                                <div class="col-sm-4">
                                    <span class="text-muted d-block">Tambahan Unit:</span>
                                    <strong class="text-dark">+{{ $cAdd->total_unit }} Unit</strong>
                                </div>
                                <div class="col-sm-4">
                                    <span class="text-muted d-block">Tambahan Biaya Rutin:</span>
                                    <strong class="text-success">+Rp {{ number_format($cAdd->tambahan_bulanan, 0, ',', '.') }} / bln</strong>
                                </div>
                                <div class="col-sm-4">
                                    <span class="text-muted d-block">Total Nilai Addendum:</span>
                                    <strong class="text-primary fs-6">Rp {{ number_format($cAdd->total_nilai_addendum, 0, ',', '.') }}</strong>
                                </div>
                                @if($cAdd->catatan)
                                    <div class="col-12 mt-2 pt-2 border-top">
                                        <span class="text-muted d-block">Keterangan / Catatan:</span>
                                        <div class="text-dark">{{ $cAdd->catatan }}</div>
                                    </div>
                                @endif
                                @if($cAdd->file_dokumen)
                                    <div class="col-12 mt-1">
                                        <a href="{{ $cAdd->file_url }}" target="_blank" download class="btn btn-sm btn-outline-primary rounded-pill py-0.5 px-3" style="font-size: 0.75rem;">
                                            <i class="bi bi-paperclip me-1"></i>Unduh Surat Permohonan Lampiran
                                        </a>
                                    </div>
                                @endif
                            </div>
                        </div>
                    @endforeach
                </div>
            @endif
        </div>

        <!-- Daftar Tagihan & Angsuran Proyek Ini (Terhubung Langsung Upload Bukti) -->
        @php
            $allInvoices = $requestData->invoices;
            if ($requestData->kontrak && $requestData->kontrak->pembayaranInvoice) {
                $allInvoices = $allInvoices->concat($requestData->kontrak->pembayaranInvoice)->unique('id_pembayaran');
            }
        @endphp
        <div class="card card-custom p-0 overflow-hidden shadow-sm mb-4 border-0">
            <div class="card-header bg-white py-3 px-4 border-bottom d-flex justify-content-between align-items-center">
                <h5 class="fw-bold mb-0 text-dark">
                    <i class="bi bi-credit-card-2-front text-success me-2"></i>Jadwal Angsuran &amp; Tagihan Invoice Proyek Ini
                </h5>
                <a href="{{ route('pelanggan.angsuran.index') }}" class="btn btn-sm btn-outline-primary rounded-pill px-3">
                    Buka Semua Angsuran <i class="bi bi-arrow-right ms-1"></i>
                </a>
            </div>
            @if($allInvoices->isEmpty())
                <div class="p-4 text-center text-muted small">
                    Faktur tagihan (Invoice) akan otomatis tampil di sini setelah diterbitkan oleh Admin Finance TERA.
                </div>
            @else
                <div class="tera-table-container">
                    <table class="table tera-floating-table align-middle mb-0">
                        <thead>
                            <tr>
                                <th class="ps-3">No. Invoice</th>
                                <th>Periode / Tipe</th>
                                <th>Jatuh Tempo</th>
                                <th>Sisa Tagihan</th>
                                <th>Status</th>
                                <th class="text-end pe-3">Aksi</th>
                            </tr>
                        </thead>
                        <tbody>
                            @foreach($allInvoices as $inv)
                                @php
                                    $isLunas = ($inv->status_bayar === 'Lunas');
                                    $statusTempo = \App\Services\WhatsAppNotificationService::getTempoStatusText($inv);
                                    $hasPendingVerif = $inv->detailPembayaran->where('status_verifikasi', 'Menunggu Verifikasi')->isNotEmpty();
                                    $waInvUrl = \App\Services\ClientPortalService::generatePaymentWhatsAppUrl($inv);
                                @endphp
                                <tr>
                                    <td class="ps-4 fw-bold font-monospace small text-primary">{{ $inv->nomor_invoice }}</td>
                                    <td class="small">{{ $inv->periode_tagihan ?: $inv->tipe }}</td>
                                    <td>
                                        <div class="small fw-bold">{{ $inv->tgl_jatuh_tempo ? $inv->tgl_jatuh_tempo->format('d/m/Y') : '-' }}</div>
                                        @if(!$isLunas)
                                            <span class="badge bg-warning text-dark rounded-pill" style="font-size: 0.65rem;">{{ $statusTempo }}</span>
                                        @endif
                                    </td>
                                    <td class="fw-bold {{ $inv->sisa_tagihan > 0 ? 'text-danger' : 'text-success' }}">
                                        Rp {{ number_format($inv->sisa_tagihan, 0, ',', '.') }}
                                    </td>
                                    <td>
                                        @if($isLunas)
                                            <span class="badge bg-success">Lunas</span>
                                        @elseif($hasPendingVerif)
                                            <span class="badge bg-info text-dark">Menunggu Verifikasi Admin</span>
                                        @else
                                            <span class="badge bg-warning text-dark">{{ $inv->status_bayar }}</span>
                                        @endif
                                    </td>
                                    <td class="text-end pe-4">
                                        <div class="d-inline-flex gap-1">
                                            @if(!$isLunas)
                                                <button type="button" class="btn btn-sm btn-primary rounded-pill px-2.5 py-1 fw-bold" style="font-size: 0.74rem;"
                                                        onclick="openModalBayarProyek({{ $inv->id_pembayaran }}, '{{ $inv->nomor_invoice }}', '{{ addslashes($inv->periode_tagihan ?: $inv->tipe) }}', {{ (float) ($inv->sisa_tagihan ?: $inv->total_tagihan) }}, '{{ addslashes($requestData->nama_klien) }}')">
                                                    <i class="bi bi-upload me-1"></i> Bayar
                                                </button>
                                            @endif
                                            <a href="{{ $waInvUrl }}" target="_blank" class="btn btn-sm btn-outline-success rounded-pill px-2 py-1" title="Konfirmasi WA Admin">
                                                <i class="bi bi-whatsapp"></i>
                                            </a>
                                        </div>
                                    </td>
                                </tr>
                            @endforeach
                        </tbody>
                    </table>
                </div>
            @endif
        </div>

        <!-- Dokumen Proyek & Berita Acara -->
        <div class="card card-custom p-4 shadow-sm border-0">
            <h5 class="fw-bold text-dark mb-3">
                <i class="bi bi-folder-check text-primary me-2"></i>Dokumen Resmi Proyek, BAST &amp; Bukti Transfer
            </h5>
            @if($requestData->dokumen->isEmpty())
                <p class="text-muted small mb-0">Belum ada file dokumen proyek yang diunggah.</p>
            @else
                <div class="list-group list-group-flush">
                    @foreach($requestData->dokumen as $dok)
                        <div class="list-group-item d-flex justify-content-between align-items-center px-0 py-2">
                            <div class="d-flex align-items-center">
                                <i class="bi {{ $dok->icon_class }} fs-4 me-3"></i>
                                <div>
                                    <div class="fw-semibold text-dark">{{ $dok->nama_file }}</div>
                                    <small class="text-muted">{{ $dok->jenis_dokumen }} &bull; {{ $dok->ukuran_formatted }}</small>
                                </div>
                            </div>
                            <a href="{{ $dok->file_url }}" target="_blank" download class="btn btn-sm btn-outline-primary rounded-pill px-3">
                                <i class="bi bi-download me-1"></i> Unduh
                            </a>
                        </div>
                    @endforeach
                </div>
            @endif
        </div>
    </div>

    <!-- Right Sidebar (Col 4) -->
    <div class="col-lg-4">
        <!-- Kontrak Resmi Card -->
        @if($requestData->kontrak)
            <div class="card card-custom p-4 shadow-sm mb-4 border-primary">
                <div class="d-flex justify-content-between align-items-center mb-2">
                    <span class="badge bg-primary px-2.5 py-1">Kontrak Resmi Terbit</span>
                    <span class="badge bg-success">{{ $requestData->kontrak->status_kontrak }}</span>
                </div>
                <h5 class="fw-bold text-dark mb-1">{{ $requestData->kontrak->judul_proyek }}</h5>
                <div class="text-primary font-monospace fw-bold small mb-3">{{ $requestData->kontrak->nomor_kontrak }}</div>

                <div class="p-3 bg-light rounded-3 small">
                    <div class="d-flex justify-content-between mb-1">
                        <span class="text-muted">Periode Kontrak:</span>
                        <span class="fw-semibold">{{ $requestData->kontrak->tgl_mulai ? $requestData->kontrak->tgl_mulai->format('d/m/Y') : '—' }} s/d {{ $requestData->kontrak->tgl_selesai ? $requestData->kontrak->tgl_selesai->format('d/m/Y') : '—' }}</span>
                    </div>
                    <div class="d-flex justify-content-between mb-1">
                        <span class="text-muted">Biaya Instalasi (OTC):</span>
                        <span class="fw-semibold">Rp {{ number_format($requestData->kontrak->biaya_otc, 0, ',', '.') }}</span>
                    </div>
                    <div class="d-flex justify-content-between">
                        <span class="text-muted">Total Nilai Kontrak:</span>
                        <span class="fw-bold text-primary">Rp {{ number_format($requestData->kontrak->nilai_kontrak, 0, ',', '.') }}</span>
                    </div>
                </div>
            </div>
        @endif

        <!-- Performa & Garansi SLA Kontrak (Hanya Muncul Saat Kontrak Sudah Disetujui / Aktif Admin) -->
        @if(!empty($isSlaEligible))
            <div id="cardSlaKontrak" class="card card-custom p-4 shadow-sm mb-4 border-0">
                <div class="d-flex justify-content-between align-items-center mb-3">
                    <h5 class="fw-bold text-dark mb-0">
                        <i class="bi bi-shield-check text-primary me-2"></i>Performa &amp; Garansi SLA Kontrak
                    </h5>
                    <span class="badge {{ ($contractSlaMetrics['terlewat'] ?? 0) > 0 ? 'bg-danger-subtle' : 'bg-success-subtle' }} rounded-pill" style="font-size: 0.72rem;">
                        SLA {{ $contractSlaMetrics['compliance_persen'] ?? 100 }}%
                    </span>
                </div>

                <div class="row g-2 mb-3">
                    <div class="col-6">
                        <div class="p-3 bg-light rounded-3 border text-center">
                            <div class="text-muted" style="font-size: 0.72rem;">SLA Compliance</div>
                            <div class="fw-bold text-primary fs-5">{{ $contractSlaMetrics['compliance_persen'] ?? 100 }}%</div>
                        </div>
                    </div>
                    <div class="col-6">
                        <div class="p-3 bg-light rounded-3 border text-center">
                            <div class="text-muted" style="font-size: 0.72rem;">Uptime</div>
                            <div class="fw-bold text-dark fs-5">{{ $contractSlaMetrics['uptime_persen'] ?? 100 }}%</div>
                        </div>
                    </div>
                </div>

                @if(!empty($contractSlaFinancial))
                    <div class="p-3 rounded-3 border {{ $contractSlaFinancial['potongan_bulanan'] > 0 ? 'border-danger-subtle' : '' }} bg-light small mb-3">
                        <div class="fw-bold {{ $contractSlaFinancial['potongan_bulanan'] > 0 ? 'text-danger' : 'text-dark' }} mb-1">
                            <i class="bi bi-calculator me-1"></i>Biaya &amp; Penalti SLA Kontrak (-{{ number_format($contractSlaFinancial['penalti_persen'], 1) }}%)
                        </div>
                        <div class="d-flex justify-content-between text-secondary mb-1">
                            <span>Sewa Dasar / Bln:</span>
                            <span class="fw-semibold text-dark">Rp {{ number_format($contractSlaFinancial['sewa_bulanan_dasar'], 0, ',', '.') }}</span>
                        </div>
                        <div class="d-flex justify-content-between {{ $contractSlaFinancial['potongan_bulanan'] > 0 ? 'text-danger' : 'text-success' }} mb-1">
                            <span>Potongan SLA / Bln:</span>
                            <strong>{{ $contractSlaFinancial['potongan_bulanan'] > 0 ? '-Rp ' . number_format($contractSlaFinancial['potongan_bulanan'], 0, ',', '.') : 'Rp 0' }}</strong>
                        </div>
                        <div class="d-flex justify-content-between pt-1 border-top">
                            <span class="fw-semibold text-dark">Sewa Efektif / Bln:</span>
                            <strong class="text-primary">Rp {{ number_format($contractSlaFinancial['sewa_bulanan_efektif'], 0, ',', '.') }}</strong>
                        </div>
                    </div>
                @endif

                @if($contractSlaTickets->isNotEmpty())
                    <div class="d-flex flex-column gap-2 mb-3">
                        @foreach($contractSlaTickets->take(3) as $st)
                            <div class="p-2 rounded-3 border bg-white small">
                                <div class="d-flex justify-content-between align-items-center gap-2">
                                    <span class="fw-bold font-monospace text-primary" style="font-size: 0.74rem;">{{ $st->nomor_tiket }}</span>
                                    <span class="badge {{ $st->is_breached ? 'bg-danger-subtle' : ($st->is_open ? 'bg-warning-subtle' : 'bg-success-subtle') }} rounded-pill" style="font-size: 0.66rem;">{{ $st->status }}</span>
                                </div>
                                <div class="fw-semibold text-dark text-truncate mt-1" style="font-size: 0.78rem;">{{ $st->judul }}</div>
                                <div class="text-muted" style="font-size: 0.7rem;">{{ $st->sisa_waktu_label }}</div>
                            </div>
                        @endforeach
                    </div>
                @else
                    <p class="text-muted small mb-3">
                        Seluruh perangkat pada kontrak ini beroperasi optimal (0 kendala aktif). Jaminan tukar unit 1&times;24 jam berlaku selama masa sewa.
                    </p>
                @endif

                <div class="d-grid gap-2">
                    @if(!empty($canSubmitSla))
                        <button type="button" class="btn btn-primary btn-sm rounded-pill fw-semibold py-2 d-flex align-items-center justify-content-center gap-2 text-center" data-bs-toggle="modal" data-bs-target="#modalLaporSlaKontrak">
                            <i class="bi bi-headset"></i>
                            <span>Laporkan Gangguan / Klaim SLA</span>
                        </button>
                    @endif
                    <a href="{{ route('pelanggan.penyewaan.history') }}#sectionSlaPelanggan" class="btn btn-outline-primary btn-sm rounded-pill fw-semibold py-2 d-flex align-items-center justify-content-center text-center">
                        Lihat Semua Tiket &amp; Standar SLA
                    </a>
                </div>
            </div>
        @endif

        <!-- Informasi Site & Klien -->
        <div class="card card-custom p-4 shadow-sm mb-4 border-0">
            <h5 class="fw-bold text-dark mb-3">
                <i class="bi bi-geo-alt-fill text-danger me-2"></i>Informasi Mitra &amp; Site
            </h5>
            <div class="mb-2">
                <small class="text-muted d-block">Perusahaan Mitra</small>
                <span class="fw-bold text-dark">{{ $requestData->nama_klien }}</span>
            </div>
            <div class="mb-2">
                <small class="text-muted d-block">Kontak PIC</small>
                <span class="small fw-semibold text-dark">
                    {{ $requestData->pelanggan->pic_nama ?? '-' }} ({{ $requestData->pelanggan->pic_telepon ?? '-' }})
                </span>
            </div>
            <div class="mb-2">
                <small class="text-muted d-block">Lokasi Site Pemasangan</small>
                <span class="fw-semibold text-dark">{{ $requestData->lokasi_site ?: 'Site Operasional' }}</span>
            </div>
            @if($requestData->instalasi)
                <div class="mb-2">
                    <small class="text-muted d-block">Status Instalasi Teknis</small>
                    <span class="badge {{ $requestData->instalasi->status_badge }}">{{ $requestData->instalasi->status_instalasi }}</span>
                </div>
            @endif
        </div>

        <!-- Activity Timeline -->
        <div class="card card-custom p-4 shadow-sm border-0">
            <h6 class="fw-bold text-dark mb-3">
                <i class="bi bi-clock-history text-primary me-2"></i>Log Aktivitas Proyek
            </h6>
            @if($requestData->activityLogs->isEmpty())
                <p class="text-muted small mb-0">Belum ada catatan aktivitas.</p>
            @else
                <div class="timeline small" style="max-height: 360px; overflow-y: auto;">
                    @foreach($requestData->activityLogs->take(10) as $log)
                        <div class="mb-3 pb-2 border-bottom">
                            <div class="fw-bold text-dark">{{ $log->aksi }}</div>
                            <div class="text-secondary" style="font-size: 0.76rem;">{{ $log->deskripsi }}</div>
                            <div class="text-muted mt-1" style="font-size: 0.68rem;">{{ $log->created_at->format('d M Y, H:i') }} WIB</div>
                        </div>
                    @endforeach
                </div>
            @endif
        </div>
    </div>
</div>

<!-- Modal Bayar Angsuran Langsung dari Halaman Detail Proyek -->
<div class="modal fade" id="modalBayarProyek" tabindex="-1" aria-hidden="true">
    <div class="modal-dialog modal-dialog-centered">
        <div class="modal-content border-0 shadow-lg rounded-4 overflow-hidden">
            <div class="modal-header text-white border-0 p-3 px-4" style="background-color: #00174B;">
                <div>
                    <h5 class="modal-title fw-bold mb-0"><i class="bi bi-upload me-2"></i>Upload Bukti Pembayaran</h5>
                    <small class="text-white-50">Invoice: <span id="proyekModalNoInv" class="fw-bold text-warning font-monospace">—</span></small>
                </div>
                <button type="button" class="btn-close btn-close-white" data-bs-dismiss="modal"></button>
            </div>
            <form id="formBayarProyek" action="#" method="POST" enctype="multipart/form-data">
                @csrf
                <div class="modal-body p-4">
                    <div class="row g-3 mb-3">
                        <div class="col-6">
                            <label class="form-label small fw-bold text-secondary">Tanggal Transfer</label>
                            <input type="date" name="tanggal_bayar" class="form-control" value="{{ date('Y-m-d') }}" required>
                        </div>
                        <div class="col-6">
                            <label class="form-label small fw-bold text-secondary">Nominal Dibayar (Rp)</label>
                            <input type="number" name="nominal_diterima" id="proyekInputNominal" class="form-control fw-bold text-primary" required>
                        </div>
                    </div>
                    <div class="mb-3">
                        <label class="form-label small fw-bold text-secondary">Nama Pengirim / Perusahaan</label>
                        <input type="text" name="nama_pengirim" id="proyekInputPengirim" class="form-control" required>
                    </div>
                    <div class="row g-3 mb-3">
                        <div class="col-7">
                            <label class="form-label small fw-bold text-secondary">Rekening Tujuan</label>
                            @php
                                $isDetailProfileComplete = empty(\App\Services\ClientPortalService::getIncompleteProfileFields($requestData->pelanggan ?? null));
                            @endphp
                            <select name="bank_pengirim" class="form-select" required>
                                @if($isDetailProfileComplete)
                                    <option value="Transfer Bank Mandiri (123-00-0987654-1)">Bank Mandiri (123-00-0987654-1)</option>
                                    <option value="Transfer Bank BCA (789-0123-456)">Bank BCA (789-0123-456)</option>
                                @else
                                    <option value="Transfer Bank Mandiri">Bank Mandiri (a.n. PT Utama Telekomindo)</option>
                                    <option value="Transfer Bank BCA">Bank BCA (a.n. PT Utama Telekomindo)</option>
                                @endif
                            </select>
                        </div>
                        <div class="col-5">
                            <label class="form-label small fw-bold text-secondary d-flex align-items-center justify-content-between">
                                <span>Kode Ref TRF</span>
                                <span class="badge bg-primary-subtle text-primary border border-primary-subtle rounded-pill" style="font-size: 0.62rem;">Auto</span>
                            </label>
                            <div class="input-group">
                                <input type="text" name="referensi_transfer" id="proyekInputRefTrf" class="form-control font-monospace fw-semibold text-primary bg-light" readonly value="{{ $autoTrfCode ?? '' }}">
                                <button type="button" class="btn btn-outline-secondary btn-sm px-2" onclick="regenerateProyekTrf()" title="Generate Ulang Kode TRF">
                                    <i class="bi bi-arrow-clockwise"></i>
                                </button>
                            </div>
                        </div>
                    </div>
                    <div class="mb-3">
                        <label class="form-label small fw-bold text-secondary">File Bukti Transfer (JPG, PNG, PDF)</label>
                        <input type="file" name="file_bukti_transfer" class="form-control" accept=".jpg,.jpeg,.png,.pdf">
                    </div>
                    <div class="mb-0">
                        <label class="form-label small fw-bold text-secondary">Catatan</label>
                        <textarea name="catatan" class="form-control" rows="2"></textarea>
                    </div>
                </div>
                <div class="modal-footer bg-light p-3 px-4">
                    <button type="button" class="btn btn-light border rounded-pill px-3" data-bs-dismiss="modal">Batal</button>
                    <button type="submit" class="btn btn-primary rounded-pill px-4 fw-bold">Kirim ke Admin TERA</button>
                </div>
            </form>
        </div>
    </div>
</div>

<!-- Modal Ajukan Addendum Kontrak Klien -->
<div class="modal fade" id="modalAjukanAddendum" tabindex="-1" aria-hidden="true">
    <div class="modal-dialog modal-dialog-centered modal-lg modal-dialog-scrollable">
        <form action="{{ route('pelanggan.permintaan.ajukan-addendum', $requestData->id_request) }}" method="POST" enctype="multipart/form-data" class="modal-content border-0 shadow-lg rounded-4 overflow-hidden">
            @csrf
            <div class="modal-header text-white p-3 px-4" style="background-color: #00174B;">
                <div class="min-w-0">
                    <h5 class="modal-title fw-bold mb-0">
                        <i class="bi bi-file-earmark-plus-fill text-warning me-2"></i>Form Permohonan Addendum Kontrak
                    </h5>
                    <small class="text-white-50 d-block text-truncate">Kontrak Referensi: <span class="fw-bold text-warning font-monospace">{{ $requestData->kontrak ? $requestData->kontrak->nomor_kontrak : $requestData->nomor_request }}</span></small>
                </div>
                <button type="button" class="btn-close btn-close-white flex-shrink-0" data-bs-dismiss="modal"></button>
            </div>
            <div class="modal-body p-4">
                    <div class="alert alert-light border small mb-3">
                        <i class="bi bi-info-circle text-primary me-1"></i>
                        <strong>Informasi:</strong> Pengajuan addendum akan otomatis tercatat di sistem Admin TERA untuk ditinjau. Setelah disetujui, unit tambahan akan dialokasikan dan tagihan akan diperbarui secara resmi tanpa perlu membuat kontrak baru.
                    </div>

                    <div class="mb-3">
                        <label class="form-label small fw-bold text-secondary">Perihal / Judul Addendum <span class="text-danger">*</span></label>
                        <input type="text" name="judul_addendum" class="form-control" placeholder="Contoh: Penambahan 10 Unit HT Motorola XIR P6620i untuk Site Tambang" required>
                    </div>

                    <div class="row g-3 mb-3">
                        <div class="col-md-6">
                            <label class="form-label small fw-bold text-secondary">Tanggal Mulai Efektif <span class="text-danger">*</span></label>
                            <input type="date" name="tanggal_efektif" class="form-control" value="{{ date('Y-m-d') }}" required>
                        </div>
                        <div class="col-md-6">
                            <label class="form-label small fw-bold text-secondary">Durasi Berlakunya Addendum</label>
                            <select name="durasi_bulan" class="form-select">
                                <option value="{{ $requestData->kontrak ? max(6, $requestData->kontrak->sisa_bulan) : 6 }}" selected>Mengikuti Sisa Kontrak Berjalan ({{ $requestData->kontrak ? max(6, $requestData->kontrak->sisa_bulan) : 6 }} Bulan)</option>
                                <option value="6">6 Bulan (Semester)</option>
                                <option value="12">12 Bulan (1 Tahun)</option>
                                <option value="24">24 Bulan (2 Tahun)</option>
                                <option value="36">36 Bulan (3 Tahun)</option>
                                <option value="60">60 Bulan (5 Tahun)</option>
                            </select>
                        </div>
                    </div>

                    <div class="row g-3 mb-3">
                        <div class="col-md-6">
                            <label class="form-label small fw-bold text-secondary">Pilih Perangkat Tambahan (Katalog)</label>
                            <select name="id_unit" id="clientSelectAddUnit" class="form-select" onchange="clientAddendumUnitChanged()">
                                <option value="">-- Pilih Unit dari Katalog (Opsional) --</option>
                                @foreach($availableUnits ?? [] as $u)
                                    <option value="{{ $u->id_unit }}" data-harga="{{ $u->harga_sewa }}">{{ $u->nama_unit }} (Rp {{ number_format($u->harga_sewa, 0, ',', '.') }}/bln)</option>
                                @endforeach
                            </select>
                            <small class="text-muted">Bisa dikosongkan jika permohonan berupa perpanjangan durasi saja.</small>
                        </div>
                        <div class="col-md-6">
                            <label class="form-label small fw-bold text-secondary">Jumlah Tambahan Unit</label>
                            <input type="number" name="total_unit" id="clientInputAddQty" class="form-control fw-bold" value="1" min="0" oninput="clientRecalcAddendumTotal()">
                        </div>
                    </div>

                    <div class="row g-3 mb-3">
                        <div class="col-md-6">
                            <label class="form-label small fw-bold text-secondary">Perkiraan Biaya Tambahan Rutin (Rp/bln)</label>
                            <input type="number" step="0.01" name="perkiraan_biaya" id="clientInputAddBiaya" class="form-control fw-bold text-success" placeholder="0">
                            <small class="text-muted">Akan dihitung otomatis atau dikonfirmasi oleh Admin TERA.</small>
                        </div>
                        <div class="col-md-6">
                            <label class="form-label small fw-bold text-secondary">Upload Surat Permohonan Resmi (Opsional)</label>
                            <input type="file" name="file_dokumen" class="form-control" accept=".pdf,.jpg,.jpeg,.png">
                            <small class="text-muted">Format: PDF, JPG, PNG (Maks 5MB)</small>
                        </div>
                    </div>

                    <div class="mb-0">
                        <label class="form-label small fw-bold text-secondary">Catatan / Alasan Kebutuhan di Lapangan</label>
                        <textarea name="catatan" class="form-control" rows="3" placeholder="Tuliskan lokasi penempatan unit tambahan, PIC lapangan, atau kebutuhan khusus..."></textarea>
                    </div>
                </div>
                <div class="modal-footer bg-light p-3 px-4">
                    <button type="button" class="btn btn-outline-secondary rounded-pill px-3" data-bs-dismiss="modal">Batal</button>
                    <button type="submit" class="btn text-white rounded-pill px-4 fw-bold shadow-sm" style="background-color: #00174B;">
                        <i class="bi bi-send me-1"></i> Ajukan Addendum ke Admin TERA
                    </button>
                </div>
        </form>
    </div>
</div>

<!-- Modal Perpanjang Sewa -->
<div class="modal fade" id="modalPerpanjangDetail" tabindex="-1" aria-hidden="true">
    <div class="modal-dialog modal-dialog-centered">
        <div class="modal-content border-0 shadow-lg rounded-4 overflow-hidden">
            <div class="modal-header bg-light p-3 px-4">
                <h5 class="modal-title fw-bold"><i class="bi bi-arrow-repeat text-primary me-2"></i>Ajukan Perpanjangan / Addendum</h5>
                <button type="button" class="btn-close" data-bs-dismiss="modal"></button>
            </div>
            <form action="{{ route('pelanggan.permintaan.perpanjang', $requestData->id_request) }}" method="POST">
                @csrf
                <div class="modal-body p-4">
                    <div class="mb-3">
                        <label class="form-label small fw-bold text-secondary">Tambahan Durasi Sewa</label>
                        <select name="durasi_tambahan" class="form-select">
                            <option value="6" selected>6 Bulan (Semester)</option>
                            <option value="12">12 Bulan (1 Tahun)</option>
                            <option value="24">24 Bulan (2 Tahun)</option>
                            <option value="36">36 Bulan (3 Tahun)</option>
                            <option value="60">60 Bulan (5 Tahun)</option>
                        </select>
                    </div>
                    <div class="mb-0">
                        <label class="form-label small fw-bold text-secondary">Catatan Perpanjangan / Tambahan Unit</label>
                        <textarea name="catatan_perpanjangan" class="form-control" rows="3" placeholder="Tuliskan kebutuhan perpanjangan atau penambahan jumlah unit..."></textarea>
                    </div>
                </div>
                <div class="modal-footer bg-light p-3 px-4">
                    <button type="button" class="btn btn-light border rounded-pill px-3" data-bs-dismiss="modal">Batal</button>
                    <button type="submit" class="btn btn-primary rounded-pill px-4 fw-bold">Ajukan ke Admin &amp; WA</button>
                </div>
            </form>
        </div>
    </div>
</div>

@if(!empty($canSubmitSla))
<!-- Modal Laporkan Gangguan / Klaim SLA Langsung dari Detail Kontrak (Scrollable & Clean Single-Canvas Redesign) -->
<div class="modal fade cp-sla-modal" id="modalLaporSlaKontrak" tabindex="-1" aria-labelledby="modalLaporSlaKontrakLabel" aria-hidden="true">
    <div class="modal-dialog modal-dialog-centered modal-dialog-scrollable">
        <form action="{{ route('pelanggan.sla.store') }}" method="POST" class="modal-content">
            @csrf
            <input type="hidden" name="id_kontrak" value="{{ $requestData->id_kontrak }}">
            <div class="modal-header d-flex align-items-center justify-content-between gap-3">
                <div class="d-flex align-items-center gap-3 min-w-0">
                    <span class="cp-sla-modal-icon">
                        <i class="bi bi-headset"></i>
                    </span>
                    <div class="min-w-0">
                        <h5 class="modal-title fw-bold text-dark mb-0" id="modalLaporSlaKontrakLabel" style="font-size: 1rem;">
                            Laporkan Gangguan / Klaim Garansi SLA
                        </h5>
                        <div class="text-body-secondary text-truncate" style="font-size: 0.78rem;">
                            Kontrak Aktif: <span class="font-monospace fw-semibold text-primary">{{ $requestData->kontrak->nomor_kontrak }}</span>
                        </div>
                    </div>
                </div>
                <button type="button" class="btn-close shadow-none flex-shrink-0" data-bs-dismiss="modal" aria-label="Tutup"></button>
            </div>

            <div class="modal-body">
                <!-- Section 1: Perangkat & Lokasi -->
                <div class="cp-sla-section-label">
                    <i class="bi bi-broadcast"></i>
                    <span>Perangkat &amp; Lokasi Site</span>
                </div>

                <div class="row g-3">
                    <div class="col-md-7">
                        <label class="form-label" for="kontrakSlaKategori">Kategori Gangguan / SLA <span class="text-danger">*</span></label>
                        <select name="kategori_gangguan" id="kontrakSlaKategori" class="form-select" required>
                            @foreach($slaKategoriList as $kat => $defPrio)
                                <option value="{{ $kat }}">{{ $kat }} ({{ $defPrio }})</option>
                            @endforeach
                        </select>
                    </div>

                    <div class="col-md-5">
                        <label class="form-label" for="kontrakSlaSite">Lokasi Site</label>
                        <input type="text" name="lokasi_site" id="kontrakSlaSite" class="form-control" value="{{ $requestData->lokasi_site ?: 'Site Operasional' }}" placeholder="Contoh: Site Bekasi">
                    </div>

                    <div class="col-md-9">
                        <label class="form-label" for="kontrakSlaUnit">Perangkat Terdampak</label>
                        <select name="id_unit" id="kontrakSlaUnit" class="form-select">
                            <option value="">-- Pilih Perangkat (Opsional) --</option>
                            @foreach($requestData->items as $it)
                                @if($it->id_unit)
                                    <option value="{{ $it->id_unit }}">{{ $it->nama_unit_snapshot }} ({{ $it->jumlah }} unit)</option>
                                @endif
                            @endforeach
                        </select>
                    </div>

                    <div class="col-md-3">
                        <label class="form-label" for="kontrakSlaJumlah">Jumlah Unit</label>
                        <input type="number" name="jumlah_unit_terdampak" id="kontrakSlaJumlah" class="form-control text-center fw-semibold" value="1" min="1">
                    </div>
                </div>

                <hr class="cp-sla-divider">

                <!-- Section 2: Detail Kendala -->
                <div class="cp-sla-section-label">
                    <i class="bi bi-clipboard2-pulse-fill"></i>
                    <span>Detail Kendala &amp; Kronologi</span>
                </div>

                <div class="mb-3">
                    <label class="form-label" for="kontrakSlaJudul">Ringkasan Kendala <span class="text-danger">*</span></label>
                    <input type="text" name="judul" id="kontrakSlaJudul" class="form-control" required maxlength="160" placeholder="Contoh: Radio HT tidak bisa transmit pada channel 3">
                </div>

                <div class="mb-3">
                    <label class="form-label" for="kontrakSlaDeskripsi">Detail Kronologi &amp; Kondisi Perangkat <span class="text-danger">*</span></label>
                    <textarea name="deskripsi" id="kontrakSlaDeskripsi" class="form-control" rows="3" required placeholder="Jelaskan kendala di site, nomor seri (jika ada), dan waktu kejadian..."></textarea>
                </div>

                <label class="cp-sla-toggle-card" for="kontrakButuhTukar">
                    <div class="d-flex align-items-center gap-3 min-w-0">
                        <span class="rounded-3 d-inline-flex align-items-center justify-content-center flex-shrink-0" style="width: 34px; height: 34px; background-color: #eff6ff; color: #2563eb; font-size: 0.95rem;">
                            <i class="bi bi-arrow-left-right"></i>
                        </span>
                        <div class="min-w-0">
                            <div class="fw-semibold text-dark" style="font-size: 0.82rem;">Ajukan Klaim Garansi Tukar Unit 1&times;24 Jam</div>
                            <div class="text-body-secondary" style="font-size: 0.73rem;">Aktifkan jika perangkat mati total atau perlu penggantian unit cadangan.</div>
                        </div>
                    </div>
                    <div class="form-check form-switch m-0 flex-shrink-0">
                        <input class="form-check-input" type="checkbox" name="butuh_tukar_unit" value="1" id="kontrakButuhTukar" style="width: 2.6rem; height: 1.35rem; cursor: pointer;">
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
    const serverProyekSuggestedTrf = @json($autoTrfCode ?? '');

    function buildProyekAutoTrf() {
        const now = new Date();
        const ymd = now.getFullYear().toString()
            + String(now.getMonth() + 1).padStart(2, '0')
            + String(now.getDate()).padStart(2, '0');
        return `TRF-${ymd}-${Math.floor(1000 + Math.random() * 9000)}`;
    }

    function regenerateProyekTrf() {
        const el = document.getElementById('proyekInputRefTrf');
        if (el) el.value = buildProyekAutoTrf();
    }

    function openModalBayarProyek(idPembayaran, noInv, periode, sisaNominal, namaPengirim) {
        const form = document.getElementById('formBayarProyek');
        form.action = `/pelanggan/angsuran/${idPembayaran}/bayar`;
        document.getElementById('proyekModalNoInv').textContent = noInv;
        document.getElementById('proyekInputNominal').value = Math.round(sisaNominal);
        document.getElementById('proyekInputPengirim').value = namaPengirim;
        const trfInput = document.getElementById('proyekInputRefTrf');
        if (trfInput) {
            trfInput.value = serverProyekSuggestedTrf || buildProyekAutoTrf();
        }
        new bootstrap.Modal(document.getElementById('modalBayarProyek')).show();
    }

    function clientAddendumUnitChanged() {
        const sel = document.getElementById('clientSelectAddUnit');
        const opt = sel ? sel.options[sel.selectedIndex] : null;
        const harga = opt ? parseFloat(opt.dataset.harga || 0) : 0;
        const qty = parseInt(document.getElementById('clientInputAddQty').value) || 0;

        if (harga > 0) {
            document.getElementById('clientInputAddBiaya').value = harga * Math.max(1, qty);
        }
    }

    function clientRecalcAddendumTotal() {
        clientAddendumUnitChanged();
    }
</script>
@endpush
