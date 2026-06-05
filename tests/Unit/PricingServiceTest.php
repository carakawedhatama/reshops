<?php

namespace Tests\Unit;

use App\Models\DeviceCatalog;
use App\Services\PricingService;
use InvalidArgumentException;
use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\TestCase;

class PricingServiceTest extends TestCase
{
    private PricingService $pricing;

    protected function setUp(): void
    {
        parent::setUp();
        $this->pricing = new PricingService();
    }

    public static function conditionProvider(): array
    {
        return [
            'excellent' => ['excellent', 680.0],
            'good' => ['good', 560.0],
            'fair' => ['fair', 400.0],
            'poor' => ['poor', 240.0],
        ];
    }

    #[DataProvider('conditionProvider')]
    public function test_it_applies_the_condition_multiplier(string $condition, float $expected): void
    {
        $device = new DeviceCatalog(['base_price' => 800.00]);

        $this->assertSame($expected, $this->pricing->calculate($device, $condition));
    }

    public function test_it_throws_on_unknown_condition(): void
    {
        $this->expectException(InvalidArgumentException::class);
        $this->pricing->calculate(new DeviceCatalog(['base_price' => 800]), 'mint');
    }
}
