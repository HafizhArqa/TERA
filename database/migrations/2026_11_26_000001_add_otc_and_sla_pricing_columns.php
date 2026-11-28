<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        if (Schema::hasTable('rental_requests') && !Schema::hasColumn('rental_requests', 'biaya_otc')) {
            Schema::table('rental_requests', function (Blueprint $table) {
                $table->decimal('biaya_otc', 15, 2)->default(0)->after('angsuran_bulanan');
            });
        }

        if (Schema::hasTable('kontrak_sewa')) {
            Schema::table('kontrak_sewa', function (Blueprint $table) {
                if (!Schema::hasColumn('kontrak_sewa', 'nilai_kontrak_dasar')) {
                    $table->decimal('nilai_kontrak_dasar', 15, 2)->nullable()->after('nilai_kontrak');
                }
                if (!Schema::hasColumn('kontrak_sewa', 'angsuran_bulanan_dasar')) {
                    $table->decimal('angsuran_bulanan_dasar', 15, 2)->nullable()->after('angsuran_bulanan');
                }
                if (!Schema::hasColumn('kontrak_sewa', 'sla_persen_aktual')) {
                    $table->decimal('sla_persen_aktual', 5, 2)->default(100.00)->after('biaya_otc');
                }
                if (!Schema::hasColumn('kontrak_sewa', 'potongan_sla_nominal')) {
                    $table->decimal('potongan_sla_nominal', 15, 2)->default(0)->after('sla_persen_aktual');
                }
            });
        }

        if (Schema::hasTable('pembayaran_invoice') && !Schema::hasColumn('pembayaran_invoice', 'nominal_dasar')) {
            Schema::table('pembayaran_invoice', function (Blueprint $table) {
                $table->decimal('nominal_dasar', 15, 2)->nullable()->after('total_tagihan');
            });
        }
    }

    public function down(): void
    {
        if (Schema::hasTable('rental_requests') && Schema::hasColumn('rental_requests', 'biaya_otc')) {
            Schema::table('rental_requests', function (Blueprint $table) {
                $table->dropColumn('biaya_otc');
            });
        }

        if (Schema::hasTable('kontrak_sewa')) {
            Schema::table('kontrak_sewa', function (Blueprint $table) {
                $cols = array_filter(
                    ['nilai_kontrak_dasar', 'angsuran_bulanan_dasar', 'sla_persen_aktual', 'potongan_sla_nominal'],
                    fn ($c) => Schema::hasColumn('kontrak_sewa', $c)
                );
                if (!empty($cols)) {
                    $table->dropColumn($cols);
                }
            });
        }

        if (Schema::hasTable('pembayaran_invoice') && Schema::hasColumn('pembayaran_invoice', 'nominal_dasar')) {
            Schema::table('pembayaran_invoice', function (Blueprint $table) {
                $table->dropColumn('nominal_dasar');
            });
        }
    }
};

