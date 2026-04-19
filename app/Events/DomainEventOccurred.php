<?php

namespace App\Events;

use Illuminate\Broadcasting\InteractsWithSockets;
use Illuminate\Broadcasting\PrivateChannel;
use Illuminate\Contracts\Broadcasting\ShouldBroadcastNow;
use Illuminate\Foundation\Events\Dispatchable;
use Illuminate\Queue\SerializesModels;

class DomainEventOccurred implements ShouldBroadcastNow
{
    use Dispatchable, InteractsWithSockets, SerializesModels;

    public function __construct(
        public string $eventName,
        public int $deliveryId,
        public array $payload = []
    ) {}

    public function broadcastAs(): string
    {
        return $this->eventName;
    }

    public function broadcastOn(): array
    {
        return [
            new PrivateChannel("deliveries.{$this->deliveryId}"),
            new PrivateChannel('internal.events'),
        ];
    }
}
