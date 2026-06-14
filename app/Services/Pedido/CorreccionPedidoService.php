<?php

namespace App\Services\Pedido;

use App\Models\Pedido;
use App\Models\DetallePedido;
use App\Models\Producto;
use App\Services\PedidoService;
use App\Services\InventarioService;
use App\Services\AuditoriaService;
use App\Events\PedidoActualizado;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;

class CorreccionPedidoService
{
    public function __construct(
        private PedidoService $pedidoService,
        private InventarioService $inventarioService,
        private AuditoriaService $auditoriaService
    ) {}


    public function agregarProducto(Pedido $pedido, int $productoId, float $cantidad, ?string $observaciones, string $motivo): array
    {
        return DB::transaction(function () use ($pedido, $productoId, $cantidad, $observaciones, $motivo) {
            $producto = Producto::findOrFail($productoId);

            $this->pedidoService->agregarProductoAPedidoPagado(
                $pedido,
                $productoId,
                $cantidad,
                $observaciones
            );

            $this->auditoriaService->registrar(
                'corregir_pedido_pagado_agregar',
                'pedidos',
                $pedido->id,
                "Producto agregado a pedido pagado #{$pedido->id}. Producto: {$producto->nombre}, Cantidad: {$cantidad}. Motivo: {$motivo}"
            );

            event(new PedidoActualizado($pedido, 'producto_agregado', $productoId));

            return [
                'pedido' => $pedido->fresh(['detalles', 'pagos']),
                'mensaje' => 'Producto agregado correctamente. El pedido fue actualizado.'
            ];
        });
    }


    public function eliminarProducto(DetallePedido $detalle, string $motivo, bool $devolverDinero): void
    {
        DB::transaction(function () use ($detalle, $motivo, $devolverDinero) {
            $pedido = $detalle->pedido;
            $producto = $detalle->producto;
            $montoADevolver = $detalle->subtotal - $detalle->descuento;
            $cantidad = $detalle->cantidad;

            if ($producto->requiereControlDeStockEnVenta()) {
                $this->inventarioService->devolverStock(
                    $producto->id,
                    $cantidad,
                    $pedido->id,
                    'devolucion_pedido_pagado'
                );
            }

            $detalle->delete();

            $pedido->calcularTotal();
            $this->pedidoService->actualizarEstadoSegunPagos($pedido);

            $this->auditoriaService->registrar(
                'corregir_pedido_pagado_eliminar',
                'pedidos',
                $pedido->id,
                "Producto eliminado de pedido pagado #{$pedido->id}. Producto: {$producto->nombre}, Cantidad: {$cantidad}, Monto: {$montoADevolver}. Motivo: {$motivo}. Devolver dinero: " . ($devolverDinero ? 'Sí' : 'No')
            );

            event(new PedidoActualizado($pedido, 'producto_eliminado', $detalle->id));
        });
    }


    public function anular(Pedido $pedido, string $motivo, bool $devolverDinero): void
    {
        DB::transaction(function () use ($pedido, $motivo, $devolverDinero) {
            $montoTotal = $pedido->total;
            $pedidoId = $pedido->id;

            $pedido->update(['estado' => 'cancelado_con_consumo']);

            if ($pedido->mesa) {
                $pedido->mesa->update(['estado' => 'libre']);
            }

            $this->auditoriaService->registrar(
                'anular_pedido_pagado',
                'pedidos',
                $pedido->id,
                "Pedido pagado #{$pedidoId} anulado. Monto: {$montoTotal}. Motivo: {$motivo}. Devolver dinero: " . ($devolverDinero ? 'Sí' : 'No')
            );

            event(new PedidoActualizado($pedido, 'anulado', null));
        });
    }
}
