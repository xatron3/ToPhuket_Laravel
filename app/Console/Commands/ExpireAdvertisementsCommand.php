<?php

namespace App\Console\Commands;

use App\Models\AdBanner;
use App\Models\AdOrder;
use Illuminate\Console\Attributes\Description;
use Illuminate\Console\Attributes\Signature;
use Illuminate\Console\Command;

#[Signature('advertise:expire')]
#[Description('Expire banner ads and promoted placements whose paid run has ended')]
class ExpireAdvertisementsCommand extends Command
{
    /**
     * Execute the console command.
     */
    public function handle(): int
    {
        $now = now();

        $expiredBanners = AdBanner::query()
            ->where('status', AdBanner::STATUS_ACTIVE)
            ->whereNotNull('ends_at')
            ->where('ends_at', '<', $now)
            ->update(['status' => AdBanner::STATUS_EXPIRED]);

        $completedOrders = AdOrder::query()
            ->where('status', AdOrder::STATUS_ACTIVE)
            ->whereNotNull('ends_at')
            ->where('ends_at', '<', $now)
            ->update(['status' => AdOrder::STATUS_COMPLETED]);

        $this->info("Expired {$expiredBanners} banner(s) and completed {$completedOrders} order(s).");

        return self::SUCCESS;
    }
}
