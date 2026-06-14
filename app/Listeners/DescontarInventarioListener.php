<?php

namespace App\Listeners;

use App\Events\PagoCompletado;
use App\Models\MovimientoInventario;
use App\Services\InventarioService;
use Illuminate\Support\Facades\Auth;

class DescontarInventarioListener
{
    public function __construct(
        private InventarioService $inventarioService
    ) {}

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
            
            $inventario = \App\Models\Inventario::where('producto_id', $producto->id)->first();
            if ($inventario) {
                $stockAnterior = $inventario->stock_actual;
                $nuevoStock = max(0, $stockAnterior - $detalle->cantidad);
                $inventario->update(['stock_actual' => $nuevoStock]);
                MovimientoInventario::create([
                    'producto_id' => $producto->id,
                    'user_id' => Auth::id(),
                    'tipo' => 'salida',
                    'cantidad' => $detalle->cantidad,
                    'motivo' => 'venta',
                    'pedido_id' => $pedido->id,
                ]);
            }
        }
    }
}
