<?php

namespace App\Services\Pedido;

use App\Events\PedidoActualizado;
use App\Models\DetallePedido;
use App\Models\Gasto;
use App\Models\Pedido;
use App\Models\Producto;
use App\Models\TurnoCaja;
use App\Services\AuditoriaService;
use App\Services\InventarioService;
use App\Services\PedidoService;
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

            $pedidoFresh = $pedido->fresh(['detalles', 'pagos']);
            $emisorId = Auth::id();
            DB::afterCommit(fn () => PedidoActualizado::dispatch(
                $pedidoFresh,
                'correccion_agregar',
                ['mesa_id' => $pedidoFresh->mesa_id, 'mensaje' => __('pedidos.notif_paid_order_corrected', ['id' => $pedidoFresh->id])],
                $emisorId
            ));

            return [
                'pedido' => $pedidoFresh,
                'mensaje' => __('pedidos.product_added_order_updated')
            ];
        });
    }

    public function eliminarProducto(DetallePedido $detalle, string $motivo, bool $devolverDinero): void
    {
        DB::transaction(function () use ($detalle, $motivo, $devolverDinero) {
            $pedido = Pedido::whereKey($detalle->pedido_id)->lockForUpdate()->firstOrFail();
            $lockedDetalle = DetallePedido::whereKey($detalle->id)->lockForUpdate()->first();

            // Idempotencia: si una petición concurrente ya eliminó este detalle, no devolver stock ni dinero otra vez.
            if (! $lockedDetalle) {
                return;
            }

            $producto = $lockedDetalle->producto;
            $montoADevolver = max(0, round((float) $lockedDetalle->subtotal - (float) $lockedDetalle->descuento, 2));
            $cantidad = (float) $lockedDetalle->cantidad;

            if ($producto && $producto->requiereControlDeStockEnVenta()) {
                $this->inventarioService->devolverStock(
                    $producto->id,
                    $cantidad,
                    $pedido->id,
                    'devolucion_pedido_pagado'
                );
            }

            $lockedDetalle->delete();

            $pedido->calcularTotal();
            $this->pedidoService->actualizarEstadoSegunPagos($pedido);

            if ($devolverDinero && $montoADevolver > 0) {
                $this->registrarDevolucionEnCaja(
                    $montoADevolver,
                    __('pedidos.partial_refund_desc', ['id' => $pedido->id, 'product' => $producto->nombre ?? __('common.product')]),
                    $motivo
                );
            }

            $this->auditoriaService->registrar(
                'corregir_pedido_pagado_eliminar',
                'pedidos',
                $pedido->id,
                "Producto eliminado de pedido pagado #{$pedido->id}. Producto: {$producto->nombre}, Cantidad: {$cantidad}, Monto: {$montoADevolver}. Motivo: {$motivo}. Devolver dinero: " . ($devolverDinero ? 'Sí' : 'No')
            );

            $pedidoSnap = $pedido->fresh();
            $emisorId = Auth::id();
            DB::afterCommit(fn () => PedidoActualizado::dispatch(
                $pedidoSnap,
                'correccion_eliminar',
                ['mesa_id' => $pedidoSnap->mesa_id, 'mensaje' => __('pedidos.notif_product_removed_paid', ['id' => $pedidoSnap->id])],
                $emisorId
            ));
        }, 3);
    }

    public function anular(Pedido $pedido, string $motivo, bool $devolverDinero): void
    {
        DB::transaction(function () use ($pedido, $motivo, $devolverDinero) {
            // Orden canónico: mesa -> pedido -> inventario (ordenado por producto_id).
            $mesa = $pedido->mesa_id
                ? \App\Models\Mesa::whereKey($pedido->mesa_id)->lockForUpdate()->first()
                : null;

            $lockedPedido = Pedido::whereKey($pedido->id)->lockForUpdate()->firstOrFail();

            // Idempotencia: impedir doble anulación (evita doble devolución de stock y de dinero en caja).
            if (str_starts_with((string) $lockedPedido->estado, 'cancelado')) {
                return;
            }

            $lockedPedido->load(['detalles.producto']);
            $montoTotal = max(0, round((float) $lockedPedido->total, 2));
            $pedidoId = $lockedPedido->id;

            $cantidadesPorProducto = [];
            foreach ($lockedPedido->detalles as $detalle) {
                $producto = $detalle->producto;
                if ($producto && $producto->requiereControlDeStockEnVenta()) {
                    $cantidadesPorProducto[$producto->id] = ($cantidadesPorProducto[$producto->id] ?? 0) + (float) $detalle->cantidad;
                }
            }
            ksort($cantidadesPorProducto);

            foreach ($cantidadesPorProducto as $productoId => $cantidad) {
                $this->inventarioService->devolverStock(
                    $productoId,
                    $cantidad,
                    $pedidoId,
                    'anulacion_pedido_pagado'
                );
            }

            $lockedPedido->update(['estado' => 'cancelado_con_consumo']);

            if ($mesa && ! Pedido::where('mesa_id', $mesa->id)->activos()->exists()) {
                $mesa->update(['estado' => 'libre']);
            }

            if ($devolverDinero && $montoTotal > 0) {
                $this->registrarDevolucionEnCaja(
                    $montoTotal,
                    __('pedidos.void_refund_desc', ['id' => $pedidoId]),
                    $motivo
                );
            }

            $this->auditoriaService->registrar(
                'anular_pedido_pagado',
                'pedidos',
                $lockedPedido->id,
                "Pedido pagado #{$pedidoId} anulado. Monto: {$montoTotal}. Motivo: {$motivo}. Devolver dinero: " . ($devolverDinero ? 'Sí' : 'No')
            );

            $pedidoSnap = $lockedPedido->fresh();
            $emisorId = Auth::id();
            DB::afterCommit(fn () => PedidoActualizado::dispatch(
                $pedidoSnap,
                'pedido_anulado',
                ['mesa_id' => $pedidoSnap->mesa_id, 'mensaje' => __('pedidos.notif_paid_order_voided', ['id' => $pedidoId])],
                $emisorId
            ));
        }, 3);
    }

    private function registrarDevolucionEnCaja(float $monto, string $descripcion, string $motivo): void
    {
        $turnoCaja = TurnoCaja::getTurnoAbierto() ?? TurnoCaja::getCualquierCajaAbierta();

        Gasto::create([
            'turno_caja_id' => $turnoCaja?->id,
            'usuario_id' => Auth::id(),
            'monto' => $monto,
            'descripcion' => mb_substr($descripcion, 0, 255),
            'categoria' => 'otros',
            'fecha' => now()->toDateString(),
            'observaciones' => mb_substr("Motivo: {$motivo}", 0, 500),
        ]);
    }
}
