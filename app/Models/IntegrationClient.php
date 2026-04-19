<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;

class IntegrationClient extends Model
{
    use HasFactory;

    protected $fillable = [
        'name',
        'key_id',
        'secret_hash',
        'status',
        'scopes',
        'rate_limit_per_minute',
        'webhook_secret',
        'is_active',
    ];

    protected $casts = [
        'scopes' => 'array',
        'is_active' => 'bool',
    ];

    public function deliveries(): HasMany
    {
        return $this->hasMany(Delivery::class);
    }
}
