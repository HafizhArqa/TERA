<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        if (!Schema::hasTable('sla_policies')) {
            Schema::create('sla_policies', function (Blueprint $table) {
                $table->id('id_policy');
                $table->string('prioritas', 25)->unique(); // Kritis, Tinggi, Normal, Rendah
                $table->string('label_layanan', 120);
                $table->unsignedInteger('target_respon_menit')->default(60);
                $table->unsignedInteger('target_selesai_jam')->default(24);
                $table->decimal('target_uptime_persen', 5, 2)->default(99.50);
                $table->boolean('auto_tukar_unit')->default(false);
                $table->text('deskripsi')->nullable();
                $table->boolean('is_active')->default(true);
                $table->timestamps();
            });
        }

        if (!Schema::hasTable('sla_tickets')) {
            Schema::create('sla_tickets', function (Blueprint $table) {
                $table->id('id_sla');
                $table->string('nomor_tiket', 40)->unique();
                $table->unsignedBigInteger('id_kontrak')->nullable();
                $table->unsignedBigInteger('id_pelanggan');
                $table->unsignedBigInteger('id_unit')->nullable();
                $table->unsignedBigInteger('id_policy')->nullable();
                $table->unsignedBigInteger('id_user_pelapor')->nullable();
                $table->unsignedBigInteger('id_admin_penangan')->nullable();
                $table->string('kategori_gangguan', 100);
                $table->string('prioritas', 25)->default('Normal');
                $table->string('judul', 160);
                $table->text('deskripsi');
                $table->string('lokasi_site', 160)->nullable();
                $table->unsignedInteger('jumlah_unit_terdampak')->default(1);
                $table->boolean('butuh_tukar_unit')->default(false);
                $table->string('status', 35)->default('Terbuka');
                $table->timestamp('batas_respon_at')->nullable();
                $table->timestamp('batas_selesai_at')->nullable();
                $table->timestamp('direspon_at')->nullable();
                $table->timestamp('selesai_at')->nullable();
                $table->string('sla_respon_status', 30)->default('Berjalan');
                $table->string('sla_selesai_status', 30)->default('Berjalan');
                $table->unsignedTinyInteger('eskalasi_level')->default(0);
                $table->string('unit_pengganti_info', 255)->nullable();
                $table->text('tindakan_teknisi')->nullable();
                $table->text('catatan_penyelesaian')->nullable();
                $table->unsignedTinyInteger('rating_klien')->nullable();
                $table->text('ulasan_klien')->nullable();
                $table->timestamps();

                $table->index(['id_pelanggan', 'status']);
                $table->index(['status', 'batas_selesai_at']);

                $table->foreign('id_kontrak')->references('id_kontrak')->on('kontrak_sewa')->onDelete('set null');
                $table->foreign('id_pelanggan')->references('id_pelanggan')->on('pelanggan')->onDelete('cascade');
                $table->foreign('id_unit')->references('id_unit')->on('unit')->onDelete('set null');
                $table->foreign('id_policy')->references('id_policy')->on('sla_policies')->onDelete('set null');
            });
        }

        if (!Schema::hasTable('sla_logs')) {
            Schema::create('sla_logs', function (Blueprint $table) {
                $table->id('id_log');
                $table->unsignedBigInteger('id_sla');
                $table->unsignedBigInteger('id_user')->nullable();
                $table->string('aktor_role', 25)->default('Sistem'); // Klien, Admin, Sistem
                $table->string('aktor_nama', 100);
                $table->string('aksi', 120);
                $table->text('keterangan');
                $table->timestamp('created_at')->useCurrent();

                $table->foreign('id_sla')->references('id_sla')->on('sla_tickets')->onDelete('cascade');
            });
        }

        // Seed kebijakan SLA default dinamis (idempoten)
        $now = now();
        $defaults = [
            [
                'prioritas'            => 'Kritis',
                'label_layanan'        => 'Gangguan Repeater / Base Station Down',
                'target_respon_menit'  => 30,
                'target_selesai_jam'   => 6,
                'target_uptime_persen' => 99.80,
                'auto_tukar_unit'      => true,
                'deskripsi'            => 'Prioritas tertinggi untuk gangguan infrastruktur utama (Repeater/Link/Base Station) yang menghentikan komunikasi operasional site.',
                'is_active'            => true,
                'created_at'           => $now,
                'updated_at'           => $now,
            ],
            [
                'prioritas'            => 'Tinggi',
                'label_layanan'        => 'Garansi Tukar Unit 1x24 Jam (Perangkat Rusak)',
                'target_respon_menit'  => 60,
                'target_selesai_jam'   => 24,
                'target_uptime_persen' => 99.50,
                'auto_tukar_unit'      => true,
                'deskripsi'            => 'Perangkat Radio HT / Mobile mati total atau rusak berat. Jaminan tukar unit pengganti terkalibrasi maksimal 1x24 jam.',
                'is_active'            => true,
                'created_at'           => $now,
                'updated_at'           => $now,
            ],
            [
                'prioritas'            => 'Normal',
                'label_layanan'        => 'Gangguan Sinyal, Frekuensi & Kalibrasi RF',
                'target_respon_menit'  => 120,
                'target_selesai_jam'   => 24,
                'target_uptime_persen' => 99.50,
                'auto_tukar_unit'      => false,
                'deskripsi'            => 'Interferensi frekuensi, audio kurang jernih, penggantian baterai/antena, atau penyesuaian channel radio.',
                'is_active'            => true,
                'created_at'           => $now,
                'updated_at'           => $now,
            ],
            [
                'prioritas'            => 'Rendah',
                'label_layanan'        => 'Maintenance Berkala & Konsultasi Site',
                'target_respon_menit'  => 240,
                'target_selesai_jam'   => 48,
                'target_uptime_persen' => 99.00,
                'auto_tukar_unit'      => false,
                'deskripsi'            => 'Penjadwalan preventive maintenance berkala, pengecekan kesehatan baterai, atau konsultasi teknis lapangan.',
                'is_active'            => true,
                'created_at'           => $now,
                'updated_at'           => $now,
            ],
        ];

        foreach ($defaults as $row) {
            DB::table('sla_policies')->updateOrInsert(
                ['prioritas' => $row['prioritas']],
                $row
            );
        }
    }

    public function down(): void
    {
        Schema::dropIfExists('sla_logs');
        Schema::dropIfExists('sla_tickets');
        Schema::dropIfExists('sla_policies');
    }
};

