<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Foundation\Auth\User as Authenticatable;
use Illuminate\Notifications\Notifiable;

class User extends Authenticatable
{
    use HasFactory, Notifiable;

    /**
     * The primary key associated with the table.
     *
     * @var string
     */
    protected $primaryKey = 'id_user';

    /**
     * The attributes that are mass assignable.
     *
     * @var array<int, string>
     */
    protected $fillable = [
        'username',
        'nama',
        'email',
        'password',
        'role',
    ];

    /**
     * The attributes that should be hidden for serialization.
     *
     * @var array<int, string>
     */
    protected $hidden = [
        'password',
        'remember_token',
    ];

    /**
     * Get the attributes that should be cast.
     *
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'email_verified_at'     => 'datetime',
            'password'              => 'hashed',
            'failed_login_attempts' => 'integer',
            'login_locked_until'    => 'datetime',
            'lockout_count'         => 'integer',
        ];
    }

    /**
     * Check if user is admin.
     * Role ENUM  'Admin' / 'Pelanggan'
     */
    public function isAdmin(): bool
    {
        return strtolower($this->role) === 'admin';
    }

    /**
     * Check if user is pelanggan.
     */
    public function isPelanggan(): bool
    {
        return strtolower($this->role) === 'pelanggan';
    }

    /**
     * Tentukan alamat email tujuan pengiriman OTP reset password.
     * Untuk akun Admin dengan email internal (@tera.com / default_admin_email),
     * OTP otomatis diarahkan ke email aktif PT Utama Telekomindo (pt.utama@ymail.com).
     */
    public function resolvePasswordResetDeliveryEmail(): string
    {
        $accountEmail = strtolower(trim((string) $this->email));

        if ($this->isAdmin()) {
            $defaultAdminEmail = strtolower(trim((string) config('tera.default_admin_email', 'admin.utel@tera.com')));
            $recoveryEmail = strtolower(trim((string) config('tera.admin_recovery_email', 'pt.utama@ymail.com')));
            $isInternalDomain = str_ends_with($accountEmail, '@tera.com')
                || str_ends_with($accountEmail, '@tera.local')
                || $accountEmail === $defaultAdminEmail;

            if ($isInternalDomain && filter_var($recoveryEmail, FILTER_VALIDATE_EMAIL)) {
                return $recoveryEmail;
            }
        }

        return $accountEmail;
    }

    /**
     * Samarkan alamat email untuk ditampilkan secara aman di layar OTP (mis. pt.***@ymail.com).
     */
    public static function maskEmailForDisplay(string $email): string
    {
        $clean = strtolower(trim($email));
        if (!str_contains($clean, '@')) {
            return $clean;
        }

        [$local, $domain] = explode('@', $clean, 2);
        if (strlen($local) <= 2) {
            return substr($local, 0, 1) . '***@' . $domain;
        }

        return substr($local, 0, 2) . '***@' . $domain;
    }

    
    public function getDisplayNameAttribute(): string
    {
        return $this->nama ?: $this->username ?: 'Pengguna';
    }

    /**
     * Compatibility accessor for default 'id' property.
     */
    public function getIdAttribute()
    {
        return $this->attributes['id_user'] ?? $this->getKey();
    }

    /**
     * Relasi ke profil perusahaan pelanggan B2B.
     */
    public function pelanggan()
    {
        return $this->hasOne(Pelanggan::class, 'id_user', 'id_user');
    }

    /**
     * Relasi ke permintaan sewa yang diajukan user.
     */
    public function rentalRequests()
    {
        return $this->hasMany(RentalRequest::class, 'id_user', 'id_user');
    }
}
