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
        if (!Schema::hasTable('pembayaran_invoice')) {
            Schema::create('pembayaran_invoice', function (Blueprint $table) {
                $table->id('id_pembayaran');
                $table->unsignedBigInteger('id_kontrak');
                $table->string('nomor_invoice', 50)->unique();
                $table->enum('tipe', ['OTC', 'Bulanan'])->default('Bulanan');
                $table->string('periode_tagihan', 50)->nullable();
                $table->date('tgl_jatuh_tempo');
                $table->decimal('total_tagihan', 15, 2)->default(0);
                $table->enum('status_bayar', ['Menunggu', 'Lunas', 'Terlambat', 'Dibatalkan'])->default('Menunggu');
                $table->date('tgl_bayar')->nullable();
                $table->string('metode_bayar', 50)->nullable();
                $table->string('bukti_bayar', 255)->nullable();
                $table->text('catatan_verifikasi')->nullable();
                $table->unsignedBigInteger('id_admin_verifikator')->nullable();
                $table->timestamps();

                $table->foreign('id_kontrak')
                    ->references('id_kontrak')
                    ->on('kontrak_sewa')
                    ->onDelete('cascade');

                $table->foreign('id_admin_verifikator')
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
        Schema::dropIfExists('pembayaran_invoice');
    }
};
