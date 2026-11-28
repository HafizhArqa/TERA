<?php

namespace App\Mail;

use App\Models\PembayaranInvoice;
use App\Services\WhatsAppNotificationService;
use Illuminate\Bus\Queueable;
use Illuminate\Mail\Mailable;
use Illuminate\Mail\Mailables\Content;
use Illuminate\Mail\Mailables\Envelope;
use Illuminate\Queue\SerializesModels;

class InvoiceReminderMail extends Mailable
{
    use Queueable, SerializesModels;

    public PembayaranInvoice $invoice;
    public string $recipientType; // 'Klien' atau 'Admin'
    public ?string $customNote;
    public string $statusTempoText;

    public function __construct(PembayaranInvoice $invoice, string $recipientType = 'Klien', ?string $customNote = null)
    {
        $this->invoice         = $invoice;
        $this->recipientType   = $recipientType;
        $this->customNote      = $customNote;
        $this->statusTempoText = WhatsAppNotificationService::getTempoStatusText($invoice);
    }

    public function envelope(): Envelope
    {
        $prefix = '[PENGINGAT INVOICE]';
        if (str_contains($this->statusTempoText, 'Lewat')) {
            $prefix = '[PERINGATAN JATUH TEMPO / OVERDUE]';
        } elseif (str_contains($this->statusTempoText, 'Hari Ini')) {
            $prefix = '[JATUH TEMPO HARI INI]';
        }

        $subject = "{$prefix} {$this->invoice->nomor_invoice} - PT Utama Telekomindo";
        if ($this->recipientType === 'Admin') {
            $subject = "[INTERNAL NOTIFIKASI] " . $subject;
        }

        return new Envelope(
            subject: $subject,
        );
    }

    public function content(): Content
    {
        return new Content(
            view: 'mail.invoice-reminder',
        );
    }
}

