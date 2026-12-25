<?php

namespace App\Console\Commands;

use App\Services\PharmacyAutomationService;
use Illuminate\Console\Command;

class AutoProcessPharmacy extends Command
{
    protected $signature = 'pharmacy:auto-process';
    protected $description = 'Run Uniqare E-Pharmacy automations (low-stock scan, stale order cancellation, cashback points).';

    public function handle(PharmacyAutomationService $service): int
    {
        $result = $service->run('artisan_scheduler');

        $this->info('Uniqare E-Pharmacy Automation completed at ' . $result['timestamp']);
        foreach ($result['notes'] as $note) {
            $this->line(' - ' . $note);
        }

        return self::SUCCESS;
    }
}