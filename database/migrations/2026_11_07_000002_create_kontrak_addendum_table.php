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
        if (!Schema::hasTable('kontrak_addendum')) {
            Schema::create('kontrak_addendum', function (Blueprint $table) {
                $table->id('id_addendum');
                $table->unsignedBigInteger('id_kontrak')->nullable();
                $table->unsignedBigInteger('id_request');
                $table->string('nomor_addendum', 100);
                $table->string('judul_addendum', 150)->nullable();
                $table->date('tanggal_efektif');
                $table->date('tanggal_selesai')->nullable();
                $table->integer('durasi_bulan')->default(1);
                $table->integer('total_unit')->default(1);
                $table->decimal('tambahan_bulanan', 15, 2)->default(0);
                $table->decimal('total_nilai_addendum', 15, 2)->default(0);
                $table->string('status_addendum', 50)->default('Aktif');
                $table->text('catatan')->nullable();
                $table->string('file_dokumen', 255)->nullable();
                $table->unsignedBigInteger('id_user')->nullable();
                $table->timestamps();

                $table->foreign('id_kontrak')
                    ->references('id_kontrak')
                    ->on('kontrak_sewa')
                    ->onDelete('cascade');

                $table->foreign('id_request')
                    ->references('id_request')
                    ->on('rental_requests')
                    ->onDelete('cascade');
            });
        }

        if (Schema::hasTable('rental_request_items') && !Schema::hasColumn('rental_request_items', 'id_addendum')) {
            Schema::table('rental_request_items', function (Blueprint $table) {
                $table->unsignedBigInteger('id_addendum')->nullable()->after('id_request');
                $table->foreign('id_addendum')
                    ->references('id_addendum')
                    ->on('kontrak_addendum')
                    ->onDelete('set null');
            });
        }
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        if (Schema::hasTable('rental_request_items') && Schema::hasColumn('rental_request_items', 'id_addendum')) {
            Schema::table('rental_request_items', function (Blueprint $table) {
                $table->dropForeign(['id_addendum']);
                $table->dropColumn('id_addendum');
            });
        }

        Schema::dropIfExists('kontrak_addendum');
    }
};

