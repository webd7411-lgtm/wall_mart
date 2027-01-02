<?php

namespace App\Console\Commands;

use App\Http\Controllers\SyncController;
use App\Models\Sale;
use App\Models\SaleReturn;
use Illuminate\Console\Command;

class BackfillSalesSync extends Command
{
    protected $signature = 'sync:backfill-sales
        {--from= : First local sale ID to re-push}
        {--to= : Last local sale ID to re-push}
        {--include-returns : Also re-push sale returns in the same ID range}
        {--dry-run : Only count the records; do not send anything}';

    protected $description = 'One-time backfill: re-push local sales (and optionally returns) to Live so missing records are created. Existing records with the same hash are skipped by Live.';

    public function handle(): int
    {
        $url = trim((string) config('services.cloud_sync.url', ''));
        $token = trim((string) config('services.cloud_sync.token', ''));

        if ($url === '' || $token === '') {
            $this->error('Cloud sync is not configured. Set CLOUD_SYNC_URL and SYNC_TOKEN in .env and run php artisan config:clear.');
            return self::FAILURE;
        }
        $url = rtrim($url, '/');

        $saleQuery = Sale::withoutGlobalScopes()->orderBy('id');
        if ($this->option('from') !== null && $this->option('from') !== '') {
            $saleQuery->where('id', '>=', (int) $this->option('from'));
        }
        if ($this->option('to') !== null && $this->option('to') !== '') {
            $saleQuery->where('id', '<=', (int) $this->option('to'));
        }
        $saleIds = $saleQuery->pluck('id')->all();

        $returnIds = [];
        if ($this->option('include-returns')) {
            $returnQuery = SaleReturn::withoutGlobalScopes()->orderBy('id');
            if ($this->option('from') !== null && $this->option('from') !== '') {
                $returnQuery->where('id', '>=', (int) $this->option('from'));
            }
            if ($this->option('to') !== null && $this->option('to') !== '') {
                $returnQuery->where('id', '<=', (int) $this->option('to'));
            }
            $returnIds = $returnQuery->pluck('id')->all();
        }

        $this->info('Sales selected: ' . count($saleIds));
        if ($this->option('include-returns')) {
            $this->info('Returns selected: ' . count($returnIds));
        }

        if ($this->option('dry-run')) {
            $this->warn('Dry run only. Nothing was sent.');
            return self::SUCCESS;
        }

        $controller = app(SyncController::class);
        $totals = [
            'sales_applied' => 0,
            'sales_skipped' => 0,
            'sales_failed' => 0,
            'returns_applied' => 0,
            'returns_skipped' => 0,
            'returns_failed' => 0,
        ];
        $errors = [];

        $saleChunks = array_chunk($saleIds, 100);
        $saleTotal = count($saleChunks);
        foreach ($saleChunks as $index => $chunk) {
            $controller->pushSalesBatch($chunk, $url, $token, $totals, $errors);
            $this->line('Sales batch ' . ($index + 1) . '/' . $saleTotal . ' done.');
        }

        $returnChunks = array_chunk($returnIds, 50);
        $returnTotal = count($returnChunks);
        foreach ($returnChunks as $index => $chunk) {
            $controller->pushReturnsBatch($chunk, $url, $token, $totals, $errors);
            $this->line('Returns batch ' . ($index + 1) . '/' . $returnTotal . ' done.');
        }

        $this->newLine();
        $this->info('Backfill summary:');
        $this->table(['Record', 'Sent', 'Applied', 'Skipped', 'Failed'], [
            ['Sales', count($saleIds), $totals['sales_applied'], $totals['sales_skipped'], $totals['sales_failed']],
            ['Returns', count($returnIds), $totals['returns_applied'], $totals['returns_skipped'], $totals['returns_failed']],
        ]);

        if (!empty($errors)) {
            $this->warn('First errors:');
            foreach (array_slice($errors, 0, 10) as $error) {
                $this->line(' - ' . $error);
            }
        }

        return ($totals['sales_failed'] + $totals['returns_failed']) > 0
            ? self::FAILURE
            : self::SUCCESS;
    }
}
