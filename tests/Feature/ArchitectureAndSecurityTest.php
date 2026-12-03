<?php

use App\Models\KontrakAddendum;
use App\Models\KontrakSewa;
use App\Models\Pelanggan;
use App\Models\PembayaranInvoice;
use App\Models\RentalRequest;
use App\Models\Unit;
use App\Models\User;
use Illuminate\Support\Facades\Gate;

test('security headers including CSP are enforced and home redirects work by role', function () {
    $response = $this->get('/login');
    $response->assertStatus(200)
        ->assertHeader('X-Frame-Options', 'SAMEORIGIN')
        ->assertHeader('X-Content-Type-Options', 'nosniff')
        ->assertHeader('Referrer-Policy', 'strict-origin-when-cross-origin')
        ->assertHeader('Permissions-Policy', 'geolocation=(), microphone=(), camera=()')
        ->assertHeader('Content-Security-Policy');

    $this->get('/')->assertRedirect(route('login'));
    $this->get('/dashboard')->assertRedirect(route('login'));

    $admin = User::create([
        'username' => 'secadmin',
        'nama'     => 'Security Admin',
        'email'    => 'secadmin@tera.test',
        'password' => bcrypt('SecretPass123!'),
        'role'     => 'Admin',
    ]);

    $pelangganUser = User::create([
        'username' => 'secclient',
        'nama'     => 'Security Client',
        'email'    => 'secclient@tera.test',
        'password' => bcrypt('SecretPass123!'),
        'role'     => 'Pelanggan',
    ]);

    $this->actingAs($admin)->get('/')->assertRedirect(route('admin.dashboard'));
    $this->actingAs($admin)->get('/dashboard')->assertRedirect(route('admin.dashboard'));
    $this->actingAs($pelangganUser)->get('/')->assertRedirect(route('pelanggan.dashboard'));
    $this->actingAs($pelangganUser)->get('/dashboard')->assertRedirect(route('pelanggan.dashboard'));

    expect(Gate::forUser($admin)->allows('access-admin'))->toBeTrue();
    expect(Gate::forUser($pelangganUser)->allows('access-admin'))->toBeFalse();
    expect(Gate::forUser($pelangganUser)->allows('access-pelanggan'))->toBeTrue();
});

test('refactored admin controllers, Form Requests, services, and API Resources work end-to-end', function () {
    $admin = User::create([
        'username' => 'refadmin',
        'nama'     => 'Refactor Admin',
        'email'    => 'refadmin@tera.test',
        'password' => bcrypt('SecretPass123!'),
        'role'     => 'Admin',
    ]);

    $clientUser = User::create([
        'username' => 'refclient',
        'nama'     => 'PT Mitra Satu',
        'email'    => 'refclient@tera.test',
        'password' => bcrypt('SecretPass123!'),
        'role'     => 'Pelanggan',
    ]);

    $otherClientUser = User::create([
        'username' => 'otherclient',
        'nama'     => 'PT Mitra Dua',
        'email'    => 'otherclient@tera.test',
        'password' => bcrypt('SecretPass123!'),
        'role'     => 'Pelanggan',
    ]);

    // 1. PelangganController::store AJAX via StorePelangganRequest + PelangganResource (no sensitive user fields leaked)
    $pelRes = $this->actingAs($admin)
        ->postJson(route('admin.pelanggan.store'), [
            'nama_perusahaan' => 'PT Nusantara Telekomunikasi',
            'pic_nama'        => 'Budi Santoso',
            'pic_telepon'     => '081234567890',
            'pic_email'       => 'budi@nusantara.test',
            'alamat_kantor'   => 'Jakarta Pusat',
            'status_aktif'    => 'Aktif',
            'link_id_user'    => $clientUser->id_user,
        ]);

    $pelRes->assertStatus(200)
        ->assertJsonPath('success', true)
        ->assertJsonPath('pelanggan.nama_perusahaan', 'PT Nusantara Telekomunikasi')
        ->assertJsonMissingPath('pelanggan.user.password')
        ->assertJsonMissingPath('pelanggan.user.remember_token');

    $pelanggan = Pelanggan::where('nama_perusahaan', 'PT Nusantara Telekomunikasi')->firstOrFail();

    // 2. UnitController::show via UnitDetailResource & UpdateUnitStatusRequest validation
    $unit = Unit::create([
        'kode_unit'   => 'HT-REF-001',
        'nama_unit'   => 'Radio HT Refactor Test',
        'merk'        => 'Motorola',
        'kategori'    => 'Radio HT',
        'harga_sewa'  => 200000,
        'stok'        => 10,
        'stok_total'  => 10,
        'stok_disewa' => 0,
        'status_unit' => 'Tersedia',
    ]);

    $this->actingAs($admin)
        ->getJson(route('admin.units.show', $unit->id_unit))
        ->assertStatus(200)
        ->assertJsonPath('unit.kode_unit', 'HT-REF-001')
        ->assertJsonStructure(['unit', 'gambar_url', 'harga_sewa_fmt', 'harga_jual_fmt', 'riwayat']);

    $this->actingAs($admin)
        ->patch(route('admin.units.status', $unit->id_unit), ['status_unit' => 'INVALID_STATUS'])
        ->assertSessionHasErrors('status_unit');

    // 3. TransaksiController, ProyekWorkflowController, ProyekInvoiceController & KontrakDetailResource
    $req = RentalRequest::create([
        'nomor_request'     => 'REQ/SEWA/202611/0099',
        'id_pelanggan'      => $pelanggan->id_pelanggan,
        'id_user'           => $clientUser->id_user,
        'tipe_transaksi'    => 'Sewa',
        'skema_pembayaran'  => 'Bulanan',
        'lokasi_site'       => 'Site Balikpapan',
        'durasi_sewa_bulan' => 12,
        'status'            => 'Aktif',
        'estimasi_total'    => 24000000,
    ]);

    $kontrak = KontrakSewa::create([
        'id_pelanggan'     => $pelanggan->id_pelanggan,
        'id_request'       => $req->id_request,
        'nomor_kontrak'    => 'TERA/KONT/202611/0099',
        'tipe_transaksi'   => 'Sewa',
        'judul_proyek'     => 'Proyek Radio Balikpapan',
        'lokasi_site'      => 'Site Balikpapan',
        'tgl_mulai'        => now()->toDateString(),
        'tgl_selesai'      => now()->addYear()->toDateString(),
        'durasi_tahun'     => 1,
        'durasi_bulan'     => 12,
        'unit_terpasang'   => 5,
        'nilai_kontrak'    => 24000000,
        'angsuran_bulanan' => 2000000,
        'biaya_otc'        => 0,
        'status_kontrak'   => 'Aktif',
        'id_user'          => $clientUser->id_user,
    ]);

    $req->update(['id_kontrak' => $kontrak->id_kontrak]);

    // TransaksiController::index, create & show JSON (KontrakDetailResource)
    $this->actingAs($admin)->get(route('admin.transaksi.index'))->assertStatus(200);
    $this->actingAs($admin)->get(route('admin.transaksi.create'))->assertStatus(200);
    $this->actingAs($admin)
        ->getJson(route('admin.transaksi.show', $kontrak->id_kontrak))
        ->assertStatus(200)
        ->assertJsonPath('success', true)
        ->assertJsonPath('kontrak.nomor_kontrak', 'TERA/KONT/202611/0099')
        ->assertJsonPath('pelanggan.nama_perusahaan', 'PT Nusantara Telekomunikasi');

    // ProyekWorkflowController::showDetail
    $this->actingAs($admin)
        ->get(route('admin.proyek.detail', $req->id_request))
        ->assertStatus(200)
        ->assertSee('TERA/KONT/202611/0099');

    // ProyekInvoiceController::buatInvoiceDraft (StoreInvoiceDraftRequest) & terbitkanInvoice
    $this->actingAs($admin)
        ->post(route('admin.proyek.invoice.buat', $req->id_request), [
            'tipe'            => 'Bulanan',
            'periode_tagihan' => 'November 2026',
            'tgl_jatuh_tempo' => now()->addDays(14)->toDateString(),
            'total_tagihan'   => 2000000,
        ])
        ->assertRedirect();

    $invoice = PembayaranInvoice::where('id_request', $req->id_request)->firstOrFail();
    expect($invoice->status_bayar)->toBe('Draft');

    $this->actingAs($admin)
        ->patch(route('admin.proyek.invoice.terbitkan', ['id' => $req->id_request, 'inv' => $invoice->id_pembayaran]))
        ->assertRedirect();

    expect($invoice->fresh()->status_bayar)->toBe('Menunggu Pembayaran');

    // InvoiceNotifikasiController via DI + InvoiceNotificationLogResource
    $this->actingAs($admin)
        ->getJson(route('admin.invoice.notifikasi.riwayat', $invoice->id_pembayaran))
        ->assertStatus(200)
        ->assertJsonPath('invoice', $invoice->nomor_invoice);

    $this->actingAs($admin)
        ->getJson(route('admin.invoice.notifikasi.wa-links', $invoice->id_pembayaran))
        ->assertStatus(200)
        ->assertJsonPath('admin_phone', '+62 815-9507-569');

    // 4. Authorization Policies & Anti-IDOR Enforcement
    expect(Gate::forUser($admin)->allows('view', $req))->toBeTrue();
    expect(Gate::forUser($admin)->allows('view', $kontrak))->toBeTrue();

    $this->actingAs($otherClientUser)
        ->get(route('pelanggan.permintaan.show', $req->id_request))
        ->assertStatus(403);
});

test('default admin migration requires env password with zero hardcoded fallback and auto-registers admin when configured', function () {
    $migration = require database_path('migrations/2026_11_28_000002_ensure_default_admin_user_exists.php');

    // 1. Jika env kosong, tidak boleh ada password hardcoded yang membuat akun admin otomatis
    User::whereIn('email', ['admin@tera.com', 'admin.utel@tera.com'])->delete();
    config()->set('tera.default_admin_password', null);
    $migration->up();
    expect(User::where('email', 'admin.utel@tera.com')->first())->toBeNull();

    // 2. Jika TERA_ADMIN_DEFAULT_PASSWORD diset di .env, migrasi otomatis mendaftarkan admin & bisa login
    config()->set('tera.default_admin_password', 'EnvOnlyAdmin#2026');
    $migration->up();

    $admin = User::where('email', 'admin.utel@tera.com')->first();
    expect($admin)->not->toBeNull();
    expect($admin->username)->toBe('admin');
    expect($admin->role)->toBe('Admin');

    $this->post('/login', [
        'login'    => 'admin.utel@tera.com',
        'password' => 'EnvOnlyAdmin#2026',
    ])->assertRedirect(route('admin.dashboard'));

    $this->assertAuthenticatedAs($admin);
});

test('client can submit addendum before contract issuance and contract issuance links it automatically', function () {
    $admin = User::create([
        'username' => 'addadmin',
        'nama'     => 'Admin Addendum',
        'email'    => 'addadmin@tera.test',
        'password' => bcrypt('SecretPass123!'),
        'role'     => 'Admin',
    ]);

    $clientUser = User::create([
        'username' => 'addclient',
        'nama'     => 'Mitra Addendum',
        'email'    => 'addclient@tera.test',
        'password' => bcrypt('SecretPass123!'),
        'role'     => 'Pelanggan',
    ]);

    $pelanggan = Pelanggan::create([
        'id_user'         => $clientUser->id_user,
        'nama_perusahaan' => 'PT Mitra Addendum',
        'pic_nama'        => 'Budi',
        'pic_email'       => 'addclient@tera.test',
        'pic_telepon'     => '08123456789',
        'alamat_kantor'   => 'Purwokerto',
        'status_aktif'    => 'Aktif',
    ]);

    $unit = Unit::create([
        'kode_unit'   => 'ADD-HT-001',
        'nama_unit'   => 'Radio Base Motorola',
        'merk'        => 'Motorola',
        'kategori'    => 'HT Radios',
        'harga_sewa'  => 375000,
        'stok'        => 10,
        'status_unit' => 'Tersedia',
        'is_internal' => false,
    ]);

    $req = RentalRequest::create([
        'nomor_request'          => 'REQ/SEWA/202611/9001',
        'id_user'                => $clientUser->id_user,
        'id_pelanggan'           => $pelanggan->id_pelanggan,
        'id_kontrak'             => null,
        'nama_klien'             => 'PT Mitra Addendum',
        'lokasi_site'            => 'Purwokerto',
        'durasi_sewa_bulan'      => 12,
        'estimasi_nilai_bulanan' => 375000,
        'estimasi_total'         => 4500000,
        'status'                 => 'Baru',
        'tahap_proses'           => 'Permohonan Masuk',
    ]);

    $this->actingAs($clientUser)
        ->post(route('pelanggan.permintaan.ajukan-addendum', $req->id_request), [
            'judul_addendum'  => 'Penambahan 1 Unit HT Lapangan',
            'tanggal_efektif' => '2026-11-30',
            'durasi_bulan'    => 6,
            'id_unit'         => $unit->id_unit,
            'total_unit'      => 1,
            'catatan'         => 'Kebutuhan operasional site tambahan',
        ])
        ->assertRedirect()
        ->assertSessionHas('success');

    $addendum = KontrakAddendum::where('id_request', $req->id_request)->first();
    expect($addendum)->not->toBeNull();
    expect($addendum->id_kontrak)->toBeNull();
    expect($addendum->status_addendum)->toBe('Menunggu Review');
    expect((float) $addendum->tambahan_bulanan)->toBe(375000.0);

    $this->actingAs($admin)
        ->post(route('admin.proyek.kontrak.terbitkan', $req->id_request), [
            'judul_proyek'   => 'Sewa Perangkat Radio - PT Mitra Addendum',
            'lokasi_site'    => 'Purwokerto',
            'tgl_mulai'      => '2026-11-30',
            'tgl_selesai'    => '2027-11-30',
            'durasi_bulan'   => 12,
            'nilai_kontrak'  => 4500000,
            'biaya_otc'      => 0,
            'status_kontrak' => 'Aktif',
        ])
        ->assertRedirect();

    $req->refresh();
    $addendum->refresh();
    expect($req->id_kontrak)->not->toBeNull();
    expect($addendum->id_kontrak)->toBe($req->id_kontrak);
});


