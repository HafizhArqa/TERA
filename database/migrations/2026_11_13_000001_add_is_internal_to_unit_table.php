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
        if (!Schema::hasColumn('unit', 'is_internal')) {
            Schema::table('unit', function (Blueprint $table) {
                $table->boolean('is_internal')->default(false)->after('status_unit');
            });
        }
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        if (Schema::hasColumn('unit', 'is_internal')) {
            Schema::table('unit', function (Blueprint $table) {
                $table->dropColumn('is_internal');
            });
        }
    }
};

