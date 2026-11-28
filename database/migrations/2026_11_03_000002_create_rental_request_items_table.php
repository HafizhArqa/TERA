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
        if (!Schema::hasTable('rental_request_items')) {
            Schema::create('rental_request_items', function (Blueprint $table) {
                $table->id('id_item');
                $table->unsignedBigInteger('id_request');
                $table->unsignedBigInteger('id_unit')->nullable();
                $table->string('nama_unit_snapshot', 150);
                $table->string('kode_unit_snapshot', 50)->nullable();
                $table->decimal('harga_sewa_snapshot', 15, 2)->default(0);
                $table->integer('jumlah')->default(1);
                $table->decimal('subtotal_per_bulan', 15, 2)->default(0);
                $table->string('catatan', 255)->nullable();
                $table->timestamps();

                $table->foreign('id_request')
                    ->references('id_request')
                    ->on('rental_requests')
                    ->onDelete('cascade');

                $table->foreign('id_unit')
                    ->references('id_unit')
                    ->on('unit')
                    ->onDelete('set null');
            });
        }
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('rental_request_items');
    }
};
