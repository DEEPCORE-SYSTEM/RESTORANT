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
                    'error' => 'Caja cerrada'
                ], 400);
            }

            return redirect()->route('caja.abrir-vista')
                ->withErrors(['error' => 'Caja cerrada']);
        }

        // Validar que el turno abierto pertenezca al usuario actual
        if ($turnoCaja->cajero_id && $turnoCaja->cajero_id !== auth()->id()) {
            if ($request->expectsJson() || $request->ajax()) {
                return response()->json([
                    'success' => false,
                    'error' => 'No puedes acceder a un turno de caja abierto por otro usuario'
                ], 403);
            }

            return redirect()->route('caja.abrir-vista')
                ->withErrors(['error' => 'No puedes acceder a un turno de caja abierto por otro usuario']);
        }

        $request->attributes->set('turnoCaja', $turnoCaja);

        return $next($request);
    }
}

