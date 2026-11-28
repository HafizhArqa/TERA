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
        if (!Schema::hasTable('kontrak_sewa')) {
            Schema::create('kontrak_sewa', function (Blueprint $table) {
                $table->id('id_kontrak');
                $table->unsignedBigInteger('id_pelanggan');
                $table->string('nomor_kontrak', 50)->unique();
                $table->string('judul_proyek', 150);
                $table->string('lokasi_site', 150)->nullable();
                $table->date('tgl_mulai');
                $table->date('tgl_selesai');
                $table->unsignedTinyInteger('durasi_tahun')->default(1); // 1, 2, 3, 5
                $table->integer('unit_terpasang')->default(0);
                $table->decimal('nilai_kontrak', 15, 2)->default(0);
                $table->decimal('biaya_otc', 15, 2)->default(0);
                $table->enum('status_kontrak', ['Aktif', 'Berakhir', 'Menunggu', 'Dibatalkan'])->default('Menunggu');
                $table->text('catatan')->nullable();
                $table->timestamps();

                $table->foreign('id_pelanggan')
                    ->references('id_pelanggan')
                    ->on('pelanggan')
                    ->onDelete('cascade');
            });
        }
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('kontrak_sewa');
    }
};
