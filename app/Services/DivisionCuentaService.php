<?php

namespace App\Services;

use App\Models\Pedido;
use App\Models\DetallePedido;

class DivisionCuentaService
{
    public static function calcularMontoDivision(array $detalleIds, Pedido $pedido): array
    {
        if (!$pedido->relationLoaded('detalles')) {
            $pedido->load('detalles');
        }
        
        $detallesPedido = $pedido->detalles->pluck('id')->toArray();
        foreach ($detalleIds as $detalleId) {
            if (!in_array($detalleId, $detallesPedido)) {
                throw new \InvalidArgumentException('Uno o más productos no pertenecen a este pedido');
            }
        }
        
        $subtotal = 0;
        foreach ($detalleIds as $detalleId) {
            $detalle = $pedido->detalles->firstWhere('id', $detalleId);
            if ($detalle) {
                $subtotalDetalle = $detalle->subtotal - ($detalle->descuento ?? 0);
                $subtotal += $subtotalDetalle;
            }
        }
        
        $subtotalPedido = $pedido->subtotal;
        $impuestoPedido = $pedido->impuesto;
        $descuentoPedido = $pedido->descuento;
        
        $monto = 0;
        $impuestoProporcional = 0;
        $descuentoProporcional = 0;
        $proporcionSubtotal = 0;

        if ($subtotalPedido <= 0) {
            $monto = $subtotal;
        } else {
            $proporcionSubtotal = $subtotal / $subtotalPedido;
            $impuestoProporcional = $impuestoPedido * $proporcionSubtotal;
            $descuentoProporcional = $descuentoPedido * $proporcionSubtotal;
            $monto = $subtotal + $impuestoProporcional - $descuentoProporcional;
        }
        
        if ($monto < 0) {
            $monto = 0;
        }

        return [
            'monto' => round($monto, 2),
            'subtotal' => round($subtotal, 2),
            'impuesto_proporcional' => round($impuestoProporcional, 2),
            'descuento_proporcional' => round($descuentoProporcional, 2),
            'proporcion' => round($proporcionSubtotal, 4),
        ];
    }

    public static function calcularMontoCuentaSeparada(array $detalleIds, Pedido $pedido, array $estadoDetalles = []): array
    {
        if (!$pedido->relationLoaded('detalles')) {
            $pedido->load('detalles.producto');
        } elseif (!$pedido->detalles->first() || !$pedido->detalles->first()->relationLoaded('producto')) {
            $pedido->load('detalles.producto');
        }

        $subtotalCuenta = 0;
        $montosPendientesDetalle = [];

        foreach ($detalleIds as $detalleId) {
            $detalle = $pedido->detalles->firstWhere('id', $detalleId);
            if ($detalle) {
                $montoPendienteDetalle = $estadoDetalles[$detalleId]['pendiente'] ?? 0;
                
                $subtotalDetalle = $detalle->subtotal - ($detalle->descuento ?? 0);
                $subtotalPedido = $pedido->subtotal;
                
                if (isset($estadoDetalles[$detalleId]) && $estadoDetalles[$detalleId]['pagado'] > 0) {
                    $montoTotalDetalle = $estadoDetalles[$detalleId]['total'];
                    $subtotalPendiente = $montoPendienteDetalle * ($subtotalDetalle / max($montoTotalDetalle, 0.01));
                } else {
                    $subtotalPendiente = $subtotalDetalle;
                }

                $subtotalCuenta += $subtotalPendiente;
                $montosPendientesDetalle[$detalleId] = $montoPendienteDetalle;
            }
        }
        
        $montoCuenta = array_sum($montosPendientesDetalle);
        
        if ($montoCuenta == 0) {
            $subtotalPedido = $pedido->subtotal;
            $impuestoPedido = $pedido->impuesto;
            $descuentoPedido = $pedido->descuento;

            $proporcionSubtotal = $subtotalPedido > 0 ? $subtotalCuenta / $subtotalPedido : 0;
            $impuestoProporcional = $impuestoPedido * $proporcionSubtotal;
            $descuentoProporcional = $descuentoPedido * $proporcionSubtotal;
            $montoCuenta = $subtotalCuenta + $impuestoProporcional - $descuentoProporcional;
        } else {
            $subtotalPedido = $pedido->subtotal;
            $proporcionSubtotal = $subtotalPedido > 0 ? $subtotalCuenta / $subtotalPedido : 0;
            $impuestoProporcional = $pedido->impuesto * $proporcionSubtotal;
            $descuentoProporcional = $pedido->descuento * $proporcionSubtotal;
        }

        return [
            'monto' => round($montoCuenta, 2),
            'subtotal' => round($subtotalCuenta, 2),
            'impuesto_proporcional' => round($impuestoProporcional, 2),
            'descuento_proporcional' => round($descuentoProporcional, 2),
            'montos_pendientes_detalle' => $montosPendientesDetalle,
        ];
    }

    public static function validarDivisionItems(array $divisiones, Pedido $pedido): array
    {
        $errors = [];
        $totalDividido = 0;
        $detallesUsados = [];
        
        if (!$pedido->relationLoaded('detalles')) {
            $pedido->load('detalles.producto');
        } elseif ($pedido->detalles->first() && !$pedido->detalles->first()->relationLoaded('producto')) {
            $pedido->load('detalles.producto');
        }
        
        foreach ($divisiones as $index => $division) {
            if (!isset($division['detalle_ids']) || !is_array($division['detalle_ids']) || empty($division['detalle_ids'])) {
                $errors[] = "La división #" . ($index + 1) . " no tiene productos seleccionados";
                continue;
            }
            
            foreach ($division['detalle_ids'] as $detalleId) {
                if (in_array($detalleId, $detallesUsados)) {
                    $detalle = $pedido->detalles->firstWhere('id', $detalleId);
                    $nombreProducto = $detalle ? $detalle->producto->nombre : "Producto #{$detalleId}";
                    $errors[] = "El producto '{$nombreProducto}' está en múltiples divisiones";
                } else {
                    $detallesUsados[] = $detalleId;
                }
            }
            
            if (isset($division['detalle_ids'])) {
                try {
                    $resultado = self::calcularMontoDivision($division['detalle_ids'], $pedido);
                    $totalDividido += $resultado['monto'];
                } catch (\Exception $e) {
                    $errors[] = "Error en división #" . ($index + 1) . ": " . $e->getMessage();
                }
            }
        }
        
        $detallesPedido = $pedido->detalles->pluck('id')->toArray();
        sort($detallesPedido);
        sort($detallesUsados);

        if ($detallesPedido !== $detallesUsados) {
            $detallesFaltantes = array_diff($detallesPedido, $detallesUsados);
            $detallesFaltantesNombres = $pedido->detalles->whereIn('id', $detallesFaltantes)
                ->pluck('producto.nombre')
                ->toArray();
            
            if (!empty($detallesFaltantesNombres)) {
                $errors[] = "Debe incluir todos los ítems del pedido. Productos faltantes: " . implode(', ', $detallesFaltantesNombres);
            } else {
                $errors[] = "Debe incluir todos los ítems del pedido";
            }
        }
        
        $totalPedido = $pedido->total;
        $diferencia = abs($totalDividido - $totalPedido);
        if ($diferencia > 0.01) {
            $errors[] = "La suma de las divisiones ($" . number_format($totalDividido, 2) . ") debe ser igual al total del pedido ($" . number_format($totalPedido, 2) . "). Diferencia: $" . number_format($diferencia, 2);
        }

        return [
            'valid' => empty($errors),
            'errors' => $errors,
            'total_dividido' => $totalDividido,
            'total_pedido' => $pedido->total,
            'diferencia' => $diferencia,
        ];
    }

    public static function calcularCambio(float $montoAPagar, float $montoRecibido): array
    {
        $cambio = $montoRecibido - $montoAPagar;
        
        if ($cambio > 0.01) {
            return [
                'cambio' => round($cambio, 2),
                'estado' => 'excedente',
                'mensaje' => "Cambio: $" . number_format($cambio, 2),
            ];
        } elseif ($cambio < -0.01) {
            return [
                'cambio' => round(abs($cambio), 2),
                'estado' => 'faltante',
                'mensaje' => "Falta: $" . number_format(abs($cambio), 2),
            ];
        } else {
            return [
                'cambio' => 0,
                'estado' => 'completo',
                'mensaje' => "Completo",
            ];
        }
    }

    public static function calcularTotalesPagos(array $pagos, float $montoPagado, float $totalPedido): array
    {
        $totalNuevosPagos = 0;
        foreach ($pagos as $pago) {
            $monto = floatval($pago['monto'] ?? 0);
            $totalNuevosPagos += $monto;
        }

        $totalPagado = $montoPagado + $totalNuevosPagos;
        $pendiente = max(0, $totalPedido - $totalPagado);
        $excede = $totalPagado > $totalPedido;

        return [
            'total_nuevos_pagos' => round($totalNuevosPagos, 2),
            'total_pagado' => round($totalPagado, 2),
            'pendiente' => round($pendiente, 2),
            'excede' => $excede,
            'valido' => !$excede && $totalNuevosPagos > 0,
        ];
    }
}
