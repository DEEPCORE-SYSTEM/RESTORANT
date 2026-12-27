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
            // Bloqueo exclusivo: espera pagos en curso (sharedLock) y evita doble cierre.
            $locked = TurnoCaja::whereKey($turnoCaja->id)->lockForUpdate()->firstOrFail();

            if ($locked->estado !== 'abierta') {
                throw new \RuntimeException('La caja ya se encuentra cerrada.');
            }

            $montoEsperado = $locked->calcularEfectivoEsperado();
            $diferencia = round($montoCierre - $montoEsperado, 2);

            $locked->update([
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
                $locked->id,
                "Caja cerrada con monto de {$montoCierre}. Efectivo esperado: {$montoEsperado}. Diferencia: {$diferencia} por " . Auth::user()->name
            );

            $cerrado = $locked->fresh();
            DB::afterCommit(fn () => event(new CajaCerrada($cerrado)));
        }, 3);

        $turnoCaja->refresh();
    }


    public function obtenerResumen(TurnoCaja $turnoCaja): array
    {
        $totalVentas = round((float) $turnoCaja->pagos()->sum('monto'), 2);
        $totalVentasEfectivo = round((float) $turnoCaja->pagos()->where('metodo_pago', 'efectivo')->sum('monto'), 2);
        $totalVentasDigital = round($totalVentas - $totalVentasEfectivo, 2);
        $totalGastos = round((float) $turnoCaja->gastos()->sum('monto'), 2);
        $montoEsperado = $turnoCaja->calcularEfectivoEsperado();

        $totalPedidos = \App\Models\Pedido::whereHas('pagos', function ($query) use ($turnoCaja) {
            $query->where('turno_caja_id', $turnoCaja->id);
        })->where('estado', 'pagado')->count();

        $ventasPorMetodo = $turnoCaja->pagos()
            ->selectRaw('metodo_pago, sum(monto) as total')
            ->groupBy('metodo_pago')
            ->get()
            ->map(function ($venta) {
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
            ->map(function ($gasto) {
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
            'total_ventas' => $totalVentas,
            'total_ventas_efectivo' => $totalVentasEfectivo,
            'total_ventas_digital' => $totalVentasDigital,
            'total_gastos' => $totalGastos,
            'monto_esperado' => $montoEsperado,
            'total_pedidos' => $totalPedidos,
            'ventas_por_metodo' => $ventasPorMetodo,
            'gastos' => $gastos,
            'fecha_apertura' => $turnoCaja->fecha_apertura->format('d/m/Y H:i:s')
        ];
    }
}

