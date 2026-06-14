<?php

namespace App\Services;

use App\Models\Pedido;

class PedidoFormatoService
{

    public function formatearDatosPago(Pedido $pedido, array $estadoDetalles): array
    {
        $montoPagado = $pedido->pagos->sum('monto');
        $montoPendiente = $pedido->total - $montoPagado;

        $totalesFormateados = [
            'subtotal' => number_format($pedido->subtotal, 2),
            'impuesto' => number_format($pedido->impuesto, 2),
            'descuento' => number_format($pedido->descuento, 2),
            'total' => number_format($pedido->total, 2),
            'pagado' => number_format($montoPagado, 2),
            'pendiente' => number_format($montoPendiente, 2),
        ];

        $detallesFormateados = $pedido->detalles->map(function ($detalle) use ($estadoDetalles) {
            $estado = $estadoDetalles[$detalle->id] ?? [
                'total' => 0,
                'pagado' => 0,
                'pendiente' => 0,
                'completamente_pagado' => false
            ];

            return [
                'id' => $detalle->id,
                'nombre' => $detalle->producto->nombre,
                'cantidad' => (float) $detalle->cantidad,
                'precio_unitario' => number_format($detalle->precio_unitario, 2),
                'precio_unitario_raw' => (float) $detalle->precio_unitario,
                'subtotal' => number_format($detalle->subtotal, 2),
                'subtotal_raw' => (float) $detalle->subtotal,
                'descuento' => number_format($detalle->descuento ?? 0, 2),
                'descuento_raw' => (float) ($detalle->descuento ?? 0),
                'subtotal_con_descuento' => number_format($detalle->subtotal - ($detalle->descuento ?? 0), 2),
                'observaciones' => $detalle->observaciones,
                'estado_pago' => [
                    'total' => number_format($estado['total'], 2),
                    'pagado' => number_format($estado['pagado'], 2),
                    'pendiente' => number_format($estado['pendiente'], 2),
                    'completamente_pagado' => $estado['completamente_pagado'],
                ],
            ];
        });

        $infoPedido = [
            'mesa_numero' => $pedido->mesa?->numero ?? null,
            'es_para_llevar' => !$pedido->mesa,
            'mesero_nombre' => $pedido->usuario->name,
            'fecha' => $pedido->created_at->format('d/m/Y H:i'),
            'tipo_documento' => $pedido->tipo_documento ?? 'boleta',
            'cliente_id' => $pedido->cliente_id,
        ];

        $estadoPago = [
            'tiene_pendiente' => $montoPendiente > 0,
            'clase_alerta' => $montoPendiente > 0 ? 'warning' : 'success',
            'icono' => $montoPendiente > 0 ? 'exclamation-triangle' : 'check-circle',
        ];

        $pedidoDetallesData = $pedido->detalles->map(function ($detalle) {
            return [
                'id' => $detalle->id,
                'nombre' => $detalle->producto->nombre,
                'cantidad' => (float) $detalle->cantidad,
                'precio_unitario' => (float) $detalle->precio_unitario,
                'subtotal' => (float) $detalle->subtotal,
                'descuento' => (float) ($detalle->descuento ?? 0),
            ];
        })->toArray();

        return [
            'montoPagado' => $montoPagado,
            'montoPendiente' => $montoPendiente,
            'totalesFormateados' => $totalesFormateados,
            'detallesFormateados' => $detallesFormateados,
            'infoPedido' => $infoPedido,
            'estadoPago' => $estadoPago,
            'pedidoDetallesData' => $pedidoDetallesData,
        ];
    }
}
