<?php

namespace Database\Seeders;

use App\Models\User;
use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\Hash;

class PelangganUserSeeder extends Seeder
{
    public function run(): void
    {
        $plainPassword = trim((string) config('tera.default_client_password', ''));
        if ($plainPassword === '') {
            $this->command?->warn('Lewati PelangganUserSeeder: set TERA_CLIENT_DEFAULT_PASSWORD pada file .env jika ingin membuat akun pelanggan demo.');
            return;
        }

        User::updateOrCreate(
            [
                'email' => 'pelanggan@tera.com',
            ],
            [
                'username'          => 'pelanggan',
                'nama'              => 'Pelanggan Demo',
                'password'          => Hash::make($plainPassword),
                'role'              => 'Pelanggan',
                'email_verified_at' => now(),
            ]
        );
    }
}
