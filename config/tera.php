<?php

return [
    'admin_email'             => env('ADMIN_EMAIL', 'pt.utama@ymail.com'),
    'admin_recovery_email'    => strtolower(trim((string) env('TERA_ADMIN_RECOVERY_EMAIL', env('ADMIN_EMAIL', 'pt.utama@ymail.com')))) ?: 'pt.utama@ymail.com',
    'company_email'           => env('COMPANY_EMAIL', 'pt.utama@ymail.com'),
    'company_email_alt'       => env('COMPANY_EMAIL_ALT', 'info@utel.co.id'),
    'company_phone'           => env('COMPANY_PHONE', '+62 815-9507-569'),
    'admin_wa_number'         => env('ADMIN_WA_NUMBER', '+62 815-9507-569'),
    'default_admin_email'     => strtolower(trim((string) env('TERA_ADMIN_DEFAULT_EMAIL', 'admin.utel@tera.com'))) === 'admin@tera.com'
        ? 'admin.utel@tera.com'
        : (trim((string) env('TERA_ADMIN_DEFAULT_EMAIL', 'admin.utel@tera.com')) ?: 'admin.utel@tera.com'),
    'default_admin_username'  => env('TERA_ADMIN_DEFAULT_USERNAME', 'admin'),
    'default_admin_password'  => env('TERA_ADMIN_DEFAULT_PASSWORD'),
    'default_client_password' => env('TERA_CLIENT_DEFAULT_PASSWORD'),
    'wa_gateway_api_key'      => env('WA_GATEWAY_API_KEY'),
    'wa_gateway_url'          => env('WA_GATEWAY_URL', 'https://api.fonnte.com/send'),
];

