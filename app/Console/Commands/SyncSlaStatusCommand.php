<?php

namespace App\Console\Commands;

use App\Services\SlaAutomationService;
use Illuminate\Console\Command;

class SyncSlaStatusCommand extends Command
{
    protected $signature = 'tera:sla-sync';
    protected $description = 'Sinkronisasi & eskalasi otomatis status SLA seluruh tiket aktif (Admin & Klien)';

    public function handle(): int
    {
        SlaAutomationService::ensureDefaultPolicies();
        $result = SlaAutomationService::syncAllOpenTickets();

        $this->info("SLA Sync selesai — Diperiksa: {$result['checked']}, Peringatan: {$result['warned']}, Eskalasi/Breach: {$result['breached']}.");
        return self::SUCCESS;
    }
}

