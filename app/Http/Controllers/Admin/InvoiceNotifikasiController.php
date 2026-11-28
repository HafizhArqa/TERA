<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Http\Requests\Admin\SendInvoiceNotificationRequest;
use App\Http\Resources\InvoiceNotificationLogResource;
use App\Models\PembayaranInvoice;
use App\Models\InvoiceNotificationLog;
use App\Models\ActivityLog;
use App\Mail\InvoiceReminderMail;
use App\Services\WhatsAppNotificationService;
use Illuminate\Support\Facades\Mail;
use Illuminate\Support\Facades\Log;

class InvoiceNotifikasiController extends Controller
{
    public function __construct(
        private readonly WhatsAppNotificationService $whatsAppService
    ) {}

    /**
     * Kirim notifikasi pengingat jatuh tempo ke Email & WhatsApp Klien dan Admin.
     */
    public function kirim(SendInvoiceNotificationRequest $request, $id)
    {
        $invoice = PembayaranInvoice::with([
            'kontrakSewa.pelanggan',
            'rentalRequest.pelanggan'
        ])->findOrFail($id);

        $kontrak = $invoice->kontrakSewa;
        $req = $invoice->rentalRequest;
        $pelanggan = $kontrak ? $kontrak->pelanggan : ($req ? $req->pelanggan : null);

        $validated = $request->validated();

        // Ambil kontak tujuan klien (tanpa fallback email pribadi developer)
        $defaultClientEmail = ($pelanggan && !empty($pelanggan->pic_email)) ? trim((string) $pelanggan->pic_email) : '';
        $defaultClientWa    = ($pelanggan && !empty($pelanggan->pic_telepon)) ? trim((string) $pelanggan->pic_telepon) : '';

        $clientEmail = trim((string) ($validated['email_klien'] ?? $defaultClientEmail));
        $clientWa    = trim((string) ($validated['wa_klien'] ?? $defaultClientWa));

        // Kontak tujuan admin internal PT Utama Telekomindo (dari config/tera.php agar kompatibel config:cache)
        $adminEmail  = trim((string) ($validated['email_admin'] ?? config('tera.admin_email', 'pt.utama@ymail.com')));
        $adminWa     = trim((string) ($validated['wa_admin'] ?? config('tera.admin_wa_number', '+62 815-9507-569')));

        $channel     = $validated['channel'] ?? 'all'; // 'all', 'email', 'wa'
        $clientNote  = trim((string) ($validated['catatan'] ?? ''));

        $statusTempo = $this->whatsAppService->getTempoStatusText($invoice);
        $statusEmail = 'Dilewati';
        $statusWa    = 'Dilewati';
        $emailError  = null;
        $logNote     = $clientNote;

        // 1. PENGIRIMAN EMAIL (KE KLIEN & TEMBUSAN KE ADMIN)
        if (in_array($channel, ['all', 'email'], true)) {
            if ($clientEmail === '' || !filter_var($clientEmail, FILTER_VALIDATE_EMAIL)) {
                $statusEmail = 'Dilewati (Email Klien Kosong)';
            } else {
                try {
                    $mailable = new InvoiceReminderMail($invoice, 'Klien', $clientNote ?: null);

                    $mailQuery = Mail::to($clientEmail);
                    if (!empty($adminEmail) && filter_var($adminEmail, FILTER_VALIDATE_EMAIL) && strtolower($adminEmail) !== strtolower($clientEmail)) {
                        $mailQuery->cc($adminEmail);
                    }

                    $mailQuery->send($mailable);
                    $statusEmail = 'Terkirim';
                } catch (\Throwable $e) {
                    $emailError = $e->getMessage();
                    if (str_contains($emailError, 'BadCredentials') || str_contains($emailError, '535')) {
                        $statusEmail = 'Gagal (Sandi SMTP Ditolak)';
                        $logNote = 'Kredensial Gmail SMTP ditolak / butuh App Password 16 digit.' . ($clientNote ? ' | ' . $clientNote : '');
                    } else {
                        $statusEmail = 'Gagal';
                        $logNote = 'Error Email: ' . $emailError . ($clientNote ? ' | ' . $clientNote : '');
                    }
                    Log::error("Gagal mengirim email invoice {$invoice->nomor_invoice}: " . $emailError);
                }
            }
        }

        // 2. PENGIRIMAN / PENYIAPAN WHATSAPP (KE KLIEN & ADMIN) — gunakan $clientNote murni (tanpa error internal SMTP!)
        $msgClient = $this->whatsAppService->generateClientMessage($invoice, $clientNote ?: null);
        $msgAdmin  = $this->whatsAppService->generateAdminMessage($invoice);

        $clientWaResult = null;
        $adminWaResult  = null;
        $hasGateway     = false;

        if (in_array($channel, ['all', 'wa'], true)) {
            if ($clientWa !== '') {
                $clientWaResult = $this->whatsAppService->send($clientWa, $msgClient);
            }
            if ($adminWa !== '') {
                $adminWaResult  = $this->whatsAppService->send($adminWa, $msgAdmin);
            }

            $hasGateway = ($clientWaResult['is_gateway'] ?? false);
            $statusWa = ($clientWa === '' && $adminWa === '')
                ? 'Dilewati (Nomor WA Kosong)'
                : ($hasGateway ? 'Terkirim via Gateway API' : 'Siap Kirim via WhatsApp Web');
        }

        // 3. PENCATATAN LOG NOTIFIKASI
        InvoiceNotificationLog::create([
            'id_pembayaran'     => $invoice->id_pembayaran,
            'tipe_notifikasi'   => $statusTempo,
            'channel'           => ($channel === 'all') ? 'Email & WhatsApp' : ucfirst($channel),
            'email_klien'       => $clientEmail ?: null,
            'email_admin'       => $adminEmail ?: null,
            'wa_klien'          => $clientWa ?: null,
            'wa_admin'          => $adminWa ?: null,
            'status_email'      => $statusEmail,
            'status_wa'         => $statusWa,
            'pesan_wa'          => $msgClient,
            'catatan'           => $logNote ?: null,
            'id_admin_pengirim' => auth()->id(),
        ]);

        // Update riwayat invoice
        $invoice->last_notification_sent_at = now();
        $invoice->increment('notification_count');

        // Catat ke activity log proyek jika ada relasi
        $targetReqId = $invoice->id_request ?: ($kontrak ? $kontrak->id_request : null);
        $targetKontrakId = $invoice->id_kontrak ?: ($kontrak ? $kontrak->id_kontrak : null);

        ActivityLog::catat(
            $targetReqId,
            $targetKontrakId,
            'Notifikasi Jatuh Tempo',
            "Pengingat tagihan invoice {$invoice->nomor_invoice} diproses untuk Email: {$clientEmail} (CC: {$adminEmail}) & WA: {$clientWa} / {$adminWa}. Status Email: {$statusEmail}, Status WA: {$statusWa}."
        );

        $clientWaUrl = $this->whatsAppService->getClickToChatUrl($clientWa, $msgClient);
        $adminWaUrl  = $this->whatsAppService->getClickToChatUrl($adminWa, $msgAdmin);

        if ($request->wantsJson()) {
            return response()->json([
                'success'       => true,
                'message'       => "Notifikasi tagihan invoice {$invoice->nomor_invoice} berhasil diproses!",
                'status_email'  => $statusEmail,
                'status_wa'     => $statusWa,
                'has_gateway'   => $hasGateway,
                'email_klien'   => $clientEmail,
                'email_admin'   => $adminEmail,
                'wa_klien'      => $clientWa,
                'wa_admin'      => $adminWa,
                'client_wa_url' => $clientWaUrl,
                'admin_wa_url'  => $adminWaUrl,
            ]);
        }

        if ($statusEmail === 'Terkirim') {
            $succMsg = "Email invoice {$invoice->nomor_invoice} berhasil dikirim ke {$clientEmail} (CC: {$adminEmail}). ";
        } elseif (str_starts_with($statusEmail, 'Dilewati')) {
            $succMsg = "Pengiriman email {$statusEmail}. ";
        } else {
            $succMsg = "Email gagal terkirim (periksa konfigurasi SMTP pada .env server). ";
        }

        if ($hasGateway) {
            $succMsg .= "Pesan WhatsApp telah terkirim via Gateway API.";
        } else {
            $succMsg .= "Template WhatsApp telah siap! Silakan klik tombol hijau 'Buka Chat WA Klien' atau 'Buka Chat WA Admin' untuk langsung membuka WhatsApp Web.";
        }

        return redirect()->back()
            ->with('success', $succMsg)
            ->with('client_wa_url', $clientWaUrl)
            ->with('admin_wa_url', $adminWaUrl);
    }

    /**
     * Dapatkan link WhatsApp Web langsung untuk invoice ini.
     */
    public function getWaLinks($id)
    {
        $invoice = PembayaranInvoice::with(['kontrakSewa.pelanggan', 'rentalRequest.pelanggan'])->findOrFail($id);
        $kontrak = $invoice->kontrakSewa;
        $req = $invoice->rentalRequest;
        $pelanggan = $kontrak ? $kontrak->pelanggan : ($req ? $req->pelanggan : null);

        $clientWa = ($pelanggan && !empty($pelanggan->pic_telepon)) ? $pelanggan->pic_telepon : config('tera.admin_wa_number', '+62 815-9507-569');
        $adminWa  = config('tera.admin_wa_number', '+62 815-9507-569');

        $msgClient = $this->whatsAppService->generateClientMessage($invoice);
        $msgAdmin  = $this->whatsAppService->generateAdminMessage($invoice);

        return response()->json([
            'invoice'       => $invoice->nomor_invoice,
            'client_phone'  => $clientWa,
            'client_wa_url' => $this->whatsAppService->getClickToChatUrl($clientWa, $msgClient),
            'admin_phone'   => $adminWa,
            'admin_wa_url'  => $this->whatsAppService->getClickToChatUrl($adminWa, $msgAdmin),
            'message_text'  => $msgClient,
        ]);
    }

    /**
     * Dapatkan riwayat pengiriman notifikasi untuk modal dialog melalui API Resource.
     */
    public function getRiwayat($id)
    {
        $invoice = PembayaranInvoice::findOrFail($id);
        $logs = InvoiceNotificationLog::with('adminPengirim')
            ->where('id_pembayaran', $id)
            ->orderBy('created_at', 'desc')
            ->get();

        return response()->json([
            'invoice' => $invoice->nomor_invoice,
            'logs'    => InvoiceNotificationLogResource::collection($logs)->resolve(),
        ]);
    }
}

