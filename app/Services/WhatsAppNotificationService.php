<?php

namespace App\Services;

use App\Models\PembayaranInvoice;
use Carbon\Carbon;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Log;

class WhatsAppNotificationService
{
    /**
     * Bersihkan nomor telepon menjadi format internasional WhatsApp (628xxx).
     */
    public static function formatPhoneNumber(?string $phone): string
    {
        if (empty($phone)) {
            return '';
        }

        // Hapus karakter non-digit
        $clean = preg_replace('/[^0-9]/', '', $phone);

        // Jika diawali 08, ubah ke 628
        if (str_starts_with($clean, '0')) {
            $clean = '62' . substr($clean, 1);
        } elseif (str_starts_with($clean, '8')) {
            $clean = '62' . $clean;
        }

        return $clean;
    }

    /**
     * Format template pesan WhatsApp resmi untuk Klien / Pelanggan.
     */
    public static function generateClientMessage(PembayaranInvoice $invoice, ?string $customNote = null): string
    {
        $kontrak = $invoice->kontrakSewa;
        $req = $invoice->rentalRequest;
        $pelanggan = $kontrak ? $kontrak->pelanggan : ($req ? $req->pelanggan : null);

        $namaPerusahaan = $pelanggan ? $pelanggan->nama_perusahaan : ($req ? $req->nama_klien : 'Mitra Pelanggan');
        $namaPic = $pelanggan ? ($pelanggan->pic_nama ?: 'Pimpinan / Bag. Keuangan') : 'Bapak/Ibu PIC';
        $judulProyek = $kontrak ? $kontrak->judul_proyek : ($req ? $req->judul_proyek : 'Penyewaan Perangkat Telekomunikasi');
        $lokasiSite = $kontrak ? ($kontrak->lokasi_site ?: 'Site Operasional') : ($req ? ($req->lokasi_site ?: 'Site Operasional') : 'Site Lapangan');
        $periode = $invoice->periode_tagihan ?: 'Periode Berjalan';

        $tglTempoFormatted = $invoice->tgl_jatuh_tempo ? $invoice->tgl_jatuh_tempo->format('d/m/Y') : 'Segera';
        $statusTempoText = self::getTempoStatusText($invoice);

        $totalTagihan = number_format($invoice->total_tagihan, 0, ',', '.');
        $sisaTagihan = number_format($invoice->sisa_tagihan, 0, ',', '.');

        $msg = "*PEMBERITAHUAN JATUH TEMPO INVOICE*\n";
        $msg .= "*PT UTAMA TELEKOMINDO*\n";
        $msg .= "--------------------------------------------------\n\n";
        $msg .= "Yth. {$namaPic}\n";
        $msg .= "*{$namaPerusahaan}*\n\n";
        $msg .= "Melalui pesan ini, kami menginformasikan tagihan penyewaan perangkat telekomunikasi Anda yang mendekati / telah memasuki jatuh tempo:\n\n";
        $msg .= "• *No. Invoice*   : {$invoice->nomor_invoice}\n";
        $msg .= "• *Proyek*        : {$judulProyek}\n";
        $msg .= "• *Lokasi Site*   : {$lokasiSite}\n";
        $msg .= "• *Periode Sewa*  : {$periode}\n";
        $msg .= "• *Jatuh Tempo*   : {$tglTempoFormatted} ({$statusTempoText})\n";
        $msg .= "• *Total Tagihan* : Rp {$totalTagihan}\n";
        $msg .= "• *Sisa Tagihan*  : Rp {$sisaTagihan}\n\n";

        if (!empty($customNote)) {
            $msg .= "• *Catatan Khusus*: {$customNote}\n\n";
        }

        $msg .= "Pembayaran dapat ditransfer ke rekening resmi kami:\n";
        $msg .= "• *Bank Mandiri*: 123-00-0987654-1\n";
        $msg .= "    A/N: *PT Utama Telekomindo*\n";
        $msg .= "• *Bank BCA*: 789-0123-456\n";
        $msg .= "    A/N: *PT Utama Telekomindo*\n\n";
        $emailPrimary = config('tera.company_email', 'pt.utama@ymail.com');
        $emailAlt = config('tera.company_email_alt', 'info@utel.co.id');
        $hotline = config('tera.company_phone', '+62 815-9507-569');

        $msg .= "Mohon mengirimkan bukti transfer melalui pesan WhatsApp ini atau email ke *{$emailPrimary}* / *{$emailAlt}*.\n\n";
        $msg .= "Apabila pembayaran telah dilakukan sebelum pesan ini diterima, mohon abaikan pemberitahuan ini. Terima kasih atas kepercayaan dan kerja sama yang terjalin.\n\n";
        $msg .= "Hormat kami,\n";
        $msg .= "*Finance & Billing Division*\n";
        $msg .= "*PT UTAMA TELEKOMINDO*\n";
        $msg .= "Hotline / WA: {$hotline}";

        return $msg;
    }

    /**
     * Format template pesan WhatsApp untuk Internal Admin PT Utama Telekomindo.
     */
    public static function generateAdminMessage(PembayaranInvoice $invoice): string
    {
        $kontrak = $invoice->kontrakSewa;
        $req = $invoice->rentalRequest;
        $pelanggan = $kontrak ? $kontrak->pelanggan : ($req ? $req->pelanggan : null);

        $namaPerusahaan = $pelanggan ? $pelanggan->nama_perusahaan : ($req ? $req->nama_klien : 'Mitra Pelanggan');
        $picNama = $pelanggan ? ($pelanggan->pic_nama ?: '—') : '—';
        $picTelp = $pelanggan ? ($pelanggan->pic_telepon ?: '—') : '—';
        $picEmail = $pelanggan ? ($pelanggan->pic_email ?: '—') : '—';
        $judulProyek = $kontrak ? $kontrak->judul_proyek : ($req ? $req->judul_proyek : 'Proyek Sewa');

        $tglTempoFormatted = $invoice->tgl_jatuh_tempo ? $invoice->tgl_jatuh_tempo->format('d/m/Y') : 'Segera';
        $statusTempoText = self::getTempoStatusText($invoice);
        $sisaTagihan = number_format($invoice->sisa_tagihan, 0, ',', '.');

        $msg = "*NOTIFIKASI INTERNAL TAGIHAN JATUH TEMPO*\n";
        $msg .= "*PT UTAMA TELEKOMINDO (TERA SYSTEM)*\n";
        $msg .= "--------------------------------------------------\n\n";
        $msg .= "Halo Tim Finance & Administrasi,\n";
        $msg .= "Berikut adalah tagihan invoice mitra yang memerlukan pemantauan/follow-up pembayaran:\n\n";
        $msg .= "• *Mitra Klien* : {$namaPerusahaan}\n";
        $msg .= "• *PIC Klien*   : {$picNama} ({$picTelp})\n";
        $msg .= "• *Email Klien* : {$picEmail}\n";
        $msg .= "• *No. Invoice* : {$invoice->nomor_invoice}\n";
        $msg .= "• *Proyek*      : {$judulProyek}\n";
        $msg .= "• *Jatuh Tempo* : {$tglTempoFormatted} ({$statusTempoText})\n";
        $msg .= "• *Sisa Tagihan*: Rp {$sisaTagihan}\n";
        $msg .= "• *Status Saat Ini*: {$invoice->status_bayar}\n\n";
        $msg .= "Notifikasi pengingat via Email & WhatsApp telah tercatat di TERA System.\n";
        $msg .= "Waktu Sistem: " . now()->format('d/m/Y H:i') . " WIB";

        return $msg;
    }

    /**
     * Dapatkan teks deskriptif status tempo (misal: H-3, Hari Ini, Lewat 2 hari).
     */
    public static function getTempoStatusText(PembayaranInvoice $invoice): string
    {
        if (!$invoice->tgl_jatuh_tempo) {
            return 'Jatuh Tempo Segera';
        }

        $now = now()->startOfDay();
        $tempo = $invoice->tgl_jatuh_tempo->copy()->startOfDay();

        if ($tempo->equalTo($now)) {
            return 'Jatuh Tempo Hari Ini';
        }

        if ($tempo->lessThan($now)) {
            $days = (int) $tempo->diffInDays($now);
            return "Lewat {$days} Hari";
        }

        $days = (int) $now->diffInDays($tempo);
        return "Mendekati Tempo (H-{$days})";
    }

    /**
     * Generate URL WhatsApp Click-to-Chat langsung.
     */
    public static function getClickToChatUrl(string $phone, string $message): string
    {
        $cleanPhone = self::formatPhoneNumber($phone);
        return "https://wa.me/{$cleanPhone}?text=" . rawurlencode($message);
    }

    /**
     * Kirim pesan WhatsApp melalui API Gateway jika dikonfigurasi, atau catat ke log & sediakan link WhatsApp Web.
     */
    public static function send(string $phone, string $message): array
    {
        $formattedPhone = self::formatPhoneNumber($phone);
        $clickToChatUrl = self::getClickToChatUrl($formattedPhone, $message);

        $apiKey = config('tera.wa_gateway_api_key');
        $apiUrl = config('tera.wa_gateway_url', 'https://api.fonnte.com/send');

        // Jika konfigurasi API Gateway eksternal tersedia (misal Fonnte / Wablas)
        if (!empty($apiKey)) {
            try {
                $response = Http::timeout(10)->withHeaders([
                    'Authorization' => $apiKey,
                ])->post($apiUrl, [
                    'target'  => $formattedPhone,
                    'message' => $message,
                ]);

                if ($response->successful()) {
                    Log::channel('single')->info("WhatsApp terkirim ke {$formattedPhone} via Gateway API.");
                    return [
                        'success'     => true,
                        'is_gateway'  => true,
                        'status_text' => 'Terkirim via Gateway API',
                        'provider'    => 'gateway_api',
                        'phone'       => $formattedPhone,
                        'wa_url'      => $clickToChatUrl,
                        'message'     => 'Pesan WhatsApp berhasil dikirim otomatis via Gateway API.',
                    ];
                } else {
                    Log::channel('single')->warning("WhatsApp Gateway response error: " . $response->body());
                }
            } catch (\Throwable $e) {
                Log::channel('single')->warning("Gagal mengirim WA via gateway: " . $e->getMessage());
            }
        }

        // Fallback: Catat ke log whatsapp & sediakan link wa.me
        $logEntry = "[" . date('Y-m-d H:i:s') . "] WA KE: {$formattedPhone}\nPESAN:\n{$message}\n" . str_repeat('-', 40) . "\n";
        @file_put_contents(storage_path('logs/whatsapp.log'), $logEntry, FILE_APPEND);

        return [
            'success'     => true,
            'is_gateway'  => false,
            'status_text' => 'Siap Dikirim via WhatsApp Web',
            'provider'    => 'click_to_chat',
            'phone'       => $formattedPhone,
            'wa_url'      => $clickToChatUrl,
            'message'     => "Pesan WhatsApp telah disiapkan untuk {$formattedPhone}. Silakan buka chat WhatsApp untuk mengirimkan langsung.",
        ];
    }
}

