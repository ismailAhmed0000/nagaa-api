<?php

namespace App\Jobs;

use App\Models\WebhookDelivery;
use App\Models\WebhookDeliveryAttempt;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\Http;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Foundation\Queue\Queueable;

class DeliverWebhookJob implements ShouldQueue
{
    use Queueable;

    public int $tries = 5;

    public function __construct(public int $webhookDeliveryId) {}

    public function handle(): void
    {
        $webhookDelivery = WebhookDelivery::query()
            ->with('subscription')
            ->find($this->webhookDeliveryId);

        if (! $webhookDelivery || ! $webhookDelivery->subscription) {
            return;
        }

        $payload = json_encode($webhookDelivery->payload, JSON_UNESCAPED_SLASHES) ?: '{}';
        $signature = hash_hmac('sha256', $payload, $webhookDelivery->subscription->secret);
        $response = Http::withHeaders([
            'Content-Type' => 'application/json',
            'X-Webhook-Signature' => $signature,
            'X-Webhook-Event' => $webhookDelivery->event_name,
        ])->post($webhookDelivery->subscription->target_url, $webhookDelivery->payload);

        $webhookDelivery->attempts++;
        WebhookDeliveryAttempt::create([
            'webhook_delivery_id' => $webhookDelivery->id,
            'attempt_number' => $webhookDelivery->attempts,
            'response_code' => $response->status(),
            'response_body' => substr((string) $response->body(), 0, 5000),
            'failed_at' => $response->successful() ? null : Carbon::now(),
        ]);

        if ($response->successful()) {
            $webhookDelivery->update([
                'status' => 'delivered',
                'last_error' => null,
                'next_retry_at' => null,
                'attempts' => $webhookDelivery->attempts,
            ]);

            return;
        }

        $delaySeconds = (int) (pow(2, min($webhookDelivery->attempts, 6)) * 30);
        $webhookDelivery->update([
            'status' => 'retrying',
            'attempts' => $webhookDelivery->attempts,
            'last_error' => 'Non-success webhook response: '.$response->status(),
            'next_retry_at' => Carbon::now()->addSeconds($delaySeconds),
        ]);

        self::dispatch($webhookDelivery->id)->delay(now()->addSeconds($delaySeconds));
    }
}
