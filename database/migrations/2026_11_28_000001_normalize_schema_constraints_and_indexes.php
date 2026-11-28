<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    private function isMysql(): bool
    {
        return in_array(DB::getDriverName(), ['mysql', 'mariadb'], true);
    }

    private function hasIndex(string $table, string $indexName): bool
    {
        if ($this->isMysql()) {
            $row = DB::selectOne(
                'SELECT COUNT(*) AS cnt FROM information_schema.STATISTICS WHERE TABLE_SCHEMA = DATABASE() AND TABLE_NAME = ? AND INDEX_NAME = ?',
                [$table, $indexName]
            );
            return ((int) ($row->cnt ?? 0)) > 0;
        }
        if (DB::getDriverName() === 'pgsql') {
            $row = DB::selectOne(
                'SELECT COUNT(*) AS cnt FROM pg_indexes WHERE schemaname = current_schema() AND tablename = ? AND indexname = ?',
                [$table, $indexName]
            );
            return ((int) ($row->cnt ?? 0)) > 0;
        }
        return false;
    }

    private function hasForeignKey(string $table, string $constraintName): bool
    {
        if ($this->isMysql()) {
            $row = DB::selectOne(
                "SELECT COUNT(*) AS cnt FROM information_schema.TABLE_CONSTRAINTS WHERE TABLE_SCHEMA = DATABASE() AND TABLE_NAME = ? AND CONSTRAINT_NAME = ? AND CONSTRAINT_TYPE = 'FOREIGN KEY'",
                [$table, $constraintName]
            );
            return ((int) ($row->cnt ?? 0)) > 0;
        }
        if (DB::getDriverName() === 'pgsql') {
            $row = DB::selectOne(
                "SELECT COUNT(*) AS cnt FROM information_schema.table_constraints WHERE table_schema = current_schema() AND table_name = ? AND constraint_name = ? AND constraint_type = 'FOREIGN KEY'",
                [$table, $constraintName]
            );
            return ((int) ($row->cnt ?? 0)) > 0;
        }
        return false;
    }

    public function up(): void
    {
        // 0. Hapus SQL View legacy v_unit_tersedia SEBELUM alter kolom unit.nama_unit (wajib untuk PostgreSQL & MySQL)
        if ($this->isMysql()) {
            DB::statement('DROP VIEW IF EXISTS `v_unit_tersedia`');
        } elseif (DB::getDriverName() === 'pgsql') {
            DB::statement('DROP VIEW IF EXISTS v_unit_tersedia');
        }

        // 1. Pastikan ukuran kolom & tipe data unsigned konsisten antara migrasi fresh dan database produksi
        if (Schema::hasTable('unit')) {
            DB::table('unit')->where('stok', '<', 0)->update(['stok' => 0]);
            DB::table('unit')->where('stok_total', '<', 0)->update(['stok_total' => 0]);
            DB::table('unit')->where('stok_disewa', '<', 0)->update(['stok_disewa' => 0]);
            DB::table('unit')->where('stok_terjual', '<', 0)->update(['stok_terjual' => 0]);

            Schema::table('unit', function (Blueprint $table) {
                $table->string('nama_unit', 255)->change();
                $table->string('lokasi', 255)->nullable()->change();
                $table->unsignedInteger('stok')->default(0)->change();
                $table->unsignedInteger('stok_total')->default(0)->change();
                $table->unsignedInteger('stok_disewa')->default(0)->change();
                $table->unsignedInteger('stok_terjual')->default(0)->change();
            });
        }

        if (Schema::hasTable('kontrak_sewa')) {
            DB::table('kontrak_sewa')->where('unit_terpasang', '<', 0)->update(['unit_terpasang' => 0]);
            DB::table('kontrak_sewa')->whereNotNull('durasi_bulan')->where('durasi_bulan', '<', 0)->update(['durasi_bulan' => 0]);

            Schema::table('kontrak_sewa', function (Blueprint $table) {
                $table->unsignedInteger('durasi_bulan')->nullable()->change();
                $table->unsignedInteger('unit_terpasang')->default(0)->change();
            });
        }

        if (Schema::hasTable('rental_requests')) {
            DB::table('rental_requests')->where('durasi_sewa_bulan', '<', 1)->update(['durasi_sewa_bulan' => 1]);
            Schema::table('rental_requests', function (Blueprint $table) {
                $table->unsignedInteger('durasi_sewa_bulan')->default(12)->change();
            });
        }

        if (Schema::hasTable('rental_request_items')) {
            DB::table('rental_request_items')->where('jumlah', '<', 1)->update(['jumlah' => 1]);
            Schema::table('rental_request_items', function (Blueprint $table) {
                $table->string('nama_unit_snapshot', 255)->change();
                $table->unsignedInteger('jumlah')->default(1)->change();
            });
        }

        if (Schema::hasTable('kontrak_addendum')) {
            DB::table('kontrak_addendum')->where('durasi_bulan', '<', 1)->update(['durasi_bulan' => 1]);
            DB::table('kontrak_addendum')->where('total_unit', '<', 0)->update(['total_unit' => 0]);
            Schema::table('kontrak_addendum', function (Blueprint $table) {
                $table->unsignedInteger('durasi_bulan')->default(1)->change();
                $table->unsignedInteger('total_unit')->default(0)->change();
            });
        }

        // 2. Perbaiki bug MySQL ON UPDATE CURRENT_TIMESTAMP pada password_otp_codes.expires_at & rapikan panjang kolom
        if (Schema::hasTable('password_otp_codes')) {
            Schema::table('password_otp_codes', function (Blueprint $table) {
                $table->string('email', 150)->change();
                $table->string('type', 30)->default('password_reset')->change();
                $table->dateTime('expires_at')->change();
            });
        }

        // 3. Lengkapi 4 Foreign Key yang belum memiliki constraint referensial (ON DELETE SET NULL)
        if (Schema::hasTable('kontrak_addendum') && Schema::hasTable('users')) {
            DB::table('kontrak_addendum')
                ->whereNotNull('id_user')
                ->whereNotIn('id_user', DB::table('users')->select('id_user'))
                ->update(['id_user' => null]);

            if (!$this->hasForeignKey('kontrak_addendum', 'fk_kontrak_addendum_user')) {
                Schema::table('kontrak_addendum', function (Blueprint $table) {
                    $table->foreign('id_user', 'fk_kontrak_addendum_user')
                        ->references('id_user')->on('users')
                        ->onDelete('set null');
                });
            }
        }

        if (Schema::hasTable('sla_tickets') && Schema::hasTable('users')) {
            DB::table('sla_tickets')
                ->whereNotNull('id_user_pelapor')
                ->whereNotIn('id_user_pelapor', DB::table('users')->select('id_user'))
                ->update(['id_user_pelapor' => null]);
            DB::table('sla_tickets')
                ->whereNotNull('id_admin_penangan')
                ->whereNotIn('id_admin_penangan', DB::table('users')->select('id_user'))
                ->update(['id_admin_penangan' => null]);

            if (!$this->hasForeignKey('sla_tickets', 'fk_sla_tickets_pelapor')) {
                Schema::table('sla_tickets', function (Blueprint $table) {
                    $table->foreign('id_user_pelapor', 'fk_sla_tickets_pelapor')
                        ->references('id_user')->on('users')
                        ->onDelete('set null');
                });
            }
            if (!$this->hasForeignKey('sla_tickets', 'fk_sla_tickets_penangan')) {
                Schema::table('sla_tickets', function (Blueprint $table) {
                    $table->foreign('id_admin_penangan', 'fk_sla_tickets_penangan')
                        ->references('id_user')->on('users')
                        ->onDelete('set null');
                });
            }
        }

        if (Schema::hasTable('sla_logs') && Schema::hasTable('users')) {
            DB::table('sla_logs')
                ->whereNotNull('id_user')
                ->whereNotIn('id_user', DB::table('users')->select('id_user'))
                ->update(['id_user' => null]);

            if (!$this->hasForeignKey('sla_logs', 'fk_sla_logs_user')) {
                Schema::table('sla_logs', function (Blueprint $table) {
                    $table->foreign('id_user', 'fk_sla_logs_user')
                        ->references('id_user')->on('users')
                        ->onDelete('set null');
                });
            }
        }

        // 4. Tambahkan Unique Constraint untuk anti-redundansi & penegakan relasi 1:1 di tingkat database
        if (Schema::hasTable('kontrak_addendum') && !$this->hasIndex('kontrak_addendum', 'uq_kontrak_addendum_nomor')) {
            Schema::table('kontrak_addendum', function (Blueprint $table) {
                $table->unique('nomor_addendum', 'uq_kontrak_addendum_nomor');
            });
        }

        if (Schema::hasTable('proyek_penawaran') && !$this->hasIndex('proyek_penawaran', 'uq_proyek_penawaran_request')) {
            Schema::table('proyek_penawaran', function (Blueprint $table) {
                $table->unique('id_request', 'uq_proyek_penawaran_request');
            });
        }

        if (Schema::hasTable('proyek_instalasi') && !$this->hasIndex('proyek_instalasi', 'uq_proyek_instalasi_request')) {
            Schema::table('proyek_instalasi', function (Blueprint $table) {
                $table->unique('id_request', 'uq_proyek_instalasi_request');
            });
        }

        if (Schema::hasTable('pembayaran_detail')) {
            DB::table('pembayaran_detail')->where('referensi_transfer', '')->update(['referensi_transfer' => null]);
            if (!$this->hasIndex('pembayaran_detail', 'uq_pembayaran_detail_ref')) {
                Schema::table('pembayaran_detail', function (Blueprint $table) {
                    $table->unique('referensi_transfer', 'uq_pembayaran_detail_ref');
                });
            }
        }

        // 5. Tambahkan Index performa untuk query laporan, notifikasi, dan dashboard
        $indexes = [
            ['kontrak_sewa', ['tgl_mulai', 'tgl_selesai'], 'idx_kontrak_periode'],
            ['pembayaran_detail', ['status_verifikasi', 'tanggal_bayar'], 'idx_pay_detail_status_tgl'],
            ['kontrak_addendum', ['status_addendum'], 'idx_addendum_status'],
            ['proyek_penawaran', ['client_notif_unread'], 'idx_penawaran_notif_unread'],
            ['activity_log', ['created_at'], 'idx_activity_created'],
            ['riwayat_status_unit', ['tanggal_perubahan'], 'idx_riwayat_tgl'],
            ['pelanggan', ['pic_email'], 'idx_pelanggan_email'],
            ['pelanggan', ['status_aktif'], 'idx_pelanggan_status'],
            ['invoice_notification_logs', ['created_at'], 'idx_inv_notif_created'],
        ];

        foreach ($indexes as [$tbl, $cols, $idxName]) {
            if (Schema::hasTable($tbl) && !$this->hasIndex($tbl, $idxName)) {
                Schema::table($tbl, function (Blueprint $table) use ($cols, $idxName) {
                    $table->index($cols, $idxName);
                });
            }
        }

        // 6. Hapus SQL View legacy v_unit_tersedia yang tidak dipakai (menghilangkan risiko DEFINER root@localhost saat deploy)
        if ($this->isMysql()) {
            DB::statement('DROP VIEW IF EXISTS `v_unit_tersedia`');
        }
    }

    public function down(): void
    {
        $indexes = [
            ['kontrak_sewa', 'idx_kontrak_periode'],
            ['pembayaran_detail', 'idx_pay_detail_status_tgl'],
            ['kontrak_addendum', 'idx_addendum_status'],
            ['proyek_penawaran', 'idx_penawaran_notif_unread'],
            ['activity_log', 'idx_activity_created'],
            ['riwayat_status_unit', 'idx_riwayat_tgl'],
            ['pelanggan', 'idx_pelanggan_email'],
            ['pelanggan', 'idx_pelanggan_status'],
            ['invoice_notification_logs', 'idx_inv_notif_created'],
        ];

        foreach ($indexes as [$tbl, $idxName]) {
            if (Schema::hasTable($tbl) && $this->hasIndex($tbl, $idxName)) {
                Schema::table($tbl, fn (Blueprint $t) => $t->dropIndex($idxName));
            }
        }

        // Drop FK sementara agar unique index pada kolom FK dapat di-drop bersih tanpa MySQL error 1553
        if (Schema::hasTable('proyek_penawaran') && $this->hasIndex('proyek_penawaran', 'uq_proyek_penawaran_request')) {
            Schema::table('proyek_penawaran', function (Blueprint $t) {
                $t->dropForeign(['id_request']);
                $t->dropUnique('uq_proyek_penawaran_request');
                $t->foreign('id_request')->references('id_request')->on('rental_requests')->onDelete('cascade');
            });
        }
        if (Schema::hasTable('proyek_instalasi') && $this->hasIndex('proyek_instalasi', 'uq_proyek_instalasi_request')) {
            Schema::table('proyek_instalasi', function (Blueprint $t) {
                $t->dropForeign(['id_request']);
                $t->dropUnique('uq_proyek_instalasi_request');
                $t->foreign('id_request')->references('id_request')->on('rental_requests')->onDelete('cascade');
            });
        }

        $uniques = [
            ['kontrak_addendum', 'uq_kontrak_addendum_nomor'],
            ['pembayaran_detail', 'uq_pembayaran_detail_ref'],
        ];
        foreach ($uniques as [$tbl, $uqName]) {
            if (Schema::hasTable($tbl) && $this->hasIndex($tbl, $uqName)) {
                Schema::table($tbl, fn (Blueprint $t) => $t->dropUnique($uqName));
            }
        }

        $fks = [
            ['kontrak_addendum', 'fk_kontrak_addendum_user'],
            ['sla_tickets', 'fk_sla_tickets_pelapor'],
            ['sla_tickets', 'fk_sla_tickets_penangan'],
            ['sla_logs', 'fk_sla_logs_user'],
        ];
        foreach ($fks as [$tbl, $fkName]) {
            if (Schema::hasTable($tbl) && $this->hasForeignKey($tbl, $fkName)) {
                Schema::table($tbl, fn (Blueprint $t) => $t->dropForeign($fkName));
            }
        }
    }
};

