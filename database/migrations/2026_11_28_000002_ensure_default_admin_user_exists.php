<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Daftarkan akun Administrator bawaan secara otomatis saat `php artisan migrate`
     * apabila `TERA_ADMIN_DEFAULT_PASSWORD` dikonfigurasi di file `.env` server/lokal.
     * Tidak ada password yang di-hardcode di dalam kode sumber.
     */
    public function up(): void
    {
        if (!Schema::hasTable('users')) {
            return;
        }

        $plainPassword = trim((string) config('tera.default_admin_password', ''));
        if ($plainPassword === '') {
            return;
        }

        $adminEmail    = strtolower(trim((string) config('tera.default_admin_email', 'admin.utel@tera.com')));
        $adminUsername = trim((string) config('tera.default_admin_username', 'admin')) ?: 'admin';
        $passwordHash  = Hash::make($plainPassword);
        $now           = now();

        $existing = DB::table('users')
            ->whereRaw('LOWER(email) = ?', [$adminEmail])
            ->orWhereRaw('LOWER(username) = ?', [strtolower($adminUsername)])
            ->first();

        if ($existing) {
            DB::table('users')
                ->where('id_user', $existing->id_user)
                ->update([
                    'username'          => $adminUsername,
                    'nama'              => $existing->nama ?: 'Administrator',
                    'email'             => $adminEmail,
                    'password'          => $passwordHash,
                    'role'              => 'Admin',
                    'email_verified_at' => $existing->email_verified_at ?: $now,
                    'updated_at'        => $now,
                ]);
        } else {
            DB::table('users')->insert([
                'username'          => $adminUsername,
                'nama'              => 'Administrator',
                'email'             => $adminEmail,
                'password'          => $passwordHash,
                'role'              => 'Admin',
                'email_verified_at' => $now,
                'created_at'        => $now,
                'updated_at'        => $now,
            ]);
        }
    }

    /**
     * Reverse the migrations (tidak menghapus akun admin utama demi keamanan operasional).
     */
    public function down(): void
    {
        //
    }
};
