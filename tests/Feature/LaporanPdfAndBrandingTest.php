<?php

use App\Models\KontrakSewa;
use App\Models\Pelanggan;
use App\Models\PembayaranInvoice;
use App\Models\RentalRequest;
use App\Models\RentalRequestItem;
use App\Models\Unit;
use App\Models\User;

test('login, register, and forgot password pages render centered auth card with glowing floating spans', function () {
    $this->get('/login')
        ->assertStatus(200)
        ->assertSee('Welcome Back')
        ->assertSee('Please enter your account details to manage access')
        ->assertSee('Email Address')
        ->assertSee('Forgot Password?')
        ->assertSee('tera-logo-navy.png')
        ->assertSee('auth-card')
        ->assertSee('auth-brand-divider')
        ->assertSee('auth-card-divider')
        ->assertSee('auth-ambient-stage')
        ->assertSee('auth-float-chip')
        ->assertSee('PT Utama Telekomindo')
        ->assertSee('UTEL')
        ->assertSee('B2B')
        ->assertDontSee('auth-brand-b2b-pill')
        ->assertDontSee('Please enter your credentials to manage your inventory');

    $this->get('/register')
        ->assertStatus(200)
        ->assertSee('Create New Account')
        ->assertSee('Full Name')
        ->assertSee('Email Address')
        ->assertSee('Confirm Password')
        ->assertSee('Already have an account?')
        ->assertSee('auth-card');

    $this->get('/forgot-password')
        ->assertStatus(200)
        ->assertSee('Forgot Password?')
        ->assertSee('Send Password Reset Code')
        ->assertSee('auth-card');
});

test('all active TERA and U-tel brand logo assets exist and HTTP security headers are enforced', function () {
    expect(file_exists(public_path('images/tera-logo-navy.png')))->toBeTrue();
    expect(file_exists(public_path('images/tera-favicon.png')))->toBeTrue();
    expect(file_exists(public_path('images/utel-logo.png')))->toBeTrue();
    expect(file_exists(public_path('images/tera-logo-white.png')))->toBeFalse();
    expect(file_exists(public_path('images/tera-logo-mark.png')))->toBeFalse();

    $response = $this->get('/login');
    $response->assertHeader('X-Frame-Options', 'SAMEORIGIN')
        ->assertHeader('X-Content-Type-Options', 'nosniff')
        ->assertHeader('Referrer-Policy', 'strict-origin-when-cross-origin');
});

test('admin can render corporate UTEL PDF print views for penyewaan and pendapatan', function () {
    $admin = User::create([
        'username' => 'pdfadmin',
        'nama' => 'Tetiana Admin',
        'email' => 'pdfadmin@tera.com',
        'password' => bcrypt('password123'),
        'role' => 'Admin',
    ]);

    $clientUser = User::create([
        'username' => 'pdfclient',
        'nama' => 'Andi Pratama',
        'email' => 'pdfclient@tera.com',
        'password' => bcrypt('TestPass123!'),
        'role' => 'Pelanggan',
    ]);

    $pelanggan = Pelanggan::create([
        'id_user' => $clientUser->id_user,
        'nama_perusahaan' => 'PT Energi Khatulistiwa Hulu Tbk',
        'pic_nama' => 'Andi Pratama',
        'pic_email' => 'andi@khatulistiwa.example.id',
        'pic_telepon' => '08123456789',
        'alamat_kantor' => 'Jakarta Selatan',
        'npwp' => '01.234.567.8-901.000',
        'status_aktif' => 'Aktif',
    ]);

    $unit = Unit::create([
        'kode_unit' => 'HT-MOT-CP1660-PDF',
        'nama_unit' => 'Radio HT Motorola CP1660 UHF',
        'merk' => 'Motorola',
        'kategori' => 'Radio HT',
        'harga_sewa' => 175000,
        'stok' => 10,
        'stok_total' => 15,
        'stok_disewa' => 5,
        'status_unit' => 'Disewa',
        'klien_aktif' => $pelanggan->nama_perusahaan,
    ]);

    $req = RentalRequest::create([
        'nomor_request' => 'REQ-PDF-001',
        'id_pelanggan' => $pelanggan->id_pelanggan,
        'id_user' => $clientUser->id_user,
        'durasi_sewa_bulan' => 12,
        'skema_pembayaran' => 'Angsuran Bulanan',
        'lokasi_site' => 'Demo Field Site',
        'status' => 'Aktif',
        'estimasi_total' => 10500000,
    ]);

    RentalRequestItem::create([
        'id_request' => $req->id_request,
        'id_unit' => $unit->id_unit,
        'nama_unit_snapshot' => $unit->nama_unit,
        'jumlah' => 5,
        'harga_per_bulan' => 175000,
        'subtotal_per_bulan' => 875000,
    ]);

    $kontrak = KontrakSewa::create([
        'id_pelanggan' => $pelanggan->id_pelanggan,
        'id_request' => $req->id_request,
        'nomor_kontrak' => 'TERA-DEMO-001',
        'tipe_transaksi' => 'Sewa',
        'judul_proyek' => 'Radio HT Communication at Demo Field',
        'lokasi_site' => 'Demo Field Site',
        'tgl_mulai' => now()->subMonths(2),
        'tgl_selesai' => now()->addMonths(10),
        'durasi_tahun' => 1,
        'durasi_bulan' => 12,
        'unit_terpasang' => 5,
        'nilai_kontrak' => 12000000,
        'angsuran_bulanan' => 875000,
        'biaya_otc' => 1500000,
        'status_kontrak' => 'Aktif',
        'id_user' => $admin->id_user,
    ]);

    PembayaranInvoice::create([
        'id_kontrak' => $kontrak->id_kontrak,
        'id_request' => $req->id_request,
        'nomor_invoice' => '066/INV-UTEL/IX/2026',
        'periode_tagihan' => '01 Agust 26 - 31 Agust 26',
        'tipe' => 'Bulanan',
        'total_tagihan' => 875000,
        'tgl_jatuh_tempo' => now()->subDays(15),
        'status_bayar' => 'Lunas',
    ]);

    $resPenyewaan = $this->actingAs($admin)->get(route('admin.laporan-penyewaan.cetak-pdf'));
    $resPenyewaan->assertStatus(200)
        ->assertSee('utel-logo.png')
        ->assertSee('tera-logo-navy.png')
        ->assertSee('SALINAN TERKENDALI')
        ->assertSee('PT. UTAMA TELEKOMINDO')
        ->assertSee('LAPORAN PENYEWAAN')
        ->assertSee('Radio HT Motorola CP1660 UHF')
        ->assertSee('TERA-DEMO-001')
        ->assertSee('+62 815-9507-569')
        ->assertSee('pt.utama@ymail.com')
        ->assertSee('info@utel.co.id')
        ->assertSee('REPORTED BY')
        ->assertSee('Initial');

    $resPendapatan = $this->actingAs($admin)->get(route('admin.laporan-pendapatan.cetak-pdf', [
        'kontrak_id' => $kontrak->id_kontrak,
    ]));
    $resPendapatan->assertStatus(200)
        ->assertSee('utel-logo.png')
        ->assertSee('tera-logo-navy.png')
        ->assertSee('CONTRACT EXPENDITURE REPORT')
        ->assertSee('SALINAN TERKENDALI')
        ->assertSee('066/INV-UTEL/IX/2026')
        ->assertSee('TOTAL INVOICE VALUE TO DATE')
        ->assertSee('REMAINING CONTRACT VALUE')
        ->assertSee('EXHIBIT C')
        ->assertSee('SCHEDULE OF RATES AND COMPENSATION')
        ->assertSee('+62 815-9507-569')
        ->assertSee('pt.utama@ymail.com')
        ->assertSee('info@utel.co.id')
        ->assertSee('REPORTED BY');

    $resPendapatanConsolidated = $this->actingAs($admin)->get(route('admin.laporan-pendapatan.cetak-pdf'));
    $resPendapatanConsolidated->assertStatus(200)
        ->assertSee('utel-logo.png')
        ->assertSee('CONTRACT EXPENDITURE REPORT')
        ->assertSee('SALINAN TERKENDALI')
        ->assertSee('066/INV-UTEL/IX/2026');

    $this->actingAs($admin)
        ->get(route('admin.dashboard'))
        ->assertStatus(200)
        ->assertSee('sidebar-brand-icon-bg')
        ->assertSee('tera-logo-navy.png')
        ->assertSee('sidebar-brand-wordmark')
        ->assertSee('+62 815-9507-569')
        ->assertSee('pt.utama@ymail.com')
        ->assertSee('info@utel.co.id');

    $this->actingAs($clientUser)
        ->get(route('pelanggan.dashboard'))
        ->assertStatus(200)
        ->assertSee('topnav-brand-icon-bg')
        ->assertSee('tera-logo-navy.png')
        ->assertSee('topnav-brand-name')
        ->assertSee('+62 815-9507-569')
        ->assertSee('pt.utama@ymail.com')
        ->assertSee('info@utel.co.id');

    $this->actingAs($clientUser)
        ->get(route('admin.laporan-pendapatan.cetak-pdf'))
        ->assertStatus(403);
});
