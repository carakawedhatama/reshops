<?php

namespace Tests\Feature;

use App\Models\Customer;
use App\Models\DeviceCatalog;
use App\Models\TradeIn;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Laravel\Sanctum\Sanctum;
use Tests\TestCase;

class IdempotencyTest extends TestCase
{
    use RefreshDatabase;

    public function test_replaying_same_key_returns_cached_response_and_does_not_create_duplicate(): void
    {
        $customer = Customer::factory()->create();
        $device = DeviceCatalog::factory()->create(['base_price' => 800]);
        Sanctum::actingAs($customer);

        $payload = [
            'device_catalog_id' => $device->id,
            'condition_self_reported' => 'good',
        ];
        $headers = ['X-Idempotency-Key' => 'repeat-me'];

        $first = $this->postJson('/api/trade-ins', $payload, $headers);
        $second = $this->postJson('/api/trade-ins', $payload, $headers);

        $first->assertCreated();
        $second->assertCreated();
        $this->assertSame($first->json('data.id'), $second->json('data.id'));
        $second->assertHeader('X-Idempotent-Replay', 'true');
        $this->assertSame(1, TradeIn::count());
    }

    public function test_request_without_key_runs_normally_and_creates_distinct_rows(): void
    {
        $customer = Customer::factory()->create();
        $device = DeviceCatalog::factory()->create(['base_price' => 800]);
        Sanctum::actingAs($customer);

        $payload = ['device_catalog_id' => $device->id, 'condition_self_reported' => 'good'];

        $this->postJson('/api/trade-ins', $payload)->assertCreated();
        $this->postJson('/api/trade-ins', $payload)->assertCreated();

        $this->assertSame(2, TradeIn::count());
    }
}
