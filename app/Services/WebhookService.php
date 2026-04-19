<?php

namespace App\Services;

use App\Jobs\DeliverWebhookJob;
use App\Models\Delivery;
use App\Models\WebhookDelivery;
use App\Models\WebhookSubscription;

class WebhookService
{
    public function queueDeliveryEvent(string $eventName, Delivery $delivery, array $payload): void
    {
        $subscriptions = WebhookSubscription::query()
            ->where('integration_client_id', $delivery->integration_client_id)
            ->where('is_active', true)
            ->get()
            ->filter(fn (WebhookSubscription $subscription) => in_array($eventName, $subscription->events ?? [], true));

        foreach ($subscriptions as $subscription) {
            $webhookDelivery = WebhookDelivery::create([
                'delivery_id' => $delivery->id,
                'webhook_subscription_id' => $subscription->id,
                'event_name' => $eventName,
                'payload' => $payload,
                'status' => 'pending',
                'attempts' => 0,
            ]);

            DeliverWebhookJob::dispatch($webhookDelivery->id);
        }
    }
}
