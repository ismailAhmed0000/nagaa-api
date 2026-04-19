<?php

namespace App\Services;

use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

class ApiResponder
{
    public static function success(Request $request, mixed $data = null, string $message = 'OK', int $status = 200): JsonResponse
    {
        return response()->json([
            'success' => true,
            'message' => $message,
            'request_id' => $request->attributes->get('request_id'),
            'data' => $data,
        ], $status);
    }

    public static function error(Request $request, string $message, int $status = 422, ?string $errorCode = null): JsonResponse
    {
        return response()->json([
            'success' => false,
            'message' => $message,
            'error_code' => $errorCode,
            'request_id' => $request->attributes->get('request_id'),
        ], $status);
    }
}
