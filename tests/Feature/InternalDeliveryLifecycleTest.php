<?php

namespace Tests\Feature;

use App\Models\Delivery;
use App\Models\IntegrationClient;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Laravel\Sanctum\Sanctum;
use Tests\TestCase;

class InternalDeliveryLifecycleTest extends TestCase
{
    use RefreshDatabase;

    public function test_internal_user_can_move_delivery_to_failed_status(): void
    {
        $user = User::factory()->create();
        Sanctum::actingAs($user);

        $client = IntegrationClient::query()->create([
            'name' => 'Store B',
            'key_id' => 'store-b-key',
            'secret_hash' => bcrypt('secret'),
            'status' => 'active',
            'scopes' => ['deliveries:create'],
            'rate_limit_per_minute' => 120,
            'webhook_secret' => 'whsec_test',
            'is_active' => true,
        ]);

        $delivery = Delivery::query()->create([
            'integration_client_id' => $client->id,
            'external_ref_id' => 'ORDER-2002',
            'pickup_address' => 'X',
            'pickup_latitude' => 30.0,
            'pickup_longitude' => 31.0,
            'dropoff_address' => 'Y',
            'dropoff_latitude' => 30.5,
            'dropoff_longitude' => 31.5,
            'status' => 'created',
        ]);

        $this->postJson("/api/v1/internal/deliveries/{$delivery->id}/status", [
            'status' => 'failed',
            'metadata' => ['reason' => 'driver unavailable'],
        ])->assertStatus(200)
            ->assertJsonPath('data.status', 'failed');
    }
}
