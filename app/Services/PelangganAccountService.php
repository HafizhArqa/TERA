<?php

namespace App\Services;

use App\Models\Pelanggan;
use App\Models\User;
use Illuminate\Support\Str;

class PelangganAccountService
{
    /**
     * Menghasilkan password aman otomatis tanpa karakter ambigu (I/l/1/0/O).
     */
    public function generateSystemPassword(int $randomLength = 8): string
    {
        $upper   = 'ABCDEFGHJKLMNPQRSTUVWXYZ';
        $lower   = 'abcdefghjkmnpqrstuvwxyz';
        $digits  = '23456789';
        $symbols = '@#$%&*';
        $all     = $upper . $lower . $digits . $symbols;

        $chars = [
            $upper[random_int(0, strlen($upper) - 1)],
            $lower[random_int(0, strlen($lower) - 1)],
            $digits[random_int(0, strlen($digits) - 1)],
            $symbols[random_int(0, strlen($symbols) - 1)],
        ];

        $len = max(8, $randomLength);
        for ($i = 4; $i < $len; $i++) {
            $chars[] = $all[random_int(0, strlen($all) - 1)];
        }

        for ($i = count($chars) - 1; $i > 0; $i--) {
            $j = random_int(0, $i);
            [$chars[$i], $chars[$j]] = [$chars[$j], $chars[$i]];
        }

        return 'Tera-' . implode('', $chars);
    }

    /**
     * Menggunakan password by-system dari preview form bila valid, atau generate baru oleh sistem.
     */
    public function resolveSystemPassword(?string $requestedPassword): string
    {
        $trimmed = trim((string) $requestedPassword);
        if (strlen($trimmed) >= 8 && strlen($trimmed) <= 64 && strtolower($trimmed) !== 'password123') {
            return $trimmed;
        }

        return $this->generateSystemPassword();
    }

    /**
     * Menghasilkan username portal unik dari nama PIC atau perusahaan.
     */
    public function generateUniqueUsername(string $seed): string
    {
        $baseUser = strtolower(preg_replace('/[^a-zA-Z0-9]/', '', Str::slug($seed)));
        $baseUser = substr($baseUser, 0, 15) ?: 'mitra';
        $candidate = $baseUser . random_int(10, 99);

        while (User::where('username', $candidate)->exists()) {
            $candidate = $baseUser . random_int(100, 999);
        }

        return $candidate;
    }

    /**
     * Cek duplikasi NPWP berdasarkan digit murni (mengabaikan titik/strip).
     */
    public function findDuplicateNpwp(
        ?string $npwp,
        ?int $excludePelangganId = null,
        ?int $excludeUserId = null
    ): ?Pelanggan {
        $digits = preg_replace('/\D+/', '', (string) $npwp);
        if (strlen($digits) < 10) {
            return null;
        }

        return Pelanggan::whereNotNull('npwp')
            ->when($excludePelangganId !== null, fn ($q) => $q->where('id_pelanggan', '!=', $excludePelangganId))
            ->when($excludeUserId !== null, function ($q) use ($excludeUserId) {
                $q->where(function ($sub) use ($excludeUserId) {
                    $sub->whereNull('id_user')->orWhere('id_user', '!=', $excludeUserId);
                });
            })
            ->get()
            ->first(fn (Pelanggan $p) => preg_replace('/\D+/', '', (string) $p->npwp) === $digits);
    }
}

