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
        if (Schema::hasTable('pelanggan') && !Schema::hasColumn('pelanggan', 'id_user')) {
            Schema::table('pelanggan', function (Blueprint $table) {
                $table->unsignedBigInteger('id_user')->nullable()->after('id_pelanggan');
                $table->foreign('id_user')
                    ->references('id_user')
                    ->on('users')
                    ->onDelete('set null');
            });
        }
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        if (Schema::hasTable('pelanggan') && Schema::hasColumn('pelanggan', 'id_user')) {
            Schema::table('pelanggan', function (Blueprint $table) {
                $table->dropForeign(['id_user']);
                $table->dropColumn('id_user');
            });
        }
    }
};

