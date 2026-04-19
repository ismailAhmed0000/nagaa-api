<?php

namespace App\Http\Controllers\Api\Internal;

use App\Http\Controllers\Controller;
use App\Models\Delivery;
use App\Services\ApiResponder;
use App\Services\DeliveryLifecycleService;
use App\Services\WebhookService;
use Illuminate\Http\Request;

class DeliveryStatusController extends Controller
{
    public function update(
        Request $request,
        Delivery $delivery,
        DeliveryLifecycleService $lifecycleService,
        WebhookService $webhookService
    ) {
        $validated = $request->validate([
            'status' => ['required', 'string'],
            'metadata' => ['nullable', 'array'],
        ]);

        $updated = $lifecycleService->transition(
            $delivery,
            $validated['status'],
            $validated['metadata'] ?? []
        );

        $webhookService->queueDeliveryEvent(
            "delivery.{$updated->status}",
            $updated,
            ['delivery' => $updated->toArray()]
        );

        return ApiResponder::success($request, $updated->load('statusEvents'), 'Delivery status updated.');
    }
}
