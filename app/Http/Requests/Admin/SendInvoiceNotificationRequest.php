<?php

namespace App\Http\Requests\Admin;

use Illuminate\Foundation\Http\FormRequest;

class SendInvoiceNotificationRequest extends FormRequest
{
    public function authorize(): bool
    {
        return $this->user() && strtolower((string) $this->user()->role) === 'admin';
    }

    public function rules(): array
    {
        return [
            'email_klien' => 'nullable|email|max:150',
            'email_admin' => 'nullable|email|max:150',
            'wa_klien'    => 'nullable|string|max:30',
            'wa_admin'    => 'nullable|string|max:30',
            'channel'     => 'nullable|in:all,email,wa',
            'catatan'     => 'nullable|string|max:500',
        ];
    }
}

