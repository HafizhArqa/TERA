<?php

use App\Http\Controllers\Admin\AngsuranController;
use App\Http\Controllers\Admin\DashboardController;
use App\Http\Controllers\Admin\InvoiceNotifikasiController;
use App\Http\Controllers\Admin\LaporanPendapatanController;
use App\Http\Controllers\Admin\LaporanPenyewaanController;
use App\Http\Controllers\Admin\PelangganController;
use App\Http\Controllers\Admin\ProyekInvoiceController;
use App\Http\Controllers\Admin\ProyekWorkflowController;
use App\Http\Controllers\Admin\SlaController;
use App\Http\Controllers\Admin\TransaksiController;
use App\Http\Controllers\Admin\UnitController;
use App\Http\Controllers\HomeRedirectController;
use App\Http\Controllers\Pelanggan\ClientAngsuranController;
use App\Http\Controllers\Pelanggan\ClientDashboardController;
use App\Http\Controllers\Pelanggan\ClientSlaController;
use App\Http\Controllers\Pelanggan\KatalogController;
use App\Http\Controllers\Pelanggan\PermintaanSewaController;
use App\Http\Controllers\PrivateFileController;
use App\Http\Controllers\ProfileController;
use Illuminate\Support\Facades\Route;

Route::get('/', HomeRedirectController::class);
Route::get('/dashboard', HomeRedirectController::class)->name('dashboard');

Route::middleware(['auth', 'role:admin'])->group(function () {
    // Admin Dashboard Overview
    Route::get('/admin/dashboard', [DashboardController::class, 'index'])->name('admin.dashboard');

    // Modul Kelola Data Unit (FR-010, FR-015, FR-020)
    Route::get('/admin/units', [UnitController::class, 'index'])->name('admin.units.index');
    Route::post('/admin/units', [UnitController::class, 'store'])->name('admin.units.store');
    Route::get('/admin/units/{id}', [UnitController::class, 'show'])->name('admin.units.show');
    Route::put('/admin/units/{id}', [UnitController::class, 'update'])->name('admin.units.update');
    Route::patch('/admin/units/{id}/status', [UnitController::class, 'updateStatus'])->name('admin.units.status');
    Route::delete('/admin/units/{id}', [UnitController::class, 'destroy'])->name('admin.units.destroy');

    // Redirect Status Unit lama ke Kelola Data Unit
    Route::redirect('/admin/status-unit', '/admin/units');

    // Pelanggan (FR-011)
    Route::get('/admin/pelanggan', [PelangganController::class, 'index'])->name('admin.pelanggan.index');
    Route::post('/admin/pelanggan', [PelangganController::class, 'store'])->name('admin.pelanggan.store');
    Route::put('/admin/pelanggan/{id}', [PelangganController::class, 'update'])->name('admin.pelanggan.update');
    Route::delete('/admin/pelanggan/{id}', [PelangganController::class, 'destroy'])->name('admin.pelanggan.destroy');
    Route::delete('/admin/pelanggan/user/{id_user}', [PelangganController::class, 'destroyUser'])->name('admin.pelanggan.destroy-user');
    Route::post('/admin/pelanggan/{id}/buat-akun', [PelangganController::class, 'buatAkun'])->name('admin.pelanggan.buat-akun');
    Route::post('/admin/pelanggan/{id}/reset-password', [PelangganController::class, 'resetPassword'])->name('admin.pelanggan.reset-password');

    // Transaksi/Kontrak Sewa & Permohonan Masuk (FR-012, FR-021)
    Route::get('/admin/transaksi', [TransaksiController::class, 'index'])->name('admin.transaksi.index');
    Route::get('/admin/transaksi/create', [TransaksiController::class, 'create'])->name('admin.transaksi.create');
    Route::get('/admin/transaksi/{id}', [TransaksiController::class, 'show'])->name('admin.transaksi.show');
    Route::get('/admin/transaksi/detail-kontrak/{id}', [TransaksiController::class, 'show'])->name('admin.transaksi.detail-kontrak');
    Route::post('/admin/transaksi', [TransaksiController::class, 'store'])->name('admin.transaksi.store');
    Route::put('/admin/transaksi/{id}', [TransaksiController::class, 'update'])->name('admin.transaksi.update');
    Route::delete('/admin/transaksi/{id}', [TransaksiController::class, 'destroy'])->name('admin.transaksi.destroy');
    Route::delete('/admin/transaksi/request/{id}', [TransaksiController::class, 'destroyRequest'])->name('admin.transaksi.request.destroy');
    Route::post('/admin/transaksi/request/{id}/tolak', [TransaksiController::class, 'tolakRequest'])->name('admin.transaksi.request.tolak');
    Route::post('/admin/transaksi/request/{id}/menang', [TransaksiController::class, 'jadikanPemenangRequest'])->name('admin.transaksi.request.menang');

    // Invoice/Pembayaran (sub-resource dari transaksi & proyek)
    Route::post('/admin/transaksi/{id}/invoice', [ProyekInvoiceController::class, 'storeInvoice'])->name('admin.transaksi.invoice.store');
    Route::patch('/admin/transaksi/{id}/invoice/{inv_id}/verify', [ProyekInvoiceController::class, 'verifyInvoice'])->name('admin.transaksi.invoice.verify');
    Route::post('/admin/proyek/{id}/invoice/buat', [ProyekInvoiceController::class, 'buatInvoiceDraft'])->name('admin.proyek.invoice.buat');
    Route::patch('/admin/proyek/{id}/invoice/{inv}/terbitkan', [ProyekInvoiceController::class, 'terbitkanInvoice'])->name('admin.proyek.invoice.terbitkan');
    Route::put('/admin/invoice/{id}', [ProyekInvoiceController::class, 'updateInvoice'])->name('admin.invoice.update');
    Route::delete('/admin/invoice/{id}', [ProyekInvoiceController::class, 'destroyInvoice'])->name('admin.invoice.destroy');
    Route::post('/admin/proyek/{id}/pembayaran', [ProyekInvoiceController::class, 'catatPembayaran'])
        ->middleware('throttle:30,1')
        ->name('admin.proyek.pembayaran.store');
    Route::patch('/admin/proyek/{id}/pembayaran/{det}/verifikasi', [ProyekInvoiceController::class, 'verifikasiPembayaran'])->name('admin.proyek.pembayaran.verifikasi');

    // Detail Proyek B2B Terpadu (8 Tab) & Manajemen Tahapan
    Route::get('/admin/proyek/{id}', [ProyekWorkflowController::class, 'showDetail'])->name('admin.proyek.detail');
    Route::post('/admin/proyek/{id}/penawaran', [ProyekWorkflowController::class, 'simpanPenawaran'])
        ->middleware('throttle:30,1')
        ->name('admin.proyek.penawaran.store');
    Route::post('/admin/proyek/{id}/instalasi', [ProyekWorkflowController::class, 'simpanInstalasi'])
        ->middleware('throttle:30,1')
        ->name('admin.proyek.instalasi.store');
    Route::post('/admin/proyek/{id}/dokumen', [ProyekWorkflowController::class, 'uploadDokumen'])
        ->middleware('throttle:30,1')
        ->name('admin.proyek.dokumen.store');
    Route::get('/admin/proyek/{id}/dokumen/{dok}/download', [ProyekWorkflowController::class, 'downloadDokumen'])->name('admin.proyek.dokumen.download');
    Route::patch('/admin/proyek/{id}/status', [ProyekWorkflowController::class, 'updateStatus'])->name('admin.proyek.status.update');
    Route::post('/admin/proyek/{id}/kontrak', [ProyekWorkflowController::class, 'terbitkanKontrak'])->name('admin.proyek.kontrak.terbitkan');
    Route::post('/admin/proyek/{id}/addendum', [ProyekWorkflowController::class, 'tambahAddendum'])->name('admin.proyek.addendum.store');
    Route::post('/admin/proyek/{id}/addendum/{add_id}/setujui', [ProyekWorkflowController::class, 'setujuiAddendumKlien'])->name('admin.proyek.addendum.setujui');
    Route::post('/admin/proyek/{id}/addendum/{add_id}/tolak', [ProyekWorkflowController::class, 'tolakAddendumKlien'])->name('admin.proyek.addendum.tolak');
    Route::post('/admin/proyek/{id}/perpanjang', [ProyekWorkflowController::class, 'perpanjangKontrak'])->name('admin.proyek.perpanjang.store');
    Route::post('/admin/proyek/{id}/bongkar', [ProyekWorkflowController::class, 'bongkarDanSelesaikan'])
        ->middleware('throttle:30,1')
        ->name('admin.proyek.bongkar');

    // Monitoring Angsuran / Invoice Seluruh Kontrak
    Route::get('/admin/angsuran', [AngsuranController::class, 'index'])->name('admin.angsuran.index');

    // Sistem Monitoring & Otomatisasi SLA (Terhubung dengan Portal Klien)
    Route::get('/admin/sla', [SlaController::class, 'index'])->name('admin.sla.index');
    Route::post('/admin/sla', [SlaController::class, 'store'])->name('admin.sla.store');
    Route::post('/admin/sla/sync', [SlaController::class, 'syncNow'])->name('admin.sla.sync');
    Route::patch('/admin/sla/{id}', [SlaController::class, 'update'])->name('admin.sla.update');
    Route::put('/admin/sla/policies/{id}', [SlaController::class, 'updatePolicy'])->name('admin.sla.policies.update');
    Route::put('/admin/sla/kontrak/{id}', [SlaController::class, 'updateContractSla'])->name('admin.sla.kontrak.update');
    Route::delete('/admin/sla/{id}', [SlaController::class, 'destroy'])->name('admin.sla.destroy');

    // Notifikasi Jatuh Tempo Invoice (Email & WhatsApp)
    Route::post('/admin/invoice/{id}/kirim-notifikasi', [InvoiceNotifikasiController::class, 'kirim'])
        ->middleware('throttle:20,1')
        ->name('admin.invoice.notifikasi.kirim');
    Route::get('/admin/invoice/{id}/wa-links', [InvoiceNotifikasiController::class, 'getWaLinks'])->name('admin.invoice.notifikasi.wa-links');
    Route::get('/admin/invoice/{id}/riwayat-notifikasi', [InvoiceNotifikasiController::class, 'getRiwayat'])->name('admin.invoice.notifikasi.riwayat');

    // Laporan
    Route::get('/admin/laporan-penyewaan', [LaporanPenyewaanController::class, 'index'])->name('admin.laporan-penyewaan.index');
    Route::get('/admin/laporan-penyewaan/cetak-pdf', [LaporanPenyewaanController::class, 'cetakPdf'])->name('admin.laporan-penyewaan.cetak-pdf');
    Route::get('/admin/laporan-pendapatan', [LaporanPendapatanController::class, 'index'])->name('admin.laporan-pendapatan.index');
    Route::get('/admin/laporan-pendapatan/cetak-pdf', [LaporanPendapatanController::class, 'cetakPdf'])->name('admin.laporan-pendapatan.cetak-pdf');
});

Route::middleware(['auth', 'role:pelanggan'])->group(function () {
    // Dashboard Klien & Switcher Profil Perusahaan
    Route::get('/pelanggan/dashboard', [ClientDashboardController::class, 'index'])->name('pelanggan.dashboard');
    Route::post('/pelanggan/switch-perusahaan', [ClientDashboardController::class, 'switchPerusahaan'])->name('pelanggan.switch-perusahaan');

    // Katalog / Daftar Unit & Keranjang Sewa
    Route::get('/pelanggan/unit', [KatalogController::class, 'index'])->name('pelanggan.unit.index');
    Route::get('/pelanggan/katalog', [KatalogController::class, 'index'])->name('pelanggan.katalog');
    Route::post('/pelanggan/keranjang/tambah/{id}', [KatalogController::class, 'tambahKeranjang'])->name('pelanggan.keranjang.tambah');
    Route::post('/pelanggan/keranjang/update/{id}', [KatalogController::class, 'updateKeranjang'])->name('pelanggan.keranjang.update');
    Route::delete('/pelanggan/keranjang/hapus/{id}', [KatalogController::class, 'hapusKeranjang'])->name('pelanggan.keranjang.hapus');
    Route::delete('/pelanggan/keranjang/kosongkan', [KatalogController::class, 'kosongkanKeranjang'])->name('pelanggan.keranjang.kosongkan');
    Route::get('/pelanggan/keranjang', [KatalogController::class, 'keranjang'])->name('pelanggan.keranjang');
    Route::get('/pelanggan/ajukan-penyewaan', [KatalogController::class, 'keranjang'])->name('pelanggan.penyewaan.create');

    // Tracking Angsuran & Pembayaran Invoice Klien
    Route::get('/pelanggan/angsuran', [ClientAngsuranController::class, 'index'])->name('pelanggan.angsuran.index');
    Route::post('/pelanggan/angsuran/{id}/bayar', [ClientAngsuranController::class, 'bayar'])
        ->middleware('throttle:15,1')
        ->name('pelanggan.angsuran.bayar');

    // Layanan & Tracking SLA Dinamis Klien (Terhubung Otomatis dengan Admin)
    Route::get('/pelanggan/sla', [ClientSlaController::class, 'index'])->name('pelanggan.sla.index');
    Route::post('/pelanggan/sla', [ClientSlaController::class, 'store'])
        ->middleware('throttle:15,1')
        ->name('pelanggan.sla.store');
    Route::post('/pelanggan/sla/{id}/konfirmasi', [ClientSlaController::class, 'konfirmasi'])
        ->middleware('throttle:15,1')
        ->name('pelanggan.sla.konfirmasi');
    Route::post('/pelanggan/sla/kontrak/{id}/evaluasi', [ClientSlaController::class, 'evaluasiKontrak'])
        ->middleware('throttle:15,1')
        ->name('pelanggan.sla.evaluasi');

    // Riwayat Transaksi, Pengajuan & Detail Tracking Proyek
    Route::get('/pelanggan/riwayat', [PermintaanSewaController::class, 'index'])->name('pelanggan.penyewaan.history');
    Route::get('/pelanggan/permintaan', [PermintaanSewaController::class, 'index'])->name('pelanggan.permintaan.index');
    Route::post('/pelanggan/permintaan', [PermintaanSewaController::class, 'store'])
        ->middleware('throttle:15,1')
        ->name('pelanggan.permintaan.store');
    Route::get('/pelanggan/permintaan/{id}', [PermintaanSewaController::class, 'show'])->name('pelanggan.permintaan.show');
    Route::post('/pelanggan/permintaan/{id}/setujui-penawaran', [PermintaanSewaController::class, 'setujuiPenawaran'])
        ->middleware('throttle:15,1')
        ->name('pelanggan.permintaan.setujui-penawaran');
    Route::post('/pelanggan/permintaan/{id}/perpanjang', [PermintaanSewaController::class, 'ajukanPerpanjangan'])
        ->middleware('throttle:15,1')
        ->name('pelanggan.permintaan.perpanjang');
    Route::post('/pelanggan/permintaan/{id}/ajukan-addendum', [PermintaanSewaController::class, 'ajukanAddendum'])
        ->middleware('throttle:15,1')
        ->name('pelanggan.permintaan.ajukan-addendum');
});

Route::middleware('auth')->group(function () {
    Route::get('/files/{type}/{id}/{field?}', [PrivateFileController::class, 'show'])
        ->middleware('throttle:60,1')
        ->whereIn('type', ['penawaran', 'addendum', 'pembayaran', 'dokumen'])
        ->whereNumber('id')
        ->name('private.file');

    Route::get('/profile', [ProfileController::class, 'edit'])->name('profile.edit');
    Route::patch('/profile', [ProfileController::class, 'update'])->name('profile.update');
    Route::delete('/profile', [ProfileController::class, 'destroy'])->name('profile.destroy');
});

require __DIR__.'/auth.php';
