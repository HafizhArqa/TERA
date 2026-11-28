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
        if (!Schema::hasTable('proyek_penawaran')) {
            Schema::create('proyek_penawaran', function (Blueprint $table) {
                $table->id('id_penawaran');
                $table->unsignedBigInteger('id_request');
                $table->string('nomor_penawaran', 100);
                $table->date('tanggal_penawaran');
                $table->decimal('nilai_penawaran', 15, 2)->default(0);
                $table->date('masa_berlaku')->nullable();
                $table->text('catatan_penawaran')->nullable();
                $table->string('file_penawaran', 255)->nullable();
                $table->string('nomor_penawaran_resmi', 100)->nullable();
                $table->date('tanggal_penawaran_resmi')->nullable();
                $table->decimal('nilai_penawaran_resmi', 15, 2)->nullable();
                $table->string('file_penawaran_resmi', 255)->nullable();
                $table->enum('status_lelang', ['Menunggu', 'Menang', 'Kalah'])->default('Menunggu');
                $table->date('tanggal_hasil_lelang')->nullable();
                $table->string('file_hasil_lelang', 255)->nullable();
                $table->text('catatan_lelang')->nullable();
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
        Schema::dropIfExists('proyek_penawaran');
    }
};
