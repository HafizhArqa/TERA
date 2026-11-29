<?php

namespace App\Providers;

use Illuminate\Support\ServiceProvider;
use Illuminate\Support\Facades\Gate;
use Illuminate\Support\Facades\URL;
use Illuminate\Support\Facades\View;
use App\Models\KontrakSewa;
use App\Models\RentalRequest;
use App\Models\PembayaranDetail;
use App\Models\PembayaranInvoice;
use App\Models\KontrakAddendum;
use App\Models\SlaTicket;
use App\Models\User;
use App\Policies\KontrakSewaPolicy;
use App\Policies\RentalRequestPolicy;
use App\Services\SlaAutomationService;
use Illuminate\Support\Facades\Schema;

class AppServiceProvider extends ServiceProvider
{
    /**
     * Register any application services.
     */
    public function register(): void
    {
        //
    }

    /**
     * Bootstrap any application services.
     */
    public function boot(): void
    {
        if ($this->app->environment('production') && str_starts_with((string) config('app.url'), 'https://')) {
            URL::forceScheme('https');
        }

        Gate::policy(RentalRequest::class, RentalRequestPolicy::class);
        Gate::policy(KontrakSewa::class, KontrakSewaPolicy::class);
        Gate::define('access-admin', fn (User $user): bool => strtolower((string) $user->role) === 'admin');
        Gate::define('access-pelanggan', fn (User $user): bool => strtolower((string) $user->role) === 'pelanggan');

        View::composer('layouts.admin', function ($view) {
            $isVercel = isset($_ENV['VERCEL']) || isset($_SERVER['VERCEL']);
            $notifCacheFile = rtrim(sys_get_temp_dir(), DIRECTORY_SEPARATOR) . DIRECTORY_SEPARATOR . 'tera-admin-notif-v1.cache';

            if ($isVercel && file_exists($notifCacheFile) && (time() - (int) @filemtime($notifCacheFile)) < 20) {
                $cached = @json_decode((string) @file_get_contents($notifCacheFile), true);
                if (is_array($cached) && isset($cached['items']) && is_array($cached['items'])) {
                    $view->with('adminNotifications', $cached['items']);
                    $view->with('adminNotificationCount', count($cached['items']));
                    return;
                }
            }

            $notifications = [];
            $notificationCount = 0;

            try {
                // 1. Permintaan Sewa Masuk dari Portal Klien
                $pendingRequests = RentalRequest::with(['pelanggan', 'user'])
                    ->where(function ($q) {
                        $q->whereIn('status', ['Baru', 'Ditinjau', 'Penawaran', 'Menunggu', 'Pending', 'Diajukan'])
                          ->orWhere('tahap_proses', 'like', '%Pengajuan Baru%')
                          ->orWhere('tahap_proses', 'like', '%Menunggu Review%')
                          ->orWhere('tahap_proses', 'like', '%Menunggu%');
                    })
                    ->whereNotIn('status', ['Aktif', 'Selesai', 'Dibatalkan', 'Kalah'])
                    ->latest('id_request')
                    ->limit(6)
                    ->get();

                foreach ($pendingRequests as $r) {
                    $pelangganName = $r->pelanggan?->nama_perusahaan ?: ($r->user?->nama ?: ($r->user?->username ?: 'Klien #' . $r->id_pelanggan));
                    $notifications[] = [
                        'type'  => 'rental_request',
                        'title' => 'Permintaan Sewa Baru',
                        'desc'  => "{$pelangganName} mengajukan permohonan sewa ({$r->nomor_request})",
                        'time'  => $r->created_at ? $r->created_at->diffForHumans() : 'Baru saja',
                        'url'   => route('admin.transaksi.index', ['search' => $r->nomor_request]),
                        'icon'  => 'bi-file-earmark-plus',
                        'color' => 'primary',
                    ];
                }

                // 2. Bukti Pembayaran Masuk Menunggu Verifikasi Admin
                $pendingPayments = PembayaranDetail::with(['pembayaran.kontrakSewa.pelanggan'])
                    ->where('status_verifikasi', 'Menunggu Verifikasi')
                    ->latest()
                    ->limit(6)
                    ->get();

                foreach ($pendingPayments as $p) {
                    $invNum  = $p->pembayaran?->nomor_invoice ?: 'Invoice';
                    $nominal = number_format($p->nominal_diterima ?: $p->nominal, 0, ',', '.');
                    $notifications[] = [
                        'type'  => 'payment_verification',
                        'title' => 'Konfirmasi Pembayaran Masuk',
                        'desc'  => "Bukti transfer Rp {$nominal} untuk {$invNum} menunggu verifikasi",
                        'time'  => $p->created_at ? $p->created_at->diffForHumans() : 'Baru saja',
                        'url'   => route('admin.angsuran.index', ['search' => $invNum]),
                        'icon'  => 'bi-cash-coin',
                        'color' => 'success',
                    ];
                }

                // 3. Invoice Jatuh Tempo / Lewat Tempo (kecualikan Lunas, Dibatalkan & Draft)
                $overdueInvoices = PembayaranInvoice::with(['kontrakSewa.pelanggan'])
                    ->whereNotIn('status_bayar', ['Lunas', 'Dibatalkan', 'Draft'])
                    ->whereNotNull('tgl_jatuh_tempo')
                    ->where('tgl_jatuh_tempo', '<=', now()->addDays(3))
                    ->orderBy('tgl_jatuh_tempo', 'asc')
                    ->limit(6)
                    ->get();

                foreach ($overdueInvoices as $inv) {
                    $pelangganName = $inv->kontrakSewa?->pelanggan?->nama_perusahaan ?: 'Mitra';
                    $isOverdue     = $inv->tgl_jatuh_tempo->isPast();
                    $statusText    = $isOverdue ? 'Jatuh tempo terlewati' : 'Mendekati jatuh tempo';
                    $notifications[] = [
                        'type'  => 'invoice_due',
                        'title' => $isOverdue ? 'Invoice Lewat Tempo' : 'Invoice Mendekati Tempo',
                        'desc'  => "{$inv->nomor_invoice} ({$pelangganName}) — {$statusText}",
                        'time'  => $inv->tgl_jatuh_tempo->format('d/m/Y'),
                        'url'   => route('admin.angsuran.index', ['search' => $inv->nomor_invoice]),
                        'icon'  => 'bi-exclamation-circle',
                        'color' => $isOverdue ? 'danger' : 'warning',
                    ];
                }

                // 4. Adendum Kontrak Menunggu Review
                $pendingAddenda = KontrakAddendum::with(['kontrak.pelanggan'])
                    ->where('status_addendum', 'Menunggu Review')
                    ->latest()
                    ->limit(6)
                    ->get();

                foreach ($pendingAddenda as $ad) {
                    $noKontrak = $ad->kontrak?->nomor_kontrak ?: 'Kontrak';
                    $notifications[] = [
                        'type'  => 'contract_addendum',
                        'title' => 'Pengajuan Adendum Kontrak',
                        'desc'  => "Adendum kontrak {$noKontrak} menunggu peninjauan",
                        'time'  => $ad->created_at ? $ad->created_at->diffForHumans() : 'Baru saja',
                        'url'   => route('admin.transaksi.index', ['search' => $noKontrak]),
                        'icon'  => 'bi-file-earmark-diff',
                        'color' => 'info',
                    ];
                }

                // 5. Tiket SLA Klien Aktif / Mendekati Batas / Eskalasi Otomatis (throttled per 5 menit via lock file)
                $slaLockFile = rtrim(sys_get_temp_dir(), DIRECTORY_SEPARATOR) . DIRECTORY_SEPARATOR . 'tera-sla-auto-sync.lock';
                $shouldSyncSla = !file_exists($slaLockFile) || (time() - (int) @filemtime($slaLockFile)) >= 300;
                if ($shouldSyncSla) {
                    @file_put_contents($slaLockFile, (string) time());
                    SlaAutomationService::syncAllOpenTickets();
                }

                $activeSlaTickets = SlaTicket::with('pelanggan')
                    ->whereNotIn('status', ['Selesai', 'Ditutup'])
                    ->orderBy('eskalasi_level', 'desc')
                    ->orderBy('batas_selesai_at', 'asc')
                    ->limit(6)
                    ->get();

                foreach ($activeSlaTickets as $sla) {
                    $pelName = $sla->pelanggan?->nama_perusahaan ?: 'Klien';
                    $isUrgent = $sla->is_breached || $sla->prioritas === 'Kritis';
                    $notifications[] = [
                        'type'  => 'sla_ticket',
                        'title' => $sla->is_breached ? 'Eskalasi SLA Breach' : ('Tiket SLA ' . $sla->prioritas),
                        'desc'  => "{$sla->nomor_tiket} ({$pelName}) — {$sla->judul} ({$sla->sisa_waktu_label})",
                        'time'  => $sla->created_at ? $sla->created_at->diffForHumans() : 'Baru saja',
                        'url'   => route('admin.transaksi.index', ['tab' => 'sla', 'search' => $sla->nomor_tiket]),
                        'icon'  => $isUrgent ? 'bi-shield-exclamation' : 'bi-headset',
                        'color' => $isUrgent ? 'danger' : ($sla->is_at_risk ? 'warning' : 'primary'),
                    ];
                }

                $notificationCount = count($notifications);

                if ($isVercel) {
                    @file_put_contents($notifCacheFile, json_encode(['items' => $notifications]));
                }
            } catch (\Throwable $e) {
                // Fail-safe gracefully if DB is offline or tables not migrated yet
            }

            $view->with('adminNotifications', $notifications);
            $view->with('adminNotificationCount', $notificationCount);
        });
    }
}
