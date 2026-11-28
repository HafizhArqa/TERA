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
        if (!Schema::hasTable('proyek_dokumen')) {
            Schema::create('proyek_dokumen', function (Blueprint $table) {
                $table->id('id_dokumen');
                $table->unsignedBigInteger('id_request')->nullable();
                $table->unsignedBigInteger('id_kontrak')->nullable();
                $table->unsignedBigInteger('id_pembayaran')->nullable();
                $table->string('jenis_dokumen', 100);
                $table->string('nama_file', 255);
                $table->string('path_file', 500);
                $table->unsignedBigInteger('ukuran_file')->nullable();
                $table->string('keterangan', 255)->nullable();
                $table->unsignedBigInteger('id_uploader')->nullable();
                $table->timestamps();

                $table->foreign('id_request')
                    ->references('id_request')
                    ->on('rental_requests')
                    ->onDelete('cascade');

                $table->foreign('id_kontrak')
                    ->references('id_kontrak')
                    ->on('kontrak_sewa')
                    ->onDelete('cascade');

                $table->foreign('id_pembayaran')
                    ->references('id_pembayaran')
                    ->on('pembayaran_invoice')
                    ->onDelete('cascade');

                $table->foreign('id_uploader')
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
        Schema::dropIfExists('proyek_dokumen');
    }
};
