<?php

namespace App\Http\Controllers;

use App\Models\Cliente;
use App\Models\DetallePedido;
use App\Models\Pedido;
use App\Models\TurnoCaja;
use App\Services\Caja\AperturaCajaService;
use App\Services\Caja\CierreCajaService;
use App\Services\Caja\HistorialCajaService;
use App\Services\Pago\ProcesarPagoService;
use App\Services\Pago\CuentaSeparadaService;
use App\Services\Pedido\CorreccionPedidoService;
use App\Services\Pedido\DescuentoPedidoService;
use App\Services\PedidoService;
use App\Services\DivisionCuentaService;
use App\Services\CajaVistaService;
use App\Services\PedidoFormatoService;
use App\Services\ValidacionPedidoService;
use App\Http\Controllers\Concerns\RespondeJson;
use App\Http\Requests\AbrirCajaRequest;
use App\Http\Requests\CerrarCajaRequest;
use App\Http\Requests\ProcesarPagoRequest;
use App\Http\Requests\ProcesarCuentaSeparadaRequest;
use App\Http\Requests\DividirCuentaRequest;
use App\Http\Requests\AplicarDescuentoRequest;
use Illuminate\Http\Request;
use Illuminate\Foundation\Auth\Access\AuthorizesRequests;
use Illuminate\Support\Facades\Log;

class CajaController extends Controller
{
    use RespondeJson, AuthorizesRequests;

    private const BILLETES_DENOMINACIONES = [10, 20, 50, 100, 200];
    private const MONEDAS_DENOMINACIONES = [5, 2, 1, 0.5, 0.2, 0.1];
    private const PAGINACION_HISTORIAL = 20;
    private const LIMITE_HISTORIAL_TURNOS = 20;

    public function __construct(
        private AperturaCajaService $aperturaCajaService,
        private CierreCajaService $cierreCajaService,
        private HistorialCajaService $historialCajaService,
        private ProcesarPagoService $procesarPagoService,
        private CuentaSeparadaService $cuentaSeparadaService,
        private CorreccionPedidoService $correccionPedidoService,
        private DescuentoPedidoService $descuentoPedidoService,
        private PedidoService $pedidoService,
        private DivisionCuentaService $divisionCuentaService,
        private CajaVistaService $cajaVistaService,
        private PedidoFormatoService $formatoService,
        private ValidacionPedidoService $validacionService
    ) {}

    public function index()
    {
        $turnoCaja = TurnoCaja::getTurnoAbierto();
        if (!$turnoCaja) {
            return redirect()->route('caja.abrir-vista');
        }

        $datos = $this->cajaVistaService->prepararDatosIndex($turnoCaja);
        return view('caja.index', array_merge($datos, ['turnoCaja' => $turnoCaja]));
    }

    public function abrirVista()
    {
        $turnoCaja = TurnoCaja::getTurnoAbierto();
        if ($turnoCaja) {
            return redirect()->route('caja.index')->with('info', __('common.cash_already_open'));
        }

        $historialTurnos = TurnoCaja::with('cajero', 'pagos')
            ->orderBy('fecha_apertura', 'desc')
            ->limit(self::LIMITE_HISTORIAL_TURNOS)
            ->get();

        $turnoIds = $historialTurnos->pluck('id');
        $totalPedidosPorTurno = \Illuminate\Support\Facades\DB::table('pagos')
            ->join('pedidos', 'pagos.pedido_id', '=', 'pedidos.id')
            ->whereIn('pagos.turno_caja_id', $turnoIds)
            ->where('pedidos.estado', 'pagado')
            ->selectRaw('pagos.turno_caja_id, COUNT(DISTINCT pedidos.id) as total')
            ->groupBy('pagos.turno_caja_id')
            ->pluck('total', 'turno_caja_id');

        foreach ($historialTurnos as $turno) {
            $turno->total_ventas = $turno->pagos->sum('monto');
            $turno->total_pedidos = $totalPedidosPorTurno->get($turno->id, 0);
            $turno->monto_esperado = $turno->monto_apertura + $turno->total_ventas;
        }

        $billetes = self::BILLETES_DENOMINACIONES;
        $monedas = self::MONEDAS_DENOMINACIONES;

        return view('caja.abrir', compact('historialTurnos', 'billetes', 'monedas'));
    }

    public function abrir(AbrirCajaRequest $request)
    {
        try {
            $this->aperturaCajaService->abrir($request->validated());
        } catch (\RuntimeException $e) {
            return back()->withErrors(['error' => $e->getMessage()]);
        }
        return redirect()->route('caja.index')->with('success', __('common.cash_opened'));
    }

    public function resumenCerrar(Request $request)
    {
        $turnoCaja = $request->attributes->get('turnoCaja') ?? TurnoCaja::getTurnoAbierto();
        if (!$turnoCaja) {
            return $this->jsonError(__('common.cash_closed_error'), 400);
        }

        $validacion = $this->validacionService->validarPedidosPendientes();
        if (!$validacion['valido']) {
            return $this->jsonError($validacion['mensaje'], 400);
        }

        $resumen = $this->cierreCajaService->obtenerResumen($turnoCaja);
        return $this->jsonSuccess($resumen);
    }

    public function cerrar(CerrarCajaRequest $request)
    {
        $turnoCaja = $request->attributes->get('turnoCaja') ?? TurnoCaja::getTurnoAbierto();
        if (!$turnoCaja) {
            return $this->responder($request, null, null, 'caja.abrir-vista')
                ->withErrors(['error' => __('common.cash_closed_error')]);
        }

        $this->authorize('close', $turnoCaja);

        $validacion = $this->validacionService->validarPedidosPendientes();
        if (!$validacion['valido']) {
            return $this->responder($request, null, null)
                ->withErrors(['error' => $validacion['mensaje']]);
        }

        $this->cierreCajaService->cerrar(
            $turnoCaja,
            $request->monto_cierre,
            $request->observaciones_cierre
        );

        return $this->responder(
            $request,
            null,
            __('common.cash_closed'),
            'caja.abrir-vista'
        );
    }

    public function mostrarPago(Pedido $pedido)
    {
        $this->authorize('viewPayment', $pedido);

        $validacion = $this->validacionService->puedeProcesarPago($pedido);
        if (!$validacion['valido']) {
            return back()->withErrors(['error' => $validacion['error']]);
        }

        $pedido->load(['mesa', 'usuario', 'cliente', 'detalles.producto.categoria', 'detalles.detallesComanda', 'pagos.detalles'])
            ->loadCount(['detalles', 'pagos']);

        $pedido->calcularTotal();
        $pedido->total_detalles = $pedido->detalles_count;
        $pedido->total_pagos = $pedido->pagos_count;

        $estadoDetalles = app(\App\Services\PagoService::class)->obtenerEstadoPagosDetalles($pedido);
        $datosFormateados = $this->formatoService->formatearDatosPago($pedido, $estadoDetalles);
        $clientes = Cliente::activos()->orderBy('nombre')->get();

        return view('caja.pago', array_merge(
            ['pedido' => $pedido, 'clientes' => $clientes, 'estadoDetalles' => $estadoDetalles],
            $datosFormateados
        ));
    }

    public function procesarPago(ProcesarPagoRequest $request, Pedido $pedido)
    {
        $this->authorize('processPayment', $pedido);

        $validacion = $this->validacionService->puedeProcesarPago($pedido);
        if (!$validacion['valido']) {
            return back()->withErrors(['error' => $validacion['error']]);
        }

        $turnoCaja = $request->attributes->get('turnoCaja') ?? TurnoCaja::getTurnoAbierto();

        try {
            $resultado = $this->procesarPagoService->procesar(
                $pedido,
                $request->validated(),
                $turnoCaja
            );

            // Obtener el tipo de documento del request o del pedido
            $tipoDocumento = $request->input('tipo_documento') ?? $resultado['pedido']->tipo_documento ?? 'boleta';
            
            return $this->jsonSuccess([
                'message' => $resultado['mensaje'],
                'ticket_html' => $resultado['ticket_html'],
                'pedido_id' => $resultado['pedido']->id,
                'pedido_estado' => $resultado['pedido']->estado,
                'tipo_documento' => $tipoDocumento
            ]);
        } catch (\InvalidArgumentException $e) {
            return back()->withErrors(['error' => $e->getMessage()]);
        }
    }

    public function aplicarDescuento(AplicarDescuentoRequest $request, Pedido $pedido)
    {
        $this->authorize('applyDiscount', $pedido);

        $pedido->calcularTotal();
        $maximoPermitido = (float) $pedido->subtotal + (float) $pedido->impuesto;

        if ((float) $request->descuento > $maximoPermitido) {
            return back()->withErrors(['descuento' => 'El descuento no puede superar el total del pedido.']);
        }

        $usuario = \Illuminate\Support\Facades\Auth::user();
        $porcentaje = $maximoPermitido > 0 ? ((float) $request->descuento / $maximoPermitido) * 100 : 0;
        $descuentoMaximo = (float) \App\Models\Configuracion::obtener('descuento_maximo', 100);
        if ($descuentoMaximo > 0 && $porcentaje > $descuentoMaximo && !($usuario && $usuario->isAdministrador())) {
            return back()->withErrors(['descuento' => "El descuento supera el máximo permitido ({$descuentoMaximo}%)."]);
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
            return back()->withErrors(['descuento' => "Descuentos mayores al {$limiteAuth}% requieren autorización de un supervisor."]);
        }

        $this->descuentoPedidoService->aplicar(
            $pedido,
            $request->descuento,
            $request->motivo
        );

        return back()->with('success', __('common.discount_applied'));
    }

    public function dividirCuentaPorItems(DividirCuentaRequest $request, Pedido $pedido)
    {
        $this->authorize('processPayment', $pedido);

        $validacionPago = $this->validacionService->puedeProcesarPago($pedido);
        if (!$validacionPago['valido']) {
            return back()->withErrors(['error' => $validacionPago['error']]);
        }

        $pedido->load(['detalles.producto']);

        $validacion = $this->divisionCuentaService::validarDivisionItems(
            $request->divisiones,
            $pedido
        );

        if (!$validacion['valid']) {
            return back()->withErrors(['error' => implode('. ', $validacion['errors'])]);
        }

        $turnoCaja = $request->attributes->get('turnoCaja') ?? TurnoCaja::getTurnoAbierto();
        $pagoService = app(\App\Services\PagoService::class);
        $pagos = [];

        try {
            \Illuminate\Support\Facades\DB::transaction(function () use (&$pedido, $request, $turnoCaja, $pagoService, &$pagos) {
                if ($turnoCaja) {
                    $turnoActual = TurnoCaja::whereKey($turnoCaja->id)->sharedLock()->first();
                    if (! $turnoActual || $turnoActual->estado !== 'abierta') {
                        throw new \InvalidArgumentException(__('caja.cash_not_open_cannot_pay'));
                    }
                    $turnoCaja = $turnoActual;
                }

                $pedido = Pedido::whereKey($pedido->id)->lockForUpdate()->firstOrFail();

                if ($pedido->estado === 'pagado') {
                    throw new \InvalidArgumentException(__('caja.order_already_paid_completely'));
                }

                if (str_starts_with((string) $pedido->estado, 'cancelado')) {
                    throw new \InvalidArgumentException(__('caja.cannot_charge_cancelled_order'));
                }

                $pedido->load(['detalles.producto']);

                $pagos = $pagoService->procesarDivisionItems(
                    $pedido,
                    $request->divisiones,
                    $turnoCaja
                );

                $pagoService->actualizarEstadoPedido($pedido);

                \App\Services\AuditoriaService::registrar(
                    'dividir_cuenta_items',
                    'pedidos',
                    $pedido->id,
                    "Cuenta dividida por ítems en " . count($pagos) . " pagos. Total: {$pedido->total}"
                );

                $pedido->refresh();
                if ($pedido->estado === 'pagado') {
                    \Illuminate\Support\Facades\DB::afterCommit(
                        fn () => event(new \App\Events\PagoCompletado($pedido, $pagos))
                    );
                }
            }, 3);
        } catch (\InvalidArgumentException $e) {
            return back()->withErrors(['error' => $e->getMessage()]);
        }


        return redirect()->route('caja.ticket', $pedido)
            ->with('success', __('common.split_account_payments_registered'));
    }

    public function calcularDivisionItems(Request $request, Pedido $pedido)
    {
        $request->validate([
            'detalle_ids' => 'required|array|min:1',
            'detalle_ids.*' => 'required|integer|exists:detalle_pedido,id',
        ]);

        try {
            $resultado = $this->divisionCuentaService::calcularMontoDivision(
                $request->detalle_ids,
                $pedido
            );
            return $this->jsonSuccess($resultado);
        } catch (\Exception $e) {
            return $this->jsonError($e->getMessage(), 422);
        }
    }

    public function validarDivisionItems(Request $request, Pedido $pedido)
    {
        $request->validate([
            'divisiones' => 'required|array|min:1',
            'divisiones.*.detalle_ids' => 'required|array|min:1',
        ]);

        $resultado = $this->divisionCuentaService::validarDivisionItems(
            $request->divisiones,
            $pedido
        );

        return $this->jsonSuccess([
            'valid' => $resultado['valid'],
            'errors' => $resultado['errors'],
            'total_dividido' => $resultado['total_dividido'],
            'total_pedido' => $resultado['total_pedido'],
            'diferencia' => $resultado['diferencia'],
        ]);
    }

    public function calcularTotalesPagos(Request $request, Pedido $pedido)
    {
        try {
            $request->validate([
                'pagos' => 'required|array',
                'pagos.*.monto' => 'required|numeric',
            ]);

            $pedido->load('pagos');
            $pedido->calcularTotal();

            $montoPagado = $pedido->pagos->sum('monto');
            $totalPedido = $pedido->total;

            $resultado = $this->divisionCuentaService::calcularTotalesPagos(
                $request->pagos,
                $montoPagado,
                $totalPedido
            );

            Log::debug('calcularTotalesPagos - Resultado:', $resultado);

            return $this->jsonSuccess($resultado);
        } catch (\Exception $e) {
            Log::error('Error en calcularTotalesPagos', [
                'message' => $e->getMessage(),
                'trace' => $e->getTraceAsString(),
                'pedido_id' => $pedido->id ?? null,
                'request_data' => $request->all()
            ]);

            return $this->jsonError(__('caja.error_calculating_totals'), 500);
        }
    }

    public function calcularCambio(Request $request)
    {
        $request->validate([
            'monto_a_pagar' => 'required|numeric',
            'monto_recibido' => 'required|numeric',
        ]);

        $resultado = $this->divisionCuentaService::calcularCambio(
            $request->monto_a_pagar,
            $request->monto_recibido
        );

        return $this->jsonSuccess($resultado);
    }

    public function calcularCuentaSeparada(Request $request, Pedido $pedido)
    {
        $request->validate([
            'detalle_ids' => 'required|array|min:1',
            'detalle_ids.*' => 'required|integer|exists:detalle_pedido,id',
        ]);

        $estadoDetalles = app(\App\Services\PagoService::class)->obtenerEstadoPagosDetalles($pedido);

        try {
            $resultado = $this->divisionCuentaService::calcularMontoCuentaSeparada(
                $request->detalle_ids,
                $pedido,
                $estadoDetalles
            );
            return $this->jsonSuccess($resultado);
        } catch (\Exception $e) {
            return $this->jsonError($e->getMessage(), 422);
        }
    }

    public function procesarCuentaSeparada(ProcesarCuentaSeparadaRequest $request, Pedido $pedido)
    {
        $this->authorize('processPayment', $pedido);

        $validacion = $this->validacionService->puedeProcesarPago($pedido);
        if (!$validacion['valido']) {
            return $this->jsonError($validacion['error'], 422);
        }

        $turnoCaja = $request->attributes->get('turnoCaja') ?? TurnoCaja::getTurnoAbierto();

        try {
            $resultado = $this->cuentaSeparadaService->procesar(
                $pedido,
                $request->validated(),
                $turnoCaja
            );

            $pagosFormateados = $resultado['pedido']->pagos->map(fn($p) => [
                'id' => $p->id,
                'metodo_pago' => $p->metodo_pago,
                'monto' => $p->monto,
                'created_at' => $p->created_at->toISOString(),
            ]);

            $docTipo = __('caja.doc_type_' . $request->tipo_documento);
            return $this->jsonSuccess([
                'message' => __('caja.separate_account_processed', ['document' => $docTipo]),
                'ticket_html' => $resultado['ticket_html'],
                'cuenta_index' => $request->cuenta_index,
                'pedido_id' => $resultado['pedido']->id,
                'pedido_estado' => $resultado['pedido']->estado,
                'tipo_documento' => $request->tipo_documento,
                'detalle_ids_pagados' => $request->detalle_ids,
                'detalles_completamente_pagados' => $resultado['detalles_completamente_pagados'],
                'monto_pagado_total' => $resultado['monto_pagado_total'],
                'monto_pendiente' => $resultado['monto_pendiente'],
                'pagos' => $pagosFormateados
            ]);
        } catch (\InvalidArgumentException $e) {
            return $this->jsonError($e->getMessage(), 422);
        }
    }

    public function ticket(Pedido $pedido)
    {
        $pedido->load([
            'mesa',
            'usuario',
            'cliente',
            'detalles.producto.categoria',
            'pagos.cajero',
            'pagos.turnoCaja',
            'factura'
        ])->loadCount('pagos');

        $pedido->tiene_pagos = $pedido->pagos_count > 0;
        $tipoDocumento = $pedido->tipo_documento ?? 'boleta';

        if ($tipoDocumento === 'factura' && $pedido->factura) {
            return redirect()->route('facturas.factura', $pedido);
        }

        return redirect()->route('facturas.boleta', $pedido);
    }

    public function ventaParaLlevar()
    {
        $turnoCaja = TurnoCaja::getTurnoAbierto();
        if (!$turnoCaja) {
            return redirect()->route('caja.abrir-vista');
        }

        $datos = $this->cajaVistaService->prepararDatosVentaParaLlevar();
        return view('caja.venta-para-llevar', array_merge($datos, ['turnoCaja' => $turnoCaja]));
    }

    public function crearPedidoParaLlevar(Request $request)
    {
        $validated = $request->validate([
            'producto_id' => 'required|exists:productos,id',
            'cantidad' => 'required|numeric|min:0.01',
            'observaciones' => 'nullable|string|max:500',
            'mesa_id' => 'nullable|exists:mesas,id',
            'tipo_venta' => 'required|in:para_llevar,mesa',
        ]);

        $turnoCaja = $request->attributes->get('turnoCaja') ?? TurnoCaja::getTurnoAbierto();
        if (!$turnoCaja) {
            return $this->jsonError(__('common.cash_closed_error'), 403);
        }

        try {
            $resultado = $this->pedidoService->agregarProductoVentaRapida($validated);

            return $this->jsonSuccess([
                'message' => $resultado['mensaje'],
                'pedido' => [
                    'id' => $resultado['pedido']->id,
                    'subtotal' => number_format($resultado['pedido']->subtotal, 2),
                    'impuesto' => number_format($resultado['pedido']->impuesto, 2),
                    'total' => number_format($resultado['pedido']->total, 2),
                ]
            ]);
        } catch (\InvalidArgumentException $e) {
            return $this->jsonError($e->getMessage(), 422);
        }
    }

    public function historial(Request $request)
    {
        $filtros = $request->only(['fecha_inicio', 'fecha_fin', 'estado', 'cajero_id']);
        $filtros['per_page'] = self::PAGINACION_HISTORIAL;

        $turnos = $this->historialCajaService->obtenerHistorial($filtros);
        $cajeros = \App\Models\User::whereHas('roles', function ($q) {
            $q->where('name', 'cajero');
        })->get();

        return view('caja.historial', compact('turnos', 'cajeros'));
    }

    public function showTurno(TurnoCaja $turnoCaja)
    {
        $this->authorize('view', $turnoCaja);

        $datos = $this->historialCajaService->obtenerDetalleTurno($turnoCaja);

        return view('caja.show-turno', $datos);
    }

    public function destroyTurno(TurnoCaja $turnoCaja)
    {
        $this->authorize('delete', $turnoCaja);

        $turnoCaja->delete();

        return redirect()->route('caja.historial')
            ->with('success', __('common.cash_shift_deleted'));
    }

    public function verPedido(Pedido $pedido)
    {
        $this->authorize('view', $pedido);

        if ($pedido->estado !== 'pagado') {
            return back()->withErrors(['error' => __('pedidos.order_not_paid')]);
        }

        $pedido->load(['mesa', 'usuario', 'cliente', 'detalles.producto.categoria', 'pagos.turnoCaja', 'factura'])
            ->loadCount('pagos');

        $pedido->tiene_pagos = $pedido->pagos_count > 0;

        return view('caja.ver-pedido', compact('pedido'));
    }

    public function editarPedidoPagado(Pedido $pedido)
    {
        $this->authorize('correctPaidOrder', $pedido);

        if ($pedido->estado !== 'pagado') {
            return back()->withErrors(['error' => __('pedidos.order_not_paid')]);
        }

        $pedido->load(['mesa', 'usuario', 'cliente', 'detalles.producto.categoria', 'pagos', 'factura']);

        $categorias = \App\Models\Categoria::with(['productos' => function ($query) {
            $query->where('activo', true);
        }])->where('activa', true)
            ->orderBy('orden')
            ->get()
            ->filter(function ($categoria) {
                return $categoria->productos->count() > 0;
            });

        return view('caja.editar-pedido-pagado', compact('pedido', 'categorias'));
    }

    public function agregarProductoAPedidoPagado(Request $request, Pedido $pedido)
    {
        $this->authorize('correctPaidOrder', $pedido);

        if ($pedido->estado !== 'pagado') {
            return back()->withErrors(['error' => __('pedidos.order_not_paid')]);
        }

        $request->validate([
            'producto_id' => 'required|exists:productos,id',
            'cantidad' => 'required|numeric|min:0.01',
            'observaciones' => 'nullable|string|max:500',
            'motivo' => 'required|string|max:500',
        ]);

        try {
            $resultado = $this->correccionPedidoService->agregarProducto(
                $pedido,
                $request->producto_id,
                $request->cantidad,
                $request->observaciones,
                $request->motivo
            );

            return $this->responder(
                $request,
                [
                    'pedido' => [
                        'id' => $resultado['pedido']->id,
                        'subtotal' => number_format($resultado['pedido']->subtotal, 2),
                        'impuesto' => number_format($resultado['pedido']->impuesto, 2),
                        'total' => number_format($resultado['pedido']->total, 2),
                    ]
                ],
                $resultado['mensaje']
            );
        } catch (\Exception $e) {
            return $this->responder($request, null, null)
                ->withErrors(['error' => $e->getMessage()]);
        }
    }

    public function eliminarProductoDePedidoPagado(Request $request, DetallePedido $detalle)
    {
        $pedido = $detalle->pedido;
        $this->authorize('correctPaidOrder', $pedido);

        if ($pedido->estado !== 'pagado') {
            return back()->withErrors(['error' => __('pedidos.order_not_paid')]);
        }

        $request->validate([
            'motivo' => 'required|string|max:500',
            'devolver_dinero' => 'required|boolean',
        ]);

        try {
            $this->correccionPedidoService->eliminarProducto(
                $detalle,
                $request->motivo,
                $request->devolver_dinero
            );

            return back()->with('success', __('productos.product_deleted_from_order') . '. ' . __('pedidos.order_updated'));
        } catch (\Exception $e) {
            return back()->withErrors(['error' => $e->getMessage()]);
        }
    }

    public function anularPedidoPagado(Request $request, Pedido $pedido)
    {
        $this->authorize('correctPaidOrder', $pedido);

        if ($pedido->estado !== 'pagado') {
            return back()->withErrors(['error' => __('pedidos.order_not_paid')]);
        }

        $request->validate([
            'motivo' => 'required|string|max:500',
            'devolver_dinero' => 'required|boolean',
        ]);

        try {
            $this->correccionPedidoService->anular(
                $pedido,
                $request->motivo,
                $request->devolver_dinero
            );

            return redirect()->route('caja.historial')
                ->with('success', __('caja.order_cancelled'));
        } catch (\Exception $e) {
            return back()->withErrors(['error' => $e->getMessage()]);
        }
    }
}
