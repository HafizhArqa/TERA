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
        if (!Schema::hasTable('invoice_notification_logs')) {
            Schema::create('invoice_notification_logs', function (Blueprint $table) {
                $table->id('id_log');
                $table->unsignedBigInteger('id_pembayaran');
                $table->string('tipe_notifikasi', 50)->default('Mendekati Tempo'); // Mendekati Tempo, Jatuh Tempo Hari Ini, Lewat Tempo, Pengingat Manual
                $table->string('channel', 50)->default('Email & WhatsApp'); // Email, WhatsApp, Email & WhatsApp
                $table->string('email_klien')->nullable();
                $table->string('email_admin')->nullable();
                $table->string('wa_klien', 30)->nullable();
                $table->string('wa_admin', 30)->nullable();
                $table->string('status_email', 50)->default('Menunggu'); // Terkirim, Gagal, Lewati
                $table->string('status_wa', 50)->default('Menunggu');    // Terkirim, Siap Dikirim, Gagal, Lewati
                $table->text('pesan_wa')->nullable();
                $table->text('catatan')->nullable();
                $table->unsignedBigInteger('id_admin_pengirim')->nullable();
                $table->timestamps();

                $table->foreign('id_pembayaran')
                    ->references('id_pembayaran')
                    ->on('pembayaran_invoice')
                    ->onDelete('cascade');

                $table->foreign('id_admin_pengirim')
                    ->references('id_user')
                    ->on('users')
                    ->onDelete('set null');
            });
        }

        Schema::table('pembayaran_invoice', function (Blueprint $table) {
            if (!Schema::hasColumn('pembayaran_invoice', 'last_notification_sent_at')) {
                $table->dateTime('last_notification_sent_at')->nullable()->after('catatan');
            }
            if (!Schema::hasColumn('pembayaran_invoice', 'notification_count')) {
                $table->unsignedInteger('notification_count')->default(0)->after('last_notification_sent_at');
            }
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('invoice_notification_logs');

        Schema::table('pembayaran_invoice', function (Blueprint $table) {
            if (Schema::hasColumn('pembayaran_invoice', 'last_notification_sent_at')) {
                $table->dropColumn('last_notification_sent_at');
            }
            if (Schema::hasColumn('pembayaran_invoice', 'notification_count')) {
                $table->dropColumn('notification_count');
            }
        });
    }
};

