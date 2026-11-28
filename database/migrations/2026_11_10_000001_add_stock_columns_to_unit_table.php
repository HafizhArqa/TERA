<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Run the migrations.
     */
    public function up(): void
    {
        Schema::table('unit', function (Blueprint $table) {
            if (!Schema::hasColumn('unit', 'stok')) {
                $table->integer('stok')->default(0)->after('harga_jual');
            }
            if (!Schema::hasColumn('unit', 'stok_total')) {
                $table->integer('stok_total')->default(0)->after('stok');
            }
            if (!Schema::hasColumn('unit', 'stok_disewa')) {
                $table->integer('stok_disewa')->default(0)->after('stok_total');
            }
            if (!Schema::hasColumn('unit', 'stok_terjual')) {
                $table->integer('stok_terjual')->default(0)->after('stok_disewa');
            }
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::table('unit', function (Blueprint $table) {
            $table->dropColumn(['stok', 'stok_total', 'stok_disewa', 'stok_terjual']);
        });
    }
};

