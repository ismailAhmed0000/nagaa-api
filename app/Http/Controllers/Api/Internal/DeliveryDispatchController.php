<?php

namespace App\Http\Controllers\Api\Internal;

use App\Http\Controllers\Controller;
use App\Models\Delivery;
use App\Services\ApiResponder;
use App\Services\DispatchService;
use Illuminate\Http\Request;

class DeliveryDispatchController extends Controller
{
    public function assign(Request $request, Delivery $delivery, DispatchService $dispatchService)
    {
        $assignment = $dispatchService->assignBestDriver($delivery);

        if (! $assignment) {
            return ApiResponder::error($request, 'No available driver found.', 409, 'NO_DRIVER_AVAILABLE');
        }

        return ApiResponder::success($request, $assignment, 'Driver assigned.');
    }
}
