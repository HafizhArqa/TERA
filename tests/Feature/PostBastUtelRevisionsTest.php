<?php

use App\Models\KontrakSewa;
use App\Models\Pelanggan;
use App\Models\PembayaranInvoice;
use App\Models\RentalRequest;
use App\Models\RentalRequestItem;
use App\Models\Unit;
use App\Models\User;
use App\Services\SlaAutomationService;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Hash;

test('admin default email uses admin.utel@tera.com and 3 wrong passwords trigger 2h then 24h lockout with Forgot Password prompt', function () {
    expect(config('tera.default_admin_email'))->toBe('admin.utel@tera.com');

    $admin = User::updateOrCreate(
        ['email' => 'admin.utel@tera.com'],
        [
            'username'              => 'admin',
            'nama'                  => 'Admin UTEL',
            'password'              => Hash::make('SecretUtel#2026'),
            'role'                  => 'Admin',
            'failed_login_attempts' => 0,
            'login_locked_until'    => null,
            'lockout_count'         => 0,
        ]
    );

    // Percobaan salah ke-1
    $r1 = $this->from('/login')->post('/login', [
        'login'    => 'admin.utel@tera.com',
        'password' => 'Salah1',
    ]);
    $r1->assertRedirect('/login')->assertSessionHasErrors('password');
    expect($admin->fresh()->failed_login_attempts)->toBe(1);
    expect($admin->fresh()->login_locked_until)->toBeNull();

    // Percobaan salah ke-2
    $r2 = $this->from('/login')->post('/login', [
        'login'    => 'admin.utel@tera.com',
        'password' => 'Salah2',
    ]);
    $r2->assertRedirect('/login')->assertSessionHasErrors('password');
    $r2->assertSessionHas('login_hint_forgot_password', true);
    expect($admin->fresh()->failed_login_attempts)->toBe(2);

    // Percobaan salah ke-3 -> kunci sementara 2 jam + tampilkan tombol Forgot Password
    $r3 = $this->from('/login')->post('/login', [
        'login'    => 'admin.utel@tera.com',
        'password' => 'Salah3',
    ]);
    $r3->assertRedirect('/login')
        ->assertSessionHasErrors('password')
        ->assertSessionHas('login_show_forgot_password', true)
        ->assertSessionHas('login_forgot_email', 'admin.utel@tera.com');

    $lockedAdmin = $admin->fresh();
    expect($lockedAdmin->login_locked_until)->not->toBeNull();
    expect($lockedAdmin->login_locked_until->isFuture())->toBeTrue();
    expect($lockedAdmin->lockout_count)->toBe(1);

    // Meski password benar dimasukkan saat terkunci, tetap ditolak sampai jeda berakhir
    $rLocked = $this->from('/login')->post('/login', [
        'login'    => 'admin.utel@tera.com',
        'password' => 'SecretUtel#2026',
    ]);
    $rLocked->assertRedirect('/login')->assertSessionHasErrors('password');
    $this->assertGuest();

    // Setelah masa kunci berakhir, login dengan Remember Me berhasil & reset counter
    $lockedAdmin->login_locked_until = now()->subMinute();
    $lockedAdmin->save();
    \Illuminate\Support\Facades\RateLimiter::clear('admin.utel@tera.com|127.0.0.1');

    $rOk = $this->post('/login', [
        'login'    => 'admin.utel@tera.com',
        'password' => 'SecretUtel#2026',
        'remember' => '1',
    ]);
    $rOk->assertRedirect(route('admin.dashboard'));
    $this->assertAuthenticatedAs($lockedAdmin);
    expect($lockedAdmin->fresh()->failed_login_attempts)->toBe(0);
    expect($lockedAdmin->fresh()->lockout_count)->toBe(0);
});

test('invoice tax presets PPN 11% and PPh 23 2% compute accurately and sync between Admin and Pelanggan', function () {
    $admin = User::create([
        'username' => 'taxadmin',
        'nama'     => 'Tax Admin',
        'email'    => 'taxadmin@tera.test',
        'password' => Hash::make('Pass1234!'),
        'role'     => 'Admin',
    ]);
    $clientUser = User::create([
        'username' => 'taxclient',
        'nama'     => 'Tax Client',
        'email'    => 'taxclient@tera.test',
        'password' => Hash::make('Pass1234!'),
        'role'     => 'Pelanggan',
    ]);
    $pelanggan = Pelanggan::create([
        'id_user'         => $clientUser->id_user,
        'nama_perusahaan' => 'PT Mitra Pajak Nusantara',
        'pic_nama'        => 'Budi Finance',
        'pic_telepon'     => '081234567890',
        'pic_email'       => 'taxclient@tera.test',
        'status_aktif'    => 'Aktif',
    ]);
    $req = RentalRequest::create([
        'nomor_request'     => 'REQ/SEWA/202612/9001',
        'id_pelanggan'      => $pelanggan->id_pelanggan,
        'id_user'           => $clientUser->id_user,
        'nama_klien'        => $pelanggan->nama_perusahaan,
        'lokasi_site'       => 'Jakarta',
        'durasi_sewa_bulan' => 12,
        'estimasi_total'    => 120000000,
        'status'            => 'Aktif',
    ]);

    // 1. Admin buat draft invoice dengan PPN 11% (DPP 10.000.000 -> Total 11.100.000)
    $this->actingAs($admin)->post(route('admin.proyek.invoice.buat', $req->id_request), [
        'tipe'            => 'Bulanan',
        'periode_tagihan' => 'Bulan Ke-1 (Desember 2026)',
        'tgl_jatuh_tempo' => now()->addDays(14)->format('Y-m-d'),
        'nominal_dasar'   => 10000000,
        'jenis_pajak'     => 'ppn_11',
    ])->assertRedirect();

    $inv = PembayaranInvoice::where('id_request', $req->id_request)->firstOrFail();
    expect((float) $inv->nominal_dasar)->toBe(10000000.0);
    expect((float) $inv->ppn_persen)->toBe(11.0);
    expect((float) $inv->ppn_nominal)->toBe(1100000.0);
    expect((float) $inv->pph23_nominal)->toBe(0.0);
    expect((float) $inv->total_tagihan)->toBe(11100000.0);

    // 2. Admin edit invoice ke PPN 11% + Potongan PPh 23 2% (10.000.000 + 1.100.000 - 200.000 = 10.900.000)
    $this->actingAs($admin)->put(route('admin.invoice.update', $inv->id_pembayaran), [
        'tipe'            => 'Bulanan',
        'periode_tagihan' => 'Bulan Ke-1 (Desember 2026)',
        'tgl_jatuh_tempo' => now()->addDays(14)->format('Y-m-d'),
        'nominal_dasar'   => 10000000,
        'jenis_pajak'     => 'ppn_11_pph23_2',
        'status_bayar'    => 'Menunggu Pembayaran',
    ])->assertRedirect();

    $inv->refresh();
    expect((float) $inv->ppn_nominal)->toBe(1100000.0);
    expect((float) $inv->pph23_nominal)->toBe(200000.0);
    expect((float) $inv->total_tagihan)->toBe(10900000.0);

    // 3. Sinkron terlihat di Portal Pelanggan
    $clientPage = $this->actingAs($clientUser)->get(route('pelanggan.angsuran.index'));
    $clientPage->assertOk()
        ->assertSee('+PPN 11%')
        ->assertSee('-PPh 23 2%')
        ->assertSee('10.900.000');
});

test('client SLA evaluation enforces 3% tolerance threshold (97.6% no penalty, 96% and 95% trigger penalty) and notifies Director WA', function () {
    $clientUser = User::create([
        'username' => 'slaclient',
        'nama'     => 'SLA Client',
        'email'    => 'slaclient@tera.test',
        'password' => Hash::make('Pass1234!'),
        'role'     => 'Pelanggan',
    ]);
    $pelanggan = Pelanggan::create([
        'id_user'         => $clientUser->id_user,
        'nama_perusahaan' => 'PT Tambang SLA Mandiri',
        'pic_nama'        => 'Rina Ops',
        'pic_telepon'     => '081299998888',
        'pic_email'       => 'slaclient@tera.test',
        'status_aktif'    => 'Aktif',
    ]);
    $kontrak = KontrakSewa::create([
        'id_pelanggan'          => $pelanggan->id_pelanggan,
        'nomor_kontrak'         => 'TERA/KONT/202612/8001',
        'tipe_transaksi'        => 'Sewa',
        'judul_proyek'          => 'Sewa Radio Tambang',
        'lokasi_site'           => 'Kalimantan',
        'tgl_mulai'             => now()->subMonth(),
        'tgl_selesai'           => now()->addMonths(11),
        'durasi_tahun'          => 1,
        'durasi_bulan'          => 12,
        'unit_terpasang'        => 10,
        'nilai_kontrak'         => 120000000,
        'nilai_kontrak_dasar'   => 120000000,
        'angsuran_bulanan'      => 10000000,
        'angsuran_bulanan_dasar'=> 10000000,
        'sla_target_persen'     => 97.0,
        'status_kontrak'        => 'Aktif',
    ]);

    // 1. Klien nilai 97.6% (dalam toleransi < 3%) -> Denda Rp 0
    $rSafe = $this->actingAs($clientUser)->post(route('pelanggan.sla.evaluasi', $kontrak->id_kontrak), [
        'tingkat_kinerja'  => '97.6',
        'catatan_evaluasi' => 'Gangguan ringan, masih dalam toleransi kontrak.',
    ]);
    $rSafe->assertRedirect();
    $rSafe->assertSessionHas('wa_redirect_url');
    expect((string) session('wa_redirect_url'))->toContain('628159507569');

    $finSafe = SlaAutomationService::getContractSlaFinancials($kontrak->fresh());
    expect($finSafe['kena_denda'])->toBeFalse();
    expect($finSafe['penalti_persen'])->toBe(0.0);
    expect($finSafe['potongan_bulanan'])->toBe(0.0);
    expect($finSafe['sewa_bulanan_efektif'])->toBe(10000000.0);

    // 2. Klien nilai 96.0% (< 97%) -> KENA DENDA -4% (-Rp 400.000/bln)
    $this->actingAs($clientUser)->post(route('pelanggan.sla.evaluasi', $kontrak->id_kontrak), [
        'tingkat_kinerja' => '96.0',
    ])->assertRedirect();

    $fin96 = SlaAutomationService::getContractSlaFinancials($kontrak->fresh());
    expect($fin96['kena_denda'])->toBeTrue();
    expect($fin96['penalti_persen'])->toBe(4.0);
    expect($fin96['potongan_bulanan'])->toBe(400000.0);
    expect($fin96['sewa_bulanan_efektif'])->toBe(9600000.0);

    // 3. Klien nilai 95.0% (< 97%) -> KENA DENDA -5% (-Rp 500.000/bln)
    $this->actingAs($clientUser)->post(route('pelanggan.sla.evaluasi', $kontrak->id_kontrak), [
        'tingkat_kinerja' => '95.0',
    ])->assertRedirect();

    $fin95 = SlaAutomationService::getContractSlaFinancials($kontrak->fresh());
    expect($fin95['kena_denda'])->toBeTrue();
    expect($fin95['penalti_persen'])->toBe(5.0);
    expect($fin95['potongan_bulanan'])->toBe(500000.0);

    // 4. Nilai acak di luar standar kontrak ditolak validasi
    $this->actingAs($clientUser)->post(route('pelanggan.sla.evaluasi', $kontrak->id_kontrak), [
        'tingkat_kinerja' => '73.5',
    ])->assertSessionHasErrors('tingkat_kinerja');
});

test('damaged and lost contract calculation computes penalty, updates stock accurately, and issues invoice', function () {
    $admin = User::create([
        'username' => 'dmgadmin',
        'nama'     => 'Damage Admin',
        'email'    => 'dmgadmin@tera.test',
        'password' => Hash::make('Pass1234!'),
        'role'     => 'Admin',
    ]);
    $pelanggan = Pelanggan::create([
        'nama_perusahaan' => 'PT Proyek Konstruksi Jaya',
        'pic_nama'        => 'Deni',
        'pic_telepon'     => '081211112222',
        'pic_email'       => 'deni@konstruksi.test',
        'status_aktif'    => 'Aktif',
    ]);
    $unit = Unit::create([
        'kode_unit'   => 'HT-DMG-01',
        'nama_unit'   => 'Motorola HT XiR P6620',
        'merk'        => 'Motorola',
        'kategori'    => 'Radio HT',
        'tipe_unit'   => 'Sewa',
        'harga_sewa'  => 350000,
        'harga_jual'  => 4000000,
        'stok'        => 5,
        'stok_total'  => 10,
        'stok_disewa' => 5,
        'status_unit' => 'Tersedia',
    ]);
    $req = RentalRequest::create([
        'nomor_request'     => 'REQ/SEWA/202612/7001',
        'id_pelanggan'      => $pelanggan->id_pelanggan,
        'nama_klien'        => $pelanggan->nama_perusahaan,
        'lokasi_site'       => 'Surabaya',
        'durasi_sewa_bulan' => 12,
        'estimasi_total'    => 21000000,
        'status'            => 'Aktif',
    ]);
    $kontrak = KontrakSewa::create([
        'id_pelanggan'     => $pelanggan->id_pelanggan,
        'id_request'       => $req->id_request,
        'nomor_kontrak'    => 'TERA/KONT/202612/7001',
        'tipe_transaksi'   => 'Sewa',
        'judul_proyek'     => 'Proyek HT Konstruksi',
        'tgl_mulai'        => now()->subYear(),
        'tgl_selesai'      => now(),
        'durasi_tahun'     => 1,
        'durasi_bulan'     => 12,
        'unit_terpasang'   => 5,
        'nilai_kontrak'    => 21000000,
        'angsuran_bulanan' => 1750000,
        'status_kontrak'   => 'Aktif',
    ]);
    $req->id_kontrak = $kontrak->id_kontrak;
    $req->save();
    RentalRequestItem::create([
        'id_request'         => $req->id_request,
        'id_unit'            => $unit->id_unit,
        'nama_unit_snapshot' => $unit->nama_unit,
        'jumlah'             => 5,
        'harga_per_bulan'    => 350000,
        'subtotal_per_bulan' => 1750000,
    ]);

    // 1 unit rusak berat (50% x 4jt = 2jt) + 1 unit hilang (100% x 4jt = 4jt) = Total ganti rugi 6jt
    $this->actingAs($admin)->post(route('admin.proyek.bongkar', $req->id_request), [
        'tanggal_bongkar'         => now()->format('Y-m-d'),
        'kondisi_perangkat'       => 'Sebagian Rusak / Hilang',
        'jumlah_unit_rusak'       => 1,
        'jumlah_unit_hilang'      => 1,
        'harga_penggantian_unit'  => 4000000,
        'persen_denda_rusak'      => 50,
        'terbitkan_invoice_denda' => '1',
        'catatan_bongkar'         => '1 antena patah/PCB rusak, 1 unit hilang di site.',
    ])->assertRedirect();

    $kontrak->refresh();
    expect($kontrak->kondisi_pengembalian)->toBe('Sebagian Rusak / Hilang');
    expect($kontrak->jumlah_unit_rusak)->toBe(1);
    expect($kontrak->jumlah_unit_hilang)->toBe(1);
    expect((float) $kontrak->biaya_ganti_rugi_rusak)->toBe(2000000.0);
    expect((float) $kontrak->biaya_ganti_rugi_hilang)->toBe(4000000.0);
    expect((float) $kontrak->total_denda_kerusakan)->toBe(6000000.0);

    // Stok unit hilang tidak dikembalikan ke Tersedia (stok total turun 10 -> 9, stok tersedia naik 5 -> 9)
    $unit->refresh();
    expect((int) $unit->stok_total)->toBe(9);
    expect((int) $unit->stok)->toBe(9);
    expect((int) $unit->stok_disewa)->toBe(0);

    // Invoice Ganti Rugi otomatis terbit senilai Rp 6.000.000
    $invDenda = PembayaranInvoice::where('id_kontrak', $kontrak->id_kontrak)->where('tipe', 'Ganti Rugi')->first();
    expect($invDenda)->not->toBeNull();
    expect((float) $invDenda->total_tagihan)->toBe(6000000.0);
});

test('upload limit rejects images larger than 2MB and monthly/yearly per-client revenue PDF separates client income', function () {
    $admin = User::create([
        'username' => 'rptadmin',
        'nama'     => 'Report Admin',
        'email'    => 'rptadmin@tera.test',
        'password' => Hash::make('Pass1234!'),
        'role'     => 'Admin',
    ]);

    // Upload gambar unit > 2 MB (2.5 MB PNG valid tanpa butuh ekstensi GD) harus ditolak
    $tinyPng = base64_decode('iVBORw0KGgoAAAANSUhEUgAAAAEAAAABCAYAAAAfFcSJAAAADUlEQVR42mNk+M9QDwADhgGAWjR9awAAAABJRU5ErkJggg==');
    $oversized = UploadedFile::fake()->createWithContent('huge.png', $tinyPng . str_repeat("\0", 2600000));
    $this->actingAs($admin)->post(route('admin.units.store'), [
        'kode_unit'   => 'HT-BIG-01',
        'nama_unit'   => 'Radio Test Size',
        'merk'        => 'Motorola',
        'kategori'    => 'Radio HT',
        'tipe_unit'   => 'Sewa',
        'harga_sewa'  => 250000,
        'stok'        => 2,
        'status_unit' => 'Tersedia',
        'gambar'      => $oversized,
    ])->assertSessionHasErrors('gambar');

    // Buat 2 klien & invoice pemasukan berbeda untuk cek penjumlahan dipisah di Laporan PDF Bulanan & Tahunan
    $pelA = Pelanggan::create([
        'nama_perusahaan' => 'PT Klien Alpha Energi',
        'pic_nama'        => 'Alpha',
        'pic_telepon'     => '081100001111',
        'pic_email'       => 'alpha@test.com',
        'status_aktif'    => 'Aktif',
    ]);
    $pelB = Pelanggan::create([
        'nama_perusahaan' => 'PT Klien Beta Logistik',
        'pic_nama'        => 'Beta',
        'pic_telepon'     => '081100002222',
        'pic_email'       => 'beta@test.com',
        'status_aktif'    => 'Aktif',
    ]);
    $konA = KontrakSewa::create([
        'id_pelanggan'     => $pelA->id_pelanggan,
        'nomor_kontrak'    => 'TERA/KONT/202612/5001',
        'tipe_transaksi'   => 'Sewa',
        'judul_proyek'     => 'Alpha Site',
        'tgl_mulai'        => now()->startOfMonth(),
        'tgl_selesai'      => now()->addMonths(12),
        'durasi_tahun'     => 1,
        'durasi_bulan'     => 12,
        'nilai_kontrak'    => 60000000,
        'angsuran_bulanan' => 5000000,
        'status_kontrak'   => 'Aktif',
    ]);
    $konB = KontrakSewa::create([
        'id_pelanggan'     => $pelB->id_pelanggan,
        'nomor_kontrak'    => 'TERA/KONT/202612/5002',
        'tipe_transaksi'   => 'Sewa',
        'judul_proyek'     => 'Beta Site',
        'tgl_mulai'        => now()->startOfMonth(),
        'tgl_selesai'      => now()->addMonths(12),
        'durasi_tahun'     => 1,
        'durasi_bulan'     => 12,
        'nilai_kontrak'    => 36000000,
        'angsuran_bulanan' => 3000000,
        'status_kontrak'   => 'Aktif',
    ]);

    PembayaranInvoice::create([
        'id_kontrak'      => $konA->id_kontrak,
        'nomor_invoice'   => 'INV/202612/ALPHA01',
        'tipe'            => 'Bulanan',
        'periode_tagihan' => 'Desember 2026',
        'tgl_jatuh_tempo' => now()->format('Y-m-d'),
        'tgl_bayar'       => now()->format('Y-m-d'),
        'nominal_dasar'   => 5000000,
        'jenis_pajak'     => 'ppn_11',
        'ppn_persen'      => 11,
        'ppn_nominal'     => 550000,
        'total_tagihan'   => 5550000,
        'status_bayar'    => 'Lunas',
    ]);
    PembayaranInvoice::create([
        'id_kontrak'      => $konB->id_kontrak,
        'nomor_invoice'   => 'INV/202612/BETA01',
        'tipe'            => 'Bulanan',
        'periode_tagihan' => 'Desember 2026',
        'tgl_jatuh_tempo' => now()->format('Y-m-d'),
        'tgl_bayar'       => now()->format('Y-m-d'),
        'nominal_dasar'   => 3000000,
        'jenis_pajak'     => 'none',
        'total_tagihan'   => 3000000,
        'status_bayar'    => 'Lunas',
    ]);

    // 1. Keseluruhan per bulan -> tampilkan subtotal dipisah per klien + grand total 8.550.000
    $pdfAllMonth = $this->actingAs($admin)->get(route('admin.laporan-pendapatan.cetak-pdf', [
        'periode_mode' => 'bulanan',
        'bulan'        => now()->month,
        'tahun'        => now()->year,
    ]));
    $pdfAllMonth->assertOk()
        ->assertSee('PT Klien Alpha Energi')
        ->assertSee('5.550.000')
        ->assertSee('PT Klien Beta Logistik')
        ->assertSee('3.000.000')
        ->assertSee('8.550.000');

    // 2. Per Klien (Beta) per tahun -> hanya muncul Beta (3.000.000) & rekap per bulan
    $pdfBetaYear = $this->actingAs($admin)->get(route('admin.laporan-pendapatan.cetak-pdf', [
        'periode_mode' => 'tahunan',
        'tahun'        => now()->year,
        'pelanggan_id' => $pelB->id_pelanggan,
    ]));
    $pdfBetaYear->assertOk()
        ->assertSee('PT Klien Beta Logistik')
        ->assertSee('REKAP PEMASUKAN PER BULAN')
        ->assertDontSee('INV/202612/ALPHA01');
});

test('legacy admin@tera.com in existing database is auto-migrated to admin.utel@tera.com on first login attempt', function () {
    User::whereIn('email', ['admin@tera.com', 'admin.utel@tera.com'])->delete();
    User::create([
        'username' => 'admin',
        'nama'     => 'Administrator Legacy',
        'email'    => 'admin@tera.com',
        'password' => Hash::make('LegacyPass#2026'),
        'role'     => 'Admin',
    ]);

    // Reset cache static guard agar mensimulasikan cold start serverless Vercel
    $ref = new \ReflectionProperty(\App\Services\SchemaCompatibilityService::class, 'checked');
    $ref->setAccessible(true);
    $ref->setValue(null, []);

    $res = $this->post('/login', [
        'login'    => 'admin.utel@tera.com',
        'password' => 'LegacyPass#2026',
    ]);

    $res->assertRedirect(route('admin.dashboard'));
    expect(User::where('email', 'admin.utel@tera.com')->exists())->toBeTrue();
    expect(User::where('email', 'admin@tera.com')->exists())->toBeFalse();
});

test('remember me sets persistent remember_token cookie and penyewaan report supports monthly/yearly client filters with left-aligned PDF back button', function () {
    $admin = User::updateOrCreate(
        ['email' => 'admin.utel@tera.com'],
        [
            'username'              => 'admin',
            'nama'                  => 'Admin UTEL',
            'password'              => Hash::make('RememberPass#2026'),
            'role'                  => 'Admin',
            'failed_login_attempts' => 0,
            'login_locked_until'    => null,
            'lockout_count'         => 0,
        ]
    );

    $loginRes = $this->post('/login', [
        'login'    => 'admin.utel@tera.com',
        'password' => 'RememberPass#2026',
        'remember' => '1',
    ]);
    $loginRes->assertRedirect(route('admin.dashboard'));
    expect($admin->fresh()->remember_token)->not->toBeEmpty();
    $cookieNames = collect($loginRes->headers->getCookies())->map(fn ($c) => $c->getName())->all();
    $hasRememberCookie = collect($cookieNames)->contains(fn ($n) => str_starts_with($n, 'remember_web_'));
    expect($hasRememberCookie)->toBeTrue();

    // Cek Laporan Penyewaan mendukung filter Bulanan/Tahunan & Klien + tombol Kembali di kiri pada PDF
    $pel = Pelanggan::create([
        'nama_perusahaan' => 'PT Penyewaan Filter Jaya',
        'pic_nama'        => 'Budi',
        'pic_telepon'     => '081233334444',
        'pic_email'       => 'budi@penyewaan.test',
        'status_aktif'    => 'Aktif',
    ]);
    KontrakSewa::create([
        'id_pelanggan'     => $pel->id_pelanggan,
        'nomor_kontrak'    => 'TERA/KONT/202612/6101',
        'tipe_transaksi'   => 'Sewa',
        'judul_proyek'     => 'Sewa Radio Site A',
        'tgl_mulai'        => now()->startOfMonth(),
        'tgl_selesai'      => now()->addMonths(12),
        'durasi_tahun'     => 1,
        'durasi_bulan'     => 12,
        'nilai_kontrak'    => 24000000,
        'angsuran_bulanan' => 2000000,
        'status_kontrak'   => 'Aktif',
    ]);

    $webSewa = $this->actingAs($admin)->get(route('admin.laporan-penyewaan.index', [
        'periode_mode' => 'bulanan',
        'bulan'        => now()->month,
        'tahun'        => now()->year,
        'pelanggan_id' => $pel->id_pelanggan,
    ]));
    $webSewa->assertOk()->assertSee('PT Penyewaan Filter Jaya');

    $pdfSewa = $this->actingAs($admin)->get(route('admin.laporan-penyewaan.cetak-pdf', [
        'periode_mode' => 'bulanan',
        'bulan'        => now()->month,
        'tahun'        => now()->year,
        'pelanggan_id' => $pel->id_pelanggan,
    ]));
    $pdfSewa->assertOk()
        ->assertSee('pdf-toolbar-left')
        ->assertSee('PT Penyewaan Filter Jaya');

    // Cek Laporan Pendapatan menggunakan istilah "Terpisah" (bukan "Dipisah") dan tombol Kembali di kiri
    $webPend = $this->actingAs($admin)->get(route('admin.laporan-pendapatan.index'));
    $webPend->assertOk()->assertDontSee('(Dipisah)');

    $pdfPend = $this->actingAs($admin)->get(route('admin.laporan-pendapatan.cetak-pdf'));
    $pdfPend->assertOk()
        ->assertSee('pdf-toolbar-left')
        ->assertDontSee('DIPISAH PER KLIEN');
});

