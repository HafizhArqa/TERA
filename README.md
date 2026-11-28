# TERA — Telecommunication Equipment Rental Application

**PT Utama Telekomindo (U-TEL)** — Platform B2B manajemen penyewaan perangkat telekomunikasi (Radio HT, Radio Rig/Base, Repeater VHF/UHF, Radio HF SSB), kontrak proyek, monitoring angsuran, jaminan SLA, dan laporan korporat berbasis **Laravel 11**.

---

## Modul Utama

### 1. Portal Admin (`/admin/*`)
- **Dashboard Eksekutif**: Ringkasan KPI inventaris, kontrak aktif, arus kas, dan grafik tren 6 bulan.
- **Kelola Data Unit**: Manajemen armada perangkat radio, stok multi-unit (`stok`, `stok_disewa`, `stok_terjual`), foto anti-crop, dan riwayat status otomatis.
- **Kelola Pelanggan**: Manajemen mitra perusahaan B2B, legalitas NPWP, dan sinkronisasi akun portal.
- **Transaksi Sewa & Detail Proyek (8 Tab)**: Alur lengkap pengajuan -> penawaran (OTC & harga sewa) -> kontrak -> instalasi -> faktur -> pembayaran -> addendum -> dokumen & pembongkaran.
- **Monitoring Angsuran & Notifikasi Jatuh Tempo**: Verifikasi bukti transfer (`TRF-...`), pengingat otomatis via Email & WhatsApp.
- **Monitoring & Otomatisasi SLA**: Kebijakan prioritas (`Kritis`, `Tinggi`, `Normal`, `Rendah`), kalkulasi otomatis persentase penalti SLA terhadap nilai kontrak & tagihan.
- **Laporan Penyewaan & Pendapatan + Cetak PDF Korporat**: Ekspor laporan A4 bergaya dokumen resmi `U-tel | SALINAN TERKENDALI` (*Contract Expenditure Report* & *Exhibit C: Schedule of Rates and Compensation*).

### 2. Portal Klien / Pelanggan (`/pelanggan/*`)
- **Dashboard Klien**: Highlight slider layanan, ringkasan KPI unit & kontrak aktif, dan perangkat siap sewa.
- **Daftar Unit & Keranjang Sewa**: Pencarian/filter katalog, pengajuan **Kontrak Sewa (6–60 bulan)** atau **Beli Lepas**, estimasi biaya + info OTC, dan pratinjau WhatsApp.
- **Tracking Angsuran**: Monitoring jatuh tempo, unggah bukti transfer dengan auto-generator kode `TRF-YYYYMMDD-XXXX`.
- **Riwayat Transaksi & Layanan SLA Terintegrasi**: Detail tracking proyek 5 tahap, pengajuan addendum/perpanjangan, pelaporan gangguan/klaim garansi tukar unit 1×24 jam, serta rating penyelesaian teknisi.
- **Profil Akun & Legalitas NPWP**: Validasi kelengkapan 4 data wajib B2B dan switcher multi-perusahaan terisolasi ketat per akun.

---

## Instalasi Lokal

```bash
# 1. Clone repository & install dependency
composer install
npm install

# 2. Konfigurasi environment
cp .env.example .env
php artisan key:generate

# 3. Migrasi database & seed data awal
php artisan migrate --seed
php artisan storage:link

# 4. Jalankan aplikasi
php artisan serve
```

## Pengujian Otomatis

```bash
php artisan test
```

## Keamanan & Arsitektur
- **Autentikasi & OTP**: Bcrypt hashing (`12 rounds`), verifikasi OTP 6-digit ter-hash dengan proteksi brute-force & `throttle` rate limiting.
- **Otorisasi & Anti-IDOR**: `RoleMiddleware` dengan validasi akun aktif real-time, isolasi multi-tenant per `id_user` / `id_pelanggan` via `ClientPortalService`, dan proteksi dokumen sensitif melalui `PrivateFileController` (disk `local` non-publik).
- **HTTP Security Headers**: Diterapkan global melalui `SecurityHeadersMiddleware` & `public/.htaccess` (`X-Frame-Options`, `X-Content-Type-Options`, `Referrer-Policy`, `Permissions-Policy`, HSTS).
- **Database Normalisasi (3NF)**: 41 foreign keys, 13 unique constraints, dan 71 index dikelola penuh via Laravel Migrations.

---

## Kontak Resmi PT Utama Telekomindo (U-TEL)
- **Alamat**: Griya Asri I Blok A9/16, Tambun - Bekasi 17510, Indonesia
- **Hotline / WhatsApp**: `+62 815-9507-569`
- **Email**: `pt.utama@ymail.com` / `info@utel.co.id`
