<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;
use Illuminate\Support\Facades\DB;

return new class extends Migration
{
    /**
     * Run the migrations.
     */
    public function up(): void
    {
        Schema::table('kontrak_sewa', function (Blueprint $table) {
            if (!Schema::hasColumn('kontrak_sewa', 'tipe_transaksi')) {
                $table->string('tipe_transaksi', 50)->default('Sewa')->after('nomor_kontrak');
            }
            if (!Schema::hasColumn('kontrak_sewa', 'skema_pembayaran')) {
                $table->string('skema_pembayaran', 100)->nullable()->after('tipe_transaksi');
            }
            if (!Schema::hasColumn('kontrak_sewa', 'metode_pengiriman')) {
                $table->string('metode_pengiriman', 100)->nullable()->after('skema_pembayaran');
            }
            if (!Schema::hasColumn('kontrak_sewa', 'nomor_po')) {
                $table->string('nomor_po', 100)->nullable()->after('metode_pengiriman');
            }
            if (!Schema::hasColumn('kontrak_sewa', 'pic_lapangan')) {
                $table->string('pic_lapangan', 100)->nullable()->after('lokasi_site');
            }
            if (!Schema::hasColumn('kontrak_sewa', 'kontak_pic')) {
                $table->string('kontak_pic', 50)->nullable()->after('pic_lapangan');
            }
            if (!Schema::hasColumn('kontrak_sewa', 'nilai_dp')) {
                $table->decimal('nilai_dp', 15, 2)->default(0)->after('nilai_kontrak');
            }
            if (!Schema::hasColumn('kontrak_sewa', 'angsuran_bulanan')) {
                $table->decimal('angsuran_bulanan', 15, 2)->default(0)->after('nilai_dp');
            }
        });

        Schema::table('rental_requests', function (Blueprint $table) {
            if (!Schema::hasColumn('rental_requests', 'tipe_transaksi')) {
                $table->string('tipe_transaksi', 50)->default('Sewa')->after('nomor_request');
            }
            if (!Schema::hasColumn('rental_requests', 'skema_pembayaran')) {
                $table->string('skema_pembayaran', 100)->nullable()->after('tipe_transaksi');
            }
            if (!Schema::hasColumn('rental_requests', 'nilai_dp')) {
                $table->decimal('nilai_dp', 15, 2)->default(0)->after('estimasi_total');
            }
            if (!Schema::hasColumn('rental_requests', 'angsuran_bulanan')) {
                $table->decimal('angsuran_bulanan', 15, 2)->default(0)->after('nilai_dp');
            }
        });

        // Ubah enum kolom 'tipe' di pembayaran_invoice menjadi varchar(50) agar fleksibel untuk Sewa, Jual Lepas & Cicilan
        if (in_array(DB::getDriverName(), ['mysql', 'mariadb'], true)) {
            DB::statement("ALTER TABLE `pembayaran_invoice` MODIFY `tipe` VARCHAR(50) NOT NULL DEFAULT 'Bulanan'");
        } else {
            if (DB::getDriverName() === 'pgsql') {
                DB::statement('ALTER TABLE pembayaran_invoice DROP CONSTRAINT IF EXISTS pembayaran_invoice_tipe_check');
            }
            Schema::table('pembayaran_invoice', function (Blueprint $table) {
                $table->string('tipe', 50)->default('Bulanan')->change();
            });
        }
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::table('kontrak_sewa', function (Blueprint $table) {
            $table->dropColumn([
                'tipe_transaksi',
                'skema_pembayaran',
                'metode_pengiriman',
                'nomor_po',
                'pic_lapangan',
                'kontak_pic',
                'nilai_dp',
                'angsuran_bulanan'
            ]);
        });

        Schema::table('rental_requests', function (Blueprint $table) {
            $table->dropColumn([
                'tipe_transaksi',
                'skema_pembayaran',
                'nilai_dp',
                'angsuran_bulanan'
            ]);
        });
    }
};

