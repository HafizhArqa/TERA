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
        Schema::table('kontrak_sewa', function (Blueprint $table) {
            if (!Schema::hasColumn('kontrak_sewa', 'sumber_transaksi')) {
                $table->string('sumber_transaksi', 30)->default('Admin')->after('status_kontrak');
            }
            if (!Schema::hasColumn('kontrak_sewa', 'id_user')) {
                $table->unsignedBigInteger('id_user')->nullable()->after('sumber_transaksi');
                $table->foreign('id_user')->references('id_user')->on('users')->onDelete('set null');
            }
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::table('kontrak_sewa', function (Blueprint $table) {
            if (Schema::hasColumn('kontrak_sewa', 'id_user')) {
                $table->dropForeign(['id_user']);
                $table->dropColumn('id_user');
            }
            if (Schema::hasColumn('kontrak_sewa', 'sumber_transaksi')) {
                $table->dropColumn('sumber_transaksi');
            }
        });
    }
};

