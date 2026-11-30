<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Izinkan pengajuan addendum sebelum kontrak resmi diterbitkan (id_kontrak boleh NULL).
     */
    public function up(): void
    {
        if (!Schema::hasTable('kontrak_addendum') || !Schema::hasColumn('kontrak_addendum', 'id_kontrak')) {
            return;
        }

        $driver = DB::getDriverName();
        if ($driver === 'pgsql') {
            DB::statement('ALTER TABLE kontrak_addendum ALTER COLUMN id_kontrak DROP NOT NULL');
        } elseif (in_array($driver, ['mysql', 'mariadb'], true)) {
            DB::statement('ALTER TABLE `kontrak_addendum` MODIFY COLUMN `id_kontrak` BIGINT UNSIGNED NULL');
        } else {
            Schema::table('kontrak_addendum', function (Blueprint $table) {
                $table->unsignedBigInteger('id_kontrak')->nullable()->change();
            });
        }
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        if (!Schema::hasTable('kontrak_addendum') || !Schema::hasColumn('kontrak_addendum', 'id_kontrak')) {
            return;
        }

        if (DB::table('kontrak_addendum')->whereNull('id_kontrak')->exists()) {
            return;
        }

        $driver = DB::getDriverName();
        if ($driver === 'pgsql') {
            DB::statement('ALTER TABLE kontrak_addendum ALTER COLUMN id_kontrak SET NOT NULL');
        } elseif (in_array($driver, ['mysql', 'mariadb'], true)) {
            DB::statement('ALTER TABLE `kontrak_addendum` MODIFY COLUMN `id_kontrak` BIGINT UNSIGNED NOT NULL');
        } else {
            Schema::table('kontrak_addendum', function (Blueprint $table) {
                $table->unsignedBigInteger('id_kontrak')->nullable(false)->change();
            });
        }
    }
};

