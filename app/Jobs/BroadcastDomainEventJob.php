<?php

namespace App\Jobs;

use App\Events\DomainEventOccurred;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Foundation\Queue\Queueable;

class BroadcastDomainEventJob implements ShouldQueue
{
    use Queueable;

    public function __construct(
        public string $eventName,
        public int $deliveryId,
        public array $payload = []
    ) {}

    public function handle(): void
    {
        DomainEventOccurred::dispatch($this->eventName, $this->deliveryId, $this->payload);
    }
}
