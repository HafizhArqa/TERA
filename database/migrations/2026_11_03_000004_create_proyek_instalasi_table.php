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
        if (!Schema::hasTable('proyek_instalasi')) {
            Schema::create('proyek_instalasi', function (Blueprint $table) {
                $table->id('id_instalasi');
                $table->unsignedBigInteger('id_request');
                $table->date('tanggal_mulai_rencana')->nullable();
                $table->date('tanggal_selesai_rencana')->nullable();
                $table->date('tanggal_selesai_aktual')->nullable();
                $table->string('lokasi_instalasi', 255)->nullable();
                $table->enum('status_instalasi', ['Belum Dimulai', 'Sedang Berlangsung', 'Selesai'])->default('Belum Dimulai');
                $table->text('catatan_pekerjaan')->nullable();
                $table->unsignedBigInteger('id_admin')->nullable();
                $table->timestamps();

                $table->foreign('id_request')
                    ->references('id_request')
                    ->on('rental_requests')
                    ->onDelete('cascade');

                $table->foreign('id_admin')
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
        Schema::dropIfExists('proyek_instalasi');
    }
};
