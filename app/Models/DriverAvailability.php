<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class DriverAvailability extends Model
{
    use HasFactory;

    protected $fillable = [
        'driver_id',
        'is_available',
        'last_available_at',
    ];

    protected $casts = [
        'is_available' => 'bool',
        'last_available_at' => 'datetime',
    ];

    public function driver(): BelongsTo
    {
        return $this->belongsTo(Driver::class);
    }
}
