<?php

namespace Database\Factories;

use App\Models\Shipment;
use App\Models\TradeIn;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<Shipment>
 */
class ShipmentFactory extends Factory
{
    protected $model = Shipment::class;

    public function definition(): array
    {
        return [
            'trade_in_id' => TradeIn::factory(),
            'tracking_number' => strtoupper(fake()->bothify('1Z###??##??##')),
            'carrier' => fake()->randomElement(['UPS', 'FedEx', 'USPS', 'DHL']),
            'status' => 'label_created',
        ];
    }
}
