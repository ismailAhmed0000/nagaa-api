<?php

namespace App\Services;

use App\Events\DomainEventOccurred;
use App\Events\DeliveryCompleted;
use App\Events\DeliveryCreated;
use App\Events\DeliveryFailed;
use App\Events\DeliveryInTransit;
use App\Jobs\RunDispatchJob;
use App\Models\Delivery;
use App\Models\DeliveryStatusEvent;
use Illuminate\Support\Facades\DB;
use InvalidArgumentException;

class DeliveryLifecycleService
{
    public function createDelivery(array $payload): Delivery
    {
        return DB::transaction(function () use ($payload): Delivery {
            $delivery = Delivery::create($payload + ['status' => 'created']);
            $this->recordStatusEvent($delivery, null, 'created', 'delivery.created', $payload);

            DeliveryCreated::dispatch($delivery);
            DomainEventOccurred::dispatch('delivery.created', $delivery->id, $delivery->toArray());
            RunDispatchJob::dispatch($delivery->id);

            return $delivery;
        });
    }

    public function transition(Delivery $delivery, string $toStatus, array $metadata = []): Delivery
    {
        $valid = [
            'created' => ['assigned', 'failed'],
            'assigned' => ['picked_up', 'failed'],
            'picked_up' => ['in_transit', 'failed'],
            'in_transit' => ['delivered', 'failed'],
            'delivered' => [],
            'failed' => [],
        ];

        $fromStatus = $delivery->status;
        if (! in_array($toStatus, $valid[$fromStatus] ?? [], true)) {
            throw new InvalidArgumentException("Invalid transition from {$fromStatus} to {$toStatus}.");
        }

        $delivery->update([
            'status' => $toStatus,
            'failure_reason' => $toStatus === 'failed' ? ($metadata['reason'] ?? 'unknown') : null,
        ]);

        $eventName = "delivery.{$toStatus}";
        $this->recordStatusEvent($delivery, $fromStatus, $toStatus, $eventName, $metadata);
        DomainEventOccurred::dispatch($eventName, $delivery->id, $metadata);

        if ($toStatus === 'in_transit') {
            DeliveryInTransit::dispatch($delivery);
        } elseif ($toStatus === 'delivered') {
            DeliveryCompleted::dispatch($delivery);
        } elseif ($toStatus === 'failed') {
            DeliveryFailed::dispatch($delivery);
        }

        return $delivery->fresh();
    }

    private function recordStatusEvent(
        Delivery $delivery,
        ?string $fromStatus,
        string $toStatus,
        string $eventName,
        array $metadata = []
    ): void {
        DeliveryStatusEvent::create([
            'delivery_id' => $delivery->id,
            'from_status' => $fromStatus,
            'to_status' => $toStatus,
            'event_name' => $eventName,
            'metadata' => $metadata,
        ]);
    }
}
