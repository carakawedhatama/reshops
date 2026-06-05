<?php

namespace Database\Factories;

use App\Models\DeviceCatalog;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<DeviceCatalog>
 */
class DeviceCatalogFactory extends Factory
{
    protected $model = DeviceCatalog::class;

    public function definition(): array
    {
        $category = fake()->randomElement(['phone', 'laptop', 'tablet']);

        return [
            'brand' => fake()->randomElement(['Apple', 'Samsung', 'Google', 'Lenovo', 'Dell']),
            'model' => fake()->unique()->bothify('Model-####'),
            'category' => $category,
            'base_price' => fake()->randomFloat(2, 100, 1500),
        ];
    }
}
