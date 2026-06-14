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

        if (!$pedido->relationLoaded('detalles')) {
            $pedido->load('detalles.producto');
        } elseif (!$pedido->detalles->first() || !$pedido->detalles->first()->relationLoaded('producto')) {
            $pedido->load('detalles.producto');
        }

        foreach ($pedido->detalles as $detalle) {
            $producto = $detalle->producto;

            if (!$producto->requiereControlDeStockEnVenta()) {
                continue;
            }

            DB::transaction(function () use ($producto, $detalle, $pedido) {
                $inventario = Inventario::where('producto_id', $producto->id)
                    ->lockForUpdate()
                    ->first();

                if (!$inventario) {
                    return;
                }

                if ($inventario->stock_actual < $detalle->cantidad) {
                    Log::warning('Stock insuficiente al descontar por venta', [
                        'producto_id' => $producto->id,
                        'stock_actual' => $inventario->stock_actual,
                        'cantidad_solicitada' => $detalle->cantidad,
                        'pedido_id' => $pedido->id,
                    ]);
                }

                $inventario->decrement('stock_actual', $detalle->cantidad);

                MovimientoInventario::create([
                    'producto_id' => $producto->id,
                    'user_id' => Auth::id(),
                    'tipo' => 'salida',
                    'cantidad' => $detalle->cantidad,
                    'motivo' => 'venta',
                    'pedido_id' => $pedido->id,
                ]);
            });
        }
    }
}
