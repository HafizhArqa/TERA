<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Laporan Penyewaan Unit (PDF) - {{ $reportNo }}</title>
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
        $todayLong      = now()->translatedFormat('d M Y');
    @endphp

    <!-- Screen-Only Action Bar (Tombol Kembali di Pojok Kiri + Filter Penyewaan) -->
    <div class="pdf-screen-toolbar">
        <div class="pdf-toolbar-left">
            <a href="{{ route('admin.laporan-penyewaan.index', request()->query()) }}" class="pdf-btn pdf-btn-outline" style="flex-shrink: 0;">
                &larr; Kembali
            </a>
            <div class="pdf-toolbar-brand">
                <span class="pdf-toolbar-logo-bg">
                    <img src="{{ $logoNavyUrl }}" alt="TERA">
                </span>
                <div>
                    <div class="pdf-toolbar-title">Pratinjau Cetak PDF — Laporan Penyewaan &amp; Daftar Tarif Unit</div>
                    <div class="pdf-toolbar-sub">{{ $reportNo }} &bull; PT. Utama Telekomindo (U-TEL)</div>
                </div>
            </div>
        </div>
        <div class="pdf-toolbar-actions">
            <form method="GET" action="{{ route('admin.laporan-penyewaan.cetak-pdf') }}" class="pdf-toolbar-filter-form">
                @if($searchUnit !== '')
                    <input type="hidden" name="search_unit" value="{{ $searchUnit }}">
                @endif
                <select name="periode_mode" class="pdf-toolbar-select" onchange="this.form.submit()" aria-label="Periode Laporan">
                    <option value="semua" {{ ($periodeMode ?? 'semua') === 'semua' ? 'selected' : '' }}>Semua Periode</option>
                    <option value="bulanan" {{ ($periodeMode ?? '') === 'bulanan' ? 'selected' : '' }}>Per Bulan</option>
                    <option value="tahunan" {{ ($periodeMode ?? '') === 'tahunan' ? 'selected' : '' }}>Per Tahun</option>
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
                <select name="kategori_unit" class="pdf-toolbar-select" onchange="this.form.submit()" aria-label="Kategori">
                    @foreach(['Semua' => 'Semua Kategori', 'Radio HT' => 'Radio HT', 'Repeater' => 'Repeater', 'Radio Base' => 'Radio Base', 'Radio HF SSB' => 'Radio HF SSB'] as $kV => $kL)
                        <option value="{{ $kV }}" {{ ($kategoriUnit ?? 'Semua') === $kV ? 'selected' : '' }}>{{ $kL }}</option>
                    @endforeach
                </select>
                <select name="status_unit_filter" class="pdf-toolbar-select" onchange="this.form.submit()" aria-label="Status Unit">
                    @foreach(['Semua' => 'Semua Status', 'Disewa' => 'Disewa', 'Tersedia' => 'Tersedia'] as $sV => $sL)
                        <option value="{{ $sV }}" {{ ($statusUnitFilter ?? 'Semua') === $sV ? 'selected' : '' }}>{{ $sL }}</option>
                    @endforeach
                </select>
            </form>
            <button type="button" class="pdf-btn pdf-btn-primary" onclick="window.print()">
                Cetak / Simpan PDF
            </button>
        </div>
    </div>

    <!-- ════════════════════════════════════════════════════════════════
         HALAMAN 1: SCHEDULE OF RENTAL RATES & FLEET INVENTORY (ALA EXHIBIT C + DAFTAR HARGA UTEL)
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

        <!-- Formal Document Title -->
        <div class="utel-doc-title-wrap">
            <div class="utel-doc-kicker">EXHIBIT — SCHEDULE OF RENTAL RATES &amp; FLEET UTILIZATION</div>
            <h1 class="utel-doc-title">LAPORAN PENYEWAAN &amp; DAFTAR TARIF PERANGKAT</h1>
            <div class="utel-doc-subtitle">Rekapitulasi Inventaris Radio Komunikasi, Tarif Sewa Bulanan, dan Utilisasi Armada B2B</div>
        </div>

        <!-- Metadata Block -->
        <table class="utel-meta-table">
            <tr>
                <td class="utel-meta-label">REPORT NO</td>
                <td class="utel-meta-colon">:</td>
                <td class="utel-meta-value">{{ $reportNo }}</td>
                <td class="utel-meta-label" style="width: 145px;">DATE OF REPORT</td>
                <td class="utel-meta-colon">:</td>
                <td class="utel-meta-value">{{ $todayLong }}</td>
            </tr>
            <tr>
                <td class="utel-meta-label">CONTRACTOR / PROVIDER</td>
                <td class="utel-meta-colon">:</td>
                <td class="utel-meta-value">PT. UTAMA TELEKOMINDO (U-TEL)</td>
                <td class="utel-meta-label">FLEET UTILIZATION</td>
                <td class="utel-meta-colon">:</td>
                <td class="utel-meta-value">{{ $tingkatUtilisasi }}% ({{ $unitDisewa }} / {{ $totalUnit }} Unit)</td>
            </tr>
            <tr>
                <td class="utel-meta-label">FILTER SCOPE</td>
                <td class="utel-meta-colon">:</td>
                <td class="utel-meta-value">
                    Periode: {{ $periodeLabel ?? 'Semua Periode' }} &bull; Klien: {{ $selectedPelanggan?->nama_perusahaan ?? 'Keseluruhan' }} &bull; Kategori: {{ $kategoriUnit ?: 'Semua' }} &bull; Status: {{ $statusUnitFilter ?: 'Semua' }}
                    @if($searchUnit !== '') &bull; Kata Kunci: "{{ $searchUnit }}" @endif
                </td>
                <td class="utel-meta-label">ACTIVE CONTRACTS</td>
                <td class="utel-meta-colon">:</td>
                <td class="utel-meta-value">{{ $totalKontrakAktif }} Kontrak Aktif</td>
            </tr>
        </table>

        <!-- TABLE 1: Daftar Harga & Performa Unit (Ala Image 1 + Image 5) -->
        <div class="utel-section-label">A. DAFTAR PERANGKAT, TARIF SEWA &amp; UTILISASI INVENTARIS</div>
        <table class="utel-grid-table">
            <thead>
                <tr>
                    <th style="width: 30px;">NO</th>
                    <th style="width: 82px;">KATEGORI</th>
                    <th>NAMA PERANGKAT / DESCRIPTION</th>
                    <th style="width: 72px;">MEREK</th>
                    <th style="width: 92px;">TYPE / KODE</th>
                    <th style="width: 44px;">QTY TOTAL</th>
                    <th style="width: 44px;">DISEWA</th>
                    <th style="width: 95px;">HARGA SEWA / BLN (IDR)</th>
                    <th style="width: 105px;">EST. NILAI / BLN (IDR)</th>
                </tr>
                <tr class="utel-subhead-row">
                    <th></th>
                    <th></th>
                    <th>Spesifikasi &amp; Klien / Lokasi</th>
                    <th></th>
                    <th></th>
                    <th>a</th>
                    <th>b</th>
                    <th>c</th>
                    <th>d = b &times; c</th>
                </tr>
            </thead>
            <tbody>
                @php
                    $sumQtyTotal = 0;
                    $sumQtyDisewa = 0;
                    $sumMonthlyActiveVal = 0;
                @endphp
                @forelse($units as $idx => $u)
                    @php
                        $qtyTotal  = max(1, (int) ($u->stok_total ?: ($u->stok + ($u->stok_disewa ?? 0))));
                        $qtyDisewa = (int) ($u->stok_disewa ?? 0);
                        $rateBln   = (float) ($u->harga_sewa ?? 0);
                        $estBln    = $qtyDisewa * $rateBln;
                        $sumQtyTotal += $qtyTotal;
                        $sumQtyDisewa += $qtyDisewa;
                        $sumMonthlyActiveVal += $estBln;
                    @endphp
                    <tr>
                        <td class="utel-center">{{ $idx + 1 }}</td>
                        <td>{{ $u->kategori ?: 'Radio' }}</td>
                        <td>
                            <div class="utel-bold">{{ $u->nama_unit }}</div>
                            @if($u->klien_aktif)
                                <div class="utel-muted">Klien: {{ $u->klien_aktif }}</div>
                            @elseif($u->info_tambahan)
                                <div class="utel-muted">{{ $u->info_tambahan }}</div>
                            @endif
                        </td>
                        <td>{{ $u->merk ?: '-' }}</td>
                        <td style="font-family: monospace; font-size: 7.7pt;">{{ $u->kode_unit }}</td>
                        <td class="utel-center">{{ $qtyTotal }}</td>
                        <td class="utel-center utel-bold">{{ $qtyDisewa }}</td>
                        <td>
                            <div class="utel-idr-cell">
                                <span>Rp</span>
                                <span>{{ number_format($rateBln, 0, ',', '.') }}</span>
                            </div>
                        </td>
                        <td>
                            <div class="utel-idr-cell">
                                <span>Rp</span>
                                <span>{{ number_format($estBln, 0, ',', '.') }}</span>
                            </div>
                        </td>
                    </tr>
                @empty
                    <tr>
                        <td colspan="9" class="utel-center" style="padding: 14px;">Tidak ada data perangkat pada filter ini.</td>
                    </tr>
                @endforelse
                <tr class="utel-total-row">
                    <td colspan="5" style="text-align: right;">TOTAL ARMADA &amp; PENDAPATAN SEWA BULANAN AKTIF (IDR)</td>
                    <td class="utel-center">{{ number_format($sumQtyTotal, 0, ',', '.') }}</td>
                    <td class="utel-center">{{ number_format($sumQtyDisewa, 0, ',', '.') }}</td>
                    <td class="utel-center">&mdash;</td>
                    <td>
                        <div class="utel-idr-cell">
                            <span>Rp</span>
                            <span>{{ number_format($sumMonthlyActiveVal, 0, ',', '.') }}</span>
                        </div>
                    </td>
                </tr>
            </tbody>
        </table>

        <!-- TABLE 2: Active Contracts & Billing Schedule (Ala Image 4) -->
        <div class="utel-section-gap">
            <div class="utel-section-label">B. REKAPITULASI KONTRAK SEWA BERJALAN &amp; KOMITMEN MITRA</div>
            <table class="utel-grid-table">
                <thead>
                    <tr>
                        <th style="width: 28px;">NO</th>
                        <th style="width: 112px;">AGREEMENT NO</th>
                        <th>CLIENT / COMPANY &amp; WORK LOCATION</th>
                        <th style="width: 108px;">EFFECTIVE &ndash; EXPIRATION</th>
                        <th style="width: 48px;">TENOR</th>
                        <th style="width: 58px;">STATUS</th>
                        <th style="width: 105px;">TOTAL CONTRACT VALUE (IDR)</th>
                    </tr>
                </thead>
                <tbody>
                    @forelse($kontraks as $kIdx => $k)
                        @php
                            $durasiBln = max(1, (int) ($k->durasi_bulan ?: ($k->durasi_tahun * 12)));
                            $mulaiStr = $k->tgl_mulai ? \Carbon\Carbon::parse($k->tgl_mulai)->format('d/m/Y') : '-';
                            $selesaiStr = $k->tgl_selesai ? \Carbon\Carbon::parse($k->tgl_selesai)->format('d/m/Y') : '-';
                        @endphp
                        <tr>
                            <td class="utel-center">{{ $kIdx + 1 }}</td>
                            <td style="font-family: monospace; font-size: 7.6pt;" class="utel-bold">{{ $k->nomor_kontrak }}</td>
                            <td>
                                <div class="utel-bold">{{ $k->pelanggan->nama_perusahaan ?? 'Mitra Korporat' }}</div>
                                <div class="utel-muted">{{ $k->judul_proyek ?: 'Sewa Perangkat Radio' }} &bull; Site: {{ $k->lokasi_site ?: '-' }}</div>
                            </td>
                            <td class="utel-center" style="font-size: 7.7pt;">{{ $mulaiStr }}<br>&ndash; {{ $selesaiStr }}</td>
                            <td class="utel-center">{{ $durasiBln }} Bln</td>
                            <td class="utel-center utel-bold">{{ strtoupper($k->status_kontrak) }}</td>
                            <td>
                                <div class="utel-idr-cell">
                                    <span>Rp</span>
                                    <span>{{ number_format((float) $k->nilai_kontrak, 0, ',', '.') }}</span>
                                </div>
                            </td>
                        </tr>
                    @empty
                        <tr>
                            <td colspan="7" class="utel-center" style="padding: 12px;">Belum ada kontrak sewa yang tercatat.</td>
                        </tr>
                    @endforelse
                    <tr class="utel-total-row">
                        <td colspan="6">ESTIMATED MONTHLY RECURRING REVENUE (KONTRAK AKTIF) :</td>
                        <td>
                            <div class="utel-idr-cell">
                                <span>Rp</span>
                                <span>{{ number_format($totalBulananAktif, 0, ',', '.') }}</span>
                            </div>
                        </td>
                    </tr>
                    <tr class="utel-total-row">
                        <td colspan="6">TOTAL CONTRACT VALUE (NON-CANCELLED) :</td>
                        <td>
                            <div class="utel-idr-cell">
                                <span>Rp</span>
                                <span>{{ number_format($totalKomitmenKontrak, 0, ',', '.') }}</span>
                            </div>
                        </td>
                    </tr>
                </tbody>
            </table>

            <!-- Framed Bottom Remarks + Contractor Sign-Off Box (Exact Image 4 Style) -->
            <table class="utel-sign-table">
                <tr>
                    <td style="width: 64%;" rowspan="4">
                        <div class="utel-bold" style="margin-bottom: 4px;">REMARKS / CATATAN :</div>
                        <div style="font-size: 8pt; line-height: 1.45; color: #1e293b;">
                            1. Dokumen ini dicetak secara resmi dari sistem TERA (Telecommunication Equipment Rental Application) PT. Utama Telekomindo pada {{ now()->format('d/m/Y H:i') }} WIB.<br>
                            2. Seluruh tarif sewa dinyatakan dalam Rupiah (IDR) per bulan, belum termasuk PPN kecuali dinyatakan lain pada perjanjian kontrak.<br>
                            3. Point of Delivery / Office: Griya Asri I Blok A9/16, Tambun - Bekasi 17510, Indonesia &bull; Hotline: {{ $companyHotline }} &bull; Email: {{ $companyEmail1 }} / {{ $companyEmail2 }}.
                        </div>
                    </td>
                    <td style="width: 36%;" class="utel-bold">
                        REPORTED BY<br>CONTRACTOR &mdash; PT. UTAMA TELEKOMINDO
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
                        <div><span class="utel-bold">TITLE</span> &nbsp;&nbsp;: Administrasi / Operasional</div>
                        <div><span class="utel-bold">DATE</span> &nbsp;&nbsp;&nbsp;: {{ $todayStr }}</div>
                    </td>
                </tr>
            </table>
        </div>

        <!-- Corporate Page Footer + Initial Validation Box (Exact Image 3 & 5) -->
        <div class="utel-doc-footer">
            <div>Doc No. {{ $reportNo }}</div>
            <div>Page 1 of 1</div>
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
</body>
</html>

