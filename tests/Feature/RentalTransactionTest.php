<?php

namespace Tests\Feature;

use App\Models\User;
use App\Models\Unit;
use App\Models\Pelanggan;
use App\Models\RentalRequest;
use App\Models\KontrakSewa;
use App\Models\PembayaranInvoice;
use Tests\TestCase;

class RentalTransactionTest extends TestCase
{
    protected $admin;
    protected $pelangganUser;
    protected $unit;

    protected function setUp(): void
    {
        parent::setUp();

        $this->admin = User::firstOrCreate(
            ['email' => 'admin_rental_test@tera.com'],
            [
                'username' => 'adminrentaltest',
                'nama'     => 'Admin Rental Tester',
                'password' => bcrypt('password'),
                'role'     => 'Admin',
            ]
        );

        $this->pelangganUser = User::firstOrCreate(
            ['email' => 'pelanggan_rental_test@tera.com'],
            [
                'username' => 'pelangganrentaltest',
                'nama'     => 'Pelanggan Rental Tester',
                'password' => bcrypt('password'),
                'role'     => 'Pelanggan',
            ]
        );

        $this->unit = Unit::firstOrCreate(
            ['kode_unit' => 'TERA-TST-001'],
            [
                'nama_unit'   => 'Radio Motorola XiR P8668i Test',
                'merk'        => 'Motorola',
                'kategori'    => 'Handy Talky (HT)',
                'tipe_unit'   => 'Digital DMR',
                'harga_sewa'  => 350000,
                'harga_jual'  => 8500000,
                'status_unit' => 'Tersedia',
                'lokasi'      => 'Gudang Utama Jakarta',
            ]
        );
    }

    public function test_pelanggan_can_view_katalog_and_add_to_cart(): void
    {
        $response = $this->actingAs($this->pelangganUser)->get(route('pelanggan.katalog'));
        $response->assertStatus(200);
        $response->assertSee('Katalog Unit Telekomunikasi Siap Sewa');

        // Add to cart
        $cartResponse = $this->actingAs($this->pelangganUser)->post(
            route('pelanggan.keranjang.tambah', $this->unit->id_unit),
            ['jumlah' => 2]
        );
        $cartResponse->assertRedirect();

        // View Cart
        $viewCart = $this->actingAs($this->pelangganUser)->get(route('pelanggan.keranjang'));
        $viewCart->assertStatus(200);
        $viewCart->assertSee('Radio Motorola XiR P8668i Test');
    }

    public function test_pelanggan_can_submit_rental_request(): void
    {
        // Add to session cart
        $cart = [
            $this->unit->id_unit => [
                'id_unit'    => $this->unit->id_unit,
                'nama_unit'  => $this->unit->nama_unit,
                'kode_unit'  => $this->unit->kode_unit,
                'harga_sewa' => $this->unit->harga_sewa,
                'jumlah'     => 5,
                'subtotal'   => $this->unit->harga_sewa * 5,
            ]
        ];

        $postData = [
            'nama_perusahaan'   => 'PT Borneo Mining Test',
            'pic_nama'          => 'Budi Santoso',
            'pic_telepon'       => '081234567890',
            'pic_email'         => 'budi@borneomining.test',
            'lokasi_site'       => 'Site Tambang Morowali',
            'durasi_sewa_bulan' => 12,
            'catatan_pelanggan' => 'Memerlukan charger multi-unit dan headset earpiece.',
        ];

        $response = $this->actingAs($this->pelangganUser)
            ->withSession(['cart' => $cart])
            ->post(route('pelanggan.permintaan.store'), $postData);

        $response->assertRedirect();

        $this->assertDatabaseHas('rental_requests', [
            'lokasi_site'       => 'Site Tambang Morowali',
            'durasi_sewa_bulan' => 12,
            'status'            => 'Baru',
        ]);
    }

    public function test_admin_can_view_transaksi_and_detail_project_8_tabs(): void
    {
        $req = RentalRequest::latest('id_request')->first();
        if (!$req) {
            $this->markTestSkipped('No rental request found.');
        }

        // Admin opens project index
        $indexResponse = $this->actingAs($this->admin)->get(route('admin.transaksi.index'));
        $indexResponse->assertStatus(200);
        $indexResponse->assertSee('Transaksi PT Utama Telekomindo');

        // Admin opens 8-tab detail page
        $detailResponse = $this->actingAs($this->admin)->get(route('admin.proyek.detail', $req->id_request));
        $detailResponse->assertStatus(200);
        $detailResponse->assertSee('Ringkasan');
        $detailResponse->assertSee('Penawaran');
        $detailResponse->assertSee('Instalasi');
        $detailResponse->assertSee('Kontrak');
        $detailResponse->assertSee('Tagihan');
        $detailResponse->assertSee('Pembayaran');
        $detailResponse->assertSee('Dokumen');
        $detailResponse->assertSee('Akhir Kontrak');
    }

    public function test_admin_can_view_angsuran_monitoring(): void
    {
        $response = $this->actingAs($this->admin)->get(route('admin.angsuran.index'));
        $response->assertStatus(200);
        $response->assertSee('Monitoring Angsuran');
        $response->assertSee('TOTAL TAGIHAN');
        $response->assertSee('TERBAYAR LUNAS');
    }
}
