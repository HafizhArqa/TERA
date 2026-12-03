<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Contract Expenditure &amp; Revenue Report (PDF) - {{ $reportNo }}</title>
    <link rel="icon" type="image/png" href="{{ asset('images/tera-favicon.png') }}">
    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
    <link href="https://fonts.googleapis.com/css2?family=Inter:wght@400;500;600;700;800&display=swap" rel="stylesheet">
    @include('admin.laporan.partials.pdf-corporate-styles')
</head>
<body>
    @php
        $logoNavyUrl    = asset('images/tera-logo-navy.png') . '?v=' . (file_exists(public_path('images/tera-logo-navy.png')) ? filemtime(public_path('images/tera-logo-navy.png')) : 1);
        $utelLogoUrl    = asset('images/utel-logo.png') . '?v=' . (file_exists(public_path('images/utel-logo.png')) ? filemtime(public_path('images/utel-logo.png')) : 1);
        $companyHotline = config('tera.company_phone', '+62 815-9507-569');
        $companyEmail1  = config('tera.company_email', 'pt.utama@ymail.com');
        $companyEmail2  = config('tera.company_email_alt', 'info@utel.co.id');
        $todayStr       = now()->format('d/m/Y');
        $todayDash      = now()->format('d-M-y');
        $totalPages     = !empty($scheduleItems) ? 2 : 1;
        $minRows        = max(8, $printInvoices->count());
        $emptyPadRows   = max(0, $minRows - $printInvoices->count());
    @endphp

    <!-- Screen-Only Action Bar (Tombol Kembali di Pojok Kiri) -->
    <div class="pdf-screen-toolbar">
        <div class="pdf-toolbar-left">
            <a href="{{ route('admin.laporan-pendapatan.index', request()->except('kontrak_id')) }}" class="pdf-btn pdf-btn-outline" style="flex-shrink: 0;">
                &larr; Kembali
            </a>
            <div class="pdf-toolbar-brand">
                <span class="pdf-toolbar-logo-bg">
                    <img src="{{ $logoNavyUrl }}" alt="TERA">
                </span>
                <div>
                    <div class="pdf-toolbar-title">Pratinjau Cetak PDF — Contract Expenditure &amp; Revenue Report</div>
                    <div class="pdf-toolbar-sub">{{ $reportNo }} &bull; PT. Utama Telekomindo (U-TEL)</div>
                </div>
            </div>
        </div>
        <div class="pdf-toolbar-actions">
            <form method="GET" action="{{ route('admin.laporan-pendapatan.cetak-pdf') }}" class="pdf-toolbar-filter-form">
                @if($searchTransaksi !== '')
                    <input type="hidden" name="search_transaksi" value="{{ $searchTransaksi }}">
                @endif
                <select name="periode_mode" class="pdf-toolbar-select" onchange="this.form.submit()" aria-label="Mode Periode">
                    <option value="semua" {{ ($periodeMode ?? 'semua') === 'semua' ? 'selected' : '' }}>Semua Periode</option>
                    <option value="bulanan" {{ ($periodeMode ?? '') === 'bulanan' ? 'selected' : '' }}>Laporan Per Bulan</option>
                    <option value="tahunan" {{ ($periodeMode ?? '') === 'tahunan' ? 'selected' : '' }}>Laporan Per Tahun</option>
                </select>
                @if(($periodeMode ?? 'semua') === 'bulanan')
                    <select name="bulan" class="pdf-toolbar-select" onchange="this.form.submit()" aria-label="Pilih Bulan">
                        @foreach($bulanNamaList ?? [] as $bKey => $bLbl)
                            <option value="{{ $bKey }}" {{ (int) ($selectedBulan ?? now()->month) === (int) $bKey ? 'selected' : '' }}>{{ $bLbl }}</option>
                        @endforeach
                    </select>
                @endif
                @if(in_array($periodeMode ?? 'semua', ['bulanan', 'tahunan'], true))
                    <select name="tahun" class="pdf-toolbar-select" onchange="this.form.submit()" aria-label="Pilih Tahun">
                        @foreach($daftarTahun ?? [now()->year] as $th)
                            <option value="{{ $th }}" {{ (int) ($selectedTahun ?? now()->year) === (int) $th ? 'selected' : '' }}>{{ $th }}</option>
                        @endforeach
                    </select>
                @endif
                <select name="pelanggan_id" class="pdf-toolbar-select" onchange="this.form.submit()" aria-label="Cakupan Klien">
                    <option value="">Keseluruhan (Semua Klien)</option>
                    @foreach($daftarPelanggan ?? [] as $dp)
                        <option value="{{ $dp->id_pelanggan }}" {{ ($selectedPelanggan && $selectedPelanggan->id_pelanggan === $dp->id_pelanggan) ? 'selected' : '' }}>
                            Per Klien: {{ $dp->nama_perusahaan }}
                        </option>
                    @endforeach
                </select>
                <select name="kontrak_id" class="pdf-toolbar-select" onchange="this.form.submit()" aria-label="Pilih Kontrak">
                    <option value="">Semua Kontrak</option>
                    @foreach($daftarKontrak as $dk)
                        <option value="{{ $dk->id_kontrak }}" {{ ($selectedKontrak && $selectedKontrak->id_kontrak === $dk->id_kontrak) ? 'selected' : '' }}>
                            {{ $dk->nomor_kontrak }} — {{ $dk->pelanggan->nama_perusahaan ?? 'Mitra' }}
                        </option>
                    @endforeach
                </select>
            </form>
            <button type="button" class="pdf-btn pdf-btn-primary" onclick="window.print()">
                Cetak / Simpan PDF
            </button>
        </div>
    </div>

    <!-- ════════════════════════════════════════════════════════════════
         HALAMAN 1: CONTRACT EXPENDITURE REPORT (EXACT IMAGE 4 LAYOUT)
         ════════════════════════════════════════════════════════════════ -->
    <div class="pdf-sheet">
        <!-- Controlled Copy Stamp (Official U-tel Logo) + New TERA Brand -->
        <div class="utel-top-row">
            <div class="utel-stamp-box">
                <img src="{{ $utelLogoUrl }}" alt="U-tel" class="utel-stamp-utel-img">
                <span class="utel-stamp-text">SALINAN TERKENDALI</span>
            </div>
            <div class="utel-right-brand">
                <div class="utel-right-brand-text">
                    <div class="utel-right-brand-title">PT. UTAMA TELEKOMINDO</div>
                    <div class="utel-right-brand-sub">Hotline: {{ $companyHotline }} &bull; {{ $companyEmail1 }} / {{ $companyEmail2 }}</div>
                </div>
                <img src="{{ $logoNavyUrl }}" alt="TERA">
            </div>
        </div>

        <!-- Centered Uppercase Report Title -->
        <div class="utel-doc-title-wrap">
            <h1 class="utel-doc-title">CONTRACT EXPENDITURE REPORT</h1>
            <div class="utel-doc-subtitle">LAPORAN PENDAPATAN, ANGSURAN &amp; REALISASI TAGIHAN KONTRAK</div>
        </div>

        <!-- Agreement Metadata Block (Exact Image 4 Top-Left Format) -->
        <table class="utel-meta-table">
            <tr>
                <td class="utel-meta-label">AGREEMENT NO</td>
                <td class="utel-meta-colon">:</td>
                <td class="utel-meta-value">{{ $reportNo }}</td>
            </tr>
            <tr>
                <td class="utel-meta-label">AGREEMENT TITLE</td>
                <td class="utel-meta-colon">:</td>
                <td class="utel-meta-value">
                    {{ $selectedKontrak ? strtoupper($selectedKontrak->judul_proyek ?: 'RADIO COMMUNICATION EQUIPMENT RENTAL') : 'REKAPITULASI PENDAPATAN & ANGSURAN SEWA PERANGKAT TELEKOMUNIKASI' }}
                </td>
            </tr>
            <tr>
                <td class="utel-meta-label">CLIENT / COMPANY</td>
                <td class="utel-meta-colon">:</td>
                <td class="utel-meta-value">{{ $selectedPelanggan?->nama_perusahaan ?? ($selectedKontrak?->pelanggan?->nama_perusahaan ?? 'SELURUH MITRA KORPORAT B2B (TERPISAH PER KLIEN)') }}</td>
            </tr>
            <tr>
                <td class="utel-meta-label">REPORT PERIOD</td>
                <td class="utel-meta-colon">:</td>
                <td class="utel-meta-value">{{ strtoupper($periodeLabel ?? 'SEMUA PERIODE') }} &bull; {{ strtoupper($scopeLabel ?? 'KESELURUHAN') }}</td>
            </tr>
            <tr>
                <td class="utel-meta-label">CONTRACTOR</td>
                <td class="utel-meta-colon">:</td>
                <td class="utel-meta-value">PT. UTAMA TELEKOMINDO</td>
            </tr>
        </table>

        <!-- Rekapitulasi Pemasukan Dipisah per Klien -->
        @if(!empty($incomeSummary['clients']))
            <table class="utel-grid-table" style="margin-bottom: 10px;">
                <thead>
                    <tr>
                        <th style="width: 36px;">NO</th>
                        <th>KLIEN / PERUSAHAAN MITRA</th>
                        <th style="width: 82px;">INVOICE MASUK</th>
                        <th style="width: 96px;">DPP (Rp)</th>
                        <th style="width: 84px;">PPN 11%</th>
                        <th style="width: 84px;">PPh 23 (2%)</th>
                        <th style="width: 112px;">PEMASUKAN KLIEN</th>
                    </tr>
                </thead>
                <tbody>
                    @foreach($incomeSummary['clients'] as $cIdx => $cRow)
                        <tr>
                            <td class="utel-center">{{ $cIdx + 1 }}</td>
                            <td class="utel-bold">{{ $cRow['nama_perusahaan'] }}</td>
                            <td class="utel-center">{{ $cRow['jumlah_lunas'] }} / {{ $cRow['jumlah_invoice'] }}</td>
                            <td class="utel-num">{{ number_format($cRow['total_dpp'], 0, ',', '.') }}</td>
                            <td class="utel-num">+{{ number_format($cRow['total_ppn'], 0, ',', '.') }}</td>
                            <td class="utel-num">-{{ number_format($cRow['total_pph23'], 0, ',', '.') }}</td>
                            <td class="utel-num utel-bold">{{ number_format($cRow['total_pemasukan'], 0, ',', '.') }}</td>
                        </tr>
                    @endforeach
                    <tr class="utel-total-row">
                        <td colspan="3">GRAND TOTAL PEMASUKAN ({{ strtoupper($periodeLabel ?? 'SEMUA PERIODE') }})</td>
                        <td class="utel-num">{{ number_format((float) ($incomeSummary['grand_total_dpp'] ?? 0), 0, ',', '.') }}</td>
                        <td class="utel-num">+{{ number_format((float) ($incomeSummary['grand_total_ppn'] ?? 0), 0, ',', '.') }}</td>
                        <td class="utel-num">-{{ number_format((float) ($incomeSummary['grand_total_pph23'] ?? 0), 0, ',', '.') }}</td>
                        <td class="utel-num">{{ number_format((float) ($incomeSummary['grand_total_pemasukan'] ?? 0), 0, ',', '.') }}</td>
                    </tr>
                </tbody>
            </table>
        @endif

        @if(($periodeMode ?? 'semua') === 'tahunan' && !empty($incomeSummary['monthly']))
            <table class="utel-grid-table" style="margin-bottom: 10px;">
                <thead>
                    <tr>
                        <th colspan="4">REKAP PEMASUKAN PER BULAN — TAHUN {{ $selectedTahun ?? now()->year }}</th>
                    </tr>
                    <tr>
                        <th>BULAN</th>
                        <th style="width: 100px;">JUMLAH INVOICE</th>
                        <th style="width: 130px;">TOTAL TAGIHAN (Rp)</th>
                        <th style="width: 130px;">PEMASUKAN LUNAS (Rp)</th>
                    </tr>
                </thead>
                <tbody>
                    @foreach($incomeSummary['monthly'] as $mRow)
                        <tr>
                            <td>{{ $mRow['nama_bulan'] }} {{ $selectedTahun ?? now()->year }}</td>
                            <td class="utel-center">{{ $mRow['jumlah_lunas'] }} / {{ $mRow['jumlah_invoice'] }}</td>
                            <td class="utel-num">{{ number_format($mRow['total_tagihan'], 0, ',', '.') }}</td>
                            <td class="utel-num utel-bold">{{ number_format($mRow['total_pemasukan'], 0, ',', '.') }}</td>
                        </tr>
                    @endforeach
                </tbody>
            </table>
        @endif

        <!-- Framed Contract Expenditure Grid (Exact Image 4 Top Summary + Invoice Table + Totals) -->
        <table class="utel-grid-table">
            <!-- Top Framed Contract Info Rows -->
            <tr class="utel-info-strip">
                <td colspan="4" style="border-bottom: none;">DATE OF REPORT :</td>
                <td colspan="2" class="utel-center">{{ $todayDash }}</td>
            </tr>
            <tr class="utel-info-strip">
                <td colspan="4" style="border-top: none; border-bottom: none;">EFFECTIVE DATE :</td>
                <td colspan="2" class="utel-center" style="border-bottom: none;">{{ $effectiveDate ? $effectiveDate->format('d-M-y') : '-' }}</td>
            </tr>
            <tr class="utel-info-strip">
                <td colspan="4" style="border-top: none; border-bottom: none;">ESTIMATED TOTAL CONTRACT VALUE :</td>
                <td colspan="2" class="utel-num" style="border-top: none; border-bottom: none;">{{ number_format($totalContractValue, 0, ',', '.') }}</td>
            </tr>
            <tr class="utel-info-strip">
                <td colspan="4" style="border-top: none;">EXPIRATION DATE :</td>
                <td colspan="2" class="utel-center" style="border-top: none;">{{ $expirationDate ? $expirationDate->format('d-M-y') : '-' }}</td>
            </tr>

            <!-- Main Column Headers -->
            <thead>
                <tr>
                    <th style="width: 44px;">ITEM<br>NO</th>
                    <th style="width: 145px;">MONTH / PERIOD</th>
                    <th style="width: 96px;">INVOICE DATE</th>
                    <th style="width: 130px;">INVOICE NO</th>
                    <th>CLIENT &amp; STATUS</th>
                    <th style="width: 112px;">TOTAL INVOICE VALUE</th>
                </tr>
            </thead>
            <tbody>
                <!-- Contract Commitment Header Row (Matching Image 4 "Total Kontrak ... 540.000.000") -->
                <tr>
                    <td></td>
                    <td></td>
                    <td></td>
                    <td colspan="2" class="utel-bold">
                        Total Kontrak
                        @if($effectiveDate && $expirationDate)
                            {{ $effectiveDate->translatedFormat('M Y') }} s/d {{ $expirationDate->translatedFormat('M Y') }}
                        @else
                            Berjalan
                        @endif
                    </td>
                    <td class="utel-num utel-bold">{{ number_format($totalContractValue, 0, ',', '.') }}</td>
                </tr>

                <!-- Real Invoices Rows (Dikelompokkan per Klien dengan Subtotal Pemasukan Terpisah) -->
                @php $pdfRowNo = 1; @endphp
                @forelse($incomeSummary['clients'] ?? [] as $cGroup)
                    @foreach($cGroup['invoices'] as $inv)
                        @php
                            $invDate = $inv->tgl_bayar
                                ? $inv->tgl_bayar->translatedFormat('d F Y')
                                : ($inv->tgl_jatuh_tempo
                                    ? $inv->tgl_jatuh_tempo->translatedFormat('d F Y')
                                    : ($inv->created_at ? $inv->created_at->translatedFormat('d F Y') : '-'));
                            $taxBadges = [];
                            if ((float) ($inv->ppn_persen ?? 0) > 0) $taxBadges[] = '+PPN 11%';
                            if ((float) ($inv->pph23_persen ?? 0) > 0) $taxBadges[] = '-PPh23 2%';
                            $taxText = !empty($taxBadges) ? ' (' . implode(', ', $taxBadges) . ')' : '';
                        @endphp
                        <tr>
                            <td class="utel-center">{{ $pdfRowNo++ }}</td>
                            <td>{{ $inv->periode_tagihan ?: ($inv->tipe ?: 'Tagihan Sewa') }}</td>
                            <td class="utel-center">{{ $invDate }}</td>
                            <td style="font-family: monospace; font-size: 7.8pt;">{{ $inv->nomor_invoice }}</td>
                            <td>
                                <span>{{ $cGroup['nama_perusahaan'] }}</span>
                                <span class="utel-muted"> &bull; [{{ strtoupper($inv->status_bayar) }}]{{ $taxText }}</span>
                            </td>
                            <td class="utel-num">{{ number_format((float) $inv->total_tagihan, 0, ',', '.') }}</td>
                        </tr>
                    @endforeach
                    <tr style="background: #f8fafc;">
                        <td colspan="5" class="utel-bold" style="font-size: 8pt;">
                            Subtotal Pemasukan — {{ $cGroup['nama_perusahaan'] }} ({{ $cGroup['jumlah_lunas'] }} Lunas / {{ $cGroup['jumlah_invoice'] }} Invoice)
                        </td>
                        <td class="utel-num utel-bold">{{ number_format((float) $cGroup['total_pemasukan'], 0, ',', '.') }}</td>
                    </tr>
                @empty
                    <tr>
                        <td colspan="6" class="utel-center" style="padding: 12px;">Belum ada faktur invoice yang sesuai filter.</td>
                    </tr>
                @endforelse

                <!-- Balanced Formal Blank Grid Padding Rows (Exact Spreadsheet Document Look) -->
                @for($i = 0; $i < $emptyPadRows; $i++)
                    <tr class="utel-empty-row">
                        <td>&nbsp;</td>
                        <td></td>
                        <td></td>
                        <td></td>
                        <td></td>
                        <td></td>
                    </tr>
                @endfor

                <!-- Exact Bottom Summary Total Rows (Image 4 Style) -->
                <tr class="utel-total-row">
                    <td colspan="5">TOTAL INVOICE VALUE TO DATE (LUNAS) : {{ $todayStr }}</td>
                    <td class="utel-num">{{ number_format($totalInvoiceToDate, 0, ',', '.') }}</td>
                </tr>
                <tr class="utel-total-row">
                    <td colspan="5">TOTAL CONTRACT VALUE :</td>
                    <td class="utel-num">{{ number_format($totalContractValue, 0, ',', '.') }}</td>
                </tr>
                <tr class="utel-total-row">
                    <td colspan="5">REMAINING CONTRACT VALUE :</td>
                    <td class="utel-num">{{ number_format($remainingValue, 0, ',', '.') }}</td>
                </tr>
            </tbody>
        </table>

        <!-- Framed Bottom Remarks + Reported By Contractor Box (Exact Image 4 Layout) -->
        <table class="utel-sign-table">
            <tr>
                <td style="width: 64%;" rowspan="4">
                    <div class="utel-bold" style="margin-bottom: 4px;">REMARKS :</div>
                    <div style="font-size: 8pt; line-height: 1.45; color: #1e293b;">
                        Total seluruh tagihan terbit pada filter ini: <strong>Rp {{ number_format($totalBilledValue, 0, ',', '.') }}</strong> ({{ $printInvoices->count() }} faktur).<br>
                        @if($statusTransaksi !== '' && $statusTransaksi !== 'Semua')
                            Filter Status Aktif: <strong>{{ $statusTransaksi }}</strong>.<br>
                        @endif
                        @if($selectedKontrak && (float) ($selectedKontrak->potongan_sla_nominal ?? 0) > 0)
                            Potongan Penalti SLA tercatat: <strong>Rp {{ number_format((float) $selectedKontrak->potongan_sla_nominal, 0, ',', '.') }}</strong> (SLA Aktual: {{ number_format((float) ($selectedKontrak->sla_persen_aktual ?? 100), 1) }}%).<br>
                        @endif
                        Dicetak resmi melalui sistem TERA PT. Utama Telekomindo pada {{ now()->format('d/m/Y H:i') }} WIB &bull; Hotline: {{ $companyHotline }} &bull; Email: {{ $companyEmail1 }} / {{ $companyEmail2 }}.
                    </div>
                </td>
                <td style="width: 36%;" class="utel-bold">
                    REPORTED BY<br>CONTRACTOR
                </td>
            </tr>
            <tr>
                <td class="utel-sign-space"></td>
            </tr>
            <tr>
                <td><span class="utel-bold">NAME</span> &nbsp;&nbsp;: {{ strtoupper($adminName) }}</td>
            </tr>
            <tr>
                <td>
                    <div><span class="utel-bold">TITLE</span> &nbsp;&nbsp;: Administrasi</div>
                    <div><span class="utel-bold">DATE</span> &nbsp;&nbsp;&nbsp;: {{ $todayStr }}</div>
                </td>
            </tr>
        </table>

        <!-- Page Footer + Initial Box -->
        <div class="utel-doc-footer">
            <div>Doc No. {{ $reportNo }}</div>
            <div>Page 1 of {{ $totalPages }}</div>
            <div class="utel-initial-wrap">
                <div class="utel-initial-label">Initial</div>
                <table class="utel-initial-box">
                    <tr>
                        <th>Contractor</th>
                        <th>Company</th>
                    </tr>
                    <tr>
                        <td></td>
                        <td></td>
                    </tr>
                </table>
            </div>
        </div>
    </div>

    <!-- ════════════════════════════════════════════════════════════════
         HALAMAN 2 (OPSIONAL / OTOMATIS): EXHIBIT C — SCHEDULE OF RATES AND COMPENSATION (EXACT IMAGE 5)
         ════════════════════════════════════════════════════════════════ -->
    @if(!empty($scheduleItems))
        <div class="pdf-sheet">
            <div class="utel-top-row">
                <div class="utel-stamp-box">
                    <img src="{{ $utelLogoUrl }}" alt="U-tel" class="utel-stamp-utel-img">
                    <span class="utel-stamp-text">SALINAN TERKENDALI</span>
                </div>
                <div class="utel-right-brand">
                    <div class="utel-right-brand-text">
                        <div class="utel-right-brand-title">PT. UTAMA TELEKOMINDO</div>
                        <div class="utel-right-brand-sub">{{ $reportNo }} &bull; {{ $companyHotline }}</div>
                    </div>
                    <img src="{{ $logoNavyUrl }}" alt="TERA">
                </div>
            </div>

            <div class="utel-doc-title-wrap">
                <div class="utel-doc-kicker">EXHIBIT C</div>
                <h2 class="utel-doc-title">SCHEDULE OF RATES AND COMPENSATION</h2>
                <div class="utel-doc-subtitle">
                    {{ $selectedKontrak ? ($selectedKontrak->pelanggan->nama_perusahaan ?? 'Mitra Kontrak') . ' — ' . ($selectedKontrak->judul_proyek ?: 'Sewa Perangkat Radio') : 'Rekapitulasi Komposisi Nilai Kontrak per Kategori Perangkat' }}
                </div>
            </div>

            <table class="utel-grid-table">
                <thead>
                    <tr>
                        <th style="width: 34px;" rowspan="2">NO</th>
                        <th>DESCRIPTION</th>
                        <th style="width: 46px;">QTY</th>
                        <th style="width: 46px;">UoM</th>
                        <th style="width: 62px;">Period<br>(MONTH)</th>
                        <th style="width: 102px;">Unit Rate<br>(IDR)</th>
                        <th style="width: 112px;">Total<br>(IDR)</th>
                    </tr>
                    <tr class="utel-subhead-row">
                        <th>QUOTATION / CONTRACT SCHEDULE</th>
                        <th>a</th>
                        <th>b</th>
                        <th>c</th>
                        <th>d</th>
                        <th>e = a &times; c &times; d</th>
                    </tr>
                </thead>
                <tbody>
                    @php $grandScheduleTotal = 0; @endphp
                    @foreach($scheduleItems as $sIdx => $si)
                        @php $grandScheduleTotal += (float) $si['total']; @endphp
                        <tr>
                            <td class="utel-center">{{ $sIdx + 1 }}</td>
                            <td>
                                <div class="utel-bold">{{ $si['description'] }}</div>
                                @if(!empty($si['sub_info']))
                                    <div class="utel-muted">{{ $si['sub_info'] }}</div>
                                @endif
                            </td>
                            <td class="utel-center">{{ number_format($si['qty'], 0, ',', '.') }}</td>
                            <td class="utel-center">{{ $si['uom'] }}</td>
                            <td class="utel-center">{{ $si['period'] }}</td>
                            <td>
                                <div class="utel-idr-cell">
                                    <span>Rp</span>
                                    <span>{{ number_format($si['unit_rate'], 0, ',', '.') }}</span>
                                </div>
                            </td>
                            <td>
                                <div class="utel-idr-cell">
                                    <span>Rp</span>
                                    <span>{{ number_format($si['total'], 0, ',', '.') }}</span>
                                </div>
                            </td>
                        </tr>
                    @endforeach
                    <tr class="utel-total-row">
                        <td colspan="6" style="text-align: right;">Total Price (IDR)</td>
                        <td>
                            <div class="utel-idr-cell">
                                <span>Rp</span>
                                <span>{{ number_format($grandScheduleTotal, 0, ',', '.') }}</span>
                            </div>
                        </td>
                    </tr>
                </tbody>
            </table>

            <div style="margin-top: 12px; font-size: 8.6pt;">
                <strong>Point of Delivery / Work Location :</strong>
                {{ $selectedKontrak?->lokasi_site ?: 'Seluruh Site Operasional Mitra PT. Utama Telekomindo' }}
            </div>

            <!-- Dual Corporate Approval Signature Block (Ala Image 2 Signature Page) -->
            <div style="margin-top: 28px; display: flex; justify-content: space-between; gap: 32px; font-size: 8.4pt;">
                <div style="flex: 1; text-align: center;">
                    <div class="utel-bold" style="text-decoration: underline;">
                        {{ strtoupper($selectedKontrak?->pelanggan?->nama_perusahaan ?? 'MITRA PELANGGAN / COMPANY') }}
                    </div>
                    <div class="utel-bold" style="margin-bottom: 52px;">(PERUSAHAAN / COMPANY)</div>
                    <div style="border-top: 1px solid #000; padding-top: 4px; text-align: left;">
                        <div>Oleh/By &nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;: {{ $selectedKontrak?->pelanggan?->pic_nama ?? '_______________________' }}</div>
                        <div>Jabatan/Title : PIC / Perwakilan Perusahaan</div>
                    </div>
                </div>
                <div style="flex: 1; text-align: center;">
                    <div class="utel-bold" style="text-decoration: underline;">PT. UTAMA TELEKOMINDO</div>
                    <div class="utel-bold" style="margin-bottom: 52px;">(KONTRAKTOR / CONTRACTOR)</div>
                    <div style="border-top: 1px solid #000; padding-top: 4px; text-align: left;">
                        <div>Oleh/By &nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;: {{ $adminName }}</div>
                        <div>Jabatan/Title : Administrasi / Finance</div>
                    </div>
                </div>
            </div>

            <div class="utel-doc-footer">
                <div>Doc No. {{ $reportNo }}</div>
                <div>Page 2 of {{ $totalPages }}</div>
                <div class="utel-initial-wrap">
                    <div class="utel-initial-label">Initial</div>
                    <table class="utel-initial-box">
                        <tr>
                            <th>Contractor</th>
                            <th>Company</th>
                        </tr>
                        <tr>
                            <td></td>
                            <td></td>
                        </tr>
                    </table>
                </div>
            </div>
        </div>
    @endif
</body>
</html>

