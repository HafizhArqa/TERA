<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        if (Schema::hasTable('proyek_penawaran')) {
            Schema::table('proyek_penawaran', function (Blueprint $table) {
                if (!Schema::hasColumn('proyek_penawaran', 'client_notif_unread')) {
                    $table->boolean('client_notif_unread')->default(false)->after('id_admin');
                }
                if (!Schema::hasColumn('proyek_penawaran', 'client_notif_summary')) {
                    $table->string('client_notif_summary', 255)->nullable()->after('client_notif_unread');
                }
                if (!Schema::hasColumn('proyek_penawaran', 'client_notif_at')) {
                    $table->timestamp('client_notif_at')->nullable()->after('client_notif_summary');
                }
            });
        }
    }

    public function down(): void
    {
        if (Schema::hasTable('proyek_penawaran')) {
            Schema::table('proyek_penawaran', function (Blueprint $table) {
                $cols = array_filter(
                    ['client_notif_unread', 'client_notif_summary', 'client_notif_at'],
                    fn ($c) => Schema::hasColumn('proyek_penawaran', $c)
                );
                if (!empty($cols)) {
                    $table->dropColumn($cols);
                }
            });
        }
    }
};

