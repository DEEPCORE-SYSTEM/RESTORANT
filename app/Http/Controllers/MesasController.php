<?php

namespace App\Http\Controllers;

use App\Events\PedidoActualizado;
use App\Models\Mesa;
use App\Models\Pedido;
use App\Models\TurnoCaja;
use App\Services\AuditoriaService;
use App\Services\Mesa\MesaAperturaService;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;

class MesasController extends Controller
{
    public function __construct(
        private readonly MesaAperturaService $aperturaService
    ) {}

    public function index()
    {
        $mesas = Mesa::with(['pedidoActivo.detalles', 'pedidoActivo.cliente'])->where('activa', true)->get();
        
        foreach ($mesas as $mesa) {
            if (!$mesa->pedidoActivo && $mesa->estado !== 'libre') {
                $mesa->update(['estado' => 'libre']);
            }
        }
        
        $hayCajaAbierta = TurnoCaja::hayCajaAbierta();
        
        return view('mesas.index', compact('mesas', 'hayCajaAbierta'));
    }

    public function abrir(Request $request, Mesa $mesa)
    {
        try {
            $resultado = $this->aperturaService->abrir($mesa);
            $pedido = $resultado['pedido'];
            $mensaje = $resultado['mensaje'];
            $yaExiste = $resultado['ya_existe'];
                    
                    if ($request->ajax() || $request->wantsJson()) {
                        return response()->json([
                            'success' => true,
                    'message' => $mensaje,
                    'pedido_id' => $pedido->id,
                    'ya_existe' => $yaExiste,
                        ]);
                    }

            if ($yaExiste) {
                return back()->with('info', $mensaje);
            }

            return redirect()->route('pedidos.edit', $pedido)->with('success', $mensaje);
        } catch (\InvalidArgumentException $e) {
                    if ($request->ajax() || $request->wantsJson()) {
                        return response()->json([
                            'success' => false,
                    'error' => $e->getMessage()
                        ], 403);
                    }
            return back()->withErrors(['error' => $e->getMessage()]);
        }
    }

    public function liberar(Request $request, Mesa $mesa)
    {
        if (!TurnoCaja::hayCajaAbierta()) {
            return back()->withErrors(['error' => __('common.table_cannot_release')]);
        }

        $error = null;

        DB::transaction(function () use ($mesa, &$error) {
            // Orden canónico: mesa -> pedido.
            $lockedMesa = Mesa::whereKey($mesa->id)->lockForUpdate()->firstOrFail();
            $pedido = Pedido::where('mesa_id', $lockedMesa->id)->activos()->lockForUpdate()->first();

            if (! $pedido) {
                $error = __('common.table_no_active_order');

                return;
            }

            if ($pedido->estado === 'pagado' || $pedido->estado === 'parcialmente_pagado') {
                $error = __('pedidos.cannot_cancel_paid_order');

                return;
            }

            if ($pedido->estado !== 'borrador') {
                $usuario = Auth::user();
                if (! $usuario || (! $usuario->isSupervisor() && ! $usuario->isAdministrador())) {
                    $error = __('common.table_supervisor_required');

                    return;
                }
            }

            $pedido->update(['estado' => 'cancelado_sin_consumo']);
            $pedido->detalles()->delete();
            $lockedMesa->update(['estado' => 'libre']);

            AuditoriaService::registrar(
                'liberar_mesa',
                'mesas',
                $lockedMesa->id,
                "Mesa {$lockedMesa->numero} liberada sin consumo por " . Auth::user()->name
            );

            $pedidoSnapshot = $pedido->fresh();
            $mesaId = $lockedMesa->id;
            $mesaNumero = $lockedMesa->numero;
            $emisorId = Auth::id();
            DB::afterCommit(fn () => PedidoActualizado::dispatch(
                $pedidoSnapshot,
                'mesa_liberada',
                [
                    'mesa_id' => $mesaId,
                    'mensaje' => "Mesa {$mesaNumero} liberada sin consumo",
                ],
                $emisorId
            ));
        }, 3);

        if ($error !== null) {
            return back()->withErrors(['error' => $error]);
        }

        return redirect()->route('mesas.index')->with('success', __('common.table_released'));
    }

    public function transferir(Request $request, Mesa $mesa)
    {
        if (!TurnoCaja::hayCajaAbierta()) {
            return back()->withErrors(['error' => __('common.table_cannot_transfer')]);
        }

        $request->validate([
            'mesa_destino_id' => 'required|exists:mesas,id|not_in:' . $mesa->id,
        ]);

        $mesaDestinoId = (int) $request->mesa_destino_id;
        if ($mesaDestinoId === (int) $mesa->id) {
            return back()->withErrors(['error' => __('common.table_destination_unavailable')]);
        }

        $error = null;

        DB::transaction(function () use ($mesa, $mesaDestinoId, &$error) {
            // Bloquear ambas mesas en orden ascendente de ID para impedir deadlocks entre transferencias opuestas.
            $idsOrdenados = [(int) $mesa->id, $mesaDestinoId];
            sort($idsOrdenados);
            $bloqueadas = Mesa::whereIn('id', $idsOrdenados)->orderBy('id')->lockForUpdate()->get()->keyBy('id');

            $origen = $bloqueadas->get($mesa->id);
            $destino = $bloqueadas->get($mesaDestinoId);

            if (! $origen || ! $destino) {
                $error = __('common.table_destination_unavailable');

                return;
            }

            $pedido = Pedido::where('mesa_id', $origen->id)->activos()->lockForUpdate()->first();
            if (! $pedido) {
                $error = __('common.table_no_order_to_transfer');

                return;
            }

            $destinoTienePedido = Pedido::where('mesa_id', $destino->id)->activos()->exists();
            if ($destino->estado !== 'libre' || $destinoTienePedido) {
                $error = __('common.table_destination_unavailable');

                return;
            }

            $pedido->update(['mesa_id' => $destino->id]);
            $origen->update(['estado' => 'libre']);
            $destino->update(['estado' => 'ocupada']);

            AuditoriaService::registrar(
                'transferir_pedido',
                'pedidos',
                $pedido->id,
                "Pedido transferido de mesa {$origen->numero} a mesa {$destino->numero}"
            );

            $pedidoSnapshot = $pedido->fresh();
            $mesaOrigenId = $origen->id;
            $mesaDestinoIdSnap = $destino->id;
            $origenNumero = $origen->numero;
            $destinoNumero = $destino->numero;
            $emisorId = Auth::id();
            DB::afterCommit(fn () => PedidoActualizado::dispatch(
                $pedidoSnapshot,
                'mesa_transferida',
                [
                    'mesa_id' => $mesaDestinoIdSnap,
                    'mesa_origen_id' => $mesaOrigenId,
                    'mensaje' => "Pedido #{$pedidoSnapshot->id} transferido de Mesa {$origenNumero} a Mesa {$destinoNumero}",
                ],
                $emisorId
            ));
        }, 3);

        if ($error !== null) {
            return back()->withErrors(['error' => $error]);
        }

        return redirect()->route('mesas.index')->with('success', __('common.table_transferred'));
    }

    public function create()
    {
        return view('mesas.create');
    }

    public function store(Request $request)
    {
        $request->validate([
            'numero' => 'required|string|max:10|unique:mesas,numero',
            'capacidad' => 'required|integer|min:1|max:100',
            'ubicacion' => 'nullable|string|max:255',
            'activa' => 'boolean',
        ]);

        $mesa = Mesa::create([
            'numero' => $request->numero,
            'capacidad' => $request->capacidad,
            'ubicacion' => $request->ubicacion,
            'estado' => 'libre',
            'activa' => $request->has('activa'),
        ]);

        AuditoriaService::registrar(
            'crear_mesa',
            'mesas',
            $mesa->id,
            "Mesa {$mesa->numero} creada"
        );

        return redirect()->route('mesas.index')->with('success', __('common.table_created'));
    }

    public function edit(Mesa $mesa)
    {
        return view('mesas.edit', compact('mesa'));
    }

    public function update(Request $request, Mesa $mesa)
    {
        $request->validate([
            'numero' => 'required|string|max:10|unique:mesas,numero,' . $mesa->id,
            'capacidad' => 'required|integer|min:1|max:100',
            'ubicacion' => 'nullable|string|max:255',
            'activa' => 'boolean',
        ]);

        $mesa->update([
            'numero' => $request->numero,
            'capacidad' => $request->capacidad,
            'ubicacion' => $request->ubicacion,
            'activa' => $request->has('activa'),
        ]);

        AuditoriaService::registrar(
            'actualizar_mesa',
            'mesas',
            $mesa->id,
            "Mesa {$mesa->numero} actualizada"
        );

        return redirect()->route('mesas.index')->with('success', __('common.table_updated'));
    }

    public function destroy(Mesa $mesa)
    {
        if ($mesa->pedidoActivo) {
            return back()->withErrors(['error' => __('common.table_cannot_delete_with_order')]);
        }

        $numero = $mesa->numero;
        $mesa->delete();

        AuditoriaService::registrar(
            'eliminar_mesa',
            'mesas',
            null,
            "Mesa {$numero} eliminada"
        );

        return redirect()->route('mesas.index')->with('success', __('common.table_deleted'));
    }

    public function obtenerEstado(Mesa $mesa)
    {
        $mesa->load('pedidoActivo');
        
        if (!$mesa->pedidoActivo && $mesa->estado !== 'libre') {
            $mesa->update(['estado' => 'libre']);
            $mesa->refresh();
        }
        
        $badgeClass = 'info';
        switch ($mesa->estado) {
            case 'libre':
                $badgeClass = 'success';
                break;
            case 'ocupada':
            case 'en_preparacion':
                $badgeClass = 'warning';
                break;
            case 'lista':
                $badgeClass = 'info';
                break;
            case 'pagando':
            case 'pendiente_pago':
                $badgeClass = 'danger';
                break;
            case 'pagada':
                $badgeClass = 'success';
                break;
            case 'limpieza':
                $badgeClass = 'secondary';
                break;
            case 'reservada':
                $badgeClass = 'info';
                break;
        }

        $data = [
            'mesa' => [
                'id' => $mesa->id,
                'numero' => $mesa->numero,
                'estado' => $mesa->estado,
                'estado_formateado' => ucfirst(str_replace('_', ' ', $mesa->estado)),
                'badge_class' => $badgeClass,
                'pedido_activo' => null,
            ]
        ];

        if ($mesa->pedidoActivo) {
            $mesa->pedidoActivo->load(['detalles.producto', 'detalles.detallesComanda', 'usuario', 'comandas']);
            $data['mesa']['pedido_activo'] = [
                'id' => $mesa->pedidoActivo->id,
                'total' => $mesa->pedidoActivo->total,
                'estado' => $mesa->pedidoActivo->estado,
                'estado_formateado' => $mesa->pedidoActivo->estado_formateado,
                'detalles_count' => $mesa->pedidoActivo->detalles->count(),
                'puede_pagar' => in_array($mesa->pedidoActivo->estado, ['pendiente_pago', 'parcialmente_pagado'], true),
                'mesero_id' => $mesa->pedidoActivo->user_id,
                'mesero_nombre' => $mesa->pedidoActivo->usuario?->name,
                'comandas_count' => $mesa->pedidoActivo->comandas->count(),
                'comandas_pendientes' => $mesa->pedidoActivo->comandas->where('estado', '!=', 'completa')->count(),
                'detalles' => $mesa->pedidoActivo->detalles->map(function ($d) {
                    $enviado = $d->detallesComanda->isNotEmpty();

                    return [
                        'id' => $d->id,
                        'nombre' => $d->producto?->nombre ?? 'Producto',
                        'cantidad' => (float) $d->cantidad,
                        'precio_unitario' => round((float) $d->precio_unitario, 2),
                        'subtotal' => round((float) $d->subtotal, 2),
                        'descuento' => round((float) ($d->descuento ?? 0), 2),
                        'subtotal_neto' => round(max(0, (float) $d->subtotal - (float) ($d->descuento ?? 0)), 2),
                        'estado' => $d->estado ?: ($enviado ? 'pendiente' : 'sin_enviar'),
                        'enviado' => $enviado,
                        'observaciones' => $d->observaciones,
                    ];
                })->values()->all(),
            ];
        }

        return response()->json($data);
    }
}
