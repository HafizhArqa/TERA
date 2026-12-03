@extends('layouts.pelanggan')

@section('title', 'Keranjang & Ajukan Sewa - TERA Client Portal')

@section('content')
    <!-- Clean Page Header -->
    <div class="cp-page-header">
        <div>
            <h1 class="cp-page-title">Keranjang &amp; Ajukan Sewa</h1>
            <p class="cp-page-subtitle">Atur jumlah perangkat, durasi kontrak, dan kirim permohonan ke tim Admin TERA.</p>
        </div>
        <div class="d-flex align-items-center gap-2 flex-wrap">
            <a href="{{ route('pelanggan.unit.index') }}" class="btn btn-outline-primary rounded-pill px-3.5 py-2 fw-semibold">
                <i class="bi bi-plus-lg me-1"></i> Tambah dari Katalog
            </a>
            @if(!empty($cart) && count($cart) > 0)
                <form action="{{ route('pelanggan.keranjang.kosongkan') }}" method="POST" class="m-0" onsubmit="return confirm('Kosongkan seluruh unit dari keranjang?');">
                    @csrf
                    @method('DELETE')
                    <button type="submit" class="btn btn-outline-danger rounded-pill px-3 py-2 fw-semibold">
                        <i class="bi bi-trash3 me-1"></i> Kosongkan
                    </button>
                </form>
            @endif
        </div>
    </div>

    <!-- Mandatory Profile & NPWP Notice -->
    @if(empty($isProfileComplete))
        <div class="cp-notice-strip warn">
            <div class="d-flex align-items-start gap-3">
                <span class="cp-kpi-icon amber"><i class="bi bi-person-vcard-fill"></i></span>
                <div>
                    <div class="fw-bold text-dark small mb-1">Lengkapi Data Perusahaan &amp; NPWP Sebelum Mengajukan Sewa</div>
                    <div class="d-flex flex-wrap gap-1.5">
                        @foreach(($missingProfileFields ?? []) as $mf)
                            <span class="badge bg-white text-danger border border-danger-subtle rounded-pill px-2.5 py-1 fw-medium" style="font-size: 0.72rem;">
                                <i class="bi bi-exclamation-circle me-1"></i>{{ $mf }}
                            </span>
                        @endforeach
                    </div>
                </div>
            </div>
            <a href="{{ route('profile.edit', ['from' => 'keranjang']) }}" class="btn btn-warning btn-sm text-dark fw-semibold rounded-pill px-3.5 py-2 text-nowrap flex-shrink-0">
                Lengkapi Profil &amp; NPWP <i class="bi bi-arrow-right ms-1"></i>
            </a>
        </div>
    @endif

    <!-- Compact Quick Add Toolbar -->
    @if($unitsList->isNotEmpty())
        <form id="formQuickAddUnit" method="POST" action="{{ route('pelanggan.keranjang.tambah', $unitsList->first()->id_unit) }}" class="cp-toolbar">
            @csrf
            <div class="d-flex align-items-center gap-2 flex-grow-1" style="min-width: 240px;">
                <span class="text-primary fw-semibold small text-nowrap d-none d-md-inline">
                    <i class="bi bi-plus-circle me-1"></i>Tambah Cepat:
                </span>
                <select id="selectQuickUnit" class="form-select cp-filter-select flex-grow-1"
                        onchange="document.getElementById('formQuickAddUnit').action = '/pelanggan/keranjang/tambah/' + this.value;">
                    @foreach($unitsList as $u)
                        <option value="{{ $u->id_unit }}">
                            [{{ $u->kode_unit }}] {{ $u->nama_unit }} — Rp {{ number_format($u->harga_sewa, 0, ',', '.') }}/bln (Stok {{ $u->stok }})
                        </option>
                    @endforeach
                </select>
            </div>
            <div class="d-flex align-items-center gap-2">
                <div class="input-group" style="width: 118px;">
                    <span class="input-group-text bg-light text-muted small" style="height: 38px;">Qty</span>
                    <input type="number" name="jumlah" value="1" min="1" max="50" class="form-control text-center fw-semibold" style="height: 38px;">
                </div>
                <button type="submit" class="btn btn-primary rounded-3 px-3.5 fw-semibold text-nowrap" style="height: 38px;">
                    <i class="bi bi-cart-plus me-1"></i> Tambah
                </button>
            </div>
        </form>
    @endif

    @if(empty($cart) || count($cart) === 0)
        <div class="cp-card cp-empty-state">
            <div class="cp-empty-icon"><i class="bi bi-cart3"></i></div>
            <h5 class="fw-bold text-dark mb-1">Keranjang Anda masih kosong</h5>
            <p class="small mb-4 mx-auto" style="max-width: 420px;">
                Pilih perangkat radio dari katalog atau gunakan bilah Tambah Cepat di atas untuk mulai menyusun pengajuan sewa.
            </p>
            <a href="{{ route('pelanggan.unit.index') }}" class="btn btn-primary rounded-pill px-4 py-2 fw-semibold">
                <i class="bi bi-broadcast me-1"></i> Buka Katalog Unit
            </a>
        </div>
    @else
        <div class="row g-4 align-items-start">
            <!-- Left Column: Selected Units Table + Collapsible WA Preview -->
            <div class="col-lg-7">
                <div class="card cp-admin-table-card mb-3">
                    <header class="card-header bg-white p-3 px-4 border-bottom d-flex justify-content-between align-items-center gap-2 flex-wrap">
                        <div class="d-flex align-items-center gap-3">
                            <span class="kpi-icon-blue-solid" style="width: 40px; height: 40px; font-size: 1.1rem;">
                                <i class="bi bi-cart-check-fill"></i>
                            </span>
                            <div>
                                <div class="d-flex align-items-center gap-2">
                                    <h2 class="h6 fw-bold text-dark mb-0">Daftar Perangkat Terpilih</h2>
                                    <span class="badge bg-primary text-white rounded-pill px-2.5 py-1 fw-semibold" style="font-size: 0.72rem;">
                                        {{ collect($cart)->sum('jumlah') }} Unit
                                    </span>
                                </div>
                                <p class="text-body-secondary small mb-0 mt-0.5">{{ count($cart) }} model siap diajukan dalam kontrak sewa / beli lepas.</p>
                            </div>
                        </div>
                    </header>

                    <div class="tera-table-container">
                        <table class="table tera-floating-table align-middle mb-0">
                            <thead>
                                <tr>
                                    <th class="ps-3">Perangkat</th>
                                    <th>Harga / Bln</th>
                                    <th style="width: 120px;">Jumlah</th>
                                    <th>Subtotal</th>
                                    <th class="text-end pe-3">Aksi</th>
                                </tr>
                            </thead>
                            <tbody>
                                @foreach($cart as $id => $item)
                                    <tr>
                                        <td class="ps-3">
                                            <div class="fw-bold text-dark small">{{ $item['nama_unit'] }}</div>
                                            <div class="d-flex align-items-center gap-1.5 mt-1" style="font-size: 0.72rem;">
                                                <span class="badge bg-light text-secondary border font-monospace" style="font-size: 0.68rem;">{{ $item['kode_unit'] ?? 'UNIT' }}</span>
                                                <span class="text-body-secondary">&bull; Stok {{ $item['stok_tersedia'] ?? 10 }}</span>
                                            </div>
                                        </td>
                                        <td>
                                            <div class="fw-bold text-dark small">Rp {{ number_format($item['harga_sewa'], 0, ',', '.') }}</div>
                                            <div class="text-body-secondary mt-0.5" style="font-size: 0.7rem;">Beli: Rp {{ number_format($item['harga_jual'] ?? ($item['harga_sewa'] * 24), 0, ',', '.') }}</div>
                                        </td>
                                        <td>
                                            <form action="{{ route('pelanggan.keranjang.update', $id) }}" method="POST" class="d-flex align-items-center m-0">
                                                @csrf
                                                <input type="number" name="jumlah" value="{{ $item['jumlah'] }}" min="1" max="{{ $item['stok_tersedia'] ?? 100 }}"
                                                       onchange="this.form.submit()"
                                                       class="form-control form-control-sm text-center fw-semibold" style="width: 68px;" title="Ubah jumlah unit">
                                            </form>
                                        </td>
                                        <td>
                                            <span class="fw-bold text-primary small">Rp {{ number_format($item['harga_sewa'] * $item['jumlah'], 0, ',', '.') }}</span>
                                        </td>
                                        <td class="text-end pe-3">
                                            <form action="{{ route('pelanggan.keranjang.hapus', $id) }}" method="POST" class="m-0">
                                                @csrf
                                                @method('DELETE')
                                                <button type="submit" class="action-btn action-btn-delete" style="width: 32px; height: 32px;" title="Hapus dari Keranjang">
                                                    <i class="bi bi-trash-fill"></i>
                                                </button>
                                            </form>
                                        </td>
                                    </tr>
                                @endforeach
                            </tbody>
                        </table>
                    </div>

                    <div class="px-4 py-3 bg-white border-top d-flex justify-content-between align-items-center">
                        <span class="small fw-semibold text-body-secondary">Subtotal Sewa per Bulan</span>
                        <span class="fs-5 fw-bold text-primary">
                            Rp {{ number_format($subtotalBulanan, 0, ',', '.') }} <span class="fs-6 text-muted fw-normal">/ bln</span>
                        </span>
                    </div>
                </div>

                <!-- Collapsible WhatsApp Message Preview (Clean by default) -->
                <div class="cp-card">
                    <button type="button" class="w-100 border-0 bg-white px-4 py-3 d-flex align-items-center justify-content-between text-start"
                            data-bs-toggle="collapse" data-bs-target="#collapseWaPreview" aria-expanded="false" aria-controls="collapseWaPreview">
                        <span class="d-flex align-items-center gap-2 small fw-semibold text-dark">
                            <i class="bi bi-whatsapp text-success fs-5"></i>
                            <span>Preview Format Pesan WhatsApp Admin</span>
                        </span>
                        <span class="text-muted small d-inline-flex align-items-center gap-1">
                            <span>Lihat</span>
                            <i class="bi bi-chevron-down"></i>
                        </span>
                    </button>
                    <div class="collapse" id="collapseWaPreview">
                        <div class="px-4 pb-4 pt-1 border-top">
                            <p class="text-muted mb-2" style="font-size: 0.76rem;">
                                Terhubung langsung ke WhatsApp Direktur / CEO PT Utama Telekomindo <strong>{{ config('tera.admin_wa_number', '+62 815-9507-569') }}</strong>. Pesan ini otomatis terisi saat pengajuan dikirim.
                            </p>
                            <textarea id="waOrderLivePreview" class="form-control bg-light font-monospace text-dark" rows="8" readonly style="font-size: 0.75rem;"></textarea>
                        </div>
                    </div>
                </div>
            </div>

            <!-- Right Column: Sticky Checkout Form -->
            <div class="col-lg-5">
                <div class="cp-card p-4" style="position: sticky; top: 84px;">
                    <h2 class="cp-card-title mb-1">Formulir Pengajuan</h2>
                    <p class="cp-card-sub mb-3 pb-3 border-bottom">Lengkapi detail kontrak untuk diteruskan ke Admin TERA.</p>

                    <form action="{{ route('pelanggan.permintaan.store') }}" method="POST" id="formCheckoutPelanggan">
                        @csrf

                        <!-- Tipe Transaksi -->
                        <div class="mb-3">
                            <label class="cp-form-label d-block">Tipe Transaksi <span class="text-danger">*</span></label>
                            <div class="row g-2">
                                <div class="col-6">
                                    <input type="radio" class="btn-check" name="tipe_transaksi" id="tipeSewa" value="Sewa" checked onchange="recalculateCheckout()">
                                    <label class="btn btn-outline-primary w-100 fw-semibold py-2 rounded-3 small" for="tipeSewa">
                                        <i class="bi bi-calendar-range me-1"></i> Kontrak Sewa
                                    </label>
                                </div>
                                <div class="col-6">
                                    <input type="radio" class="btn-check" name="tipe_transaksi" id="tipeJual" value="Jual Lepas" onchange="recalculateCheckout()">
                                    <label class="btn btn-outline-primary w-100 fw-semibold py-2 rounded-3 small" for="tipeJual">
                                        <i class="bi bi-bag-check me-1"></i> Beli Lepas
                                    </label>
                                </div>
                            </div>
                        </div>

                        <!-- Durasi & Skema -->
                        <div class="row g-2 mb-3">
                            <div class="col-6" id="wrapDurasiSewa">
                                <label class="cp-form-label" for="durasiSewaSelect">Durasi Sewa</label>
                                <select name="durasi_sewa_bulan" id="durasiSewaSelect" class="form-select form-select-sm py-2" onchange="recalculateCheckout()">
                                    <option value="6" {{ $defaultDurasi == 6 ? 'selected' : '' }}>6 Bulan</option>
                                    <option value="12" {{ ($defaultDurasi == 12 || $defaultDurasi < 6) ? 'selected' : '' }}>12 Bulan (1 Thn)</option>
                                    <option value="24" {{ $defaultDurasi == 24 ? 'selected' : '' }}>24 Bulan (2 Thn)</option>
                                    <option value="36" {{ $defaultDurasi == 36 ? 'selected' : '' }}>36 Bulan (3 Thn)</option>
                                    <option value="60" {{ $defaultDurasi == 60 ? 'selected' : '' }}>60 Bulan (5 Thn)</option>
                                </select>
                            </div>
                            <div class="col-6" id="wrapSkemaBayar">
                                <label class="cp-form-label" for="skemaBayarSelect">Skema Pembayaran</label>
                                <select name="skema_pembayaran" id="skemaBayarSelect" class="form-select form-select-sm py-2" onchange="recalculateCheckout()">
                                    <option value="Bulanan" selected>Angsuran Bulanan</option>
                                    <option value="Termin">Angsuran Termin / DP</option>
                                </select>
                            </div>
                        </div>

                        <!-- Info Biaya One-Time Charge (OTC) — Ditetapkan & Ditagihkan Admin di Awal Kontrak -->
                        <div class="p-3 rounded-3 bg-light border mb-3" id="boxInfoOtcPelanggan">
                            <div class="d-flex justify-content-between align-items-center gap-2 mb-1">
                                <span class="small fw-bold text-dark d-inline-flex align-items-center gap-1.5">
                                    <i class="bi bi-tools text-primary"></i>
                                    <span>Biaya Pemasangan Awal / OTC (One-Time Charge)</span>
                                </span>
                                <span class="badge bg-primary-subtle rounded-pill px-2 py-1 fw-semibold text-nowrap" style="font-size: 0.68rem;">
                                    Ditentukan Admin
                                </span>
                            </div>
                            <div class="text-body-secondary" style="font-size: 0.74rem; line-height: 1.45;">
                                Biaya pemasangan &amp; mobilisasi awal (sekali di awal kontrak) akan ditetapkan dan ditagihkan oleh Admin PT Utama Telekomindo saat menyetujui dan mengaktifkan kontrak Anda.
                            </div>
                        </div>

                        <!-- Entitas Perusahaan -->
                        <div class="mb-3">
                            <label class="cp-form-label" for="selectPelanggan">Perusahaan Mitra</label>
                            <select name="id_pelanggan" id="selectPelanggan" class="form-select form-select-sm py-2" onchange="toggleFormPerusahaan()">
                                @foreach($daftarPerusahaan as $p)
                                    @php
                                        $pMissing = \App\Services\ClientPortalService::getIncompleteProfileFields($p);
                                        $pComplete = count($pMissing) === 0;
                                    @endphp
                                    <option value="{{ $p->id_pelanggan }}"
                                            data-nama="{{ $p->nama_perusahaan }}"
                                            data-npwp="{{ $p->npwp }}"
                                            data-pic="{{ $p->pic_nama }}"
                                            data-telp="{{ $p->pic_telepon }}"
                                            data-email="{{ $p->pic_email }}"
                                            data-complete="{{ $pComplete ? '1' : '0' }}"
                                            data-missing="{{ implode(', ', $pMissing) }}"
                                            {{ ($pelanggan && $pelanggan->id_pelanggan == $p->id_pelanggan) ? 'selected' : '' }}>
                                        {{ $p->nama_perusahaan }} (PIC: {{ $p->pic_nama }}){{ !$pComplete ? ' — [Profil/NPWP Belum Lengkap]' : '' }}
                                    </option>
                                @endforeach
                                <option value="" data-complete="1">+ Daftarkan Perusahaan Baru</option>
                            </select>
                        </div>

                        <!-- Input Manual Perusahaan Baru (Wajib NPWP) -->
                        <div id="formPerusahaanManual" class="p-3 bg-light rounded-3 border mb-3" style="display: {{ $daftarPerusahaan->isEmpty() ? 'block' : 'none' }};">
                            <div class="mb-2">
                                <label class="cp-form-label">Nama Perusahaan Baru <span class="text-danger">*</span></label>
                                <input type="text" name="nama_perusahaan" id="inputNamaPt" class="form-control form-control-sm" placeholder="PT Contoh Energi Nusantara" oninput="recalculateCheckout()">
                            </div>
                            <div class="mb-2">
                                <label class="cp-form-label">NPWP Badan Usaha <span class="text-danger">*</span></label>
                                <input type="text" name="npwp" id="inputNpwpBaru" class="form-control form-control-sm font-monospace" placeholder="01.234.567.8-901.000" oninput="recalculateCheckout()">
                            </div>
                            <div class="row g-2 mb-2">
                                <div class="col-6">
                                    <label class="cp-form-label">Nama PIC <span class="text-danger">*</span></label>
                                    <input type="text" name="pic_nama" id="inputPicNama" class="form-control form-control-sm" value="{{ auth()->user()->displayName ?? '' }}" oninput="recalculateCheckout()">
                                </div>
                                <div class="col-6">
                                    <label class="cp-form-label">No. WA PIC <span class="text-danger">*</span></label>
                                    <input type="text" name="pic_telepon" id="inputPicTelp" class="form-control form-control-sm" placeholder="08xx-xxxx-xxxx" value="{{ $pelanggan && $pelanggan->pic_telepon !== '-' ? $pelanggan->pic_telepon : '' }}" oninput="recalculateCheckout()">
                                </div>
                            </div>
                            <div>
                                <label class="cp-form-label">Email PIC <span class="text-danger">*</span></label>
                                <input type="email" name="pic_email" id="inputPicEmail" class="form-control form-control-sm" value="{{ auth()->user()->email ?? '' }}">
                            </div>
                        </div>

                        <!-- Lokasi & Catatan -->
                        <div class="mb-3">
                            <label class="cp-form-label" for="inputLokasiSite">Lokasi Site Pemasangan <span class="text-danger">*</span></label>
                            <input type="text" name="lokasi_site" id="inputLokasiSite" class="form-control form-control-sm py-2" placeholder="Contoh: Site Field Jambi / Workshop Jakarta"
                                   value="{{ $pelanggan->alamat_kantor ?? 'Site Operasional Lapangan Jakarta' }}" required oninput="recalculateCheckout()">
                        </div>

                        <div class="mb-3">
                            <label class="cp-form-label" for="inputCatatan">Catatan Teknis (Opsional)</label>
                            <textarea name="catatan_pelanggan" id="inputCatatan" class="form-control form-control-sm" rows="2" placeholder="Kebutuhan frekuensi UHF/VHF, antena outdoor, dll." oninput="recalculateCheckout()"></textarea>
                        </div>

                        <!-- Clean Estimate Summary -->
                        <div class="cp-summary-box mb-3">
                            <div class="d-flex justify-content-between small mb-1">
                                <span class="text-muted" id="labelBiayaBulanan">Biaya Sewa / Bulan</span>
                                <span class="fw-semibold text-dark" id="textBiayaBulanan">Rp {{ number_format($subtotalBulanan, 0, ',', '.') }}</span>
                            </div>
                            <div class="d-flex justify-content-between small mb-1" id="rowDurasiSummary">
                                <span class="text-muted">Durasi Kontrak</span>
                                <span class="fw-semibold text-dark" id="textDurasiSummary">{{ $defaultDurasi }} Bulan</span>
                            </div>
                            <div class="d-flex justify-content-between small mb-2">
                                <span class="text-muted">Biaya Pemasangan (OTC)</span>
                                <span class="fw-semibold text-primary" id="textBiayaOtcSummary">Ditentukan Admin</span>
                            </div>
                            <hr class="my-2 opacity-25">
                            <div class="d-flex justify-content-between align-items-center">
                                <span class="fw-bold text-dark small">Estimasi Total</span>
                                <span class="fw-bold text-primary fs-5" id="textTotalEstimasi">
                                    Rp {{ number_format($subtotalBulanan * $defaultDurasi, 0, ',', '.') }}
                                </span>
                            </div>
                        </div>

                        <!-- Auto Open WA Switch -->
                        <div class="form-check form-switch mb-3">
                            <input class="form-check-input" type="checkbox" name="auto_open_wa" id="checkAutoWa" value="1" checked>
                            <label class="form-check-label small text-secondary" for="checkAutoWa">
                                Buka Chat WhatsApp Admin otomatis setelah diajukan
                            </label>
                        </div>

                        <!-- Inline Incomplete Profile Notice -->
                        <div id="inlineIncompleteProfileNotice" class="p-3 rounded-3 border border-warning-subtle bg-warning bg-opacity-10 small mb-3 d-none">
                            <div class="fw-bold text-dark mb-1"><i class="bi bi-exclamation-triangle-fill text-warning me-1"></i> Profil Perusahaan Belum Lengkap</div>
                            <div class="text-secondary mb-2" id="inlineIncompleteProfileText">Mohon lengkapi NPWP &amp; data akun perusahaan sebelum mengajukan sewa.</div>
                            <a href="{{ route('profile.edit', ['from' => 'keranjang']) }}" class="btn btn-sm btn-warning text-dark fw-semibold rounded-pill px-3">
                                Lengkapi Data Akun &amp; NPWP
                            </a>
                        </div>

                        <button type="submit" id="btnSubmitCheckoutSewa" class="btn btn-primary w-100 py-2.5 rounded-pill fw-semibold shadow-sm d-flex align-items-center justify-content-center gap-2">
                            <i class="bi bi-send-check"></i>
                            <span>Ajukan Permohonan Sewa</span>
                        </button>
                    </form>
                </div>
            </div>
        </div>
    @endif
@endsection

@push('scripts')
<script>
    const subtotalSewaBulanan = {{ (float) $subtotalBulanan }};
    const subtotalJualLepas = {{ (float) $subtotalJual }};
    const cartItemsJs = @json(array_values($cart));

    function toggleFormPerusahaan() {
        const sel = document.getElementById('selectPelanggan');
        const manualDiv = document.getElementById('formPerusahaanManual');
        const noticeEl = document.getElementById('inlineIncompleteProfileNotice');
        const noticeTextEl = document.getElementById('inlineIncompleteProfileText');
        const submitBtn = document.getElementById('btnSubmitCheckoutSewa');
        if (!sel || !manualDiv) return;

        const isManualNew = (sel.value === '');
        manualDiv.style.display = isManualNew ? 'block' : 'none';

        ['inputNamaPt', 'inputNpwpBaru', 'inputPicNama', 'inputPicTelp'].forEach(id => {
            const el = document.getElementById(id);
            if (el) el.required = isManualNew;
        });

        const opt = sel.options[sel.selectedIndex];
        const isComplete = isManualNew ? true : (opt && opt.dataset.complete === '1');
        const missingList = opt ? (opt.dataset.missing || '') : '';

        if (noticeEl) {
            noticeEl.classList.toggle('d-none', isComplete);
            if (!isComplete && noticeTextEl) {
                noticeTextEl.innerHTML = `Data wajib belum lengkap: <strong>${missingList}</strong>. Lengkapi di halaman Profil Akun untuk mengaktifkan pengajuan.`;
            }
        }
        if (submitBtn) {
            submitBtn.disabled = !isComplete;
        }

        recalculateCheckout();
    }

    function syncSkemaOptions(isJual) {
        const skemaEl = document.getElementById('skemaBayarSelect');
        const wrapSkema = document.getElementById('wrapSkemaBayar');
        if (!skemaEl) return;

        const currentMode = skemaEl.dataset.mode || '';
        const targetMode = isJual ? 'jual' : 'sewa';
        if (currentMode !== targetMode) {
            skemaEl.innerHTML = '';
            if (isJual) {
                const opt = document.createElement('option');
                opt.value = 'Lunas';
                opt.textContent = 'Jual Beli Putus (Lunas)';
                skemaEl.appendChild(opt);
            } else {
                const opt1 = document.createElement('option');
                opt1.value = 'Bulanan';
                opt1.textContent = 'Angsuran Bulanan';
                const opt2 = document.createElement('option');
                opt2.value = 'Termin';
                opt2.textContent = 'Angsuran Termin / DP';
                skemaEl.appendChild(opt1);
                skemaEl.appendChild(opt2);
            }
            skemaEl.dataset.mode = targetMode;
        }
        if (wrapSkema) {
            wrapSkema.classList.toggle('col-12', isJual);
            wrapSkema.classList.toggle('col-6', !isJual);
        }
    }

    function recalculateCheckout() {
        const isJual = document.getElementById('tipeJual')?.checked;
        syncSkemaOptions(isJual);

        const durasiEl = document.getElementById('durasiSewaSelect');
        const skemaEl = document.getElementById('skemaBayarSelect');
        const wrapDurasi = document.getElementById('wrapDurasiSewa');
        const rowDurasi = document.getElementById('rowDurasiSummary');

        const durasi = isJual ? 1 : Math.max(6, Math.min(60, parseInt(durasiEl?.value || '12', 10)));
        const total = isJual ? subtotalJualLepas : (subtotalSewaBulanan * durasi);

        if (wrapDurasi) wrapDurasi.style.display = isJual ? 'none' : 'block';
        if (rowDurasi) rowDurasi.style.display = isJual ? 'none' : 'flex';

        const lblBulan = document.getElementById('labelBiayaBulanan');
        const txtBulan = document.getElementById('textBiayaBulanan');
        const txtDurasi = document.getElementById('textDurasiSummary');
        const txtOtc = document.getElementById('textBiayaOtcSummary');
        const txtTotal = document.getElementById('textTotalEstimasi');

        if (lblBulan) lblBulan.textContent = isJual ? 'Total Harga Beli Unit' : 'Biaya Sewa / Bulan';
        if (txtBulan) txtBulan.textContent = 'Rp ' + (isJual ? subtotalJualLepas : subtotalSewaBulanan).toLocaleString('id-ID');
        if (txtDurasi) txtDurasi.textContent = durasi + ' Bulan';
        if (txtOtc) txtOtc.textContent = 'Ditentukan Admin';
        if (txtTotal) txtTotal.textContent = 'Rp ' + total.toLocaleString('id-ID');

        updateWaPreview(isJual ? 'Jual Lepas' : 'Sewa', skemaEl?.value || (isJual ? 'Lunas' : 'Bulanan'), durasi, total);
    }

    function updateWaPreview(tipe, skema, durasi, total) {
        const previewEl = document.getElementById('waOrderLivePreview');
        if (!previewEl) return;

        const sel = document.getElementById('selectPelanggan');
        let namaPt = 'Mitra Klien';
        let picNama = 'PIC Klien';
        let picTelp = '{{ config('tera.company_phone', '+62 815-9507-569') }}';

        if (sel && sel.value !== '') {
            const opt = sel.options[sel.selectedIndex];
            namaPt = opt.dataset.nama || namaPt;
            picNama = opt.dataset.pic || picNama;
            picTelp = opt.dataset.telp || picTelp;
        } else {
            namaPt = document.getElementById('inputNamaPt')?.value || 'Perusahaan Baru';
            picNama = document.getElementById('inputPicNama')?.value || 'PIC Klien';
            picTelp = document.getElementById('inputPicTelp')?.value || '{{ config('tera.company_phone', '+62 815-9507-569') }}';
        }

        const lokasi = document.getElementById('inputLokasiSite')?.value || '-';
        const catatan = document.getElementById('inputCatatan')?.value || '';
        const skemaLabel = tipe === 'Jual Lepas' ? 'Jual Beli Putus / Lunas' : (skema === 'Termin' ? 'Angsuran Termin / DP' : 'Angsuran Bulanan');

        let lines = [];
        lines.push('*PENGAJUAN TRANSAKSI BARU - TERA CLIENT PORTAL*');
        lines.push('*PT UTAMA TELEKOMINDO*');
        lines.push('--------------------------------------------------');
        lines.push('');
        lines.push('Halo Tim Sales & Admin *PT Utama Telekomindo*,');
        lines.push(`Kami mengajukan permohonan *${tipe}* perangkat melalui Portal Klien TERA:`);
        lines.push('');
        lines.push(`• *Perusahaan*   : ${namaPt}`);
        lines.push(`• *Nama PIC*     : ${picNama} (${picTelp})`);
        lines.push(`• *Lokasi Site*  : ${lokasi}`);
        lines.push(`• *Tipe & Skema* : ${tipe} (${skemaLabel})`);
        if (tipe !== 'Jual Lepas') {
            lines.push(`• *Durasi Sewa*  : ${durasi} Bulan`);
        }
        lines.push(`• *Biaya OTC*    : Ditentukan Admin (sekali di awal kontrak)`);
        lines.push('');
        lines.push('*Daftar Perangkat yang Diajukan:*');
        cartItemsJs.forEach((item, i) => {
            const hrg = (tipe === 'Jual Lepas') ? (item.harga_jual || item.harga_sewa * 24) : item.harga_sewa;
            const sub = (hrg * item.jumlah).toLocaleString('id-ID');
            const sat = (tipe === 'Jual Lepas') ? 'Total' : '/bln';
            lines.push(`${i + 1}. *${item.nama_unit}* (${item.jumlah} Unit) — Rp ${sub} ${sat}`);
        });
        lines.push('');
        lines.push(`• *Total Estimasi Nilai*: *Rp ${total.toLocaleString('id-ID')}*`);
        if (catatan) {
            lines.push(`• *Catatan Khusus*: ${catatan}`);
        }
        lines.push('');
        lines.push('Mohon dapat ditinjau untuk proses Penawaran & Kontrak. Terima kasih.');

        previewEl.value = lines.join('\n');
    }

    document.addEventListener('DOMContentLoaded', () => {
        toggleFormPerusahaan();
    });
</script>
@endpush
