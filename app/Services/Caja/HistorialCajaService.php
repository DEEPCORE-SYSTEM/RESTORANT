<?php

namespace App\Services\Caja;

use App\Models\TurnoCaja;
use App\Models\Pedido;
use Illuminate\Support\Facades\DB;

class HistorialCajaService
{
    
    public function obtenerHistorial(array $filtros = []): \Illuminate\Contracts\Pagination\LengthAwarePaginator
    {
        $query = TurnoCaja::with('cajero', 'pagos');

        if (isset($filtros['fecha_inicio'])) {
            $query->whereDate('fecha_apertura', '>=', $filtros['fecha_inicio']);
        }
        if (isset($filtros['fecha_fin'])) {
            $query->whereDate('fecha_apertura', '<=', $filtros['fecha_fin']);
        }
        if (isset($filtros['estado'])) {
            $query->where('estado', $filtros['estado']);
        }
        if (isset($filtros['cajero_id'])) {
            $query->where('cajero_id', $filtros['cajero_id']);
        }

        $turnos = $query->orderBy('fecha_apertura', 'desc')
            ->paginate($filtros['per_page'] ?? 20);

        $this->cargarEstadisticas($turnos);

        return $turnos;
    }

    
    private function cargarEstadisticas($turnos): void
    {
        $turnoIds = $turnos->pluck('id');
        
        if ($turnoIds->isEmpty()) {
            return;
        }

        $totalPedidosPorTurno = DB::table('pagos')
            ->join('pedidos', 'pagos.pedido_id', '=', 'pedidos.id')
            ->whereIn('pagos.turno_caja_id', $turnoIds)
            ->where('pedidos.estado', 'pagado')
            ->selectRaw('pagos.turno_caja_id, COUNT(DISTINCT pedidos.id) as total')
            ->groupBy('pagos.turno_caja_id')
            ->pluck('total', 'turno_caja_id');
        
        foreach ($turnos as $turno) {
            $turno->total_ventas = $turno->pagos->sum('monto');
            $turno->total_pedidos = $totalPedidosPorTurno->get($turno->id, 0);
        }
    }

    
    public function obtenerDetalleTurno(TurnoCaja $turnoCaja): array
    {
        $turnoCaja->load('cajero', 'pagos.pedido.mesa', 'pagos.pedido.usuario', 'pagos.pedido.cliente');

        $pedidos = Pedido::with(['mesa', 'usuario', 'cliente', 'detalles.producto', 'pagos' => function($query) use ($turnoCaja) {
            $query->where('turno_caja_id', $turnoCaja->id);
        }])
            ->where('estado', 'pagado')
            ->whereHas('pagos', function($query) use ($turnoCaja) {
                $query->where('turno_caja_id', $turnoCaja->id);
            })
            ->orderBy('created_at', 'desc')
            ->get();

        foreach ($pedidos as $pedido) {
            $pedido->pago_turno = $pedido->pagos->where('turno_caja_id', $turnoCaja->id)->first();
        }

        $totalVentas = round((float) $turnoCaja->pagos()->sum('monto'), 2);
        $totalGastos = round((float) $turnoCaja->gastos()->sum('monto'), 2);
        $totalPedidos = $pedidos->count();
        $montoEsperado = $turnoCaja->monto_esperado !== null
            ? (float) $turnoCaja->monto_esperado
            : $turnoCaja->calcularEfectivoEsperado();

        $ventasPorMetodo = $turnoCaja->pagos()
            ->selectRaw('metodo_pago, sum(monto) as total')
            ->groupBy('metodo_pago')
            ->get();

        return [
            'turnoCaja' => $turnoCaja,
            'pedidos' => $pedidos,
            'totalVentas' => $totalVentas,
            'totalGastos' => $totalGastos,
            'totalPedidos' => $totalPedidos,
            'montoEsperado' => $montoEsperado,
            'ventasPorMetodo' => $ventasPorMetodo,
        ];
    }
}

