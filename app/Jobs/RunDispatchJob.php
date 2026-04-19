<?php

namespace App\Jobs;

use App\Models\Delivery;
use App\Services\DispatchService;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Foundation\Queue\Queueable;

class RunDispatchJob implements ShouldQueue
{
    use Queueable;

    public int $tries = 5;

    public function __construct(public int $deliveryId) {}

    public function handle(DispatchService $dispatchService): void
    {
        $delivery = Delivery::query()->find($this->deliveryId);
        if (! $delivery || $delivery->status !== 'created') {
            return;
        }

        $dispatchService->assignBestDriver($delivery);
    }
}
