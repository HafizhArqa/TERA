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
        if (!Schema::hasTable('pelanggan')) {
            Schema::create('pelanggan', function (Blueprint $table) {
                $table->id('id_pelanggan');
                $table->string('nama_perusahaan', 150);
                $table->string('pic_nama', 100);
                $table->string('pic_jabatan', 100)->nullable();
                $table->string('pic_telepon', 30);
                $table->string('pic_email', 100);
                $table->text('alamat_kantor')->nullable();
                $table->string('npwp', 50)->nullable();
                $table->enum('status_aktif', ['Aktif', 'Tidak Aktif'])->default('Aktif');
                $table->text('catatan')->nullable();
                $table->timestamps();
            });
        }
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('pelanggan');
    }
};
