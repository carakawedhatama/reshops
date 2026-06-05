<?php

namespace Database\Factories;

use App\Models\Customer;
use App\Models\DeviceCatalog;
use App\Models\TradeIn;
use Illuminate\Database\Eloquent\Factories\Factory;
use Illuminate\Support\Str;

/**
 * @extends Factory<TradeIn>
 */
class TradeInFactory extends Factory
{
    protected $model = TradeIn::class;

    public function definition(): array
    {
        return [
            'customer_id' => Customer::factory(),
            'device_catalog_id' => DeviceCatalog::factory(),
            'condition_self_reported' => fake()->randomElement(['excellent', 'good', 'fair', 'poor']),
            'status' => 'quote_pending',
            'offered_price' => fake()->randomFloat(2, 50, 1000),
            'final_price' => null,
            'idempotency_key' => (string) Str::uuid(),
        ];
    }
}
