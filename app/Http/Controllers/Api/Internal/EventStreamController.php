<?php

namespace App\Http\Controllers\Api\Internal;

use App\Http\Controllers\Controller;
use App\Models\DeliveryStatusEvent;
use App\Services\ApiResponder;
use Illuminate\Http\Request;

class EventStreamController extends Controller
{
    public function index(Request $request)
    {
        $events = DeliveryStatusEvent::query()
            ->latest('id')
            ->paginate((int) $request->query('limit', 50));

        return ApiResponder::success($request, $events, 'Event stream snapshot.');
    }
}
