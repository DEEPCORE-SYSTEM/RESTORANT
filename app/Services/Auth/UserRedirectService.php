<?php

namespace App\Services\Auth;

use App\Models\User;
use Illuminate\Support\Facades\Log;

class UserRedirectService
{
    
    private const ROLE_ROUTE_MAP = [
        'cocina' => 'cocina.index',
        'cajero' => 'caja.index',
        'mesero' => 'mesas.index',
        'administrador' => 'mesas.index',
        'supervisor' => 'mesas.index',
    ];

    
    private const DEFAULT_ROUTE = 'mesas.index';

    
    public function getRedirectRouteForUser(User $user): string
    {
        foreach (self::ROLE_ROUTE_MAP as $role => $route) {
            if ($user->hasRole($role)) {
                return $route;
            }
        }

        Log::warning("Usuario sin rol mapeado redirigido a ruta por defecto", [
            'user_id' => $user->id,
            'user_email' => $user->email,
            'roles' => $user->getRoleNames()->toArray(),
        ]);

        return self::DEFAULT_ROUTE;
    }

    
    public function isUserActive(User $user): bool
    {
        return $user->activo === true;
    }
}

