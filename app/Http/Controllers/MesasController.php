<?php

namespace App\Http\Controllers;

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

        $pedido = $mesa->pedidoActivo;

        if (!$pedido) {
            return back()->withErrors(['error' => __('common.table_no_active_order')]);
        }
        
        if ($pedido->estado !== 'borrador') {
            $usuario = Auth::user();
        if (!$usuario || (!$usuario->isSupervisor() && !$usuario->isAdministrador())) {
                return back()->withErrors(['error' => __('common.table_supervisor_required')]);
            }
        }
        
        $pedido->update(['estado' => 'cancelado_sin_consumo']);
        $pedido->detalles()->delete();
        
        $mesa->update(['estado' => 'libre']);
        
        AuditoriaService::registrar(
            'liberar_mesa',
            'mesas',
            $mesa->id,
            "Mesa {$mesa->numero} liberada sin consumo por " . Auth::user()->name
        );

        return redirect()->route('mesas.index')->with('success', __('common.table_released'));
    }

    public function transferir(Request $request, Mesa $mesa)
    {
        if (!TurnoCaja::hayCajaAbierta()) {
            return back()->withErrors(['error' => __('common.table_cannot_transfer')]);
        }

        $request->validate([
            'mesa_destino_id' => 'required|exists:mesas,id',
        ]);

        $pedido = $mesa->pedidoActivo;
        if (!$pedido) {
            return back()->withErrors(['error' => __('common.table_no_order_to_transfer')]);
        }

        $mesaDestino = Mesa::findOrFail($request->mesa_destino_id);
        
        if ($mesaDestino->estado !== 'libre') {
            return back()->withErrors(['error' => __('common.table_destination_unavailable')]);
        }

        DB::transaction(function () use ($pedido, $mesa, $mesaDestino) {
        $pedido->update(['mesa_id' => $mesaDestino->id]);
        $mesa->update(['estado' => 'libre']);
        $mesaDestino->update(['estado' => 'ocupada']);
        
        AuditoriaService::registrar(
            'transferir_pedido',
            'pedidos',
            $pedido->id,
            "Pedido transferido de mesa {$mesa->numero} a mesa {$mesaDestino->numero}"
        );
        });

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
            'capacidad' => 'required|numeric',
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
            'capacidad' => 'required|numeric',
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
            $mesa->pedidoActivo->load('detalles');
            $data['mesa']['pedido_activo'] = [
                'id' => $mesa->pedidoActivo->id,
                'total' => $mesa->pedidoActivo->total,
                'estado' => $mesa->pedidoActivo->estado,
                'detalles_count' => $mesa->pedidoActivo->detalles->count(),
            ];
        }

        return response()->json($data);
    }
}
