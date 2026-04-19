<?php

use App\Http\Controllers\Api\Driver\DriverLocationController;
use App\Http\Controllers\Api\External\DeliveryController as ExternalDeliveryController;
use App\Http\Controllers\Api\Internal\DeliveryDispatchController;
use App\Http\Controllers\Api\Internal\DeliveryStatusController;
use App\Http\Controllers\Api\Internal\EventStreamController;
use Illuminate\Support\Facades\Route;

Route::prefix('v1')->group(function (): void {
    Route::get('/health', static function () {
        return response()->json([
            'success' => true,
            'message' => 'API is healthy.',
        ]);
    });

    Route::prefix('external')
        ->middleware(['throttle:external-api', 'integration.client', 'idempotency'])
        ->group(function (): void {
            Route::post('/deliveries', [ExternalDeliveryController::class, 'store']);
            Route::get('/deliveries/{delivery}', [ExternalDeliveryController::class, 'show']);
            Route::get('/deliveries/external-ref/{externalRefId}', [ExternalDeliveryController::class, 'showByExternalRef']);
        });

    Route::prefix('internal')
        ->middleware(['auth:sanctum'])
        ->group(function (): void {
            Route::post('/deliveries/{delivery}/assign', [DeliveryDispatchController::class, 'assign']);
            Route::post('/deliveries/{delivery}/status', [DeliveryStatusController::class, 'update']);
            Route::get('/events/stream', [EventStreamController::class, 'index']);
        });

    Route::post('/drivers/{driver}/location', [DriverLocationController::class, 'update'])
        ->middleware(['auth:sanctum']);
});
