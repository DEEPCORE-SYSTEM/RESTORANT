<?php

namespace App\Services;

use App\Models\DetallePedido;
use App\Models\Inventario;
use App\Models\Mesa;
use App\Models\MovimientoInventario;
use App\Models\Pedido;
use App\Models\Producto;
use App\Models\TurnoCaja;
use Exception;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;

/**
 * Servicio centralizado para toda la lógica de negocio de pedidos
 * Consolida: creación, validación, stock, detalles, correcciones
 */
class PedidoService
{
    // ==================== CREACIÓN Y RECUPERACIÓN DE PEDIDOS ====================

    /**
     * Obtiene o crea un pedido para mesa (con protección contra concurrencia)
     *
     * @param  int  $mesaId  ID de la mesa
     * @param  int  $userId  ID del usuario autenticado (mesero, cajero, admin, etc.)
     */
    public function obtenerOCrearPedidoMesa(int $mesaId, int $userId): Pedido
    {
        return DB::transaction(function () use ($mesaId, $userId) {
            $mesa = Mesa::where('id', $mesaId)
                ->lockForUpdate()
                ->firstOrFail();

            $pedido = Pedido::where('mesa_id', $mesaId)
                ->where('user_id', $userId)
                ->activos()
                ->lockForUpdate()
                ->first();

            if (! $pedido) {
                $this->validarMesaDisponible($mesaId, $userId, true);

                $pedido = Pedido::create([
                    'mesa_id' => $mesaId,
                    'user_id' => $userId,
                    'estado' => 'borrador',
                    'subtotal' => 0,
                    'impuesto' => 0,
                    'descuento' => 0,
                    'total' => 0,
                ]);

                if ($mesa->estado === 'libre') {
                    $mesa->update(['estado' => 'ocupada']);
                }
            }

            return $pedido;
        });
    }

    /**
     * Obtiene o crea un pedido para llevar (sin mesa asignada)
     *
     * @param  int  $userId  ID del usuario autenticado (mesero, cajero, admin, etc.)
     */
    public function obtenerOCrearPedidoParaLlevar(int $userId): Pedido
    {
        return DB::transaction(function () use ($userId) {
            $pedido = Pedido::whereNull('mesa_id')
                ->where('user_id', $userId)
                ->where('estado', 'borrador')
                ->whereNull('enviado_a_cocina_at')
                ->lockForUpdate()
                ->first();

            if (! $pedido) {
                $pedido = Pedido::create([
                    'mesa_id' => null,
                    'user_id' => $userId,
                    'estado' => 'borrador',
                    'subtotal' => 0,
                    'impuesto' => 0,
                    'descuento' => 0,
                    'total' => 0,
                ]);
            }

            return $pedido;
        });
    }

    // ==================== VALIDACIONES ====================

    /**
     * Valida que la mesa esté disponible para el usuario
     */
    public function validarMesaDisponible(int $mesaId, int $userId, bool $bloquear = false): void
    {
        $query = Pedido::where('mesa_id', $mesaId)
            ->where('user_id', '!=', $userId)
            ->activos();

        if ($bloquear) {
            $query->lockForUpdate();
        }

        $pedidoOtroUsuario = $query->first();

        if ($pedidoOtroUsuario) {
            $pedidoOtroUsuario->loadMissing('usuario');
            $usuarioNombre = $pedidoOtroUsuario->usuario->name ?? 'otro usuario';
            throw new Exception("La mesa está ocupada por {$usuarioNombre}. No puede crear un pedido en esta mesa.");
        }
    }

    /**
     * Valida que el usuario tenga acceso a la mesa
     */
    public function validarAccesoMesa(int $mesaId, int $userId): void
    {
        Mesa::findOrFail($mesaId);

        $pedidoActivoMesa = Pedido::where('mesa_id', $mesaId)
            ->activos()
            ->first();

        if ($pedidoActivoMesa && $pedidoActivoMesa->user_id !== $userId) {
            $pedidoActivoMesa->loadMissing('usuario');
            $usuarioNombre = $pedidoActivoMesa->usuario->name ?? 'otro usuario';
            throw new Exception("La mesa está ocupada por {$usuarioNombre}. No puede agregar productos a esta mesa.");
        }
    }

    /**
     * Valida que la caja esté abierta
     */
    public function validarCajaAbierta(): array
    {
        if (! TurnoCaja::hayCajaAbierta()) {
            return [
                'valido' => false,
                'mensaje' => 'No se puede realizar esta operación. Debe abrir la caja primero.',
            ];
        }

        return ['valido' => true, 'mensaje' => null];
    }

    /**
     * Valida que el pedido no esté pagado
     */
    public function validarPedidoNoPagado(Pedido $pedido): array
    {
        if ($pedido->estado === 'pagado') {
            return [
                'valido' => false,
                'mensaje' => 'No se puede modificar un pedido que ya fue pagado',
            ];
        }

        return ['valido' => true, 'mensaje' => null];
    }

    /**
     * Valida que el detalle no haya sido enviado a cocina
     */
    public function validarDetalleNoEnviado(DetallePedido $detalle, bool $permitirDesdeCaja = false): array
    {
        if ($detalle->detallesComanda()->exists() && ! $permitirDesdeCaja) {
            return [
                'valido' => false,
                'mensaje' => 'No se puede modificar un producto que ya fue enviado a cocina/barra',
            ];
        }

        return ['valido' => true, 'mensaje' => null];
    }

    /**
     * Valida permisos de modificación del pedido
     */
    public function validarPermisosModificacion(Pedido $pedido): array
    {
        $usuario = Auth::user();
        $esSupervisorOAdmin = $usuario && ($usuario->isSupervisor() || $usuario->isAdministrador());

        if ($pedido->mesa_id && $pedido->user_id !== Auth::id() && ! $esSupervisorOAdmin) {
            return [
                'valido' => false,
                'mensaje' => 'No tiene permisos para modificar este pedido. Este pedido pertenece a otro usuario.',
            ];
        }

        return ['valido' => true, 'mensaje' => null];
    }

    /**
     * Validación completa antes de modificar un pedido
     */
    public function validarModificacionPedido(Pedido $pedido, bool $requiereCajaAbierta = true): array
    {
        if ($requiereCajaAbierta) {
            $validacionCaja = $this->validarCajaAbierta();
            if (! $validacionCaja['valido']) {
                return $validacionCaja;
            }
        }

        $validacionPagado = $this->validarPedidoNoPagado($pedido);
        if (! $validacionPagado['valido']) {
            return $validacionPagado;
        }

        $validacionPermisos = $this->validarPermisosModificacion($pedido);
        if (! $validacionPermisos['valido']) {
            return $validacionPermisos;
        }

        return ['valido' => true, 'mensaje' => null];
    }

    /**
     * Validación completa antes de modificar un detalle
     */
    public function validarModificacionDetalle(
        DetallePedido $detalle,
        bool $requiereCajaAbierta = true,
        bool $permitirDesdeCaja = false
    ): array {
        $pedido = $detalle->pedido;

        if ($requiereCajaAbierta) {
            $validacionCaja = $this->validarCajaAbierta();
            if (! $validacionCaja['valido']) {
                return $validacionCaja;
            }
        }

        $validacionPagado = $this->validarPedidoNoPagado($pedido);
        if (! $validacionPagado['valido']) {
            return $validacionPagado;
        }

        $validacionEnviado = $this->validarDetalleNoEnviado($detalle, $permitirDesdeCaja);
        if (! $validacionEnviado['valido']) {
            return $validacionEnviado;
        }

        return ['valido' => true, 'mensaje' => null];
    }

    // ==================== GESTIÓN DE STOCK ====================

    /**
     * Valida que haya stock disponible para agregar el producto al pedido
     */
    public function validarStockDisponible(
        Pedido $pedido,
        Producto $producto,
        float $cantidad,
        ?string $observaciones = null,
        ?DetallePedido $detalleExcluir = null
    ): array {
        if (! $producto->requiereControlDeStockEnVenta()) {
            return ['valido' => true, 'mensaje' => null];
        }

        $inventario = Inventario::where('producto_id', $producto->id)->first();
        $stockDisponible = $inventario?->stock_actual ?? 0;

        $cantidadEnPedido = $this->calcularCantidadEnPedido(
            $pedido,
            $producto,
            $observaciones,
            $detalleExcluir
        );

        $cantidadTotalSolicitada = $cantidadEnPedido + $cantidad;

        if ($stockDisponible < $cantidadTotalSolicitada) {
            return [
                'valido' => false,
                'mensaje' => "Stock insuficiente. Stock disponible: {$stockDisponible}, solicitado: {$cantidadTotalSolicitada}",
            ];
        }

        return ['valido' => true, 'mensaje' => null];
    }

    /**
     * Calcula la cantidad ya reservada del producto en el pedido
     */
    private function calcularCantidadEnPedido(
        Pedido $pedido,
        Producto $producto,
        ?string $observaciones = null,
        ?DetallePedido $detalleExcluir = null
    ): float {
        $query = DetallePedido::where('pedido_id', $pedido->id)
            ->where('producto_id', $producto->id);

        if ($detalleExcluir) {
            $query->where('id', '!=', $detalleExcluir->id);
        }

        $cantidadTotal = $query->sum('cantidad');

        if (! $detalleExcluir && $observaciones !== null) {
            $detalleExistente = DetallePedido::where('pedido_id', $pedido->id)
                ->where('producto_id', $producto->id)
                ->where('observaciones', $observaciones)
                ->first();

            if ($detalleExistente && ! $detalleExistente->detallesComanda()->exists()) {
                $cantidadTotal -= $detalleExistente->cantidad;
            }
        }

        return $cantidadTotal;
    }

    // ==================== GESTIÓN DE DETALLES (PRODUCTOS EN EL PEDIDO) ====================

    /**
     * Agrega o actualiza un producto en el pedido (antes de pagar)
     * Este es el método principal para agregar productos
     */
    public function agregarOActualizarProducto(
        Pedido $pedido,
        Producto $producto,
        float $cantidad,
        ?string $observaciones = null
    ): DetallePedido {
        return DB::transaction(function () use ($pedido, $producto, $cantidad, $observaciones) {
            // Validar stock antes de proceder
            $validacionStock = $this->validarStockDisponible($pedido, $producto, $cantidad, $observaciones);
            if (! $validacionStock['valido']) {
                throw new Exception($validacionStock['mensaje']);
            }

            $detalleExistente = DetallePedido::where('pedido_id', $pedido->id)
                ->where('producto_id', $producto->id)
                ->where('observaciones', $observaciones ?? null)
                ->first();

            // Si existe y ya fue enviado a cocina, crear uno nuevo
            if ($detalleExistente && $detalleExistente->detallesComanda()->exists()) {
                $detalle = DetallePedido::create([
                    'pedido_id' => $pedido->id,
                    'producto_id' => $producto->id,
                    'cantidad' => $cantidad,
                    'precio_unitario' => $producto->precio,
                    'subtotal' => $producto->precio * $cantidad,
                    'observaciones' => $observaciones,
                    'estado' => 'pendiente',
                ]);

                $pedido->calcularTotal();

                return $detalle->fresh();
            }

            // Si existe y NO fue enviado, actualizar cantidad
            if ($detalleExistente) {
                $nuevaCantidad = $detalleExistente->cantidad + $cantidad;
                $detalleExistente->update([
                    'cantidad' => $nuevaCantidad,
                    'subtotal' => $nuevaCantidad * $detalleExistente->precio_unitario,
                ]);

                $pedido->calcularTotal();

                return $detalleExistente->fresh();
            }

            // No existe, crear nuevo
            $detalle = DetallePedido::create([
                'pedido_id' => $pedido->id,
                'producto_id' => $producto->id,
                'cantidad' => $cantidad,
                'precio_unitario' => $producto->precio,
                'subtotal' => $producto->precio * $cantidad,
                'observaciones' => $observaciones,
                'estado' => 'pendiente',
            ]);

            $pedido->calcularTotal();

            return $detalle->fresh();
        });
    }

    /**
     * Actualiza la cantidad de un detalle existente
     */
    public function actualizarCantidadDetalle(DetallePedido $detalle, float $cantidad): DetallePedido
    {
        return DB::transaction(function () use ($detalle, $cantidad) {
            $detalle->update([
                'cantidad' => $cantidad,
                'subtotal' => $cantidad * $detalle->precio_unitario,
            ]);

            $detalle->pedido->calcularTotal();

            return $detalle->fresh();
        });
    }

    /**
     * Actualiza observaciones de un detalle
     */
    public function actualizarObservacionesDetalle(DetallePedido $detalle, ?string $observaciones): DetallePedido
    {
        $detalle->update(['observaciones' => $observaciones]);

        return $detalle->fresh();
    }

    /**
     * Actualiza el estado de la mesa según los items del pedido
     */
    public function actualizarEstadoMesa(Pedido $pedido): void
    {
        if ($pedido->mesa) {
            $tieneItems = $pedido->detalles()->count() > 0;
            if ($tieneItems && $pedido->mesa->estado !== 'ocupada') {
                $pedido->mesa->update(['estado' => 'ocupada']);
            }
        }
    }

    // ==================== CORRECCIÓN DE PEDIDOS PAGADOS ====================

    /**
     * Calcula el saldo pendiente del pedido (total - pagado)
     * Útil para saber cuánto falta por cobrar
     */
    public function calcularSaldoPendiente(Pedido $pedido): float
    {
        $totalPagado = $pedido->pagos()->sum('monto');

        return max(0, $pedido->total - $totalPagado);
    }

    /**
     * Actualiza el estado del pedido según el total vs lo pagado
     * Evita inconsistencias cuando se agregan/eliminan productos de pedidos pagados
     */
    public function actualizarEstadoSegunPagos(Pedido $pedido): void
    {
        $totalPagado = $pedido->pagos()->sum('monto');

        if ($pedido->total > $totalPagado && $totalPagado > 0) {
            // Hay deuda pendiente
            $pedido->update(['estado' => 'parcialmente_pagado']);
        } elseif ($pedido->total <= $totalPagado && $pedido->total > 0) {
            // Está completamente pagado
            $pedido->update(['estado' => 'pagado']);
        } elseif ($totalPagado == 0 && $pedido->total > 0) {
            // No hay pagos, volver a pendiente
            $pedido->update(['estado' => 'pendiente_pago']);
        }
    }

    /**
     * Agrega un producto a un pedido que ya fue pagado (con descuento de inventario)
     *
     * IMPORTANTE: Al agregar productos, el total aumenta. Si el nuevo total excede lo pagado,
     * el estado cambiará automáticamente a 'parcialmente_pagado' para alertar que hay saldo pendiente.
     *
     * Ejemplo: Pedido pagado $100, agregas soda $5 → Total $105, estado 'parcialmente_pagado'
     */
    public function agregarProductoAPedidoPagado(
        Pedido $pedido,
        int $productoId,
        float $cantidad,
        ?string $observaciones = null
    ): DetallePedido {
        return DB::transaction(function () use ($pedido, $productoId, $cantidad, $observaciones) {
            $producto = Producto::findOrFail($productoId);
            $inventario = Inventario::where('producto_id', $producto->id)->first();

            // Validar stock disponible
            if ($producto->requiereControlDeStockEnVenta()) {
                $stockDisponible = $inventario?->stock_actual ?? 0;

                if ($stockDisponible < $cantidad) {
                    throw new Exception("Stock insuficiente. Disponible: {$stockDisponible}");
                }
            }

            $detalleExistente = $pedido->detalles()->where('producto_id', $productoId)->first();

            // Si existe y tiene comanda, crear nuevo detalle
            if ($detalleExistente && $detalleExistente->detallesComanda()->exists()) {
                $detalle = $pedido->detalles()->create([
                    'producto_id' => $productoId,
                    'cantidad' => $cantidad,
                    'precio_unitario' => $producto->precio,
                    'subtotal' => $cantidad * $producto->precio,
                    'descuento' => 0,
                    'observaciones' => $observaciones,
                ]);
            } elseif ($detalleExistente) {
                // Un solo UPDATE atómico: incrementa cantidad y recalcula subtotal en la misma operación
                DB::table('detalle_pedido')
                    ->where('id', $detalleExistente->id)
                    ->update([
                        'cantidad' => DB::raw("cantidad + {$cantidad}"),
                        'subtotal' => DB::raw("(cantidad + {$cantidad}) * precio_unitario"),
                        'observaciones' => ($detalleExistente->observaciones ? $detalleExistente->observaciones.' | ' : '').
                            ($observaciones ?? ''),
                        'updated_at' => now(),
                    ]);
                $detalle = $detalleExistente->fresh();
            } else {
                // Crear nuevo
                $detalle = $pedido->detalles()->create([
                    'producto_id' => $productoId,
                    'cantidad' => $cantidad,
                    'precio_unitario' => $producto->precio,
                    'subtotal' => $cantidad * $producto->precio,
                    'descuento' => 0,
                    'observaciones' => $observaciones,
                ]);
            }

            // Descontar del inventario si controla stock
            if ($producto->requiereControlDeStockEnVenta()) {
                $inventario = Inventario::where('producto_id', $producto->id)
                    ->lockForUpdate()
                    ->first();

                if ($inventario) {
                    if ($inventario->stock_actual < $cantidad) {
                        \Illuminate\Support\Facades\Log::warning('Stock insuficiente al agregar a pedido pagado', [
                            'producto_id' => $producto->id,
                            'stock_actual' => $inventario->stock_actual,
                            'cantidad_solicitada' => $cantidad,
                            'pedido_id' => $pedido->id,
                        ]);
                    }

                    $inventario->decrement('stock_actual', $cantidad);

                    MovimientoInventario::create([
                        'producto_id' => $producto->id,
                        'user_id' => Auth::id(),
                        'tipo' => 'salida',
                        'cantidad' => $cantidad,
                        'motivo' => 'correccion_pedido_pagado',
                        'pedido_id' => $pedido->id,
                    ]);
                }
            }

            // Recalcular total y actualizar estado según pagos
            $pedido->calcularTotal();
            $this->actualizarEstadoSegunPagos($pedido);
            $pedido->refresh();

            return $detalle;
        });
    }

    // ==================== FLUJOS COMPLETOS ====================

    /**
     * Flujo completo: agrega producto a pedido para llevar o mesa
     * Usado desde venta para llevar y caja
     */
    public function agregarProductoVentaRapida(array $data): array
    {
        return DB::transaction(function () use ($data) {
            // Determinar tipo de venta y obtener/crear pedido
            if ($data['tipo_venta'] === 'mesa') {
                if (! isset($data['mesa_id'])) {
                    throw new \InvalidArgumentException('Debe seleccionar una mesa');
                }

                // Primero intentar obtener o crear el pedido
                // El método obtenerOCrearPedidoMesa ya valida que no haya conflicto
                $pedido = $this->obtenerOCrearPedidoMesa($data['mesa_id'], Auth::id());
            } else {
                $pedido = $this->obtenerOCrearPedidoParaLlevar(Auth::id());
            }

            $producto = Producto::findOrFail($data['producto_id']);

            // Agregar producto
            $this->agregarOActualizarProducto(
                $pedido,
                $producto,
                $data['cantidad'],
                $data['observaciones'] ?? null
            );

            // Registrar auditoría
            AuditoriaService::registrar(
                'agregar_producto_venta_rapida',
                'pedidos',
                $pedido->id,
                "Producto {$producto->nombre} agregado a pedido #{$pedido->id}"
            );

            return [
                'pedido' => $pedido->fresh(['detalles']),
                'mensaje' => 'Producto agregado correctamente',
            ];
        });
    }
}
