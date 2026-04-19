<?php

namespace Tests\Feature;

use App\Models\IntegrationClient;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Hash;
use Tests\TestCase;

class ExternalDeliveryApiTest extends TestCase
{
    use RefreshDatabase;

    public function test_external_client_can_create_delivery_with_idempotency(): void
    {
        $client = IntegrationClient::query()->create([
            'name' => 'Store A',
            'key_id' => 'store-a-key',
            'secret_hash' => Hash::make('super-secret'),
            'status' => 'active',
            'scopes' => ['deliveries:create'],
            'rate_limit_per_minute' => 120,
            'webhook_secret' => 'whsec_test',
            'is_active' => true,
        ]);

        $payload = [
            'external_ref_id' => 'ORDER-1001',
            'pickup' => ['address' => 'A', 'lat' => 30.1, 'lng' => 31.1],
            'dropoff' => ['address' => 'B', 'lat' => 30.2, 'lng' => 31.2],
            'package' => ['type' => 'box', 'weight_kg' => 2.5, 'notes' => 'fragile'],
        ];

        $headers = [
            'X-Client-Key' => $client->key_id,
            'X-Client-Secret' => 'super-secret',
            'Idempotency-Key' => 'idem-1',
        ];

        $this->postJson('/api/v1/external/deliveries', $payload, $headers)
            ->assertCreated()
            ->assertJsonPath('success', true)
            ->assertJsonPath('data.external_ref_id', 'ORDER-1001');

        $this->postJson('/api/v1/external/deliveries', $payload, $headers)
            ->assertCreated()
            ->assertJsonPath('data.external_ref_id', 'ORDER-1001');
    }
}
