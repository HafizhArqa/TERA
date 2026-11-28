<?php

use Illuminate\Foundation\Inspiring;
use Illuminate\Support\Facades\Artisan;
use Illuminate\Support\Facades\Schedule;

Artisan::command('inspire', function () {
    $this->comment(Inspiring::quote());
})->purpose('Display an inspiring quote')->hourly();

// Pengingat jatuh tempo invoice harian jam 08:00 WIB (dengan anti-spam cooldown)
Schedule::command('invoice:send-reminders --days=7')
    ->dailyAt('08:00')
    ->timezone('Asia/Jakarta')
    ->withoutOverlapping()
    ->appendOutputTo(storage_path('logs/invoice-reminders.log'));

// Evaluasi & eskalasi otomatis sistem SLA TERA setiap 5 menit
Schedule::command('tera:sla-sync')
    ->everyFiveMinutes()
    ->timezone('Asia/Jakarta')
    ->withoutOverlapping();
