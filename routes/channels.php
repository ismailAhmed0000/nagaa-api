<?php

use Illuminate\Support\Facades\Broadcast;

Broadcast::channel('App.Models.User.{id}', function ($user, $id) {
    return (int) $user->id === (int) $id;
});

Broadcast::channel('deliveries.{deliveryId}', function ($user, int $deliveryId) {
    return ! is_null($user);
});

Broadcast::channel('internal.events', function ($user) {
    return ! is_null($user);
});

Broadcast::channel('drivers.global', function ($user) {
    return [
        'id' => $user->id,
        'name' => $user->name,
    ];
});
