<?php

namespace App\Http\Controllers\Api\External;

use App\Http\Controllers\Controller;
use App\Models\Delivery;
use App\Models\IntegrationClient;
use App\Services\ApiResponder;
use App\Services\DeliveryLifecycleService;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

class DeliveryController extends Controller
{
    public function store(Request $request, DeliveryLifecycleService $lifecycleService)
    {
        $client = $request->attributes->get('integration_client');
        if (! $client instanceof IntegrationClient) {
            return ApiResponder::error($request, 'Unauthenticated integration client.', Response::HTTP_UNAUTHORIZED);
        }

        $validated = $request->validate([
            'external_ref_id' => ['required', 'string', 'max:100'],
            'pickup.address' => ['required', 'string', 'max:255'],
            'pickup.lat' => ['required', 'numeric'],
            'pickup.lng' => ['required', 'numeric'],
            'dropoff.address' => ['required', 'string', 'max:255'],
            'dropoff.lat' => ['required', 'numeric'],
            'dropoff.lng' => ['required', 'numeric'],
            'package.type' => ['nullable', 'string', 'max:100'],
            'package.weight_kg' => ['nullable', 'numeric'],
            'package.notes' => ['nullable', 'string'],
        ]);

        $delivery = $lifecycleService->createDelivery([
            'integration_client_id' => $client->id,
            'external_ref_id' => $validated['external_ref_id'],
            'pickup_address' => $validated['pickup']['address'],
            'pickup_latitude' => $validated['pickup']['lat'],
            'pickup_longitude' => $validated['pickup']['lng'],
            'dropoff_address' => $validated['dropoff']['address'],
            'dropoff_latitude' => $validated['dropoff']['lat'],
            'dropoff_longitude' => $validated['dropoff']['lng'],
            'package_type' => $validated['package']['type'] ?? null,
            'package_weight_kg' => $validated['package']['weight_kg'] ?? 0,
            'package_notes' => $validated['package']['notes'] ?? null,
        ]);

        return ApiResponder::success($request, $delivery, 'Delivery created.', Response::HTTP_CREATED);
    }

    public function show(Request $request, Delivery $delivery)
    {
        $client = $request->attributes->get('integration_client');
        if (! $client instanceof IntegrationClient || $delivery->integration_client_id !== $client->id) {
            return ApiResponder::error($request, 'Delivery not found for this client.', Response::HTTP_NOT_FOUND);
        }

        return ApiResponder::success($request, $delivery->load('assignment', 'statusEvents'), 'Delivery retrieved.');
    }

    public function showByExternalRef(Request $request, string $externalRefId)
    {
        $client = $request->attributes->get('integration_client');
        if (! $client instanceof IntegrationClient) {
            return ApiResponder::error($request, 'Unauthenticated integration client.', Response::HTTP_UNAUTHORIZED);
        }

        $delivery = Delivery::query()
            ->where('integration_client_id', $client->id)
            ->where('external_ref_id', $externalRefId)
            ->firstOrFail();

        return ApiResponder::success($request, $delivery->load('assignment', 'statusEvents'), 'Delivery retrieved.');
    }
}
