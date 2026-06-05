<?php

namespace App\Mail;

use App\Models\TradeIn;
use Illuminate\Bus\Queueable;
use Illuminate\Mail\Mailable;
use Illuminate\Mail\Mailables\Content;
use Illuminate\Mail\Mailables\Envelope;
use Illuminate\Queue\SerializesModels;

class TradeInStatusUpdate extends Mailable
{
    use Queueable, SerializesModels;

    public function __construct(
        public readonly TradeIn $tradeIn,
        public readonly string $previousStatus,
        public readonly string $newStatus,
    ) {}

    public function envelope(): Envelope
    {
        return new Envelope(
            subject: "Trade-in #{$this->tradeIn->id} update: {$this->newStatus}",
        );
    }

    public function content(): Content
    {
        return new Content(
            htmlString: "<p>Your trade-in #{$this->tradeIn->id} moved from <strong>{$this->previousStatus}</strong> to <strong>{$this->newStatus}</strong>.</p>",
        );
    }
}
