<?php

namespace App\Services;

use App\Models\DeviceCatalog;
use InvalidArgumentException;

class PricingService
{
    private const CONDITION_MULTIPLIERS = [
        'excellent' => 0.85,
        'good' => 0.70,
        'fair' => 0.50,
        'poor' => 0.30,
    ];

    public function calculate(DeviceCatalog $device, string $condition): float
    {
        if (! isset(self::CONDITION_MULTIPLIERS[$condition])) {
            throw new InvalidArgumentException("Unknown condition: {$condition}");
        }

        return round((float) $device->base_price * self::CONDITION_MULTIPLIERS[$condition], 2);
    }
}
