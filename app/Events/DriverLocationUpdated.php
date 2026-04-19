<?php

namespace App\Events;

use Illuminate\Broadcasting\InteractsWithSockets;
use Illuminate\Broadcasting\PresenceChannel;
use Illuminate\Contracts\Broadcasting\ShouldBroadcastNow;
use Illuminate\Foundation\Events\Dispatchable;
use Illuminate\Queue\SerializesModels;

class DriverLocationUpdated implements ShouldBroadcastNow
{
    use Dispatchable, InteractsWithSockets, SerializesModels;

    public function __construct(
        public int $driverId,
        public float $latitude,
        public float $longitude
    ) {}

    public function broadcastAs(): string
    {
        return 'driver.location_updated';
    }

    public function broadcastOn(): array
    {
        return [
            new PresenceChannel('drivers.global'),
        ];
    }
}
