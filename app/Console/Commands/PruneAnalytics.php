<?php

namespace App\Console\Commands;

use App\Services\AnalyticsService;
use Illuminate\Console\Command;

class PruneAnalytics extends Command
{
    protected $signature = 'analytics:prune';

    protected $description = 'Hapus data kunjungan analytics yang melewati masa retensi';

    public function handle(AnalyticsService $analyticsService): int
    {
        $result = $analyticsService->pruneOldAnalytics();

        $this->info(sprintf(
            'Data analytics dibersihkan: %d view, %d visitor (retensi %d hari).',
            $result['views'],
            $result['visitors'],
            $result['retention_days']
        ));

        return self::SUCCESS;
    }
}
