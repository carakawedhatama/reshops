<?php

namespace Database\Factories;

use App\Models\Payout;
use App\Models\TradeIn;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<Payout>
 */
class PayoutFactory extends Factory
{
    protected $model = Payout::class;

    public function definition(): array
    {
        return [
            'trade_in_id' => TradeIn::factory(),
            'amount' => fake()->randomFloat(2, 50, 1000),
            'method' => fake()->randomElement(['bank_transfer', 'store_credit', 'paypal']),
            'status' => 'pending',
            'processed_at' => null,
        ];
    }
}
