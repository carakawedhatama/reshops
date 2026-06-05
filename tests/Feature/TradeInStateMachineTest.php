<?php

namespace Tests\Feature;

use App\Events\TradeInStatusChanged;
use App\Exceptions\InvalidTradeInTransitionException;
use App\Models\TradeIn;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Event;
use Tests\TestCase;

class TradeInStateMachineTest extends TestCase
{
    use RefreshDatabase;

    public function test_valid_transition_persists_status_and_fires_event(): void
    {
        Event::fake([TradeInStatusChanged::class]);

        $tradeIn = TradeIn::factory()->create(['status' => 'quote_pending']);

        $tradeIn->transitionTo('quoted');

        $this->assertSame('quoted', $tradeIn->fresh()->status);
        Event::assertDispatched(TradeInStatusChanged::class, fn ($e) => $e->from === 'quote_pending' && $e->to === 'quoted');
    }

    public function test_invalid_transition_throws_and_does_not_save(): void
    {
        $tradeIn = TradeIn::factory()->create(['status' => 'quote_pending']);

        $this->expectException(InvalidTradeInTransitionException::class);

        try {
            $tradeIn->transitionTo('paid');
        } finally {
            $this->assertSame('quote_pending', $tradeIn->fresh()->status);
        }
    }

    public function test_terminal_states_have_no_outgoing_transitions(): void
    {
        foreach (['completed', 'rejected', 'expired'] as $terminal) {
            $this->assertSame([], TradeIn::TRANSITIONS[$terminal] ?? null, "$terminal should be terminal");
        }
    }

    public function test_disputed_can_loop_back_to_graded(): void
    {
        $tradeIn = TradeIn::factory()->create(['status' => 'disputed']);

        $tradeIn->transitionTo('graded');

        $this->assertSame('graded', $tradeIn->fresh()->status);
    }
}
