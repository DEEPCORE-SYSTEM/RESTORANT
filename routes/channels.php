<?php

use App\Models\User;
use Illuminate\Support\Facades\Broadcast;

Broadcast::channel('caja.notificaciones', function (User $user): bool {
    return (bool) $user->activo
        && ($user->can('ver caja') || $user->can('procesar pagos'));
});

Broadcast::channel('mesas.actualizaciones', function (User $user): bool {
    return (bool) $user->activo
        && ($user->can('ver mesas') || $user->can('ver mesas admin') || $user->can('ver caja'));
});

Broadcast::channel('cocina.comandas', function (User $user): bool {
    return (bool) $user->activo && $user->can('ver cocina');
});

Broadcast::channel('barra.comandas', function (User $user): bool {
    return (bool) $user->activo && $user->can('ver barra');
});
