<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class WebhookDeliveryAttempt extends Model
{
    use HasFactory;

    protected $fillable = [
        'webhook_delivery_id',
        'attempt_number',
        'response_code',
        'response_body',
        'failed_at',
    ];

    protected $casts = [
        'failed_at' => 'datetime',
    ];

    public function webhookDelivery(): BelongsTo
    {
        return $this->belongsTo(WebhookDelivery::class);
    }
}
