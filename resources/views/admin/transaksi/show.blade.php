@extends('layouts.admin')

@section('title', 'Detail Kontrak Sewa: ' . $kontrak->nomor_kontrak)

@section('content')
<div class="container-fluid px-0" style="max-width: 1080px;">

    <!-- Header & Breadcrumb -->
    <header class="d-flex flex-column flex-md-row justify-content-between align-items-md-center gap-3 pb-3 mb-4 border-bottom">
        <div>
            <nav aria-label="breadcrumb">
                <ol class="breadcrumb mb-1 small">
                    <li class="breadcrumb-item"><a href="{{ route('admin.dashboard') }}" class="text-decoration-none">Dashboard</a></li>
                    <li class="breadcrumb-item"><a href="{{ route('admin.transaksi.index') }}" class="text-decoration-none">Transaksi Sewa</a></li>
                    <li class="breadcrumb-item active font-monospace" aria-current="page">{{ $kontrak->nomor_kontrak }}</li>
                </ol>
            </nav>
            <div class="d-flex align-items-center flex-wrap gap-2">
                <h1 class="h4 fw-semibold font-monospace mb-0">{{ $kontrak->nomor_kontrak }}</h1>
                @php
                    $stCls = match($kontrak->status_kontrak) {
                        'Aktif'      => 'bg-success-subtle text-success-emphasis border-success-subtle',
                        'Menunggu'   => 'bg-warning-subtle text-warning-emphasis border-warning-subtle',
                        'Berakhir'   => 'bg-secondary-subtle text-secondary-emphasis border-secondary-subtle',
                        'Dibatalkan' => 'bg-danger-subtle text-danger-emphasis border-danger-subtle',
                        default      => 'bg-secondary-subtle text-secondary-emphasis border-secondary-subtle'
                    };
                @endphp
                <span class="badge {{ $stCls }} border rounded-pill">{{ $kontrak->status_kontrak }}</span>
                <span class="badge bg-light text-body-secondary border rounded-pill">Sumber: {{ $kontrak->sumber_transaksi_label }}</span>
            </div>
        </div>

        <div class="d-flex align-items-center gap-2">
            <a href="{{ route('admin.transaksi.index') }}" class="btn btn-sm btn-outline-secondary">
                <i class="bi bi-arrow-left me-1"></i>Kembali
            </a>
            <a href="{{ route('admin.proyek.detail', $kontrak->id_request ?: $kontrak->id_kontrak) }}" class="btn btn-sm btn-primary">
                Kelola Proyek
            </a>
        </div>
    </header>

    <!-- Data Pelanggan & Proyek -->
    <div class="row g-3 mb-4">
        <section aria-label="Data Mitra Pelanggan" class="col-12 col-md-6">
            <article class="card h-100">
                <header class="card-header bg-white py-3">
                    <h2 class="h6 fw-semibold mb-0">Data Mitra Pelanggan</h2>
                </header>
                <div class="card-body">
                    <h3 class="h5 fw-bold mb-1">{{ $kontrak->pelanggan->nama_perusahaan ?? '—' }}</h3>
                    <div class="text-body-secondary small font-monospace mb-3 pb-3 border-bottom">
                        NPWP: {{ $kontrak->pelanggan->npwp ?? '—' }}
                    </div>

                    <dl class="row g-2 small mb-0">
                        <dt class="col-4 text-body-secondary fw-normal">PIC</dt>
                        <dd class="col-8 fw-semibold mb-1">{{ $kontrak->pelanggan->pic_nama ?? '—' }} ({{ $kontrak->pelanggan->pic_jabatan ?? 'Koordinator' }})</dd>

                        <dt class="col-4 text-body-secondary fw-normal">Telepon / WA</dt>
                        <dd class="col-8 fw-medium mb-1">{{ $kontrak->pelanggan->pic_telepon ?? '—' }}</dd>

                        <dt class="col-4 text-body-secondary fw-normal">Email</dt>
                        <dd class="col-8 fw-medium mb-1">{{ $kontrak->pelanggan->pic_email ?? '—' }}</dd>

                        <dt class="col-4 text-body-secondary fw-normal">Alamat</dt>
                        <dd class="col-8 text-body-secondary mb-0">{{ $kontrak->pelanggan->alamat_kantor ?? '—' }}</dd>
                    </dl>
                </div>
            </article>
        </section>

        <section aria-label="Spesifikasi Proyek" class="col-12 col-md-6">
            <article class="card h-100">
                <header class="card-header bg-white py-3">
                    <h2 class="h6 fw-semibold mb-0">Spesifikasi Proyek &amp; Site</h2>
                </header>
                <div class="card-body">
                    <h3 class="h5 fw-bold mb-1">{{ $kontrak->judul_proyek }}</h3>
                    <div class="text-body-secondary small mb-3 pb-3 border-bottom">
                        <i class="bi bi-geo-alt text-danger me-1"></i>{{ $kontrak->lokasi_site ?: 'Site Operasional' }}
                    </div>

                    <dl class="row g-2 small mb-0">
                        <dt class="col-5 text-body-secondary fw-normal">Durasi Kontrak</dt>
                        <dd class="col-7 fw-semibold mb-1">{{ $kontrak->durasi_tahun }} Tahun ({{ $kontrak->durasi_tahun * 12 }} Bulan)</dd>

                        <dt class="col-5 text-body-secondary fw-normal">Jumlah Unit</dt>
                        <dd class="col-7 fw-semibold mb-1">{{ $kontrak->unit_terpasang }} Unit</dd>

                        <dt class="col-5 text-body-secondary fw-normal">Tanggal Mulai</dt>
                        <dd class="col-7 fw-medium mb-1">{{ $kontrak->tgl_mulai ? $kontrak->tgl_mulai->format('d M Y') : '—' }}</dd>

                        <dt class="col-5 text-body-secondary fw-normal">Tanggal Selesai</dt>
                        <dd class="col-7 fw-medium mb-1">{{ $kontrak->tgl_selesai ? $kontrak->tgl_selesai->format('d M Y') : '—' }}</dd>

                        <dt class="col-5 text-body-secondary fw-normal">Dibuat Oleh</dt>
                        <dd class="col-7 fw-medium text-primary mb-0">{{ $kontrak->pembuat ? ($kontrak->pembuat->nama ?: $kontrak->pembuat->username) : 'Admin TERA' }}</dd>
                    </dl>
                </div>
            </article>
        </section>
    </div>

    <!-- Ringkasan Finansial -->
    <section aria-label="Ringkasan Finansial Kontrak" class="card mb-4">
        <div class="card-body">
            <div class="row g-3 text-md-start">
                <div class="col-12 col-md-4 border-end-md">
                    <div class="small text-body-secondary text-uppercase fw-semibold mb-1">Total Nilai Kontrak</div>
                    <div class="h4 fw-bold text-primary mb-0">Rp {{ number_format($kontrak->nilai_kontrak, 0, ',', '.') }}</div>
                </div>
                <div class="col-12 col-md-4 border-end-md">
                    <div class="small text-body-secondary text-uppercase fw-semibold mb-1">Biaya Instalasi (OTC)</div>
                    <div class="h4 fw-bold mb-0">Rp {{ number_format($kontrak->biaya_otc, 0, ',', '.') }}</div>
                </div>
                <div class="col-12 col-md-4">
                    <div class="small text-body-secondary text-uppercase fw-semibold mb-1">Tanggal Terbit</div>
                    <div class="h6 fw-semibold mb-0 mt-1">{{ $kontrak->created_at ? $kontrak->created_at->format('d M Y, H:i') : '—' }} WIB</div>
                </div>
            </div>
        </div>
    </section>

    <!-- Catatan Kontrak -->
    @if($kontrak->catatan)
        <section aria-label="Catatan Transaksi" class="card mb-4">
            <header class="card-header bg-white py-3">
                <h2 class="h6 fw-semibold mb-0">Catatan &amp; Ketentuan Kontrak</h2>
            </header>
            <div class="card-body small text-body-secondary" style="white-space: pre-line;">{{ $kontrak->catatan }}</div>
        </section>
    @endif

    <!-- Daftar Invoice Terkait -->
    <section aria-label="Daftar Tagihan Invoice" class="card">
        <header class="card-header bg-white py-3">
            <h2 class="h6 fw-semibold mb-0">Daftar Tagihan &amp; Pembayaran Invoice</h2>
            <p class="small text-body-secondary mb-0">Riwayat penagihan biaya OTC dan sewa bulanan.</p>
        </header>

        <div class="tera-table-container">
            <table class="table tera-floating-table align-middle mb-0">
                <thead>
                    <tr>
                        <th class="ps-3">No. Invoice</th>
                        <th>Tipe</th>
                        <th>Periode</th>
                        <th>Jatuh Tempo</th>
                        <th>Total Tagihan</th>
                        <th>Status</th>
                        <th>Verifikator</th>
                        <th class="pe-3 text-end">Aksi</th>
                    </tr>
                </thead>
                <tbody>
                    @forelse($kontrak->pembayaranInvoice as $inv)
                        @php
                            $stInv = match($inv->status_bayar) {
                                'Lunas' => 'bg-success-subtle text-success-emphasis border-success-subtle',
                                'Menunggu', 'Menunggu Pembayaran' => 'bg-warning-subtle text-warning-emphasis border-warning-subtle',
                                default => 'bg-danger-subtle text-danger-emphasis border-danger-subtle',
                            };
                        @endphp
                        <tr>
                            <td class="ps-3 font-monospace fw-semibold">{{ $inv->nomor_invoice }}</td>
                            <td><span class="badge bg-light text-dark border">{{ $inv->tipe }}</span></td>
                            <td class="text-body-secondary">{{ $inv->periode_tagihan ?? '—' }}</td>
                            <td class="text-body-secondary text-nowrap">{{ $inv->tgl_jatuh_tempo ? $inv->tgl_jatuh_tempo->format('d M Y') : '—' }}</td>
                            <td class="fw-semibold text-nowrap">Rp {{ number_format($inv->total_tagihan, 0, ',', '.') }}</td>
                            <td><span class="badge {{ $stInv }} border rounded-pill">{{ $inv->status_bayar }}</span></td>
                            <td class="text-body-secondary small">{{ $inv->verifikator ? ($inv->verifikator->nama ?: $inv->verifikator->username) : '—' }}</td>
                            <td class="pe-3 text-end">
                                @if($inv->status_bayar !== 'Lunas')
                                    <form method="POST" action="{{ route('admin.transaksi.invoice.verify', [$kontrak->id_kontrak, $inv->id_pembayaran]) }}" class="d-inline">
                                        @csrf @method('PATCH')
                                        <button type="submit" class="btn btn-sm btn-success" onclick="return confirm('Verifikasi pelunasan invoice ini?')">
                                            <i class="bi bi-check2 me-1"></i>Verifikasi
                                        </button>
                                    </form>
                                @else
                                    <span class="text-success small fw-medium"><i class="bi bi-check-circle-fill me-1"></i>Lunas</span>
                                @endif
                            </td>
                        </tr>
                    @empty
                        <tr>
                            <td colspan="8" class="text-center py-4 text-body-secondary">Belum ada invoice untuk kontrak ini.</td>
                        </tr>
                    @endforelse
                </tbody>
            </table>
        </div>
    </section>
</div>
@endsection
