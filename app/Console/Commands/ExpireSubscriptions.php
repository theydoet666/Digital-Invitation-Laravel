<?php

namespace App\Console\Commands;

use App\Services\SubscriptionService;
use Illuminate\Console\Command;

class ExpireSubscriptions extends Command
{
    protected $signature = 'subscriptions:expire';

    protected $description = 'Tandai subscription aktif yang sudah melewati tanggal akhir sebagai expired';

    public function handle(SubscriptionService $subscriptionService): int
    {
        $count = $subscriptionService->expireOverdue();

        $this->info("Subscription kedaluwarsa diproses: {$count}");

        return self::SUCCESS;
    }
}
