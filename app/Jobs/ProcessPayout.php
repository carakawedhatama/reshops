<?php

namespace App\Jobs;

use App\Models\Payout;
use Illuminate\Bus\Queueable;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Foundation\Bus\Dispatchable;
use Illuminate\Queue\InteractsWithQueue;
use Illuminate\Queue\SerializesModels;
use Laravel\Pennant\Feature;
use Throwable;

class ProcessPayout implements ShouldQueue
{
    use Dispatchable, InteractsWithQueue, Queueable, SerializesModels;

    public int $tries = 3;

    public function __construct(public readonly Payout $payout) {}

    public function handle(): void
    {
        if (Feature::active('instant-payout')) {
            $this->payout->update([
                'status' => 'completed',
                'processed_at' => now(),
            ]);

            return;
        }

        $this->payout->update(['status' => 'processing']);

        sleep(3);

        $this->payout->update([
            'status' => 'completed',
            'processed_at' => now(),
        ]);
    }

    public function failed(Throwable $e): void
    {
        $this->payout->update(['status' => 'failed']);
    }
}
