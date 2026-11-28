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
        if (!Schema::hasTable('activity_log')) {
            Schema::create('activity_log', function (Blueprint $table) {
                $table->id('id_log');
                $table->unsignedBigInteger('id_request')->nullable();
                $table->unsignedBigInteger('id_kontrak')->nullable();
                $table->unsignedBigInteger('id_user')->nullable();
                $table->string('aksi', 200);
                $table->text('deskripsi')->nullable();
                $table->longText('data_lama')->nullable();
                $table->longText('data_baru')->nullable();
                $table->timestamps();

                $table->foreign('id_request')
                    ->references('id_request')
                    ->on('rental_requests')
                    ->onDelete('cascade');

                $table->foreign('id_kontrak')
                    ->references('id_kontrak')
                    ->on('kontrak_sewa')
                    ->onDelete('cascade');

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
        Schema::dropIfExists('activity_log');
    }
};
