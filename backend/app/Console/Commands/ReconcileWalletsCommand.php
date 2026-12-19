<?php

namespace App\Console\Commands;

use App\Services\ReconciliationService;
use Illuminate\Console\Command;

class ReconcileWalletsCommand extends Command
{
    protected $signature = 'ledger:reconcile {--no-freeze : Report mismatches without freezing wallets}';

    protected $description = 'Verify wallet balances against immutable wallet_ledger and shift cash totals.';

    public function handle(ReconciliationService $service): int
    {
        $report = $service->run(! $this->option('no-freeze'));

        if ($report['ok']) {
            $this->info('Ledger reconciliation passed with zero discrepancies at '.$report['checked_at']);

            return self::SUCCESS;
        }

        $this->error('Discrepancies detected during ledger reconciliation!');
        $this->line(json_encode($report, JSON_PRETTY_PRINT));

        return self::FAILURE;
    }
}
