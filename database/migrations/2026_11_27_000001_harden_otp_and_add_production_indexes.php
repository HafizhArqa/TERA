<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    private function hasIndex(string $table, string $indexName): bool
    {
        $driver = DB::getDriverName();
        if (in_array($driver, ['mysql', 'mariadb'], true)) {
            $db = DB::getDatabaseName();
            $row = DB::selectOne(
                'SELECT COUNT(*) AS cnt FROM information_schema.STATISTICS WHERE TABLE_SCHEMA = ? AND TABLE_NAME = ? AND INDEX_NAME = ?',
                [$db, $table, $indexName]
            );
            return ((int) ($row->cnt ?? 0)) > 0;
        }
        if ($driver === 'pgsql') {
            $row = DB::selectOne(
                'SELECT COUNT(*) AS cnt FROM pg_indexes WHERE schemaname = current_schema() AND tablename = ? AND indexname = ?',
                [$table, $indexName]
            );
            return ((int) ($row->cnt ?? 0)) > 0;
        }
        return false;
    }

    public function up(): void
    {
        // 1. Perbesar kolom password_otp_codes.otp agar menampung hash bcrypt + tambah counter percobaan (anti brute-force)
        if (Schema::hasTable('password_otp_codes')) {
            Schema::table('password_otp_codes', function (Blueprint $table) {
                $table->string('otp', 255)->change();
                if (!Schema::hasColumn('password_otp_codes', 'attempts')) {
                    $table->unsignedTinyInteger('attempts')->default(0)->after('otp');
                }
            });

            if (!$this->hasIndex('password_otp_codes', 'idx_otp_email_type_exp')) {
                Schema::table('password_otp_codes', function (Blueprint $table) {
                    $table->index(['email', 'type', 'expires_at'], 'idx_otp_email_type_exp');
                });
            }
        }

        // 2. Index performa produksi untuk query filter paling sering
        if (Schema::hasTable('pembayaran_invoice') && !$this->hasIndex('pembayaran_invoice', 'idx_inv_status_tempo')) {
            Schema::table('pembayaran_invoice', function (Blueprint $table) {
                $table->index(['status_bayar', 'tgl_jatuh_tempo'], 'idx_inv_status_tempo');
            });
        }

        if (Schema::hasTable('kontrak_sewa') && !$this->hasIndex('kontrak_sewa', 'idx_kontrak_status_tipe')) {
            Schema::table('kontrak_sewa', function (Blueprint $table) {
                $table->index(['status_kontrak', 'tipe_transaksi'], 'idx_kontrak_status_tipe');
            });
        }

        if (Schema::hasTable('rental_requests') && !$this->hasIndex('rental_requests', 'idx_req_status_created')) {
            Schema::table('rental_requests', function (Blueprint $table) {
                $table->index(['status', 'created_at'], 'idx_req_status_created');
            });
        }

        if (Schema::hasTable('unit') && !$this->hasIndex('unit', 'idx_unit_catalog')) {
            Schema::table('unit', function (Blueprint $table) {
                $table->index(['is_internal', 'status_unit', 'kategori'], 'idx_unit_catalog');
            });
        }
    }

    public function down(): void
    {
        if (Schema::hasTable('password_otp_codes')) {
            if ($this->hasIndex('password_otp_codes', 'idx_otp_email_type_exp')) {
                Schema::table('password_otp_codes', function (Blueprint $table) {
                    $table->dropIndex('idx_otp_email_type_exp');
                });
            }
            Schema::table('password_otp_codes', function (Blueprint $table) {
                if (Schema::hasColumn('password_otp_codes', 'attempts')) {
                    $table->dropColumn('attempts');
                }
            });
        }

        if (Schema::hasTable('pembayaran_invoice') && $this->hasIndex('pembayaran_invoice', 'idx_inv_status_tempo')) {
            Schema::table('pembayaran_invoice', fn (Blueprint $t) => $t->dropIndex('idx_inv_status_tempo'));
        }
        if (Schema::hasTable('kontrak_sewa') && $this->hasIndex('kontrak_sewa', 'idx_kontrak_status_tipe')) {
            Schema::table('kontrak_sewa', fn (Blueprint $t) => $t->dropIndex('idx_kontrak_status_tipe'));
        }
        if (Schema::hasTable('rental_requests') && $this->hasIndex('rental_requests', 'idx_req_status_created')) {
            Schema::table('rental_requests', fn (Blueprint $t) => $t->dropIndex('idx_req_status_created'));
        }
        if (Schema::hasTable('unit') && $this->hasIndex('unit', 'idx_unit_catalog')) {
            Schema::table('unit', fn (Blueprint $t) => $t->dropIndex('idx_unit_catalog'));
        }
    }
};

