<?php

namespace App\Http\Middleware;

use Closure;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

class CheckRole
{
    
    public function handle(Request $request, Closure $next, ...$roles): Response
    {
        if (!auth()->check()) {
            return redirect()->route('login');
        }

        $user = auth()->user();

        if (!$user->role) {
            abort(403, 'Usuario sin rol asignado');
        }

        if (!in_array($user->role->nombre, $roles)) {
            abort(403, 'No tiene permisos para acceder a esta sección');
        }

        return $next($request);
    }
}
