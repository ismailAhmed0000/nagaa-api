<?php

namespace App\Services;

use App\Events\DomainEventOccurred;
use App\Events\DriverAssigned;
use App\Events\DriverRequested;
use App\Models\Delivery;
use App\Models\DeliveryAssignment;
use App\Models\Driver;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\Cache;

class DispatchService
{
    public function assignBestDriver(Delivery $delivery): ?DeliveryAssignment
    {
        $lock = Cache::lock("dispatch:delivery:{$delivery->id}", 10);
        if (! $lock->get()) {
            return null;
        }

        try {
            $candidates = Driver::query()
                ->where('is_online', true)
                ->whereHas('availability', fn ($query) => $query->where('is_available', true))
                ->limit(50)
                ->get()
                ->sortBy(fn (Driver $driver) => $this->distanceScore($driver->id, $delivery));

            $driver = $candidates->first();
            if (! $driver) {
                return null;
            }

            DriverRequested::dispatch($delivery);

            $assignment = DeliveryAssignment::updateOrCreate(
                ['delivery_id' => $delivery->id],
                [
                    'driver_id' => $driver->id,
                    'status' => 'assigned',
                    'assigned_at' => Carbon::now(),
                ]
            );

            $delivery->update(['status' => 'assigned']);
            $delivery->statusEvents()->create([
                'from_status' => 'created',
                'to_status' => 'assigned',
                'event_name' => 'driver.assigned',
                'metadata' => ['driver_id' => $driver->id],
            ]);

            DomainEventOccurred::dispatch('driver.assigned', $delivery->id, ['driver_id' => $driver->id]);
            DriverAssigned::dispatch($delivery);

            return $assignment;
        } finally {
            $lock->release();
        }
    }

    private function distanceScore(int $driverId, Delivery $delivery): float
    {
        $location = Cache::get("driver:{$driverId}:location");
        if (! is_array($location)) {
            return 9_999_999;
        }

        return abs(($location['lat'] ?? 0) - $delivery->pickup_latitude)
            + abs(($location['lng'] ?? 0) - $delivery->pickup_longitude);
    }
}
