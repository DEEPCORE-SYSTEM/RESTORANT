<?php

namespace App\Services;

use App\Models\Pago;
use App\Models\Factura;
use App\Models\Pedido;
use App\Models\TurnoCaja;
use App\Models\Cliente;
use App\Models\DetallePedido;
use App\Models\PagoDetalle;
use App\Models\MovimientoInventario;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;

class PagoService
{
    protected $auditoriaService;
    protected $inventarioService;

    public function __construct(AuditoriaService $auditoriaService)
    {
        $this->auditoriaService = $auditoriaService;
    }

    
    public function procesarPagoSimple(Pedido $pedido, array $pagoData, ?TurnoCaja $turnoCaja): Pago
    {
        return Pago::create([
            'pedido_id' => $pedido->id,
            'cajero_id' => Auth::id(),
            'turno_caja_id' => $turnoCaja?->id,
            'metodo_pago' => $pagoData['metodo_pago'],
            'monto' => $pagoData['monto'],
            'observaciones' => $pagoData['observaciones'] ?? null,
        ]);
    }

    
    public function procesarPagosMultiples(Pedido $pedido, array $pagosData, ?TurnoCaja $turnoCaja): array
    {
        $pagosCreados = [];
        
        foreach ($pagosData as $pagoData) {
            $pagosCreados[] = $this->procesarPagoSimple($pedido, $pagoData, $turnoCaja);
        }
        
        return $pagosCreados;
    }

    
    public function procesarCuentaSeparada(
        Pedido $pedido,
        array $pagosData,
        array $detalleIds,
        array $estadoDetalles,
        ?TurnoCaja $turnoCaja
    ): array {
        $pagosCreados = [];
        $resultadoCalculo = DivisionCuentaService::calcularMontoCuentaSeparada(
            $detalleIds,
            $pedido,
            $estadoDetalles
        );
        
        $montosPendientesDetalle = $resultadoCalculo['montos_pendientes_detalle'];
        $subtotalCuenta = $resultadoCalculo['subtotal'];
        $detallesCuenta = $pedido->detalles->whereIn('id', $detalleIds);
        
        foreach ($pagosData as $pagoData) {
            $pago = Pago::create([
                'pedido_id' => $pedido->id,
                'cajero_id' => Auth::id(),
                'turno_caja_id' => $turnoCaja?->id,
                'metodo_pago' => $pagoData['metodo_pago'],
                'monto' => $pagoData['monto'],
                'observaciones' => null,
            ]);

            $totalPendienteDetalles = array_sum($montosPendientesDetalle);
            
            foreach ($detallesCuenta as $detalle) {
                if ($totalPendienteDetalles > 0) {
                    $proporcionPendiente = $montosPendientesDetalle[$detalle->id] / $totalPendienteDetalles;
                    $montoDetalle = $pagoData['monto'] * $proporcionPendiente;
                    $montoPendienteDetalle = $montosPendientesDetalle[$detalle->id];
                    $cantidadProporcional = $totalPendienteDetalles > 0 
                        ? $detalle->cantidad * ($montoPendienteDetalle / max($estadoDetalles[$detalle->id]['total'], 0.01))
                        : $detalle->cantidad;
                } else {
                    $subtotalDetalle = $detalle->subtotal - ($detalle->descuento ?? 0);
                    $proporcionDetalle = $subtotalCuenta > 0 ? $subtotalDetalle / $subtotalCuenta : 0;
                    $montoDetalle = $pagoData['monto'] * $proporcionDetalle;
                    $cantidadProporcional = $detalle->cantidad * ($pagoData['monto'] / $resultadoCalculo['monto']);
                }

                PagoDetalle::create([
                    'pago_id' => $pago->id,
                    'detalle_pedido_id' => $detalle->id,
                    'cantidad' => $cantidadProporcional,
                    'monto' => $montoDetalle,
                ]);
            }

            $pagosCreados[] = $pago;
        }
        
        return $pagosCreados;
    }

    
    public function procesarDivisionItems(Pedido $pedido, array $divisiones, ?TurnoCaja $turnoCaja): array
    {
        $pagosCreados = [];
        
        foreach ($divisiones as $division) {
            $pago = Pago::create([
                'pedido_id' => $pedido->id,
                'cajero_id' => Auth::id(),
                'turno_caja_id' => $turnoCaja?->id,
                'metodo_pago' => $division['metodo_pago'],
                'monto' => $division['monto'],
                'observaciones' => $division['observaciones'] ?? null,
            ]);

            $resultadoCalculo = DivisionCuentaService::calcularMontoDivision(
                $division['detalle_ids'],
                $pedido
            );

            $subtotalDivisión = 0;
            foreach ($division['detalle_ids'] as $detalleId) {
                $detalle = $pedido->detalles->firstWhere('id', $detalleId);
                if ($detalle) {
                    $subtotalDivisión += $detalle->subtotal;
                }
            }

            foreach ($division['detalle_ids'] as $detalleId) {
                $detalle = $pedido->detalles->firstWhere('id', $detalleId);
                if ($detalle && $subtotalDivisión > 0) {
                    $proporcionDetalle = $detalle->subtotal / $subtotalDivisión;
                    $montoDetalle = $division['monto'] * $proporcionDetalle;

                    PagoDetalle::create([
                        'pago_id' => $pago->id,
                        'detalle_pedido_id' => $detalle->id,
                        'cantidad' => $detalle->cantidad,
                        'monto' => $montoDetalle,
                    ]);
                }
            }

            $pagosCreados[] = $pago;
        }
        
        return $pagosCreados;
    }

    
    public function actualizarEstadoPedido(Pedido $pedido): void
    {

        if (!$pedido->relationLoaded('pagos')) {
            $pedido->load('pagos');
        }

        $montoPagado = $pedido->pagos->sum('monto');

        if ($montoPagado >= $pedido->total) {
            $pedido->update(['estado' => 'pagado']);
        } else {
            $pedido->update(['estado' => 'parcialmente_pagado']);
        }
    }

    
    public function obtenerEstadoPagosDetalles(Pedido $pedido): array
    {

        if (!$pedido->relationLoaded('detalles')) {
            $pedido->load('detalles');
        }
        if (!$pedido->relationLoaded('pagos')) {
            $pedido->load(['pagos.detalles']);
        } elseif (!$pedido->pagos->first() || !$pedido->pagos->first()->relationLoaded('detalles')) {
            $pedido->load(['pagos.detalles']);
        }
        
        $estadoDetalles = [];
        foreach ($pedido->detalles as $detalle) {
            $subtotalDetalle = $detalle->subtotal - ($detalle->descuento ?? 0);
            $subtotalPedido = $pedido->subtotal;
            $proporcionDetalle = $subtotalPedido > 0 ? $subtotalDetalle / $subtotalPedido : 0;
            
            $montoDetalle = $subtotalDetalle;
            if ($subtotalPedido > 0) {
                $impuestoDetalle = $pedido->impuesto * $proporcionDetalle;
                $descuentoDetalle = $pedido->descuento * $proporcionDetalle;
                $montoDetalle = $subtotalDetalle + $impuestoDetalle - $descuentoDetalle;
            }
            
            $estadoDetalles[$detalle->id] = [
                'total' => $montoDetalle,
                'pagado' => 0,
                'pendiente' => $montoDetalle,
                'completamente_pagado' => false
            ];
        }
        
        foreach ($pedido->pagos as $pago) {
            foreach ($pago->detalles as $pagoDetalle) {
                $detalleId = $pagoDetalle->detalle_pedido_id;
                if (isset($estadoDetalles[$detalleId])) {
                    $estadoDetalles[$detalleId]['pagado'] += $pagoDetalle->monto;
                    $estadoDetalles[$detalleId]['pendiente'] = 
                        max(0, $estadoDetalles[$detalleId]['total'] - $estadoDetalles[$detalleId]['pagado']);
                    
                    if ($estadoDetalles[$detalleId]['pendiente'] <= 0.01) {
                        $estadoDetalles[$detalleId]['completamente_pagado'] = true;
                    }
                }
            }
        }
        
        return $estadoDetalles;
    }
}

