<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        if (Schema::hasTable('kontrak_sewa') && !Schema::hasColumn('kontrak_sewa', 'sla_persen_manual')) {
            Schema::table('kontrak_sewa', function (Blueprint $table) {
                $table->decimal('sla_persen_manual', 5, 2)->nullable()->after('sla_persen_aktual');
            });
        }
    }

    public function down(): void
    {
        if (Schema::hasTable('kontrak_sewa') && Schema::hasColumn('kontrak_sewa', 'sla_persen_manual')) {
            Schema::table('kontrak_sewa', function (Blueprint $table) {
                $table->dropColumn('sla_persen_manual');
            });
        }
    }
};

