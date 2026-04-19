<?php

namespace App\Http\Middleware;

use App\Models\IntegrationClient;
use Closure;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Hash;
use Symfony\Component\HttpFoundation\Response;

class AuthenticateIntegrationClient
{
    public function handle(Request $request, Closure $next): Response
    {
        $keyId = $request->header('X-Client-Key');
        $secret = $request->header('X-Client-Secret');

        if (! $keyId || ! $secret) {
            return response()->json([
                'success' => false,
                'message' => 'Missing integration credentials.',
                'request_id' => $request->attributes->get('request_id'),
            ], Response::HTTP_UNAUTHORIZED);
        }

        $client = IntegrationClient::query()
            ->where('key_id', $keyId)
            ->where('is_active', true)
            ->first();

        if (! $client || ! Hash::check($secret, $client->secret_hash)) {
            return response()->json([
                'success' => false,
                'message' => 'Invalid integration credentials.',
                'request_id' => $request->attributes->get('request_id'),
            ], Response::HTTP_UNAUTHORIZED);
        }

        $request->attributes->set('integration_client', $client);

        return $next($request);
    }
}
