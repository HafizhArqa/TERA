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
        if (Schema::hasTable('pembayaran_invoice')) {
            Schema::table('pembayaran_invoice', function (Blueprint $table) {
                $table->string('periode_tagihan', 150)->nullable()->change();
            });
        }
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        if (Schema::hasTable('pembayaran_invoice')) {
            Schema::table('pembayaran_invoice', function (Blueprint $table) {
                $table->string('periode_tagihan', 50)->nullable()->change();
            });
        }
    }
};

