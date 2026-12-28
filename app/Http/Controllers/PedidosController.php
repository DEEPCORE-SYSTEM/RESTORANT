<?php

namespace App\Http\Controllers;

use App\Events\CuentaSolicitada;
use App\Events\PedidoActualizado;
use App\Models\DetallePedido;
use App\Models\Mesa;
use App\Models\Pedido;
use App\Models\Producto;
use App\Models\TurnoCaja;
use App\Services\AuditoriaService;
use App\Services\PedidoService;
use App\Services\Pedido\PedidoEnvioService;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;

class PedidosController extends Controller
{
    public function __construct(
        private readonly PedidoService $pedidoService,
        private readonly PedidoEnvioService $envioService
    ) {}

    public function edit(Pedido $pedido)
    {
        if (!TurnoCaja::hayCajaAbierta()) {
            return redirect()->route('mesas.index')
                ->withErrors(['error' => __('caja.order_cannot_access')]);
        }

        $pedido->load([
            'detalles.producto.categoria',
            'detalles.detallesComanda',
            'mesa',
            'usuario'
        ])->loadCount('detalles');

        $pedido->total_detalles = $pedido->detalles_count;
        $pedido->tiene_detalles = $pedido->detalles_count > 0;

        if ($pedido->total == 0 && $pedido->tiene_detalles) {
            $pedido->calcularTotal();
            $pedido->refresh();
        }

        $categorias = \App\Models\Categoria::with([
            'productos' => function ($query) {
                $query->where('activo', true)
                    ->where('es_para_venta', true);
            },
            'productos.inventario.unidadMedida',
        ])->where('activa', true)->orderBy('orden')->get();

        foreach ($categorias as $categoria) {
            foreach ($categoria->productos as $producto) {
                $stockDisponible = $producto->inventario->stock_actual ?? 0;
                $stockFormateado = $producto->inventario ? $producto->inventario->stock_actual_formateado : '0';
                $requiereControlStock = $producto->requiereControlDeStockEnVenta();

                $producto->stock_disponible = $stockDisponible;
                $producto->mostrar_stock = $requiereControlStock;
                $producto->sin_stock = $requiereControlStock && $stockDisponible <= 0;

                if ($requiereControlStock) {
                    if ($stockDisponible <= 0) {
                        $producto->mensaje_stock = 'Sin stock';
                        $producto->badge_stock_class = 'danger';
                    } else {
                        $producto->mensaje_stock = "Stock: {$stockFormateado}";
                        $producto->badge_stock_class = 'info';
                    }
                } else {
                    $producto->mensaje_stock = null;
                    $producto->badge_stock_class = null;
                }
            }
        }

        return view('pedidos.pos', ['categorias' => $categorias] + $this->datosCarrito($pedido));
    }

    private function datosCarrito(Pedido $pedido): array
    {
        $cocinaHabilitada = \App\Models\Configuracion::obtener('cocina_habilitada', true);
        $barraHabilitada = \App\Models\Configuracion::obtener('barra_habilitada', true);
        $cocinaActiva = filter_var($cocinaHabilitada, FILTER_VALIDATE_BOOLEAN);
        $barraActiva = filter_var($barraHabilitada, FILTER_VALIDATE_BOOLEAN);
        $sinCocinaNiBarra = !$cocinaActiva && !$barraActiva;

        $productosSinEnviar = $pedido->getProductosSinEnviar($cocinaActiva, $barraActiva);
        $hayProductosSinEnviar = $productosSinEnviar->count() > 0;
        $totalProductosSinEnviar = $productosSinEnviar->count();

        return compact('pedido', 'cocinaActiva', 'barraActiva', 'sinCocinaNiBarra',
            'hayProductosSinEnviar', 'productosSinEnviar', 'totalProductosSinEnviar');
    }

    public function obtenerEstado(Pedido $pedido)
    {
        $pedido->load(['mesa', 'pagos']);

        return response()->json([
            'success' => true,
            'pedido' => [
                'id' => $pedido->id,
                'estado' => $pedido->estado,
                'mesa_id' => $pedido->mesa_id,
                'total' => $pedido->total,
                'monto_pagado' => $pedido->pagos->sum('monto'),
            ]
        ]);
    }

    public function obtenerDetalle(DetallePedido $detalle)
    {
        $detalle->load('producto', 'pedido');

        if ($detalle->pedido->estado === 'pagado') {
            return response()->json([
                'error' => __('pedidos.cannot_modify_paid_order'),
                'success' => false
            ], 403);
        }

        return response()->json([
            'success' => true,
            'detalle' => [
                'id' => $detalle->id,
                'subtotal' => number_format($detalle->subtotal, 2),
                'descuento' => number_format($detalle->descuento, 2),
                'subtotal_con_descuento' => number_format($detalle->subtotal - $detalle->descuento, 2),
                'max_descuento' => number_format($detalle->subtotal, 2),
            ],
            'rutas' => [
                'aplicar_descuento' => route('pedidos.aplicar-descuento-linea', $detalle),
            ]
        ]);
    }

    public function agregarProducto(Request $request, Pedido $pedido)
    {
        try {
            $request->validate([
                'producto_id' => 'required|exists:productos,id',
                'cantidad' => 'required|numeric|min:0.01',
                'observaciones' => 'nullable|string|max:500',
            ]);
        } catch (\Illuminate\Validation\ValidationException $e) {
            return $this->responderError($request, 'Error de validación', 'Por favor verifique los datos ingresados', 422, $e->errors());
        }

        $validacion = $this->pedidoService->validarModificacionPedido($pedido);
        if (!$validacion['valido']) {
            return $this->responderError($request, 'Error de validación', $validacion['mensaje'], 403);
        }

        $producto = Producto::findOrFail($request->producto_id);

        $validacionStock = $this->pedidoService->validarStockDisponible(
            $pedido,
            $producto,
            $request->cantidad,
            $request->observaciones
        );

        if (!$validacionStock['valido']) {
            return $this->responderError($request, 'Stock insuficiente', $validacionStock['mensaje'], 422);
        }

        $detalle = $this->pedidoService->agregarOActualizarProducto(
            $pedido,
            $producto,
            $request->cantidad,
            $request->observaciones
        );

        $pedido->refresh();
        $this->pedidoService->actualizarEstadoMesa($pedido);

        AuditoriaService::registrar(
            'agregar_producto_pedido',
            'detalle_pedido',
            $detalle->id,
            "Producto {$producto->nombre} agregado al pedido {$pedido->id}"
        );

        PedidoActualizado::dispatch(
            $pedido,
            'producto_agregado',
            [
                'mesa_id' => $pedido->mesa_id,
                'producto' => $producto->nombre,
                'cantidad' => (float) $request->cantidad,
                'mensaje' => __('pedidos.notif_product_added', ['product' => $producto->nombre, 'id' => $pedido->id]),
            ],
            Auth::id()
        );

        if ($this->esRequestAjax($request)) {
            $pedido->load(['detalles.producto', 'detalles.detallesComanda']);
            return response()->json([
                'success' => true,
                'message' => __('productos.product_added'),
                'pedido' => $this->formatearDatosPedido($pedido),
                'detalle' => $this->formatearDatosDetalle($detalle),
            ]);
        }

        return back()->with('success', __('productos.product_added'));
    }

    public function actualizarCantidad(Request $request, DetallePedido $detalle)
    {
        $request->validate([
            'cantidad' => 'required|numeric|min:0.01',
        ]);

        $validacion = $this->pedidoService->validarModificacionDetalle($detalle);
        if (!$validacion['valido']) {
            return $this->responderError($request, 'Error de validación', $validacion['mensaje'], 403);
        }

        $producto = $detalle->producto;
        $validacionStock = $this->pedidoService->validarStockDisponible(
            $detalle->pedido,
            $producto,
            $request->cantidad,
            $detalle->observaciones,
            $detalle
        );

        if (!$validacionStock['valido']) {
            return $this->responderError($request, 'Stock insuficiente', $validacionStock['mensaje'], 422);
        }

        \Illuminate\Support\Facades\DB::transaction(function () use ($detalle, $request) {
            $detalle->update([
                'cantidad' => $request->cantidad,
                'subtotal' => $request->cantidad * $detalle->precio_unitario,
            ]);

            $detalle->pedido->calcularTotal();

            $pedidoActualizado = $detalle->pedido->fresh();
            $emisorId = Auth::id();
            \Illuminate\Support\Facades\DB::afterCommit(fn () => PedidoActualizado::dispatch(
                $pedidoActualizado,
                'cantidad_actualizada',
                [
                    'mesa_id' => $pedidoActualizado->mesa_id,
                    'mensaje' => __('pedidos.notif_quantity_updated', ['id' => $pedidoActualizado->id]),
                ],
                $emisorId
            ));
        });

        $detalle->refresh();
        $detalle->pedido->refresh();

        if ($this->esRequestAjax($request)) {
            return response()->json([
                'success' => true,
                'message' => __('common.quantity_updated'),
                'subtotal' => number_format($detalle->subtotal, 2),
                'total' => number_format($detalle->pedido->total, 2),
                'subtotal_pedido' => number_format($detalle->pedido->subtotal, 2),
                'impuesto' => number_format($detalle->pedido->impuesto, 2),
                'detalle' => [
                    'id' => $detalle->id,
                    'cantidad' => $detalle->cantidad,
                    'subtotal' => number_format($detalle->subtotal, 2),
                    'descuento' => number_format($detalle->descuento, 2),
                    'subtotal_con_descuento' => number_format($detalle->subtotal - $detalle->descuento, 2),
                ],
                'pedido' => $this->formatearDatosPedido($detalle->pedido),
            ]);
        }

        return back()->with('success', __('common.quantity_updated'));
    }

    public function aplicarDescuentoLinea(Request $request, DetallePedido $detalle)
    {
        try {
            $detalle->load('pedido', 'producto');

            $request->validate([
                'descuento' => [
                    'required',
                    'numeric',
                    'min:0',
                    \Illuminate\Validation\Rule::when(
                        $detalle->subtotal !== null,
                        ['max:' . $detalle->subtotal]
                    ),
                ],
                'motivo' => 'nullable|string|max:500',
            ]);

            $usuario = Auth::user();
            $puedeEditarDesdeCaja = $usuario && ($usuario->can('procesar pagos') || $usuario->isCajero() || $usuario->isSupervisor() || $usuario->isAdministrador());
            $validacion = $this->pedidoService->validarModificacionDetalle($detalle, true, $puedeEditarDesdeCaja);

            if (!$validacion['valido']) {
                return $this->responderError($request, 'Error de validación', $validacion['mensaje'], 403);
            }

            $errorLimite = $this->validarLimiteDescuento((float) $request->descuento, (float) $detalle->subtotal, $usuario);
            if ($errorLimite !== null) {
                return $this->responderError($request, 'Error de validación', $errorLimite, 403);
            }

            \Illuminate\Support\Facades\DB::transaction(function () use ($detalle, $request) {
                $detalle->update([
                    'descuento' => $request->descuento,
                ]);

                $detalle->pedido->calcularTotal();

                $pedidoSnap = $detalle->pedido->fresh();
                $emisorId = Auth::id();
                \Illuminate\Support\Facades\DB::afterCommit(fn () => PedidoActualizado::dispatch(
                    $pedidoSnap,
                    'descuento_linea_aplicado',
                    [
                        'mesa_id' => $pedidoSnap->mesa_id,
                        'mensaje' => __('pedidos.notif_line_discount', ['id' => $pedidoSnap->id]),
                    ],
                    $emisorId
                ));
            });

            $detalle->refresh();
            $detalle->pedido->refresh();

            AuditoriaService::registrar(
                'aplicar_descuento_linea',
                'detalle_pedido',
                $detalle->id,
                "Descuento de {$request->descuento} aplicado a {$detalle->producto->nombre}. Motivo: " . ($request->motivo ?? 'Sin motivo')
            );

            if ($this->esRequestAjax($request)) {
                return response()->json([
                    'success' => true,
                    'message' => __('common.discount_applied'),
                    'detalle' => [
                        'subtotal' => number_format($detalle->subtotal, 2),
                        'descuento' => number_format($detalle->descuento, 2),
                        'subtotal_con_descuento' => number_format($detalle->subtotal - $detalle->descuento, 2),
                    ],
                    'pedido' => $this->formatearDatosPedido($detalle->pedido),
                ]);
            }

            return back()->with('success', __('common.discount_applied'));
        } catch (\Illuminate\Validation\ValidationException $e) {
            return $this->responderError($request, 'Error de validación', $e->validator->errors()->first(), 422, $e->errors());
        } catch (\Exception $e) {
            \Illuminate\Support\Facades\Log::error('Error al aplicar descuento: ' . $e->getMessage());
            return $this->responderError($request, 'Error al guardar', 'Ocurrió un error al guardar el descuento.', 500);
        }
    }

    public function actualizarDetalle(Request $request, DetallePedido $detalle)
    {
        $detalle->load('pedido', 'producto');

        $request->validate([
            'observaciones' => 'nullable|string|max:500',
            'descuento' => [
                'nullable',
                'numeric',
                'min:0',
                'max:' . max(0, (float) $detalle->subtotal),
            ],
            'motivo' => 'nullable|string|max:500',
        ]);

        $validacion = $this->pedidoService->validarModificacionDetalle($detalle);
        if (!$validacion['valido']) {
            return $this->responderError($request, 'Error de validación', $validacion['mensaje'], 403);
        }

        if ($request->filled('descuento') && Auth::user()->can('aplicar descuentos')) {
            $errorLimite = $this->validarLimiteDescuento((float) $request->descuento, (float) $detalle->subtotal, Auth::user());
            if ($errorLimite !== null) {
                return $this->responderError($request, 'Error de validación', $errorLimite, 403);
            }
        }

        \Illuminate\Support\Facades\DB::transaction(function () use ($detalle, $request) {
            if ($request->has('observaciones')) {
                $detalle->update([
                    'observaciones' => $request->observaciones,
                ]);
            }

            if ($request->has('descuento') && Auth::user()->can('aplicar descuentos')) {
                $detalle->update([
                    'descuento' => $request->descuento,
                ]);

                AuditoriaService::registrar(
                    'aplicar_descuento_linea',
                    'detalle_pedido',
                    $detalle->id,
                    "Descuento de {$request->descuento} aplicado a {$detalle->producto->nombre}. Motivo: " . ($request->motivo ?? 'Sin motivo')
                );
            }

            $detalle->pedido->calcularTotal();

            $pedidoSnap = $detalle->pedido->fresh();
            $emisorId = Auth::id();
            \Illuminate\Support\Facades\DB::afterCommit(fn () => PedidoActualizado::dispatch(
                $pedidoSnap,
                'detalle_actualizado',
                [
                    'mesa_id' => $pedidoSnap->mesa_id,
                    'mensaje' => __('pedidos.notif_detail_updated', ['id' => $pedidoSnap->id]),
                ],
                $emisorId
            ));
        });

        $detalle->refresh();
        $detalle->pedido->refresh();

        if ($this->esRequestAjax($request)) {
            return response()->json([
                'success' => true,
                'message' => __('common.detail_updated'),
                'detalle' => [
                    'id' => $detalle->id,
                    'observaciones' => $detalle->observaciones,
                    'subtotal' => number_format($detalle->subtotal, 2),
                    'descuento' => number_format($detalle->descuento, 2),
                    'subtotal_con_descuento' => number_format($detalle->subtotal - $detalle->descuento, 2),
                ],
                'pedido' => $this->formatearDatosPedido($detalle->pedido),
            ]);
        }

        return back()->with('success', __('common.detail_updated'));
    }

    public function actualizarObservaciones(Request $request, DetallePedido $detalle)
    {
        $request->validate([
            'observaciones' => 'nullable|string|max:500',
        ]);

        $validacion = $this->pedidoService->validarModificacionDetalle($detalle);
        if (!$validacion['valido']) {
            return $this->responderError($request, 'Error de validación', $validacion['mensaje'], 403);
        }

        \Illuminate\Support\Facades\DB::transaction(function () use ($detalle, $request) {
            $detalle->update([
                'observaciones' => $request->observaciones,
            ]);

            $pedidoSnap = $detalle->pedido->fresh();
            $emisorId = Auth::id();
            \Illuminate\Support\Facades\DB::afterCommit(fn () => PedidoActualizado::dispatch(
                $pedidoSnap,
                'observaciones_actualizadas',
                [
                    'mesa_id' => $pedidoSnap->mesa_id,
                    'mensaje' => __('pedidos.notif_observations_updated', ['id' => $pedidoSnap->id]),
                ],
                $emisorId
            ));
        });

        $detalle->refresh();

        if ($this->esRequestAjax($request)) {
            return response()->json([
                'success' => true,
                'message' => __('common.observations_updated'),
                'detalle' => [
                    'id' => $detalle->id,
                    'observaciones' => $detalle->observaciones,
                ],
                'pedido' => $this->formatearDatosPedido($detalle->pedido),
            ]);
        }

        return back()->with('success', __('common.observations_updated'));
    }

    public function eliminarProducto(Request $request, DetallePedido $detalle)
    {
        $errorValidacion = null;
        $pedido = null;
        $productoNombre = '';
        $detalleId = $detalle->id;

        \Illuminate\Support\Facades\DB::transaction(function () use ($detalle, &$pedido, &$productoNombre, &$errorValidacion) {
            $pedidoRef = Pedido::whereKey($detalle->pedido_id)->first();
            $mesa = ($pedidoRef && $pedidoRef->mesa_id)
                ? Mesa::whereKey($pedidoRef->mesa_id)->lockForUpdate()->first()
                : null;

            $pedido = Pedido::whereKey($detalle->pedido_id)->lockForUpdate()->firstOrFail();
            $lockedDetalle = DetallePedido::whereKey($detalle->id)->lockForUpdate()->first();
            if (! $lockedDetalle) {
                return;
            }

            $validacion = $this->pedidoService->validarModificacionDetalle($lockedDetalle);
            if (! $validacion['valido']) {
                $errorValidacion = $validacion['mensaje'];

                return;
            }

            $productoNombre = $lockedDetalle->producto->nombre ?? '';
            $lockedDetalle->delete();
            $pedido->calcularTotal();

            if ($mesa && $pedido->detalles()->count() === 0 && ! Pedido::where('mesa_id', $mesa->id)->where('id', '!=', $pedido->id)->activos()->exists()) {
                $mesa->update(['estado' => 'libre']);
            }

            $pedidoSnapshot = $pedido->fresh();
            $emisorId = Auth::id();
            $nombreEliminado = $productoNombre;
            \Illuminate\Support\Facades\DB::afterCommit(fn () => PedidoActualizado::dispatch(
                $pedidoSnapshot,
                'producto_eliminado',
                [
                    'mesa_id' => $pedidoSnapshot->mesa_id,
                    'mensaje' => __('pedidos.notif_product_removed', ['product' => $nombreEliminado, 'id' => $pedidoSnapshot->id]),
                ],
                $emisorId
            ));
        }, 3);

        if ($errorValidacion !== null) {
            return $this->responderError($request, __('common.validation_error'), $errorValidacion, 403);
        }

        if ($productoNombre !== '') {
            AuditoriaService::registrar(
                'eliminar_producto_pedido',
                'detalle_pedido',
                $detalleId,
                "Producto {$productoNombre} eliminado del pedido {$pedido->id}"
            );
        }

        $pedido->refresh();

        if ($this->esRequestAjax($request)) {
            return response()->json([
                'success' => true,
                'message' => __('productos.product_deleted_from_order'),
                'pedido' => $this->formatearDatosPedido($pedido),
            ]);
        }

        return back()->with('success', __('productos.product_deleted_from_order'));
    }

    public function enviarACocina(Request $request, Pedido $pedido)
    {
        try {
            $resultado = $this->envioService->enviar($pedido);
            $mensajeComandasTexto = $resultado['mensaje'];
            $pedido = $resultado['pedido'];

            if ($this->esRequestAjax($request)) {
                return response()->json([
                    'success' => true,
                    'message' => __('pedidos.order_sent', ['comandas' => $mensajeComandasTexto]),
                    'pedido' => [
                        'id' => $pedido->id,
                        'estado' => $pedido->estado,
                        'enviado_a_cocina_at' => $pedido->enviado_a_cocina_at ? $pedido->enviado_a_cocina_at->toDateTimeString() : null,
                    ]
                ]);
            }

            if (!$pedido->mesa) {
                return redirect()->route('caja.venta-para-llevar')
                    ->with('success', __('pedidos.order_sent', ['comandas' => $mensajeComandasTexto]));
            }

            return redirect()->route('mesas.index')
                ->with('success', __('pedidos.order_sent', ['comandas' => $mensajeComandasTexto]));
        } catch (\InvalidArgumentException $e) {
            return $this->responderError($request, 'Error de validación', $e->getMessage(), 422);
        } catch (\Exception $e) {
            \Illuminate\Support\Facades\Log::error('Error al enviar pedido a cocina: ' . $e->getMessage());
            return $this->responderError($request, 'Error al enviar', 'Ocurrió un error al enviar el pedido.', 500);
        }
    }

    public function solicitarCuenta(Pedido $pedido)
    {
        if (!Auth::user()->can('solicitar cuenta')) {
            return back()->withErrors(['error' => __('pedidos.order_no_permission')]);
        }

        if (!TurnoCaja::hayCajaAbierta()) {
            return back()->withErrors(['error' => __('pedidos.order_cannot_request_bill')]);
        }

        $noListo = false;

        \Illuminate\Support\Facades\DB::transaction(function () use (&$pedido, &$noListo) {
            $mesa = $pedido->mesa_id ? Mesa::whereKey($pedido->mesa_id)->lockForUpdate()->first() : null;
            $pedido = Pedido::whereKey($pedido->id)->lockForUpdate()->firstOrFail();

            if (! in_array($pedido->estado, ['lista', 'en_preparacion'], true)) {
                $noListo = true;

                return;
            }

            $pedido->update(['estado' => 'pendiente_pago']);

            if ($mesa) {
                $mesa->update(['estado' => 'pagando']);
            }

            AuditoriaService::registrar(
                'solicitar_cuenta',
                'pedidos',
                $pedido->id,
                "Cuenta solicitada para pedido {$pedido->id}"
            );

            $pedido->refresh();
            $emisorId = Auth::id();
            \Illuminate\Support\Facades\DB::afterCommit(fn () => CuentaSolicitada::dispatch($pedido, $emisorId));
        }, 3);

        if ($noListo) {
            return back()->withErrors(['error' => __('pedidos.order_not_ready')]);
        }

        if (!$pedido->mesa_id) {
            return redirect()->route('caja.venta-para-llevar')->with('success', __('pedidos.bill_requested'));
        }

        return redirect()->route('mesas.index')->with('success', __('pedidos.bill_requested'));
    }

    public function anular(Request $request, Pedido $pedido)
    {
        if (!TurnoCaja::hayCajaAbierta()) {
            return back()->withErrors(['error' => __('caja.order_cannot_cancel')]);
        }

        $user = Auth::user();
        if (!$user->can('anular pedidos') && !$user->isSupervisor() && !$user->isAdministrador()) {
            abort(403, __('pedidos.only_supervisors_void'));
        }

        $request->validate([
            'motivo' => 'required|string|max:500',
        ]);

        $noPermitido = false;

        \Illuminate\Support\Facades\DB::transaction(function () use ($pedido, $request, &$noPermitido) {
            $mesa = $pedido->mesa_id ? Mesa::whereKey($pedido->mesa_id)->lockForUpdate()->first() : null;
            $lockedPedido = Pedido::whereKey($pedido->id)->lockForUpdate()->firstOrFail();

            if ($lockedPedido->estado === 'pagado' || $lockedPedido->estado === 'parcialmente_pagado') {
                $noPermitido = true;

                return;
            }

            if (str_starts_with((string) $lockedPedido->estado, 'cancelado')) {
                return;
            }

            $lockedPedido->update([
                'estado' => 'cancelado_con_consumo',
            ]);

            if ($mesa && ! Pedido::where('mesa_id', $mesa->id)->activos()->exists()) {
                $mesa->update(['estado' => 'libre']);
            }

            AuditoriaService::registrar(
                'anular_pedido',
                'pedidos',
                $lockedPedido->id,
                "Pedido {$lockedPedido->id} anulado. Motivo: {$request->motivo}"
            );

            $pedidoSnapshot = $lockedPedido->fresh();
            $emisorId = Auth::id();
            $motivo = (string) $request->motivo;
            \Illuminate\Support\Facades\DB::afterCommit(fn () => PedidoActualizado::dispatch(
                $pedidoSnapshot,
                'pedido_anulado',
                [
                    'mesa_id' => $pedidoSnapshot->mesa_id,
                    'motivo' => $motivo,
                    'mensaje' => __('pedidos.notif_order_voided', ['id' => $pedidoSnapshot->id, 'reason' => $motivo]),
                ],
                $emisorId
            ));
        }, 3);

        if ($noPermitido) {
            return back()->withErrors(['error' => __('pedidos.cannot_cancel_paid_order')]);
        }

        return redirect()->route('mesas.index')->with('success', __('caja.order_cancelled'));
    }

    public function eliminarBorrador(Pedido $pedido)
    {
        if (!TurnoCaja::hayCajaAbierta()) {
            return back()->withErrors(['error' => __('pedidos.order_cannot_delete')]);
        }

        $error = null;

        \Illuminate\Support\Facades\DB::transaction(function () use ($pedido, &$error) {
            $mesa = $pedido->mesa_id ? Mesa::whereKey($pedido->mesa_id)->lockForUpdate()->first() : null;
            $lockedPedido = Pedido::whereKey($pedido->id)->lockForUpdate()->first();

            if (! $lockedPedido) {
                return;
            }

            if ($lockedPedido->estado !== 'borrador') {
                $error = __('pedidos.order_only_drafts');

                return;
            }

            $tieneComandas = $lockedPedido->detalles()->whereHas('detallesComanda')->exists();
            if ($tieneComandas) {
                $error = __('caja.order_already_sent');

                return;
            }

            $pedidoId = $lockedPedido->id;
            $pedidoSnapshot = clone $lockedPedido;
            $mesaId = $lockedPedido->mesa_id;
            $lockedPedido->detalles()->delete();
            $lockedPedido->delete();

            if ($mesa && ! Pedido::where('mesa_id', $mesa->id)->activos()->exists()) {
                $mesa->update(['estado' => 'libre']);
            }

            AuditoriaService::registrar(
                'eliminar_borrador',
                'pedidos',
                $pedidoId,
                "Borrador #{$pedidoId} eliminado por " . Auth::user()->name
            );

            $emisorId = Auth::id();
            \Illuminate\Support\Facades\DB::afterCommit(fn () => PedidoActualizado::dispatch(
                $pedidoSnapshot,
                'borrador_eliminado',
                [
                    'mesa_id' => $mesaId,
                    'mensaje' => __('pedidos.notif_draft_deleted', ['id' => $pedidoId]),
                ],
                $emisorId
            ));
        }, 3);

        if ($error !== null) {
            return back()->withErrors(['error' => $error]);
        }

        return redirect()->route('caja.index')->with('success', __('pedidos.order_deleted'));
    }

    private function esRequestAjax(Request $request): bool
    {
        return $request->ajax()
            || $request->wantsJson()
            || $request->header('X-Requested-With') === 'XMLHttpRequest';
    }

    private function responderError(Request $request, string $error, string $mensaje, int $codigo = 400, ?array $errores = null)
    {
        if ($this->esRequestAjax($request)) {
            $response = [
                'success' => false,
                'error' => $error,
                'message' => $mensaje,
            ];

            if ($errores) {
                $response['errors'] = $errores;
            }

            return response()->json($response, $codigo);
        }

        return back()->withErrors(['error' => $mensaje]);
    }

    private function formatearDatosPedido(Pedido $pedido): array
    {
        $datos = [
            'id' => $pedido->id,
            'estado' => $pedido->estado,
            'subtotal' => number_format($pedido->subtotal, 2),
            'impuesto' => number_format($pedido->impuesto, 2),
            'descuento' => number_format($pedido->descuento, 2),
            'total' => number_format($pedido->total, 2),
        ];

        if (request()->header('X-POS-Cart') === 'html') {
            $pedido->loadMissing(['detalles.producto.categoria', 'detalles.detallesComanda']);
            $datos['cart_html'] = view('pedidos.partials.cart', $this->datosCarrito($pedido))->render();
        }

        return $datos;
    }

    private function formatearDatosDetalle(DetallePedido $detalle): ?array
    {
        if (!$detalle) {
            return null;
        }

        $detalle->load('producto');

        return [
            'id' => $detalle->id,
            'producto_id' => $detalle->producto_id,
            'producto_nombre' => $detalle->producto->nombre ?? 'N/A',
            'cantidad' => $detalle->cantidad,
            'precio_unitario' => number_format($detalle->precio_unitario, 2),
            'subtotal' => number_format($detalle->subtotal, 2),
            'descuento' => number_format($detalle->descuento, 2),
            'observaciones' => $detalle->observaciones,
        ];
    }

    public function cancelarPedido(Request $request, Pedido $pedido)
    {
        try {
            $usuario = Auth::user();
            if (!$usuario || (!$usuario->can('anular pedidos') && !$usuario->isSupervisor() && !$usuario->isAdministrador())) {
                return response()->json([
                    'success' => false,
                    'message' => __('pedidos.no_permission_cancel')
                ], 403);
            }

            $request->validate([
                'tipo_cancelacion' => 'required|in:completo,parcial',
                'motivo' => 'required|string|max:255',
                'observaciones' => 'nullable|string|max:500',
                'productos' => 'nullable|array',
                'productos.*' => 'integer',
            ]);

            if (!TurnoCaja::hayCajaAbierta()) {
                return response()->json([
                    'success' => false,
                    'message' => __('caja.order_cannot_cancel')
                ], 403);
            }

            $estadosPermitidos = ['borrador', 'en_preparacion', 'lista', 'pendiente_pago', 'pagando'];
            $tipoCancelacion = $request->tipo_cancelacion;
            $monto = 0;
            $detallesCancelados = [];
            $estadoInvalido = false;

            \Illuminate\Support\Facades\DB::transaction(function () use (
                &$pedido,
                $estadosPermitidos,
                $tipoCancelacion,
                $request,
                $usuario,
                &$monto,
                &$detallesCancelados,
                &$estadoInvalido
            ) {
                // Orden canónico: mesa (si existe) -> pedido para evitar deadlocks con apertura/liberación de mesa.
                $mesa = null;
                if ($pedido->mesa_id) {
                    $mesa = Mesa::whereKey($pedido->mesa_id)->lockForUpdate()->first();
                }

                $pedido = Pedido::whereKey($pedido->id)->lockForUpdate()->firstOrFail();

                if (! in_array($pedido->estado, $estadosPermitidos, true)) {
                    $estadoInvalido = true;

                    return;
                }

                $pedido->load(['mesa', 'detalles.producto']);

                if ($tipoCancelacion === 'completo') {
                    $monto = $pedido->total;
                    $detallesCancelados = $pedido->detalles->pluck('id')->toArray();
                    $nuevoEstado = $pedido->estado === 'borrador' ? 'cancelado_sin_consumo' : 'cancelado_con_consumo';
                    $pedido->detalles()->delete();
                    $pedido->update(['estado' => $nuevoEstado, 'total' => 0, 'subtotal' => 0, 'impuesto' => 0]);
                } else {
                    $productosIds = $request->productos ?? [];
                    $detalles = $pedido->detalles()->whereIn('id', $productosIds)->get();
                    foreach ($detalles as $detalle) {
                        $monto += $detalle->subtotal - $detalle->descuento;
                        $detallesCancelados[] = $detalle->id;
                        $detalle->delete();
                    }
                    $pedido->calcularTotal();
                }

                if ($mesa && $pedido->detalles()->count() === 0 && ! Pedido::where('mesa_id', $mesa->id)->activos()->exists()) {
                    $mesa->update(['estado' => 'libre']);
                }

                AuditoriaService::registrar(
                    'cancelar_' . $tipoCancelacion . '_pedido',
                    'pedidos',
                    $pedido->id,
                    "Pedido #{$pedido->id} cancelado ({$tipoCancelacion}). " .
                    "Motivo: {$request->motivo}. " .
                    "Monto: S/. " . number_format($monto, 2) . ". " .
                    "Usuario: {$usuario->name}. " .
                    "Observaciones: {$request->observaciones}"
                );

                $pedidoSnapshot = $pedido->fresh();
                $emisorId = $usuario->id;
                $motivoCancelacion = (string) $request->motivo;
                \Illuminate\Support\Facades\DB::afterCommit(fn () => PedidoActualizado::dispatch(
                    $pedidoSnapshot,
                    'pedido_cancelado',
                    [
                        'mesa_id' => $pedidoSnapshot->mesa_id,
                        'tipo_cancelacion' => $tipoCancelacion,
                        'motivo' => $motivoCancelacion,
                        'mensaje' => __('pedidos.notif_order_cancelled', ['id' => $pedidoSnapshot->id, 'type' => $tipoCancelacion]),
                    ],
                    $emisorId
                ));
            }, 3);

            if ($estadoInvalido) {
                return response()->json([
                    'success' => false,
                    'message' => __('pedidos.cannot_cancel_paid_order'),
                ], 403);
            }

            return response()->json([
                'success' => true,
                'message' => __('pedidos.order_cancelled'),
                'data' => [
                    'pedido_id' => $pedido->id,
                    'tipo' => $tipoCancelacion,
                    'monto' => number_format($monto, 2),
                ]
            ]);
        } catch (\Illuminate\Validation\ValidationException $e) {
            return response()->json([
                'success' => false,
                'message' => __('common.validation_error'),
                'errors' => $e->errors()
            ], 422);
        } catch (\Exception $e) {
            \Illuminate\Support\Facades\Log::error('Error al cancelar pedido: ' . $e->getMessage());
            return response()->json([
                'success' => false,
                'message' => __('common.error_occurred')
            ], 500);
        }
    }

    private function validarLimiteDescuento(float $descuento, float $base, ?\App\Models\User $usuario): ?string
    {
        if ($descuento <= 0 || $base <= 0) {
            return null;
        }

        $porcentaje = ($descuento / $base) * 100;
        $descuentoMaximo = (float) \App\Models\Configuracion::obtener('descuento_maximo', 100);
        if ($descuentoMaximo > 0 && $porcentaje > $descuentoMaximo && !($usuario && $usuario->isAdministrador())) {
            return "El descuento supera el máximo permitido ({$descuentoMaximo}%).";
        }

        $requiereAuth = filter_var(
            \App\Models\Configuracion::obtener('requiere_autorizacion_descuento', false),
            FILTER_VALIDATE_BOOLEAN
        );
        $limiteAuth = (float) \App\Models\Configuracion::obtener('limite_autorizacion_descuento', 0);

        if (
            $requiereAuth
            && $limiteAuth > 0
            && $porcentaje > $limiteAuth
            && !($usuario && ($usuario->can('autorizar descuentos') || $usuario->isSupervisor() || $usuario->isAdministrador()))
        ) {
            return "Descuentos mayores al {$limiteAuth}% requieren autorización de un supervisor.";
        }

        return null;
    }

    public function obtenerDetallesProductos(Pedido $pedido)
    {
        $pedido->load(['detalles.producto']);

        $productos = $pedido->detalles->map(function ($detalle) {
            return [
                'id' => $detalle->id,
                'nombre' => $detalle->producto->nombre,
                'subtotal' => number_format($detalle->subtotal, 2),
                'cantidad' => $detalle->cantidad,
            ];
        });

        return response()->json([
            'success' => true,
            'productos' => $productos
        ]);
    }
}
