<?php

namespace App\Http\Middleware;

use App\Models\IdempotencyKey;
use Closure;
use Illuminate\Http\Request;
use Illuminate\Support\Str;
use Symfony\Component\HttpFoundation\Response;

class EnsureIdempotencyKey
{
    public function handle(Request $request, Closure $next): Response
    {
        if (! in_array($request->method(), ['POST', 'PUT', 'PATCH'], true)) {
            return $next($request);
        }

        $idempotencyKey = $request->header('Idempotency-Key');
        if (! $idempotencyKey) {
            return response()->json([
                'success' => false,
                'message' => 'Idempotency-Key header is required.',
                'request_id' => $request->attributes->get('request_id'),
            ], Response::HTTP_UNPROCESSABLE_ENTITY);
        }

        $client = $request->attributes->get('integration_client');
        $fingerprint = hash('sha256', implode('|', [
            $request->method(),
            $request->path(),
            $idempotencyKey,
            (string) optional($client)->id,
        ]));

        $existing = IdempotencyKey::query()->where('request_fingerprint', $fingerprint)->first();
        if ($existing && $existing->response_status_code) {
            return response()->json(
                json_decode($existing->response_body ?? '{}', true),
                (int) $existing->response_status_code
            );
        }

        $record = $existing ?: IdempotencyKey::create([
            'idempotency_key' => Str::limit($idempotencyKey, 128, ''),
            'request_fingerprint' => $fingerprint,
            'integration_client_id' => optional($client)->id,
            'request_method' => $request->method(),
            'request_path' => '/'.$request->path(),
        ]);

        /** @var Response $response */
        $response = $next($request);

        $record->update([
            'response_status_code' => $response->getStatusCode(),
            'response_body' => $response->getContent(),
        ]);

        return $response;
    }
}
