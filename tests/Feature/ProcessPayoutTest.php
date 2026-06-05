<?php

namespace Tests\Feature;

use App\Jobs\ProcessPayout;
use App\Models\Customer;
use App\Models\Payout;
use App\Models\TradeIn;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Laravel\Pennant\Feature;
use Tests\TestCase;

class ProcessPayoutTest extends TestCase
{
    use RefreshDatabase;

    public function test_listener_creates_payout_and_job_completes_it(): void
    {
        $customer = Customer::factory()->create(['payout_method' => 'paypal']);
        $tradeIn = TradeIn::factory()->create([
            'customer_id' => $customer->id,
            'status' => 'graded',
            'offered_price' => 500.00,
            'final_price' => 450.00,
        ]);

        Feature::deactivate('instant-payout');

        $tradeIn->transitionTo('payout_pending');

        $payout = Payout::where('trade_in_id', $tradeIn->id)->firstOrFail();
        $this->assertSame('completed', $payout->status);
        $this->assertSame('paypal', $payout->method);
        $this->assertSame('450.00', $payout->amount);
        $this->assertNotNull($payout->processed_at);
    }

    public function test_instant_payout_flag_skips_processing(): void
    {
        Feature::activate('instant-payout');

        $payout = Payout::factory()->create(['status' => 'pending']);

        (new ProcessPayout($payout))->handle();

        $payout->refresh();
        $this->assertSame('completed', $payout->status);
        $this->assertNotNull($payout->processed_at);
    }

    public function test_failed_handler_marks_payout_failed(): void
    {
        $payout = Payout::factory()->create(['status' => 'processing']);

        (new ProcessPayout($payout))->failed(new \RuntimeException('boom'));

        $this->assertSame('failed', $payout->fresh()->status);
    }

    public function test_dispatch_is_idempotent_per_trade_in(): void
    {
        $customer = Customer::factory()->create();
        $tradeIn = TradeIn::factory()->create([
            'customer_id' => $customer->id,
            'status' => 'graded',
        ]);

        Feature::activate('instant-payout');

        $tradeIn->transitionTo('payout_pending');
        $tradeIn->update(['status' => 'graded']);
        $tradeIn->transitionTo('payout_pending');

        $this->assertSame(1, Payout::where('trade_in_id', $tradeIn->id)->count());
    }
}
