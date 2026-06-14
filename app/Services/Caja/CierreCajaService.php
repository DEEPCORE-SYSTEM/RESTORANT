<?php

namespace App\Services\Caja;

use App\Models\TurnoCaja;
use App\Services\AuditoriaService;
use App\Events\CajaCerrada;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;

class CierreCajaService
{
    public function __construct(
        private AuditoriaService $auditoriaService
    ) {}

    
    public function cerrar(TurnoCaja $turnoCaja, float $montoCierre, ?string $observaciones): void
    {
        DB::transaction(function () use ($turnoCaja, $montoCierre, $observaciones) {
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

            $this->auditoriaService->registrar(
                'cerrar_caja',
                'turnos_caja',
                $turnoCaja->id,
                "Caja cerrada con monto de {$montoCierre}. Diferencia: {$diferencia} por " . Auth::user()->name
            );

            event(new CajaCerrada($turnoCaja));
        });
    }

    
    public function obtenerResumen(TurnoCaja $turnoCaja): array
    {
        $totalVentas = $turnoCaja->pagos()->sum('monto');
        $totalGastos = $turnoCaja->gastos()->sum('monto');
        $montoEsperado = $turnoCaja->monto_apertura + $totalVentas - $totalGastos;
        
        $totalPedidos = \App\Models\Pedido::whereHas('pagos', function($query) use ($turnoCaja) {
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
}

