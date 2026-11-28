<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('kontrak_sewa', function (Blueprint $table) {
            if (!Schema::hasColumn('kontrak_sewa', 'durasi_bulan')) {
                $table->integer('durasi_bulan')->nullable()->after('durasi_tahun');
            }
        });
    }

    public function down(): void
    {
        Schema::table('kontrak_sewa', function (Blueprint $table) {
            if (Schema::hasColumn('kontrak_sewa', 'durasi_bulan')) {
                $table->dropColumn('durasi_bulan');
            }
        });
    }
};

