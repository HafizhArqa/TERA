<?php

namespace Database\Seeders;

use App\Models\User;
use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\Hash;

class AdminUserSeeder extends Seeder
{
    public function run(): void
    {
        $plainPassword = trim((string) config('tera.default_admin_password', ''));
        if ($plainPassword === '') {
            $this->command?->warn('Lewati AdminUserSeeder: set TERA_ADMIN_DEFAULT_PASSWORD pada file .env terlebih dahulu.');
            return;
        }

        $adminEmail    = strtolower(trim((string) config('tera.default_admin_email', 'admin.utel@tera.com')));
        $adminUsername = trim((string) config('tera.default_admin_username', 'admin')) ?: 'admin';

        User::updateOrCreate(
            [
                'email' => $adminEmail,
            ],
            [
                'username'          => $adminUsername,
                'nama'              => 'Administrator',
                'password'          => Hash::make($plainPassword),
                'role'              => 'Admin',
                'email_verified_at' => now(),
            ]
        );
    }
}