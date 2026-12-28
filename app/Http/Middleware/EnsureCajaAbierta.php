<?php

namespace App\Http\Middleware;

use App\Models\TurnoCaja;
use Closure;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

class EnsureCajaAbierta
{
    
    public function handle(Request $request, Closure $next): Response
    {
        $turnoCaja = TurnoCaja::getTurnoAbierto();

        if (!$turnoCaja) {
            if ($request->expectsJson() || $request->ajax()) {
                return response()->json([
                    'success' => false,
                    'error' => __('caja.cash_closed')
                ], 400);
            }

            return redirect()->route('caja.abrir-vista')
                ->withErrors(['error' => __('caja.cash_closed')]);
        }

        // Validar que el turno abierto pertenezca al usuario actual
        if ($turnoCaja->cajero_id && $turnoCaja->cajero_id !== auth()->id()) {
            if ($request->expectsJson() || $request->ajax()) {
                return response()->json([
                    'success' => false,
                    'error' => __('caja.cannot_access_other_user_shift')
                ], 403);
            }

            return redirect()->route('caja.abrir-vista')
                ->withErrors(['error' => __('caja.cannot_access_other_user_shift')]);
        }

        $request->attributes->set('turnoCaja', $turnoCaja);

        return $next($request);
    }
}

