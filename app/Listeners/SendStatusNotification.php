<?php

namespace App\Listeners;

use App\Events\TradeInStatusChanged;
use App\Mail\TradeInStatusUpdate;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Support\Facades\Mail;

class SendStatusNotification implements ShouldQueue
{
    public function handle(TradeInStatusChanged $event): void
    {
        $customer = $event->tradeIn->customer;
        if (! $customer) {
            return;
        }

        Mail::to($customer->email)->send(
            new TradeInStatusUpdate(
                tradeIn: $event->tradeIn,
                previousStatus: $event->from,
                newStatus: $event->to,
            ),
        );
    }
}
