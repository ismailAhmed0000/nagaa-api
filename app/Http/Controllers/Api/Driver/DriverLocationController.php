<?php

namespace App\Http\Controllers\Api\Driver;

use App\Events\DriverLocationUpdated;
use App\Http\Controllers\Controller;
use App\Jobs\PersistDriverLocationSnapshotJob;
use App\Models\Driver;
use App\Services\ApiResponder;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Cache;

class DriverLocationController extends Controller
{
    public function update(Request $request, Driver $driver)
    {
        $validated = $request->validate([
            'latitude' => ['required', 'numeric'],
            'longitude' => ['required', 'numeric'],
            'persist_snapshot' => ['nullable', 'boolean'],
        ]);

        Cache::put("driver:{$driver->id}:location", [
            'lat' => (float) $validated['latitude'],
            'lng' => (float) $validated['longitude'],
            'updated_at' => now()->toIso8601String(),
        ], now()->addMinutes(30));

        if ((bool) ($validated['persist_snapshot'] ?? false)) {
            PersistDriverLocationSnapshotJob::dispatch(
                $driver->id,
                (float) $validated['latitude'],
                (float) $validated['longitude']
            );
        }

        DriverLocationUpdated::dispatch(
            $driver->id,
            (float) $validated['latitude'],
            (float) $validated['longitude']
        );

        return ApiResponder::success($request, ['driver_id' => $driver->id], 'Driver location updated.');
    }
}
