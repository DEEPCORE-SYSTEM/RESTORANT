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
                    'error' => __('caja.cash_already_open')
                ], 400);
            }

            return back()->withErrors(['error' => __('caja.cash_already_open')]);
        }

        return $next($request);
    }
}

