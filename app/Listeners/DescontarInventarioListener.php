<?php

namespace App\Listeners;

use App\Events\PagoCompletado;
use App\Models\Inventario;
use App\Models\MovimientoInventario;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Log;

class DescontarInventarioListener
{
    public function __construct() {}

    public function handle(PagoCompletado $event): void
    {
        $pedido = $event->pedido;

        DB::transaction(function () use ($pedido) {
            $lockedPedido = \App\Models\Pedido::whereKey($pedido->id)->lockForUpdate()->first();
            if (! $lockedPedido) {
                return;
            }

            // Idempotencia: evitar doble descuento si el evento PagoCompletado llegara a repetirse.
            $yaDescontado = MovimientoInventario::where('pedido_id', $lockedPedido->id)
                ->where('tipo', 'salida')
                ->where('motivo', 'venta')
                ->exists();

            if ($yaDescontado) {
                return;
            }

            $lockedPedido->load('detalles.producto');

            // Agrupar y ordenar por producto_id ascendente para prevenir deadlocks entre pedidos simultáneos.
            $cantidadesPorProducto = [];
            foreach ($lockedPedido->detalles as $detalle) {
                $producto = $detalle->producto;
                if (! $producto || ! $producto->requiereControlDeStockEnVenta()) {
                    continue;
                }
                $cantidadesPorProducto[$producto->id] = ($cantidadesPorProducto[$producto->id] ?? 0) + (float) $detalle->cantidad;
            }

            ksort($cantidadesPorProducto);

            foreach ($cantidadesPorProducto as $productoId => $cantidad) {
                $inventario = Inventario::where('producto_id', $productoId)
                    ->lockForUpdate()
                    ->first();

                if (! $inventario) {
                    continue;
                }

                if ($inventario->stock_actual < $cantidad) {
                    Log::warning('Stock insuficiente al descontar por venta', [
                        'producto_id' => $productoId,
                        'stock_actual' => $inventario->stock_actual,
                        'cantidad_solicitada' => $cantidad,
                        'pedido_id' => $lockedPedido->id,
                    ]);
                }

                $inventario->decrement('stock_actual', $cantidad);

                MovimientoInventario::create([
                    'producto_id' => $productoId,
                    'user_id' => Auth::id(),
                    'tipo' => 'salida',
                    'cantidad' => $cantidad,
                    'motivo' => 'venta',
                    'pedido_id' => $lockedPedido->id,
                ]);
            }
        }, 3);
    }
}
