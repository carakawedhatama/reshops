<?php

namespace App\Console\Commands;

use App\Exceptions\InvalidTradeInTransitionException;
use App\Models\TradeIn;
use Illuminate\Console\Command;

class ExpireStaleOffers extends Command
{
    protected $signature = 'trade-ins:expire-stale';

    protected $description = 'Expire quoted trade-ins older than 48 hours.';

    public function handle(): int
    {
        $cutoff = now()->subHours(48);
        $count = 0;

        TradeIn::where('status', 'quoted')
            ->where('updated_at', '<', $cutoff)
            ->each(function (TradeIn $tradeIn) use (&$count) {
                try {
                    $tradeIn->transitionTo('expired');
                    $count++;
                } catch (InvalidTradeInTransitionException) {
                    // status changed under us — safe to skip
                }
            });

        $this->info("Expired {$count} stale offer(s).");

        return self::SUCCESS;
    }
}
