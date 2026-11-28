<?php

namespace Tests\Feature;

use App\Models\User;
use App\Models\Unit;
use App\Models\Pelanggan;
use App\Models\RentalRequest;
use App\Models\RentalRequestItem;
use App\Models\KontrakSewa;
use App\Models\PembayaranInvoice;
use App\Models\PembayaranDetail;
use App\Models\ProyekPenawaran;
use App\Models\ProyekInstalasi;
use App\Models\ProyekDokumen;
use App\Models\ActivityLog;
use App\Models\KontrakAddendum;
use Illuminate\Foundation\Testing\DatabaseTransactions;
use Illuminate\Support\Facades\DB;
use Tests\TestCase;

class ComprehensiveTransactionModuleQATest extends TestCase
{
    use DatabaseTransactions;

    protected $adminUser;
    protected $pelangganUserA;
    protected $pelangganUserB;
    protected $pelangganModelA;
    protected $pelangganModelB;
    protected $testUnit1;
    protected $testUnit2;
    protected $testUnitOutright;

    protected function setUp(): void
    {
        parent::setUp();

        // 1. Setup Actors
        $this->adminUser = User::firstOrCreate(
            ['email' => 'qa_admin_tester@tera.test'],
            [
                'username' => 'qaadmintester',
                'nama'     => 'QA Lead Admin Tester',
                'password' => bcrypt('Password123!'),
                'role'     => 'Admin',
            ]
        );

        $this->pelangganUserA = User::firstOrCreate(
            ['email' => 'qa_pelanggan_a@tera.test'],
            [
                'username' => 'qapelanggana',
                'nama'     => 'QA Client Alpha',
                'password' => bcrypt('Password123!'),
                'role'     => 'Pelanggan',
            ]
        );

        $this->pelangganUserB = User::firstOrCreate(
            ['email' => 'qa_pelanggan_b@tera.test'],
            [
                'username' => 'qapelangganb',
                'nama'     => 'QA Client Beta',
                'password' => bcrypt('Password123!'),
                'role'     => 'Pelanggan',
            ]
        );

        // 2. Setup Pelanggan Entities
        $this->pelangganModelA = Pelanggan::firstOrCreate(
            ['nama_perusahaan' => 'PT QA Enterprise Alpha'],
            [
                'pic_nama'      => 'Budi QA Alpha',
                'pic_telepon'   => '081234560001',
                'pic_email'     => 'qa_pelanggan_a@tera.test',
                'alamat_kantor' => 'Menara Alpha Lt. 10, Jakarta Selatan',
                'npwp'          => '01.111.111.1-111.000',
                'status_aktif'  => 'Aktif',
            ]
        );

        $this->pelangganModelB = Pelanggan::firstOrCreate(
            ['nama_perusahaan' => 'PT QA Enterprise Beta'],
            [
                'pic_nama'      => 'Siti QA Beta',
                'pic_telepon'   => '081234560002',
                'pic_email'     => 'qa_pelanggan_b@tera.test',
                'alamat_kantor' => 'Gedung Beta Lt. 5, Balikpapan',
                'npwp'          => '02.222.222.2-222.000',
                'status_aktif'  => 'Aktif',
            ]
        );

        // 3. Setup Inventory Units
        $this->testUnit1 = Unit::firstOrCreate(
            ['kode_unit' => 'QA-UNIT-REP-01'],
            [
                'nama_unit'   => 'Digital Repeater QA MOTOTRBO SLR 5300',
                'merk'        => 'Motorola',
                'kategori'    => 'Repeater Base Station',
                'tipe_unit'   => 'SLR 5300 UHF',
                'harga_sewa'  => 2000000,
                'harga_jual'  => 45000000,
                'status_unit' => 'Tersedia',
                'lokasi'      => 'Gudang Pusat TERA Jakarta',
            ]
        );

        $this->testUnit2 = Unit::firstOrCreate(
            ['kode_unit' => 'QA-UNIT-HT-01'],
            [
                'nama_unit'   => 'Radio HT QA Motorola XiR P6620i TIA',
                'merk'        => 'Motorola',
                'kategori'    => 'Handy Talky (HT)',
                'tipe_unit'   => 'XiR P6620i IS',
                'harga_sewa'  => 350000,
                'harga_jual'  => 7500000,
                'status_unit' => 'Tersedia',
                'lokasi'      => 'Gudang Pusat TERA Jakarta',
            ]
        );

        $this->testUnitOutright = Unit::firstOrCreate(
            ['kode_unit' => 'QA-UNIT-JUAL-01'],
            [
                'nama_unit'   => 'Radio Base Station QA Motorola XiR M8628',
                'merk'        => 'Motorola',
                'kategori'    => 'Radio Base/Mobile',
                'tipe_unit'   => 'XiR M8628 UHF',
                'harga_sewa'  => 450000,
                'harga_jual'  => 12500000,
                'status_unit' => 'Tersedia',
                'lokasi'      => 'Gudang Pusat TERA Jakarta',
            ]
        );
    }

    // ==========================================
    // TAHAP 2.A: CUSTOMER PORTAL FUNCTIONAL TESTS
    // ==========================================

    public function test_TC_CP_001_unauthenticated_access_is_redirected_to_login(): void
    {
        $response = $this->get(route('pelanggan.katalog'));
        $response->assertRedirect('/login');

        $responseReq = $this->get(route('pelanggan.permintaan.index'));
        $responseReq->assertRedirect('/login');
    }

    public function test_TC_CP_002_customer_can_browse_katalog_and_manage_cart(): void
    {
        // 1. Akses katalog
        $response = $this->actingAs($this->pelangganUserA)->get(route('pelanggan.katalog'));
        $response->assertStatus(200);
        $response->assertSee($this->testUnit1->nama_unit);

        // 2. Tambah unit ke keranjang
        $addResponse = $this->actingAs($this->pelangganUserA)->post(
            route('pelanggan.keranjang.tambah', $this->testUnit1->id_unit),
            ['jumlah' => 3]
        );
        $addResponse->assertRedirect();
        $this->assertEquals(3, session('cart')[$this->testUnit1->id_unit]['jumlah']);

        // 3. Update kuantitas
        $updateResponse = $this->actingAs($this->pelangganUserA)->post(
            route('pelanggan.keranjang.update', $this->testUnit1->id_unit),
            ['jumlah' => 5]
        );
        $updateResponse->assertRedirect();
        $this->assertEquals(5, session('cart')[$this->testUnit1->id_unit]['jumlah']);

        // 4. Hapus item dari keranjang
        $delResponse = $this->actingAs($this->pelangganUserA)->delete(
            route('pelanggan.keranjang.hapus', $this->testUnit1->id_unit)
        );
        $delResponse->assertRedirect();
        $this->assertArrayNotHasKey($this->testUnit1->id_unit, session('cart', []));
    }

    public function test_TC_CP_003_customer_can_submit_rental_request_with_correct_data(): void
    {
        // Isi keranjang di session
        session(['cart' => [
            $this->testUnit2->id_unit => [
                'id_unit'    => $this->testUnit2->id_unit,
                'nama_unit'  => $this->testUnit2->nama_unit,
                'kode_unit'  => $this->testUnit2->kode_unit,
                'harga_sewa' => $this->testUnit2->harga_sewa, // 350.000
                'jumlah'     => 10,
                'subtotal'   => 3500000,
            ]
        ]]);

        $postData = [
            'id_pelanggan'      => $this->pelangganModelA->id_pelanggan,
            'lokasi_site'       => 'Offshore Block Jambi QA Site',
            'durasi_sewa_bulan' => 24,
            'catatan_pelanggan' => 'Perlu sertifikasi ATEX / Intrinsically Safe.',
        ];

        $response = $this->actingAs($this->pelangganUserA)->post(route('pelanggan.permintaan.store'), $postData);
        $response->assertRedirect();

        // Verifikasi database
        $requestRecord = RentalRequest::where('id_pelanggan', $this->pelangganModelA->id_pelanggan)
            ->where('lokasi_site', 'Offshore Block Jambi QA Site')
            ->first();

        $this->assertNotNull($requestRecord, 'Rental request harus tersimpan di DB');
        $this->assertEquals(24, $requestRecord->durasi_sewa_bulan);
        $this->assertEquals(3500000, $requestRecord->estimasi_nilai_bulanan);
        $this->assertEquals(3500000 * 24, $requestRecord->estimasi_total); // 84.000.000
        $this->assertStringStartsWith('REQ/' . date('Ym') . '/', $requestRecord->nomor_request);

        // Verifikasi items snapshot
        $this->assertDatabaseHas('rental_request_items', [
            'id_request'         => $requestRecord->id_request,
            'nama_unit_snapshot' => $this->testUnit2->nama_unit,
            'jumlah'             => 10,
            'harga_sewa_snapshot'=> 350000,
            'subtotal_per_bulan' => 3500000,
        ]);

        // Verifikasi inisialisasi penawaran & instalasi
        $this->assertDatabaseHas('proyek_penawaran', [
            'id_request'      => $requestRecord->id_request,
            'nilai_penawaran' => 84000000,
        ]);
        $this->assertDatabaseHas('proyek_instalasi', [
            'id_request'       => $requestRecord->id_request,
            'lokasi_instalasi' => 'Offshore Block Jambi QA Site',
        ]);
    }

    public function test_TC_CP_004_negative_validation_customer_request(): void
    {
        session(['cart' => [
            $this->testUnit1->id_unit => [
                'id_unit'    => $this->testUnit1->id_unit,
                'nama_unit'  => $this->testUnit1->nama_unit,
                'harga_sewa' => $this->testUnit1->harga_sewa,
                'jumlah'     => 1,
            ]
        ]]);

        // 1. Tanpa lokasi site
        $resNoSite = $this->actingAs($this->pelangganUserA)->post(route('pelanggan.permintaan.store'), [
            'durasi_sewa_bulan' => 12,
        ]);
        $resNoSite->assertSessionHasErrors('lokasi_site');

        // 2. Durasi nol / negatif
        $resZeroDur = $this->actingAs($this->pelangganUserA)->post(route('pelanggan.permintaan.store'), [
            'lokasi_site'       => 'Test Site',
            'durasi_sewa_bulan' => 0,
        ]);
        $resZeroDur->assertSessionHasErrors('durasi_sewa_bulan');

        // 3. Durasi melebihi batas (maks 120 bulan)
        $resOverDur = $this->actingAs($this->pelangganUserA)->post(route('pelanggan.permintaan.store'), [
            'lokasi_site'       => 'Test Site',
            'durasi_sewa_bulan' => 150,
        ]);
        $resOverDur->assertSessionHasErrors('durasi_sewa_bulan');
    }

    public function test_TC_CP_005_security_idor_customer_cannot_view_other_customers_request(): void
    {
        // Buat request milik Pelanggan A
        $reqA = RentalRequest::create([
            'nomor_request'          => 'REQ/TEST/0001',
            'id_user'                => $this->pelangganUserA->id_user,
            'id_pelanggan'           => $this->pelangganModelA->id_pelanggan,
            'lokasi_site'            => 'Area Alpha Khusus',
            'durasi_sewa_bulan'      => 12,
            'estimasi_nilai_bulanan' => 1000000,
            'estimasi_total'         => 12000000,
        ]);

        // Pelanggan B mencoba akses request milik Pelanggan A
        $response = $this->actingAs($this->pelangganUserB)->get(route('pelanggan.permintaan.show', $reqA->id_request));
        
        // Sistem harus menolak dengan 404 (IDOR Prevention)
        $response->assertStatus(404);
    }

    // ==========================================
    // TAHAP 2.B: ADMIN DIRECT INPUT TESTS
    // ==========================================

    public function test_TC_ADM_001_admin_can_create_direct_rental_contract_and_lock_inventory(): void
    {
        $startDate = '2026-10-01';
        $endDate = '2029-09-30';
        $durationYears = 3; // 36 bulan
        $monthlyRate = $this->testUnit1->harga_sewa * 2; // 2.000.000 * 2 = 4.000.000 / bln
        $totalContract = $monthlyRate * 36; // 144.000.000

        $items = [
            [
                'id_unit'   => $this->testUnit1->id_unit,
                'nama'      => $this->testUnit1->nama_unit,
                'kode'      => $this->testUnit1->kode_unit,
                'harga'     => $this->testUnit1->harga_sewa,
                'qty'       => 2,
                'subtotal'  => $monthlyRate,
                'spek'      => 'Repeater Base Station High Power',
            ]
        ];

        $postData = [
            'tipe_pengadaan'   => 'Sewa',
            'id_pelanggan'     => $this->pelangganModelA->id_pelanggan,
            'judul_proyek'     => 'QA Rental Project - Repeater Base Network',
            'lokasi_site'      => 'Kutai Barat Site Area',
            'pic_lapangan'     => 'Ir. Hendro QA',
            'kontak_pic'       => '0811998877',
            'tgl_mulai'        => $startDate,
            'tgl_selesai'      => $endDate,
            'durasi_tahun'     => $durationYears,
            'unit_terpasang'   => 2,
            'status_kontrak'   => 'Aktif',
            'skema_pembayaran' => 'Termin Bulanan',
            'items_json'       => json_encode($items),
            'nilai_kontrak'    => $totalContract,
        ];

        $response = $this->actingAs($this->adminUser)->post(route('admin.transaksi.store'), $postData);
        $response->assertRedirect(route('admin.transaksi.index', ['tab' => 'sewa']));

        // Verifikasi Kontrak tersimpan
        $kontrak = KontrakSewa::where('judul_proyek', 'QA Rental Project - Repeater Base Network')->first();
        $this->assertNotNull($kontrak);
        $this->assertEquals(144000000, $kontrak->nilai_kontrak);
        $this->assertEquals(3, $kontrak->durasi_tahun);
        $this->assertEquals('2026-10-01', $kontrak->tgl_mulai->format('Y-m-d'));
        // Verifikasi durasi otomatis inklusif: 2026-10-01 + 3 tahun - 1 hari = 2029-09-30
        $this->assertEquals('2029-09-30', $kontrak->tgl_selesai->format('Y-m-d'));

        // Verifikasi Unit Status berubah menjadi 'Disewa' (Inventory Locking)
        $unitFresh = Unit::find($this->testUnit1->id_unit);
        $this->assertEquals('Disewa', $unitFresh->status_unit);

        // Verifikasi Activity Log tercatat
        $this->assertDatabaseHas('activity_log', [
            'id_kontrak' => $kontrak->id_kontrak,
            'aksi'       => 'Pembuatan Transaksi Sewa',
        ]);
    }

    public function test_TC_ADM_002_admin_can_create_outright_sale_and_mark_unit_terjual(): void
    {
        $salePrice = 12500000;
        $items = [
            [
                'id_unit'   => $this->testUnitOutright->id_unit,
                'nama'      => $this->testUnitOutright->nama_unit,
                'kode'      => $this->testUnitOutright->kode_unit,
                'harga'     => $salePrice,
                'qty'       => 1,
                'subtotal'  => $salePrice,
                'spek'      => 'Radio Base Station Outright Unit',
            ]
        ];

        $postData = [
            'tipe_pengadaan'   => 'Jual Lepas',
            'id_pelanggan'     => $this->pelangganModelB->id_pelanggan,
            'judul_proyek'     => 'QA Outright Sale - Radio Base Station Unit',
            'lokasi_site'      => 'Gudang Pembeli Balikpapan',
            'pic_lapangan'     => 'Siti QA Beta',
            'kontak_pic'       => '081234560002',
            'tgl_mulai'        => '2026-11-01',
            'tgl_selesai'      => '2027-10-31',
            'durasi_tahun'     => 1,
            'unit_terpasang'   => 1,
            'status_kontrak'   => 'Aktif',
            'skema_pembayaran' => 'Cash 100%',
            'items_json'       => json_encode($items),
            'nilai_kontrak'    => $salePrice,
        ];

        $response = $this->actingAs($this->adminUser)->post(route('admin.transaksi.store'), $postData);
        $response->assertRedirect(route('admin.transaksi.index', ['tab' => 'jual_lepas']));

        // Verifikasi Unit Status berubah menjadi 'Terjual'
        $unitFresh = Unit::find($this->testUnitOutright->id_unit);
        $this->assertEquals('Terjual', $unitFresh->status_unit);
    }

    // ==========================================
    // TAHAP 2.C - 2.J: 8 TABS WORKSPACE TESTS
    // ==========================================

    public function test_TC_TAB_001_through_008_full_project_lifecycle_in_8_tabs(): void
    {
        // Setup initial project via RentalRequest
        $req = RentalRequest::create([
            'nomor_request'          => 'REQ/QA/202611/9991',
            'id_user'                => $this->pelangganUserA->id_user,
            'id_pelanggan'           => $this->pelangganModelA->id_pelanggan,
            'status'                 => 'Ditinjau',
            'tahap_proses'           => 'Evaluasi Proyek',
            'lokasi_site'            => 'Mengoepeh QA Field Area',
            'durasi_sewa_bulan'      => 36,
            'estimasi_nilai_bulanan' => 5000000,
            'estimasi_total'         => 180000000,
        ]);

        $item = RentalRequestItem::create([
            'id_request'          => $req->id_request,
            'id_unit'             => $this->testUnit2->id_unit,
            'nama_unit_snapshot'  => $this->testUnit2->nama_unit,
            'harga_sewa_snapshot' => 500000,
            'jumlah'              => 10,
            'subtotal_per_bulan'  => 5000000,
        ]);

        // TAB 1: Akses Detail 8 Tab
        $resTab1 = $this->actingAs($this->adminUser)->get(route('admin.proyek.detail', $req->id_request));
        $resTab1->assertStatus(200);
        $resTab1->assertSee('Mengoepeh QA Field Area');

        // TAB 3: Simpan Penawaran Tender (Quotation -> Menang)
        $resTab3 = $this->actingAs($this->adminUser)->post(
            route('admin.proyek.penawaran.store', $req->id_request),
            [
                'nomor_penawaran'       => 'QUO/QA-INTERNAL/2026/001',
                'nomor_penawaran_resmi' => 'QUO/QA-OFFICIAL/2026/001',
                'tanggal_penawaran'     => '2026-10-15',
                'nilai_penawaran'       => 180000000,
                'status_lelang'         => 'Menang',
                'catatan_lelang'        => 'Dimenangkan dalam tender migas Blok Tungkal',
            ]
        );
        $resTab3->assertRedirect();
        $this->assertDatabaseHas('proyek_penawaran', [
            'id_request'    => $req->id_request,
            'status_lelang' => 'Menang',
        ]);

        // TAB 4: Terbitkan Kontrak Resmi (Idempotent Check)
        $resTab4 = $this->actingAs($this->adminUser)->post(
            route('admin.proyek.kontrak.terbitkan', $req->id_request),
            [
                'nomor_kontrak'     => '028-QA-2026',
                'judul_proyek'      => 'RADIO HT QA MENGOEPEH',
                'lokasi_site'       => 'Mengoepeh QA Field Area',
                'tgl_mulai'         => '2026-11-01',
                'tgl_selesai'       => '2029-10-31',
                'durasi_tahun'      => 3,
                'status_kontrak'    => 'Aktif',
                'skema_pembayaran'  => 'Termin Bulanan',
                'metode_pengiriman' => 'Kargo Darat/Laut',
                'nilai_kontrak'     => 180000000,
            ]
        );
        $resTab4->assertRedirect();

        $kontrak = KontrakSewa::where('nomor_kontrak', '028-QA-2026')->first();
        $this->assertNotNull($kontrak);
        $this->assertEquals(180000000, $kontrak->nilai_kontrak);

        // Uji Idempotensi: Terbitkan kembali dengan perubahan data tanpa membuat duplicate ID
        $resTab4Repeat = $this->actingAs($this->adminUser)->post(
            route('admin.proyek.kontrak.terbitkan', $req->id_request),
            [
                'nomor_kontrak'     => '028-QA-2026',
                'judul_proyek'      => 'RADIO HT QA MENGOEPEH (REVISED)',
                'lokasi_site'       => 'Mengoepeh QA Field Area',
                'tgl_mulai'         => '2026-11-01',
                'tgl_selesai'       => '2029-10-31',
                'durasi_tahun'      => 3,
                'status_kontrak'    => 'Aktif',
                'skema_pembayaran'  => 'Termin Bulanan',
                'metode_pengiriman' => 'Kargo Darat/Laut',
                'nilai_kontrak'     => 180000000,
            ]
        );
        $this->assertEquals(1, KontrakSewa::where('nomor_kontrak', '028-QA-2026')->count(), 'Idempotensi: Tidak boleh ada kontrak ganda!');

        // TAB 5: Simpan Jadwal Instalasi & BAST
        $resTab5 = $this->actingAs($this->adminUser)->post(
            route('admin.proyek.instalasi.store', $req->id_request),
            [
                'tanggal_mulai_rencana'   => '2026-11-01',
                'tanggal_selesai_rencana' => '2026-11-05',
                'lokasi_instalasi'        => 'Mengoepeh QA Field Area',
                'status_instalasi'        => 'Selesai',
                'catatan_pekerjaan'       => 'Commissioning dan ATP lulus 100%',
            ]
        );
        $resTab5->assertRedirect();
        $this->assertDatabaseHas('proyek_instalasi', [
            'id_request'       => $req->id_request,
            'status_instalasi' => 'Selesai',
        ]);

        // TAB 6: Buat Draft Invoice & Terbitkan
        $resTab6Draft = $this->actingAs($this->adminUser)->post(
            route('admin.proyek.invoice.buat', $req->id_request),
            [
                'tipe'            => 'Bulanan',
                'periode_tagihan' => 'Bulan ke-1 (November 2026)',
                'tgl_jatuh_tempo' => '2026-11-20',
                'total_tagihan'   => 5000000,
                'catatan'         => 'Tagihan sewa bulan ke-1',
            ]
        );
        $resTab6Draft->assertRedirect();

        $invoice = PembayaranInvoice::where('id_request', $req->id_request)->first();
        $this->assertNotNull($invoice);
        $this->assertEquals('Draft', $invoice->status_bayar);
        $this->assertEquals(5000000, $invoice->total_tagihan);

        // Terbitkan Invoice (Draft -> Menunggu Pembayaran)
        $resTab6Terbit = $this->actingAs($this->adminUser)->patch(
            route('admin.proyek.invoice.terbitkan', ['id' => $req->id_request, 'inv' => $invoice->id_pembayaran])
        );
        $resTab6Terbit->assertRedirect();
        $invoice->refresh();
        $this->assertEquals('Menunggu Pembayaran', $invoice->status_bayar);

        // TAB 7: Catat Pembayaran & Verifikasi
        $resTab7Bayar = $this->actingAs($this->adminUser)->post(
            route('admin.proyek.pembayaran.store', $req->id_request),
            [
                'id_pembayaran'      => $invoice->id_pembayaran,
                'tanggal_bayar'      => '2026-11-15',
                'nominal_diterima'   => 5000000,
                'nama_pengirim'      => 'PT QA Enterprise Alpha',
                'bank_pengirim'      => 'Bank Mandiri',
                'referensi_transfer' => 'TRF/MANDIRI/QA9991',
                'catatan_admin'      => 'Dana masuk kliring terverifikasi',
            ]
        );
        $resTab7Bayar->assertRedirect();

        // Verifikasi detail pembayaran
        $detailBayar = PembayaranDetail::where('id_pembayaran', $invoice->id_pembayaran)->first();
        $this->assertNotNull($detailBayar);
        $this->assertEquals(5000000, $detailBayar->nominal_diterima);
        $this->assertEquals('Terverifikasi', $detailBayar->status_verifikasi);

        // Verifikasi invoice berubah menjadi Lunas
        $invoice->refresh();
        $this->assertEquals('Lunas', $invoice->status_bayar);

        // TAB 8: Log Audit Trail Terbentuk
        $logs = ActivityLog::where('id_request', $req->id_request)->get();
        $this->assertGreaterThanOrEqual(4, $logs->count(), 'Seluruh langkah transaksi harus menghasilkan audit trail');
    }

    // ==========================================
    // TAHAP 3: INVENTORY STATE TRANSITIONS (INV-001 - INV-010)
    // ==========================================

    public function test_TC_INV_001_to_010_inventory_lifecycle_and_reversal(): void
    {
        // Pastikan status awal Tersedia
        $unit = Unit::find($this->testUnit1->id_unit);
        $unit->status_unit = 'Tersedia';
        $unit->save();

        $items = [
            [
                'id_unit'   => $unit->id_unit,
                'nama'      => $unit->nama_unit,
                'kode'      => $unit->kode_unit,
                'harga'     => 2000000,
                'qty'       => 1,
                'subtotal'  => 2000000,
                'spek'      => 'Test Unit Inventory',
            ]
        ];

        // INV-001: Kontrak rental dibuat -> Disewa
        $postData = [
            'tipe_pengadaan'   => 'Sewa',
            'id_pelanggan'     => $this->pelangganModelA->id_pelanggan,
            'judul_proyek'     => 'Proyek Uji Status Inventory',
            'lokasi_site'      => 'Test Site',
            'tgl_mulai'        => '2026-11-01',
            'tgl_selesai'      => '2027-10-31',
            'durasi_tahun'     => 1,
            'unit_terpasang'   => 1,
            'status_kontrak'   => 'Aktif',
            'skema_pembayaran' => 'Cash 100%',
            'items_json'       => json_encode($items),
            'nilai_kontrak'    => 24000000,
        ];
        $this->actingAs($this->adminUser)->post(route('admin.transaksi.store'), $postData);

        $unit->refresh();
        $this->assertEquals('Disewa', $unit->status_unit, 'INV-001: Unit harus berstatus Disewa');

        // INV-010: Pembongkaran / Penyelesaian Proyek (Bongkar) -> Unit kembali Tersedia
        $kontrak = KontrakSewa::where('judul_proyek', 'Proyek Uji Status Inventory')->first();
        $req = RentalRequest::where('id_kontrak', $kontrak->id_kontrak)->first();
        if ($req) {
            $this->actingAs($this->adminUser)->post(route('admin.proyek.bongkar', $req->id_request), [
                'tanggal_bongkar'   => now()->format('Y-m-d'),
                'kondisi_perangkat' => 'Baik & Lengkap',
                'catatan_bongkar'   => 'De-instalasi dan inspeksi selesai.',
            ]);

            $unit->refresh();
            $this->assertEquals('Tersedia', $unit->status_unit, 'INV-010: Unit harus kembali Tersedia setelah de-instalasi');
        }
    }

    // ==========================================
    // TAHAP 4: DATE, DURATION & FINANCIAL CALCULATIONS
    // ==========================================

    public function test_TC_CALC_001_date_and_duration_inclusive_calculations(): void
    {
        // 1. Durasi 12 bulan (1 tahun) dari 01-Januari-2026
        $start1 = \Carbon\Carbon::parse('2026-01-01');
        $end1 = (clone $start1)->addMonths(12)->subDay();
        $this->assertEquals('2026-12-31', $end1->format('Y-m-d'));

        // 2. Tahun kabisat 2028: Mulai 01-Maret-2027 s/d 29-Februari-2028 (12 bulan)
        $startKabisat = \Carbon\Carbon::parse('2027-03-01');
        $endKabisat = (clone $startKabisat)->addMonths(12)->subDay();
        $this->assertEquals('2028-02-29', $endKabisat->format('Y-m-d'));

        // 3. Durasi 36 bulan (3 tahun) seperti kontrak MontD'Or: 01-Agustus-2026 s/d 31-Juli-2029
        $startMontdor = \Carbon\Carbon::parse('2026-08-01');
        $endMontdor = (clone $startMontdor)->addMonths(36)->subDay();
        $this->assertEquals('2029-07-31', $endMontdor->format('Y-m-d'));

        // 4. Perhitungan Financial: 35 Unit @ Rp 15.000.000 / bln x 36 bulan = Rp 540.000.000
        $monthlyRate = 15000000;
        $totalVal = $monthlyRate * 36;
        $this->assertEquals(540000000, $totalVal);

        // 5. Remaining Contract Value: Total - Realisasi Tagihan
        $billedInvoices = 30000000; // Invoice 066 + 071
        $remainingValue = $totalVal - $billedInvoices;
        $this->assertEquals(510000000, $remainingValue);
    }

    // ==========================================
    // TAHAP 5: DATABASE INTEGRITY & ROLLBACK TESTS
    // ==========================================

    public function test_TC_DB_001_database_transaction_rollback_on_failure(): void
    {
        $initialRequestCount = RentalRequest::count();
        $initialItemCount = RentalRequestItem::count();

        // Simulasikan kegagalan transaksi di tengah proses
        try {
            DB::transaction(function () {
                $req = RentalRequest::create([
                    'nomor_request'          => 'REQ/ROLLBACK/TEST',
                    'id_user'                => $this->pelangganUserA->id_user,
                    'id_pelanggan'           => $this->pelangganModelA->id_pelanggan,
                    'lokasi_site'            => 'Rollback Site',
                    'durasi_sewa_bulan'      => 12,
                    'estimasi_nilai_bulanan' => 1000000,
                    'estimasi_total'         => 12000000,
                ]);

                // Paksa exception error di tengah jalan
                throw new \Exception('Simulated Failure in Business Process');
            });
        } catch (\Exception $e) {
            // Expected
        }

        // Verifikasi DB bersih kembali (tidak ada data setengah jadi)
        $this->assertEquals($initialRequestCount, RentalRequest::count());
        $this->assertEquals($initialItemCount, RentalRequestItem::count());
    }

    // ==========================================
    // TAHAP 6: END-TO-END SCENARIO E2E-004 (ADVANCE PAYMENT / OTC PRIOR TO CONTRACT)
    // ==========================================

    public function test_TC_E2E_004_advance_payment_otc_invoice_created_prior_to_contract(): void
    {
        // 1. Pelanggan mengajukan request
        $req = RentalRequest::create([
            'nomor_request'          => 'REQ/ADV/202611/8888',
            'id_user'                => $this->pelangganUserA->id_user,
            'id_pelanggan'           => $this->pelangganModelA->id_pelanggan,
            'status'                 => 'Ditinjau',
            'tahap_proses'           => 'Menunggu Pembayaran DP / OTC',
            'lokasi_site'            => 'Remote Site Papua',
            'durasi_sewa_bulan'      => 12,
            'estimasi_nilai_bulanan' => 10000000,
            'estimasi_total'         => 120000000,
            'id_kontrak'             => null, // Kontrak fisik belum terbit
        ]);

        // 2. Admin terbitkan Invoice Advance Payment (OTC / DP Awal)
        $resInvoice = $this->actingAs($this->adminUser)->post(
            route('admin.proyek.invoice.buat', $req->id_request),
            [
                'tipe'            => 'OTC',
                'periode_tagihan' => 'Biaya Mobilisasi & Uang Muka Komitmen',
                'tgl_jatuh_tempo' => '2026-11-10',
                'total_tagihan'   => 15000000,
                'catatan'         => 'Harus lunas sebelum pengiriman unit',
            ]
        );
        $resInvoice->assertRedirect();

        $invoice = PembayaranInvoice::where('id_request', $req->id_request)->first();
        $this->assertNotNull($invoice);
        $this->assertNull($invoice->id_kontrak, 'Invoice awal harus valid dengan id_kontrak NULL tanpa constraint violation');

        // 3. Catat pembayaran uang muka
        $this->actingAs($this->adminUser)->patch(
            route('admin.proyek.invoice.terbitkan', ['id' => $req->id_request, 'inv' => $invoice->id_pembayaran])
        );
        $this->actingAs($this->adminUser)->post(
            route('admin.proyek.pembayaran.store', $req->id_request),
            [
                'id_pembayaran'      => $invoice->id_pembayaran,
                'tanggal_bayar'      => '2026-11-08',
                'nominal_diterima'   => 15000000,
                'nama_pengirim'      => 'PT QA Enterprise Alpha',
                'bank_pengirim'      => 'BCA',
                'referensi_transfer' => 'TRF/BCA/ADV8888',
            ]
        );

        $invoice->refresh();
        $this->assertEquals('Lunas', $invoice->status_bayar);

        // 4. Setelah pembayaran terverifikasi, Admin terbitkan kontrak resmi
        $this->actingAs($this->adminUser)->post(
            route('admin.proyek.kontrak.terbitkan', $req->id_request),
            [
                'nomor_kontrak'     => 'KONT-ADV-8888',
                'judul_proyek'      => 'Proyek Mobilisasi Radio Papua',
                'lokasi_site'       => 'Remote Site Papua',
                'tgl_mulai'         => '2026-12-01',
                'tgl_selesai'       => '2027-11-30',
                'durasi_tahun'      => 1,
                'status_kontrak'    => 'Aktif',
                'nilai_kontrak'     => 120000000,
            ]
        );

        $kontrak = KontrakSewa::where('nomor_kontrak', 'KONT-ADV-8888')->first();
        $this->assertNotNull($kontrak);
        $req->refresh();
        $this->assertEquals($kontrak->id_kontrak, $req->id_kontrak);
    }

    // ==========================================
    // TAHAP 7: NEGATIVE & BOUNDARY CASES
    // ==========================================

    public function test_TC_NEG_001_invalid_invoice_and_payment_inputs_are_rejected(): void
    {
        $req = RentalRequest::create([
            'nomor_request'          => 'REQ/NEG/202611/7777',
            'id_user'                => $this->pelangganUserA->id_user,
            'id_pelanggan'           => $this->pelangganModelA->id_pelanggan,
            'lokasi_site'            => 'Negative Site',
            'durasi_sewa_bulan'      => 12,
            'estimasi_nilai_bulanan' => 1000000,
            'estimasi_total'         => 12000000,
        ]);

        // 1. Tagihan nominal nol
        $resZeroInv = $this->actingAs($this->adminUser)->post(
            route('admin.proyek.invoice.buat', $req->id_request),
            [
                'tipe'            => 'Bulanan',
                'periode_tagihan' => 'Tagihan Invalid',
                'tgl_jatuh_tempo' => '2026-11-20',
                'total_tagihan'   => 0,
            ]
        );
        $resZeroInv->assertSessionHasErrors('total_tagihan');

        // 2. Tagihan nominal negatif
        $resNegInv = $this->actingAs($this->adminUser)->post(
            route('admin.proyek.invoice.buat', $req->id_request),
            [
                'tipe'            => 'Bulanan',
                'periode_tagihan' => 'Tagihan Negatif',
                'tgl_jatuh_tempo' => '2026-11-20',
                'total_tagihan'   => -5000000,
            ]
        );
        $resNegInv->assertSessionHasErrors('total_tagihan');
    }

    // ==========================================
    // TAHAP 8: SECURITY & ACCESS CONTROL TESTS
    // ==========================================

    public function test_TC_SEC_001_customer_cannot_access_admin_transaksi_module(): void
    {
        // Pelanggan mencoba akses rute admin transaksi
        $responseIndex = $this->actingAs($this->pelangganUserA)->get(route('admin.transaksi.index'));
        $responseIndex->assertStatus(403); // Forbidden by RoleMiddleware

        $responseCreate = $this->actingAs($this->pelangganUserA)->get(route('admin.transaksi.create'));
        $responseCreate->assertStatus(403);
    }

    // ==========================================
    // TAHAP 9: KONTRAK ADDENDUM TESTS
    // ==========================================

    public function test_TC_ADD_001_admin_can_add_multi_item_addendum_referencing_main_contract(): void
    {
        // 1. Create base project with active contract
        $req = RentalRequest::create([
            'id_user'                => $this->pelangganUserA->id_user,
            'id_pelanggan'           => $this->pelangganModelA->id_pelanggan,
            'nomor_request'          => 'REQ/TEST-ADD/' . uniqid(),
            'nama_proyek'            => 'Proyek Uji Addendum Kontrak',
            'tipe_transaksi'         => 'Sewa',
            'status'                 => 'Aktif',
            'tgl_mulai_sewa'         => now()->format('Y-m-d'),
            'tgl_selesai_sewa'       => now()->addMonths(12)->format('Y-m-d'),
            'durasi_sewa_bulan'      => 12,
            'lokasi_site'            => 'Site Mengoepeh Block A',
            'estimasi_total'         => 60000000,
        ]);

        $baseItem = RentalRequestItem::create([
            'id_request'          => $req->id_request,
            'id_unit'             => $this->testUnit1->id_unit,
            'nama_unit_snapshot'  => $this->testUnit1->nama_unit,
            'kode_unit_snapshot'  => $this->testUnit1->kode_unit,
            'jumlah'              => 10,
            'harga_sewa_snapshot' => 500000,
            'subtotal_per_bulan'  => 5000000,
            'id_addendum'         => null, // Base item
        ]);

        $kontrak = KontrakSewa::create([
            'id_request'    => $req->id_request,
            'id_pelanggan'  => $this->pelangganModelA->id_pelanggan,
            'nomor_kontrak' => '028-26-TU-TEST',
            'judul_proyek'  => 'Kontrak Sewa Utama Uji',
            'tgl_mulai'     => now()->format('Y-m-d'),
            'tgl_selesai'   => now()->addMonths(12)->format('Y-m-d'),
            'durasi_tahun'  => 1,
            'nilai_kontrak' => 60000000,
            'unit_terpasang'=> 10,
            'status_kontrak'=> 'Aktif',
            'sumber_transaksi' => 'Admin Direct',
        ]);
        $req->id_kontrak = $kontrak->id_kontrak;
        $req->save();

        // 2. Siapkan multi-item addendum (misal: HT 5 unit + 1 Repeater)
        $itemsAddendum = [
            [
                'id_unit'  => $this->testUnit2->id_unit,
                'nama'     => $this->testUnit2->nama_unit,
                'kode'     => $this->testUnit2->kode_unit,
                'harga'    => 150000,
                'qty'      => 5,
                'subtotal' => 750000,
                'spek'     => '5 Unit HT Addendum Lapangan',
            ],
            [
                'id_unit'  => null,
                'nama'     => 'Radio Repeater CDR700 UHF Tambahan',
                'kode'     => 'REP-ADD-001',
                'harga'    => 1200000,
                'qty'      => 1,
                'subtotal' => 1200000,
                'spek'     => '1 Unit Repeater Tambahan Mengoepeh',
            ]
        ];

        // 3. Post tambah addendum
        $response = $this->actingAs($this->adminUser)->post(
            route('admin.proyek.addendum.store', $req->id_request),
            [
                'nomor_addendum' => '028-26-TU-TEST/ADD-01',
                'judul_addendum' => 'Adendum No. 1 - Penambahan 5 Unit HT & 1 Repeater Site Mengoepeh',
                'tgl_efektif'    => now()->format('Y-m-d'),
                'items_json'     => json_encode($itemsAddendum),
                'catatan'        => 'Penambahan darurat kebutuhan operasional',
            ]
        );

        $response->assertSessionHas('success');

        // 4. Verifikasi record KontrakAddendum terbentuk mengacu ke kontrak utama
        $addendum = KontrakAddendum::where('id_kontrak', $kontrak->id_kontrak)->first();
        $this->assertNotNull($addendum);
        $this->assertEquals('028-26-TU-TEST/ADD-01', $addendum->nomor_addendum);
        $this->assertEquals(6, $addendum->total_unit); // 5 HT + 1 Repeater
        $this->assertEquals(1950000, $addendum->tambahan_bulanan); // 750.000 + 1.200.000
        $this->assertEquals('Aktif', $addendum->status_addendum);

        // 5. Verifikasi pemisahan item: item lama id_addendum NULL, item baru berelasi ke id_addendum
        $totalItems = RentalRequestItem::where('id_request', $req->id_request)->get();
        $this->assertCount(3, $totalItems); // 1 base item + 2 addendum items

        $baseItemsDb = RentalRequestItem::where('id_request', $req->id_request)->whereNull('id_addendum')->get();
        $this->assertCount(1, $baseItemsDb);
        $this->assertEquals(10, $baseItemsDb->first()->jumlah);

        $addendumItemsDb = RentalRequestItem::where('id_request', $req->id_request)->where('id_addendum', $addendum->id_addendum)->get();
        $this->assertCount(2, $addendumItemsDb);

        // 6. Verifikasi nilai kontrak utama & unit terpasang ter-update
        $kontrakFresh = $kontrak->fresh();
        $this->assertEquals(16, $kontrakFresh->unit_terpasang); // 10 base + 6 addendum
        $this->assertGreaterThan(60000000, $kontrakFresh->nilai_kontrak);

        // 7. Verifikasi unit inventaris terkunci menjadi 'Disewa'
        $this->assertEquals('Disewa', $this->testUnit2->fresh()->status_unit);

        // 8. Verifikasi invoice addendum otomatis terbentuk
        $invAddendum = PembayaranInvoice::where('id_kontrak', $kontrak->id_kontrak)
            ->where('catatan', 'like', '%Addendum%')
            ->first();
        $this->assertNotNull($invAddendum);
        $this->assertEquals('Bulanan', $invAddendum->tipe);
        $this->assertEquals(1950000, $invAddendum->total_tagihan);
    }

    public function test_TC_ADD_002_view_separates_base_contract_items_and_addendum_sections(): void
    {
        // 1. Create base request & contract
        $req = RentalRequest::create([
            'id_user'                => $this->pelangganUserA->id_user,
            'id_pelanggan'           => $this->pelangganModelA->id_pelanggan,
            'nomor_request'          => 'REQ/TEST-VIEW-ADD/' . uniqid(),
            'nama_proyek'            => 'Proyek Uji Tampilan Addendum Terpisah',
            'tipe_transaksi'         => 'Sewa',
            'status'                 => 'Aktif',
            'tgl_mulai_sewa'         => now()->format('Y-m-d'),
            'tgl_selesai_sewa'       => now()->addMonths(12)->format('Y-m-d'),
            'durasi_sewa_bulan'      => 12,
            'lokasi_site'            => 'Site Mengoepeh Block A',
            'estimasi_total'         => 30000000,
        ]);

        $kontrak = KontrakSewa::create([
            'id_request'       => $req->id_request,
            'id_pelanggan'     => $this->pelangganModelA->id_pelanggan,
            'nomor_kontrak'    => '028-26-TU-VIEW',
            'judul_proyek'     => 'Kontrak Pengujian Tampilan',
            'tgl_mulai'        => now()->format('Y-m-d'),
            'tgl_selesai'      => now()->addMonths(12)->format('Y-m-d'),
            'durasi_tahun'     => 1,
            'nilai_kontrak'    => 30000000,
            'unit_terpasang'   => 5,
            'status_kontrak'   => 'Aktif',
            'sumber_transaksi' => 'Admin Direct',
        ]);
        $req->id_kontrak = $kontrak->id_kontrak;
        $req->save();

        // Base item (id_addendum = NULL)
        RentalRequestItem::create([
            'id_request'          => $req->id_request,
            'id_unit'             => $this->testUnit1->id_unit,
            'nama_unit_snapshot'  => 'Radio Base Rig Master (Item Asli)',
            'kode_unit_snapshot'  => 'RIG-ORIGINAL-01',
            'jumlah'              => 5,
            'harga_sewa_snapshot' => 500000,
            'subtotal_per_bulan'  => 2500000,
            'id_addendum'         => null,
        ]);

        // Addendum & Addendum Item (id_addendum != NULL)
        $addendum = KontrakAddendum::create([
            'id_kontrak'           => $kontrak->id_kontrak,
            'id_request'           => $req->id_request,
            'nomor_addendum'       => '028-26-TU-VIEW/ADD-01',
            'judul_addendum'       => 'Adendum No. 1 - Penambahan 2 Unit HT Lapangan',
            'tanggal_efektif'      => now()->format('Y-m-d'),
            'tanggal_selesai'      => now()->addMonths(12)->format('Y-m-d'),
            'durasi_bulan'         => 12,
            'total_unit'           => 2,
            'tambahan_bulanan'     => 300000,
            'total_nilai_addendum' => 3600000,
            'status_addendum'      => 'Aktif',
            'catatan'              => 'Tambahan di bawah kontrak utama',
            'id_user'              => $this->adminUser->id_user,
        ]);

        RentalRequestItem::create([
            'id_request'          => $req->id_request,
            'id_addendum'         => $addendum->id_addendum,
            'id_unit'             => $this->testUnit2->id_unit,
            'nama_unit_snapshot'  => 'HT Motorola Tambahan Addendum',
            'kode_unit_snapshot'  => 'HT-ADD-01',
            'jumlah'              => 2,
            'harga_sewa_snapshot' => 150000,
            'subtotal_per_bulan'  => 300000,
            'catatan'             => 'Adendum Item',
        ]);

        // 2. Akses halaman detail transaksi (Tab 1 & Tab 4)
        $viewResponse = $this->actingAs($this->adminUser)->get(route('admin.proyek.detail', ['id' => $req->id_request, 'tab' => 'kontrak']));
        $viewResponse->assertStatus(200);

        // Verifikasi keberadaan bagian kontrak utama vs bagian addendum terpisah
        $viewResponse->assertSee('Perangkat Kontrak Utama');
        $viewResponse->assertSee('Radio Base Rig Master (Item Asli)');
        $viewResponse->assertSee('Bagian Adendum Kontrak Berjalan');
        $viewResponse->assertSee('028-26-TU-VIEW/ADD-01');
        $viewResponse->assertSee('HT Motorola Tambahan Addendum');
        $viewResponse->assertSee('+Rp 300.000');
    }

    public function test_TC_REQ_001_admin_can_delete_uncontracted_permohonan_sewa(): void
    {
        $req = RentalRequest::create([
            'id_user'                => $this->pelangganUserA->id_user,
            'id_pelanggan'           => $this->pelangganModelA->id_pelanggan,
            'nomor_request'          => 'REQ/TEST-DEL/' . uniqid(),
            'nama_proyek'            => 'Permohonan Uji Hapus',
            'tipe_transaksi'         => 'Sewa',
            'status'                 => 'Baru',
            'tgl_mulai_sewa'         => now()->format('Y-m-d'),
            'tgl_selesai_sewa'       => now()->addMonths(12)->format('Y-m-d'),
            'durasi_sewa_bulan'      => 12,
            'lokasi_site'            => 'Site Testing',
            'estimasi_total'         => 10000000,
        ]);

        RentalRequestItem::create([
            'id_request'          => $req->id_request,
            'id_unit'             => $this->testUnit1->id_unit,
            'nama_unit_snapshot'  => $this->testUnit1->nama_unit,
            'kode_unit_snapshot'  => $this->testUnit1->kode_unit,
            'jumlah'              => 2,
            'harga_sewa_snapshot' => 500000,
            'subtotal_per_bulan'  => 1000000,
        ]);

        $response = $this->actingAs($this->adminUser)->delete(route('admin.transaksi.request.destroy', $req->id_request));
        $response->assertSessionHas('success');

        $this->assertNull(RentalRequest::find($req->id_request));
        $this->assertEquals(0, RentalRequestItem::where('id_request', $req->id_request)->count());
    }
}
