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
        if (!Schema::hasTable('pembayaran_detail')) {
            Schema::create('pembayaran_detail', function (Blueprint $table) {
                $table->id('id_detail');
                $table->unsignedBigInteger('id_pembayaran');
                $table->date('tanggal_bayar');
                $table->decimal('nominal_diterima', 15, 2);
                $table->string('nama_pengirim', 150);
                $table->string('bank_pengirim', 100)->nullable();
                $table->string('referensi_transfer', 100)->nullable();
                $table->text('catatan_admin')->nullable();
                $table->string('file_bukti_transfer', 255)->nullable();
                $table->string('file_bukti_mutasi', 255)->nullable();
                $table->enum('status_verifikasi', ['Menunggu Verifikasi', 'Terverifikasi', 'Ditolak'])->default('Menunggu Verifikasi');
                $table->text('catatan_verifikasi')->nullable();
                $table->unsignedBigInteger('id_admin_verifikator')->nullable();
                $table->dateTime('tanggal_verifikasi')->nullable();
                $table->timestamps();

                $table->foreign('id_pembayaran')
                    ->references('id_pembayaran')
                    ->on('pembayaran_invoice')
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
        Schema::dropIfExists('pembayaran_detail');
    }
};
