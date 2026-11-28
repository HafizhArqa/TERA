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
        if (!Schema::hasTable('rental_requests')) {
            Schema::create('rental_requests', function (Blueprint $table) {
                $table->id('id_request');
                $table->string('nomor_request', 50)->unique();
                $table->unsignedBigInteger('id_user')->nullable();
                $table->unsignedBigInteger('id_pelanggan')->nullable();
                $table->enum('status', [
                    'Baru',
                    'Ditinjau',
                    'Penawaran',
                    'Menang',
                    'Kalah',
                    'Instalasi',
                    'Aktif',
                    'Selesai',
                    'Dibatalkan'
                ])->default('Baru');
                $table->string('tahap_proses', 100)->default('Pengajuan Permintaan Baru');
                $table->string('lokasi_site', 150)->nullable();
                $table->integer('durasi_sewa_bulan')->default(12);
                $table->decimal('estimasi_nilai_bulanan', 15, 2)->default(0);
                $table->decimal('estimasi_total', 15, 2)->default(0);
                $table->text('catatan_pelanggan')->nullable();
                $table->text('catatan_internal')->nullable();
                $table->unsignedBigInteger('id_kontrak')->nullable();
                $table->timestamps();

                $table->foreign('id_user')
                    ->references('id_user')
                    ->on('users')
                    ->onDelete('set null');

                $table->foreign('id_pelanggan')
                    ->references('id_pelanggan')
                    ->on('pelanggan')
                    ->onDelete('set null');

                $table->foreign('id_kontrak')
                    ->references('id_kontrak')
                    ->on('kontrak_sewa')
                    ->onDelete('set null');
            });
        }
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('rental_requests');
    }
};
