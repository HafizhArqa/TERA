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
        // Update status_bayar di pembayaran_invoice menjadi VARCHAR(50)
        // agar fleksibel mendukung Draft, Terkirim, Menunggu, Menunggu Pembayaran, Terlambat, Lunas, Dibatalkan
        if (in_array(DB::getDriverName(), ['mysql', 'mariadb'], true)) {
            DB::statement("ALTER TABLE `pembayaran_invoice` MODIFY COLUMN `status_bayar` VARCHAR(50) NOT NULL DEFAULT 'Menunggu'");
        } else {
            if (DB::getDriverName() === 'pgsql') {
                DB::statement('ALTER TABLE pembayaran_invoice DROP CONSTRAINT IF EXISTS pembayaran_invoice_status_bayar_check');
            }
            Schema::table('pembayaran_invoice', function (Blueprint $table) {
                $table->string('status_bayar', 50)->default('Menunggu')->change();
            });
        }

        Schema::table('pembayaran_invoice', function (Blueprint $table) {
            if (!Schema::hasColumn('pembayaran_invoice', 'id_request')) {
                $table->unsignedBigInteger('id_request')->nullable()->after('id_kontrak');
                $table->foreign('id_request')
                    ->references('id_request')
                    ->on('rental_requests')
                    ->onDelete('set null');
            }
            if (!Schema::hasColumn('pembayaran_invoice', 'catatan')) {
                $table->text('catatan')->nullable()->after('catatan_verifikasi');
            }
            if (!Schema::hasColumn('pembayaran_invoice', 'tanggal_kirim')) {
                $table->dateTime('tanggal_kirim')->nullable()->after('tgl_bayar');
            }
        });

        Schema::table('kontrak_sewa', function (Blueprint $table) {
            if (!Schema::hasColumn('kontrak_sewa', 'id_request')) {
                $table->unsignedBigInteger('id_request')->nullable()->after('id_pelanggan');
                $table->foreign('id_request')
                    ->references('id_request')
                    ->on('rental_requests')
                    ->onDelete('set null');
            }
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::table('kontrak_sewa', function (Blueprint $table) {
            if (Schema::hasColumn('kontrak_sewa', 'id_request')) {
                $table->dropForeign(['id_request']);
                $table->dropColumn('id_request');
            }
        });

        Schema::table('pembayaran_invoice', function (Blueprint $table) {
            if (Schema::hasColumn('pembayaran_invoice', 'id_request')) {
                $table->dropForeign(['id_request']);
                $table->dropColumn('id_request');
            }
            if (Schema::hasColumn('pembayaran_invoice', 'catatan')) {
                $table->dropColumn('catatan');
            }
            if (Schema::hasColumn('pembayaran_invoice', 'tanggal_kirim')) {
                $table->dropColumn('tanggal_kirim');
            }
        });
    }
};
