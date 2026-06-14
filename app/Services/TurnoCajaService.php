<?php

namespace App\Services;

use App\Models\TurnoCaja;
use App\Models\Pedido;
use Illuminate\Support\Facades\Auth;

class TurnoCajaService
{
    
    public function obtenerResumenCerrar(TurnoCaja $turnoCaja): array
    {
        $totalVentas = $turnoCaja->pagos()->sum('monto');
        $totalGastos = $turnoCaja->gastos()->sum('monto');
        $montoEsperado = $turnoCaja->monto_apertura + $totalVentas - $totalGastos;
        $totalPedidos = Pedido::whereHas('pagos', function($query) use ($turnoCaja) {
            $query->where('turno_caja_id', $turnoCaja->id);
        })->where('estado', 'pagado')->count();

        $ventasPorMetodo = $turnoCaja->pagos()
            ->selectRaw('metodo_pago, sum(monto) as total')
            ->groupBy('metodo_pago')
            ->get()
            ->map(function($venta) {
                return [
                    'metodo_pago' => $venta->metodo_pago,
                    'total' => (float) $venta->total
                ];
            });

        $gastos = $turnoCaja->gastos()
            ->with('usuario')
            ->orderBy('fecha', 'desc')
            ->orderBy('created_at', 'desc')
            ->get()
            ->map(function($gasto) {
                return [
                    'fecha' => $gasto->fecha->format('d/m/Y'),
                    'descripcion' => $gasto->descripcion,
                    'categoria' => $gasto->categoria,
                    'monto' => (float) $gasto->monto,
                    'observaciones' => $gasto->observaciones,
                    'usuario' => $gasto->usuario ? [
                        'name' => $gasto->usuario->name
                    ] : null
                ];
            });

        return [
            'monto_apertura' => (float) $turnoCaja->monto_apertura,
            'total_ventas' => (float) $totalVentas,
            'total_gastos' => (float) $totalGastos,
            'monto_esperado' => (float) $montoEsperado,
            'total_pedidos' => $totalPedidos,
            'ventas_por_metodo' => $ventasPorMetodo,
            'gastos' => $gastos,
            'fecha_apertura' => $turnoCaja->fecha_apertura->format('d/m/Y H:i:s')
        ];
    }

    
    public function cerrarTurno(TurnoCaja $turnoCaja, float $montoCierre, ?string $observaciones): void
    {
        $totalVentas = $turnoCaja->pagos()->sum('monto');
        $totalGastos = $turnoCaja->gastos()->sum('monto');
        $montoEsperado = $turnoCaja->monto_apertura + $totalVentas - $totalGastos;
        $diferencia = $montoCierre - $montoEsperado;

        $turnoCaja->update([
            'monto_cierre' => $montoCierre,
            'monto_esperado' => $montoEsperado,
            'diferencia' => $diferencia,
            'observaciones_cierre' => $observaciones,
            'estado' => 'cerrada',
            'fecha_cierre' => now(),
        ]);
    }

    
    public function procesarBilletesApertura(array $billetesData): ?array
    {
        if (empty($billetesData) || !is_array($billetesData)) {
            return null;
        }

        $billetes = [];
        
        foreach ($billetesData as $denominacion => $cantidad) {
            if (is_array($cantidad)) {
                continue;
            }
            
            if (is_numeric($cantidad) && $cantidad > 0) {
                $billetes[$denominacion] = (int) $cantidad;
            }
        }
        
        if (isset($billetesData['monedas']) && is_array($billetesData['monedas'])) {
            $monedas = [];
            foreach ($billetesData['monedas'] as $denominacion => $cantidad) {
                if (is_numeric($cantidad) && $cantidad > 0) {
                    $monedas[$denominacion] = (int) $cantidad;
                }
            }
            if (!empty($monedas)) {
                $billetes['monedas'] = $monedas;
            }
        }
        
        return !empty($billetes) ? $billetes : null;
    }
}

