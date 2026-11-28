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
        if (in_array(DB::getDriverName(), ['mysql', 'mariadb'], true)) {
            DB::statement("ALTER TABLE `pembayaran_invoice` MODIFY COLUMN `id_kontrak` BIGINT UNSIGNED NULL");
        } else {
            Schema::table('pembayaran_invoice', function (Blueprint $table) {
                $table->unsignedBigInteger('id_kontrak')->nullable()->change();
            });
        }
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        if (in_array(DB::getDriverName(), ['mysql', 'mariadb'], true)) {
            DB::statement("ALTER TABLE `pembayaran_invoice` MODIFY COLUMN `id_kontrak` BIGINT UNSIGNED NOT NULL");
        } else {
            Schema::table('pembayaran_invoice', function (Blueprint $table) {
                $table->unsignedBigInteger('id_kontrak')->nullable(false)->change();
            });
        }
    }
};

