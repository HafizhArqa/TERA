<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        // 1. Kolom keamanan lockout login (3x salah -> jeda 2 jam / 24 jam) + migrasi email admin utama
        if (Schema::hasTable('users')) {
            Schema::table('users', function (Blueprint $table) {
                if (!Schema::hasColumn('users', 'failed_login_attempts')) {
                    $table->unsignedInteger('failed_login_attempts')->default(0)->after('remember_token');
                }
                if (!Schema::hasColumn('users', 'login_locked_until')) {
                    $table->timestamp('login_locked_until')->nullable()->after('failed_login_attempts');
                }
                if (!Schema::hasColumn('users', 'lockout_count')) {
                    $table->unsignedInteger('lockout_count')->default(0)->after('login_locked_until');
                }
            });

            // Migrasi akun admin lama admin@tera.com -> admin.utel@tera.com secara aman & idempoten
            $newEmail = 'admin.utel@tera.com';
            $hasNew = DB::table('users')->whereRaw('LOWER(TRIM(email)) = ?', [$newEmail])->exists();
            if (!$hasNew) {
                DB::table('users')
                    ->whereRaw('LOWER(TRIM(email)) = ?', ['admin@tera.com'])
                    ->update([
                        'email'      => $newEmail,
                        'updated_at' => now(),
                    ]);
            }
        }

        // 2. Kolom pajak terstruktur pada pembayaran_invoice (PPN 11% & Potongan PPh 23 2%)
        if (Schema::hasTable('pembayaran_invoice')) {
            Schema::table('pembayaran_invoice', function (Blueprint $table) {
                if (!Schema::hasColumn('pembayaran_invoice', 'nominal_dasar')) {
                    $table->decimal('nominal_dasar', 15, 2)->nullable()->after('total_tagihan');
                }
                if (!Schema::hasColumn('pembayaran_invoice', 'jenis_pajak')) {
                    $table->string('jenis_pajak', 60)->default('none')->after('nominal_dasar');
                }
                if (!Schema::hasColumn('pembayaran_invoice', 'ppn_persen')) {
                    $table->decimal('ppn_persen', 5, 2)->default(0)->after('jenis_pajak');
                }
                if (!Schema::hasColumn('pembayaran_invoice', 'ppn_nominal')) {
                    $table->decimal('ppn_nominal', 15, 2)->default(0)->after('ppn_persen');
                }
                if (!Schema::hasColumn('pembayaran_invoice', 'pph23_persen')) {
                    $table->decimal('pph23_persen', 5, 2)->default(0)->after('ppn_nominal');
                }
                if (!Schema::hasColumn('pembayaran_invoice', 'pph23_nominal')) {
                    $table->decimal('pph23_nominal', 15, 2)->default(0)->after('pph23_persen');
                }
            });
        }

        // 3. Kolom potongan PPh 23 (2%) pada rincian pembayaran
        if (Schema::hasTable('pembayaran_detail')) {
            Schema::table('pembayaran_detail', function (Blueprint $table) {
                if (!Schema::hasColumn('pembayaran_detail', 'pph23_potongan_nominal')) {
                    $table->decimal('pph23_potongan_nominal', 15, 2)->default(0)->after('nominal_diterima');
                }
            });
        }

        // 4. Kolom batas SLA kontrak (toleransi 3% -> target 97%), evaluasi klien, dan perhitungan kontrak rusak/hilang
        if (Schema::hasTable('kontrak_sewa')) {
            Schema::table('kontrak_sewa', function (Blueprint $table) {
                if (!Schema::hasColumn('kontrak_sewa', 'sla_target_persen')) {
                    $table->decimal('sla_target_persen', 5, 2)->default(97.00)->after('sla_persen_manual');
                }
                if (!Schema::hasColumn('kontrak_sewa', 'sla_evaluasi_klien_catatan')) {
                    $table->text('sla_evaluasi_klien_catatan')->nullable()->after('sla_target_persen');
                }
                if (!Schema::hasColumn('kontrak_sewa', 'sla_evaluasi_klien_at')) {
                    $table->timestamp('sla_evaluasi_klien_at')->nullable()->after('sla_evaluasi_klien_catatan');
                }
                if (!Schema::hasColumn('kontrak_sewa', 'kondisi_pengembalian')) {
                    $table->string('kondisi_pengembalian', 80)->nullable()->after('status_kontrak');
                }
                if (!Schema::hasColumn('kontrak_sewa', 'jumlah_unit_rusak')) {
                    $table->unsignedInteger('jumlah_unit_rusak')->default(0)->after('kondisi_pengembalian');
                }
                if (!Schema::hasColumn('kontrak_sewa', 'jumlah_unit_hilang')) {
                    $table->unsignedInteger('jumlah_unit_hilang')->default(0)->after('jumlah_unit_rusak');
                }
                if (!Schema::hasColumn('kontrak_sewa', 'biaya_ganti_rugi_rusak')) {
                    $table->decimal('biaya_ganti_rugi_rusak', 15, 2)->default(0)->after('jumlah_unit_hilang');
                }
                if (!Schema::hasColumn('kontrak_sewa', 'biaya_ganti_rugi_hilang')) {
                    $table->decimal('biaya_ganti_rugi_hilang', 15, 2)->default(0)->after('biaya_ganti_rugi_rusak');
                }
                if (!Schema::hasColumn('kontrak_sewa', 'total_denda_kerusakan')) {
                    $table->decimal('total_denda_kerusakan', 15, 2)->default(0)->after('biaya_ganti_rugi_hilang');
                }
                if (!Schema::hasColumn('kontrak_sewa', 'catatan_kondisi_kontrak')) {
                    $table->text('catatan_kondisi_kontrak')->nullable()->after('total_denda_kerusakan');
                }
            });
        }
    }

    public function down(): void
    {
        if (Schema::hasTable('kontrak_sewa')) {
            Schema::table('kontrak_sewa', function (Blueprint $table) {
                $cols = array_filter([
                    'sla_target_persen',
                    'sla_evaluasi_klien_catatan',
                    'sla_evaluasi_klien_at',
                    'kondisi_pengembalian',
                    'jumlah_unit_rusak',
                    'jumlah_unit_hilang',
                    'biaya_ganti_rugi_rusak',
                    'biaya_ganti_rugi_hilang',
                    'total_denda_kerusakan',
                    'catatan_kondisi_kontrak',
                ], fn ($c) => Schema::hasColumn('kontrak_sewa', $c));
                if (!empty($cols)) {
                    $table->dropColumn($cols);
                }
            });
        }

        if (Schema::hasTable('pembayaran_detail') && Schema::hasColumn('pembayaran_detail', 'pph23_potongan_nominal')) {
            Schema::table('pembayaran_detail', function (Blueprint $table) {
                $table->dropColumn('pph23_potongan_nominal');
            });
        }

        if (Schema::hasTable('pembayaran_invoice')) {
            Schema::table('pembayaran_invoice', function (Blueprint $table) {
                $cols = array_filter([
                    'jenis_pajak',
                    'ppn_persen',
                    'ppn_nominal',
                    'pph23_persen',
                    'pph23_nominal',
                ], fn ($c) => Schema::hasColumn('pembayaran_invoice', $c));
                if (!empty($cols)) {
                    $table->dropColumn($cols);
                }
            });
        }

        if (Schema::hasTable('users')) {
            Schema::table('users', function (Blueprint $table) {
                $cols = array_filter([
                    'failed_login_attempts',
                    'login_locked_until',
                    'lockout_count',
                ], fn ($c) => Schema::hasColumn('users', $c));
                if (!empty($cols)) {
                    $table->dropColumn($cols);
                }
            });
        }
    }
};

