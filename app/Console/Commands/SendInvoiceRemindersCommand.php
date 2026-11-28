<?php

namespace App\Console\Commands;

use Illuminate\Console\Command;
use App\Models\PembayaranInvoice;
use App\Models\InvoiceNotificationLog;
use App\Mail\InvoiceReminderMail;
use App\Services\WhatsAppNotificationService;
use Illuminate\Support\Facades\Mail;
use Illuminate\Support\Facades\Log;
use Carbon\Carbon;

class SendInvoiceRemindersCommand extends Command
{
    /**
     * The name and signature of the console command.
     *
     * @var string
     */
    protected $signature = 'invoice:send-reminders 
                            {--days=7 : Rentang hari sebelum jatuh tempo untuk dikirimkan pengingat}
                            {--dry-run : Simulasi pengecekan tanpa mengirim email/WA nyata}';

    /**
     * The console command description.
     *
     * @var string
     */
    protected $description = 'Pindai tagihan invoice yang mendekati atau telah melewati jatuh tempo, lalu kirimkan notifikasi otomatis ke Email & WhatsApp (Klien & Admin PT Utama Telekomindo)';

    /**
     * Execute the console command.
     */
    public function handle()
    {
        $daysAhead = (int) $this->option('days') ?: 7;
        $isDryRun = (bool) $this->option('dry-run');

        $this->info("=== MEMULAI PEMINDAIAN INVOICE JATUH TEMPO (Rentang: H-{$daysAhead} s/d Overdue) ===");
        if ($isDryRun) {
            $this->warn("[MODE DRY-RUN AKTIF: Tidak ada email/WA yang dikirim keluar]");
        }

        $now = Carbon::today();
        $maxDueDate = Carbon::today()->addDays($daysAhead);

        // Ambil semua invoice belum lunas yang jatuh tempo <= maxDueDate
        $invoices = PembayaranInvoice::with([
            'kontrakSewa.pelanggan',
            'rentalRequest.pelanggan'
        ])
        ->whereNotIn('status_bayar', ['Lunas', 'Dibatalkan', 'Draft'])
        ->whereNotNull('tgl_jatuh_tempo')
        ->where('tgl_jatuh_tempo', '<=', $maxDueDate)
        ->orderBy('tgl_jatuh_tempo', 'asc')
        ->get();

        if ($invoices->isEmpty()) {
            $this->info("Tidak ada tagihan invoice yang mendekati jatuh tempo atau overdue pada periode ini.");
            return Command::SUCCESS;
        }

        $this->info("Ditemukan {$invoices->count()} invoice yang memenuhi kriteria pengingat.");

        $processedCount = 0;
        $skippedCount = 0;
        $adminEmail = config('tera.admin_email', 'teraapp6@gmail.com');
        $adminWa    = config('tera.admin_wa_number', '081381541032');

        foreach ($invoices as $inv) {
            // Anti-spam cooldown: jangan kirim ulang invoice yang sudah dinotifikasi hari ini (< 20 jam)
            if ($inv->last_notification_sent_at && $inv->last_notification_sent_at->gt(now()->subHours(20))) {
                $skippedCount++;
                continue;
            }

            $daysUntilDue = (int) $now->diffInDays($inv->tgl_jatuh_tempo->copy()->startOfDay(), false);

            // Untuk invoice belum jatuh tempo: kirim hanya pada milestone H-7, H-3, H-1, H-0 (atau jika belum pernah dikirim sama sekali)
            if ($daysUntilDue > 0 && $inv->last_notification_sent_at && !in_array($daysUntilDue, [7, 3, 1], true)) {
                $skippedCount++;
                continue;
            }

            // Untuk invoice overdue: batasi pengiriman maksimal 1x setiap 3 hari
            if ($daysUntilDue < 0 && $inv->last_notification_sent_at && $inv->last_notification_sent_at->gt(now()->subDays(3))) {
                $skippedCount++;
                continue;
            }

            $kontrak = $inv->kontrakSewa;
            $req = $inv->rentalRequest;
            $pelanggan = $kontrak ? $kontrak->pelanggan : ($req ? $req->pelanggan : null);

            $clientEmail = ($pelanggan && !empty($pelanggan->pic_email)) ? trim((string) $pelanggan->pic_email) : '';
            $clientWa    = ($pelanggan && !empty($pelanggan->pic_telepon)) ? trim((string) $pelanggan->pic_telepon) : '';
            $statusTempo = WhatsAppNotificationService::getTempoStatusText($inv);

            $this->line("-> [{$inv->nomor_invoice}] Jatuh Tempo: {$inv->tgl_jatuh_tempo->format('d/m/Y')} ({$statusTempo})");
            $this->line("   Klien: " . ($pelanggan ? $pelanggan->nama_perusahaan : 'Umum') . " | Email: " . ($clientEmail ?: '-') . " | WA: " . ($clientWa ?: '-'));

            if ($isDryRun) {
                continue;
            }

            // Kirim Email hanya jika email klien valid (tanpa fallback email pribadi developer)
            $statusEmail = 'Dilewati (Email Kosong)';
            if ($clientEmail !== '' && filter_var($clientEmail, FILTER_VALIDATE_EMAIL)) {
                try {
                    $mailQuery = Mail::to($clientEmail);
                    if (!empty($adminEmail) && filter_var($adminEmail, FILTER_VALIDATE_EMAIL) && strtolower($adminEmail) !== strtolower($clientEmail)) {
                        $mailQuery->cc($adminEmail);
                    }
                    $mailQuery->send(new InvoiceReminderMail($inv, 'Klien'));
                    $statusEmail = 'Terkirim';
                } catch (\Throwable $e) {
                    $statusEmail = 'Gagal';
                    Log::error("Cron gagal mengirim email invoice {$inv->nomor_invoice}: " . $e->getMessage());
                    $this->error("   [Email Gagal]: " . $e->getMessage());
                }
            }

            // Kirim WhatsApp (Klien jika nomor tersedia & Admin)
            $msgClient = WhatsAppNotificationService::generateClientMessage($inv);
            $msgAdmin  = WhatsAppNotificationService::generateAdminMessage($inv);

            $waClientRes = $clientWa !== '' ? WhatsAppNotificationService::send($clientWa, $msgClient) : ['success' => true];
            $waAdminRes  = $adminWa !== '' ? WhatsAppNotificationService::send($adminWa, $msgAdmin) : ['success' => true];
            $statusWa = ($waClientRes['success'] && $waAdminRes['success']) ? 'Terkirim' : 'Gagal';

            // Catat Log Notifikasi
            InvoiceNotificationLog::create([
                'id_pembayaran'     => $inv->id_pembayaran,
                'tipe_notifikasi'   => $statusTempo,
                'channel'           => 'Email & WhatsApp',
                'email_klien'       => $clientEmail ?: null,
                'email_admin'       => $adminEmail ?: null,
                'wa_klien'          => $clientWa ?: null,
                'wa_admin'          => $adminWa ?: null,
                'status_email'      => $statusEmail,
                'status_wa'         => $statusWa,
                'pesan_wa'          => $msgClient,
                'catatan'           => 'Otomatis via Scheduled Artisan Command',
                'id_admin_pengirim' => null,
            ]);

            $inv->last_notification_sent_at = now();
            $inv->increment('notification_count');
            $processedCount++;

            $this->info("   [SELESAI] Email: {$statusEmail} | WA: {$statusWa}");
        }

        $this->info("=== PEMINDAIAN SELESAI: {$processedCount} terkirim, {$skippedCount} dilewati (cooldown) ===");
        return Command::SUCCESS;
    }
}

