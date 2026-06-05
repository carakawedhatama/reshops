<?php

namespace App\Listeners;

use App\Events\TradeInStatusChanged;
use App\Jobs\ProcessPayout;
use App\Models\Payout;

class DispatchPayoutIfReady
{
    public function handle(TradeInStatusChanged $event): void
    {
        if ($event->to !== 'payout_pending') {
            return;
        }

        $tradeIn = $event->tradeIn->loadMissing('customer');

        $payout = Payout::firstOrCreate(
            ['trade_in_id' => $tradeIn->id],
            [
                'amount' => $tradeIn->final_price ?? $tradeIn->offered_price,
                'method' => $tradeIn->customer?->payout_method ?? 'bank_transfer',
                'status' => 'pending',
            ],
        );

        ProcessPayout::dispatch($payout);
    }
}
