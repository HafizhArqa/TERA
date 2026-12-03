<?php

namespace App\Services;

use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

/**
 * Self-healing schema guard agar database produksi (PostgreSQL Aiven / MySQL)
 * otomatis memiliki kolom revisi terbaru bahkan sebelum `php artisan migrate` dijalankan manual.
 */
class SchemaCompatibilityService
{
    private static array $checked = [];

    public static function ensureUsersLockoutColumns(): void
    {
        if (isset(self::$checked['users'])) {
            return;
        }
        self::$checked['users'] = true;

        try {
            if (!Schema::hasTable('users')) {
                return;
            }
            $needAttempts = !Schema::hasColumn('users', 'failed_login_attempts');
            $needLocked   = !Schema::hasColumn('users', 'login_locked_until');
            $needCount    = !Schema::hasColumn('users', 'lockout_count');

            if ($needAttempts || $needLocked || $needCount) {
                Schema::table('users', function (Blueprint $table) use ($needAttempts, $needLocked, $needCount) {
                    if ($needAttempts) {
                        $table->unsignedInteger('failed_login_attempts')->default(0);
                    }
                    if ($needLocked) {
                        $table->timestamp('login_locked_until')->nullable();
                    }
                    if ($needCount) {
                        $table->unsignedInteger('lockout_count')->default(0);
                    }
                });
            }
        } catch (\Throwable $e) {
            // Biarkan fallback berjalan aman tanpa mengganggu request user
        }

        // Blok terpisah: sinkronisasi email admin lama admin@tera.com -> admin.utel@tera.com secara independen & idempoten
        try {
            if (!Schema::hasTable('users')) {
                return;
            }
            $targetEmail = strtolower(trim((string) config('tera.default_admin_email', 'admin.utel@tera.com')));
            if ($targetEmail === '' || $targetEmail === 'admin@tera.com') {
                $targetEmail = 'admin.utel@tera.com';
            }

            $hasNew = DB::table('users')->whereRaw('LOWER(TRIM(email)) = ?', [$targetEmail])->exists();
            if (!$hasNew) {
                $updated = DB::table('users')
                    ->whereRaw('LOWER(TRIM(email)) = ?', ['admin@tera.com'])
                    ->update(['email' => $targetEmail, 'updated_at' => now()]);

                if ($updated === 0) {
                    $adminByUsername = DB::table('users')
                        ->whereRaw('LOWER(TRIM(username)) = ?', ['admin'])
                        ->whereRaw('LOWER(TRIM(role)) = ?', ['admin'])
                        ->first();
                    if ($adminByUsername) {
                        DB::table('users')
                            ->where('id_user', $adminByUsername->id_user)
                            ->update(['email' => $targetEmail, 'updated_at' => now()]);
                    }
                }
            }
        } catch (\Throwable $e) {
            // Safe ignore
        }
    }

    public static function ensureInvoiceTaxColumns(): void
    {
        if (isset(self::$checked['invoice_tax'])) {
            return;
        }
        self::$checked['invoice_tax'] = true;

        try {
            if (Schema::hasTable('pembayaran_invoice')) {
                $missing = [];
                foreach (['nominal_dasar', 'jenis_pajak', 'ppn_persen', 'ppn_nominal', 'pph23_persen', 'pph23_nominal'] as $col) {
                    if (!Schema::hasColumn('pembayaran_invoice', $col)) {
                        $missing[$col] = true;
                    }
                }
                if (!empty($missing)) {
                    Schema::table('pembayaran_invoice', function (Blueprint $table) use ($missing) {
                        if (!empty($missing['nominal_dasar'])) {
                            $table->decimal('nominal_dasar', 15, 2)->nullable();
                        }
                        if (!empty($missing['jenis_pajak'])) {
                            $table->string('jenis_pajak', 60)->default('none');
                        }
                        if (!empty($missing['ppn_persen'])) {
                            $table->decimal('ppn_persen', 5, 2)->default(0);
                        }
                        if (!empty($missing['ppn_nominal'])) {
                            $table->decimal('ppn_nominal', 15, 2)->default(0);
                        }
                        if (!empty($missing['pph23_persen'])) {
                            $table->decimal('pph23_persen', 5, 2)->default(0);
                        }
                        if (!empty($missing['pph23_nominal'])) {
                            $table->decimal('pph23_nominal', 15, 2)->default(0);
                        }
                    });
                }
            }

            if (Schema::hasTable('pembayaran_detail') && !Schema::hasColumn('pembayaran_detail', 'pph23_potongan_nominal')) {
                Schema::table('pembayaran_detail', function (Blueprint $table) {
                    $table->decimal('pph23_potongan_nominal', 15, 2)->default(0);
                });
            }
        } catch (\Throwable $e) {
            // Safe ignore
        }
    }

    public static function ensureKontrakRevisionColumns(): void
    {
        if (isset(self::$checked['kontrak_rev'])) {
            return;
        }
        self::$checked['kontrak_rev'] = true;

        try {
            if (!Schema::hasTable('kontrak_sewa')) {
                return;
            }
            $cols = [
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
            ];
            $missing = [];
            foreach ($cols as $c) {
                if (!Schema::hasColumn('kontrak_sewa', $c)) {
                    $missing[$c] = true;
                }
            }
            if (!empty($missing)) {
                Schema::table('kontrak_sewa', function (Blueprint $table) use ($missing) {
                    if (!empty($missing['sla_target_persen'])) {
                        $table->decimal('sla_target_persen', 5, 2)->default(97.00);
                    }
                    if (!empty($missing['sla_evaluasi_klien_catatan'])) {
                        $table->text('sla_evaluasi_klien_catatan')->nullable();
                    }
                    if (!empty($missing['sla_evaluasi_klien_at'])) {
                        $table->timestamp('sla_evaluasi_klien_at')->nullable();
                    }
                    if (!empty($missing['kondisi_pengembalian'])) {
                        $table->string('kondisi_pengembalian', 80)->nullable();
                    }
                    if (!empty($missing['jumlah_unit_rusak'])) {
                        $table->unsignedInteger('jumlah_unit_rusak')->default(0);
                    }
                    if (!empty($missing['jumlah_unit_hilang'])) {
                        $table->unsignedInteger('jumlah_unit_hilang')->default(0);
                    }
                    if (!empty($missing['biaya_ganti_rugi_rusak'])) {
                        $table->decimal('biaya_ganti_rugi_rusak', 15, 2)->default(0);
                    }
                    if (!empty($missing['biaya_ganti_rugi_hilang'])) {
                        $table->decimal('biaya_ganti_rugi_hilang', 15, 2)->default(0);
                    }
                    if (!empty($missing['total_denda_kerusakan'])) {
                        $table->decimal('total_denda_kerusakan', 15, 2)->default(0);
                    }
                    if (!empty($missing['catatan_kondisi_kontrak'])) {
                        $table->text('catatan_kondisi_kontrak')->nullable();
                    }
                });
            }
        } catch (\Throwable $e) {
            // Safe ignore
        }
    }
}

