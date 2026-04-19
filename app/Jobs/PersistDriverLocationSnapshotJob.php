<?php

namespace App\Jobs;

use App\Models\DriverLocationSnapshot;
use Illuminate\Support\Carbon;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Foundation\Queue\Queueable;

class PersistDriverLocationSnapshotJob implements ShouldQueue
{
    use Queueable;

    public function __construct(
        public int $driverId,
        public float $latitude,
        public float $longitude
    ) {}

    public function handle(): void
    {
        DriverLocationSnapshot::create([
            'driver_id' => $this->driverId,
            'latitude' => $this->latitude,
            'longitude' => $this->longitude,
            'recorded_at' => Carbon::now(),
        ]);
    }
}
