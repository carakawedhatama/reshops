<?php

namespace App\Events;

use App\Models\TradeIn;
use Illuminate\Foundation\Events\Dispatchable;
use Illuminate\Queue\SerializesModels;

class TradeInStatusChanged
{
    use Dispatchable, SerializesModels;

    public function __construct(
        public readonly TradeIn $tradeIn,
        public readonly string $from,
        public readonly string $to,
    ) {}
}
