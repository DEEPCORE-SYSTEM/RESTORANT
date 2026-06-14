<?php

namespace App\Http\Middleware;

use App\Models\TurnoCaja;
use Closure;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

class EnsureCajaCerrada
{
    
    public function handle(Request $request, Closure $next): Response
    {
        $turnoCaja = TurnoCaja::getTurnoAbierto();

        if ($turnoCaja) {
            if ($request->expectsJson() || $request->ajax()) {
                return response()->json([
                    'success' => false,
                    'error' => 'Ya hay una caja abierta'
                ], 400);
            }

            return back()->withErrors(['error' => 'Ya hay una caja abierta']);
        }

        return $next($request);
    }
}

