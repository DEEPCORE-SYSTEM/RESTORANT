<?php

namespace App\Http\Controllers;

use App\Models\Gasto;
use App\Models\NotificacionCaja;
use App\Models\TurnoCaja;
use App\Services\AuditoriaService;
use App\Services\Notificacion\NotificacionCajaService;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;

class GastosController extends Controller
{
    private const CATEGORIAS = [
        'cocina' => 'Cocina',
        'limpieza' => 'Limpieza',
        'servicios' => 'Servicios',
        'mantenimiento' => 'Mantenimiento',
        'otros' => 'Otros',
    ];

    public function index(Request $request)
    {
        $turnoCaja = TurnoCaja::getTurnoAbierto();
        
        $query = Gasto::with('usuario', 'turnoCaja');
        
        if ($turnoCaja) {
            $query->where(function($q) use ($turnoCaja) {
                $q->where('turno_caja_id', $turnoCaja->id)
                  ->orWhereNull('turno_caja_id');
            });
        } else {
            $query->whereNull('turno_caja_id');
        }

        if ($request->filled('search')) {
            $search = $request->search;
            $query->where(function ($q) use ($search) {
                $q->where('descripcion', 'like', '%' . $search . '%')
                    ->orWhere('id', $search)
                    ->orWhere('observaciones', 'like', '%' . $search . '%');
            });
        }

        if ($request->filled('categoria')) {
            $query->where('categoria', $request->categoria);
        }

        $columnasOrden = ['id', 'fecha', 'monto', 'descripcion', 'categoria', 'created_at'];
        $orden = $request->get('orden', 'fecha');
        if (!in_array($orden, $columnasOrden, true)) {
            $orden = 'fecha';
        }
        $direccion = strtolower((string) $request->get('direccion', 'desc')) === 'asc' ? 'asc' : 'desc';
        $query->orderBy($orden, $direccion);

        $gastos = $query->paginate(20)->appends($request->except('page'));
        
        if ($turnoCaja) {
            $totalGastos = Gasto::where('turno_caja_id', $turnoCaja->id)->sum('monto');
        } else {
            $totalGastos = 0;
        }
        
        $categorias = self::CATEGORIAS;

        return view('gastos.index', compact('gastos', 'turnoCaja', 'totalGastos', 'categorias'));
    }

    public function create()
    {
        $turnoCaja = TurnoCaja::getTurnoAbierto();

        return view('gastos.create', [
            'turnoCaja' => $turnoCaja,
            'categorias' => self::CATEGORIAS
        ]);
    }

    public function store(Request $request)
    {
        $request->validate([
            'monto' => 'required|numeric|min:0.01',
            'descripcion' => 'required|string|max:255',
            'categoria' => 'nullable|string|in:cocina,limpieza,servicios,mantenimiento,otros',
            'fecha' => 'required|date',
            'observaciones' => 'nullable|string|max:500',
        ]);

        $gasto = DB::transaction(function () use ($request) {
            // sharedLock sobre el turno abierto para serializar con CierreCajaService (lockForUpdate).
            $turnoCaja = TurnoCaja::where('cajero_id', Auth::id())
                ->where('estado', 'abierta')
                ->sharedLock()
                ->first();

            $gasto = Gasto::create([
                'turno_caja_id' => $turnoCaja ? $turnoCaja->id : null,
                'usuario_id' => Auth::id(),
                'monto' => $request->monto,
                'descripcion' => $request->descripcion,
                'categoria' => $request->categoria,
                'fecha' => $request->fecha,
                'observaciones' => $request->observaciones,
            ]);

            AuditoriaService::registrar(
                'gasto_creado',
                'gastos',
                $gasto->id,
                'Gasto creado: ' . $gasto->descripcion . ' - Monto: $' . number_format($gasto->monto, 2),
                null,
                [
                    'monto' => $gasto->monto,
                    'descripcion' => $gasto->descripcion,
                    'categoria' => $gasto->categoria,
                ]
            );

            $gastoId = $gasto->id;
            $turnoId = $gasto->turno_caja_id;
            $monto = (float) $gasto->monto;
            $desc = (string) $gasto->descripcion;
            $emisorId = Auth::id();
            DB::afterCommit(fn () => app(NotificacionCajaService::class)->registrarIdempotente(
                "gasto_creado:{$gastoId}",
                [
                    'tipo' => NotificacionCaja::TIPO_GASTO_ACTUALIZADO,
                    'turno_caja_id' => $turnoId,
                    'emisor_id' => $emisorId,
                    'titulo' => __('gastos.notif_created_title'),
                    'mensaje' => sprintf('%s · S/. %s', $desc, number_format($monto, 2)),
                    'mostrar_alerta' => false,
                    'payload' => ['accion' => 'gasto_creado', 'gasto_id' => $gastoId, 'monto' => $monto],
                ]
            ));

            return $gasto;
        }, 3);

        if ($request->expectsJson()) {
            $gasto->load('usuario');
            return response()->json([
                'success' => true,
                'message' => __('common.expense_registered'),
                'gasto' => $gasto
            ]);
        }

        return redirect()->route('gastos.index')
            ->with('success', __('common.expense_registered'));
    }

    public function show(Request $request, Gasto $gasto)
    {
        if (!$this->puedeVerGasto($gasto)) {
            abort(403, __('gastos.no_permission_view'));
        }

        $gasto->load(['turnoCaja', 'usuario']);

        if ($request->expectsJson()) {
            return response()->json($gasto);
        }

        return redirect()->route('gastos.index');
    }

    public function edit(Gasto $gasto)
    {
        if (!$this->puedeModificarGasto($gasto)) {
            return redirect()->route('gastos.index')
                ->withErrors(['error' => __('common.expense_edit_current_turn')]);
        }

        $turnoCaja = TurnoCaja::getTurnoAbierto();

        return view('gastos.edit', [
            'gasto' => $gasto,
            'turnoCaja' => $turnoCaja,
            'categorias' => self::CATEGORIAS
        ]);
    }

    public function update(Request $request, Gasto $gasto)
    {
        $request->validate([
            'monto' => 'required|numeric|min:0.01',
            'descripcion' => 'required|string|max:255',
            'categoria' => 'nullable|string|in:cocina,limpieza,servicios,mantenimiento,otros',
            'fecha' => 'required|date',
            'observaciones' => 'nullable|string|max:500',
        ]);

        $permitido = false;

        DB::transaction(function () use ($request, &$gasto, &$permitido) {
            if ($gasto->turno_caja_id) {
                TurnoCaja::whereKey($gasto->turno_caja_id)->sharedLock()->first();
            }

            $gasto = Gasto::whereKey($gasto->id)->lockForUpdate()->firstOrFail();

            if (! $this->puedeModificarGasto($gasto)) {
                return;
            }

            $permitido = true;

            $gasto->update([
                'monto' => $request->monto,
                'descripcion' => $request->descripcion,
                'categoria' => $request->categoria,
                'fecha' => $request->fecha,
                'observaciones' => $request->observaciones,
            ]);

            AuditoriaService::registrar(
                'gasto_actualizado',
                'gastos',
                $gasto->id,
                'Gasto actualizado: ' . $gasto->descripcion . ' - Monto: $' . number_format($gasto->monto, 2),
                null,
                [
                    'monto' => $gasto->monto,
                    'descripcion' => $gasto->descripcion,
                    'categoria' => $gasto->categoria,
                ]
            );

            $gastoId = $gasto->id;
            $turnoId = $gasto->turno_caja_id;
            $monto = (float) $gasto->monto;
            $desc = (string) $gasto->descripcion;
            $emisorId = Auth::id();
            $uuid = Str::uuid()->toString();
            DB::afterCommit(fn () => app(NotificacionCajaService::class)->registrarIdempotente(
                "gasto_actualizado:{$gastoId}:{$uuid}",
                [
                    'tipo' => NotificacionCaja::TIPO_GASTO_ACTUALIZADO,
                    'turno_caja_id' => $turnoId,
                    'emisor_id' => $emisorId,
                    'titulo' => __('gastos.notif_updated_title'),
                    'mensaje' => sprintf('%s · S/. %s', $desc, number_format($monto, 2)),
                    'mostrar_alerta' => false,
                    'payload' => ['accion' => 'gasto_actualizado', 'gasto_id' => $gastoId, 'monto' => $monto],
                ]
            ));
        }, 3);

        if (! $permitido) {
            if ($request->expectsJson()) {
                return response()->json(['success' => false, 'error' => __('common.expense_edit_current_turn')], 403);
            }

            return back()->withErrors(['error' => __('common.expense_edit_current_turn')]);
        }

        if ($request->expectsJson()) {
            $gasto->load('usuario');
            return response()->json([
                'success' => true,
                'message' => __('common.expense_updated'),
                'gasto' => $gasto
            ]);
        }

        return redirect()->route('gastos.index')
            ->with('success', __('common.expense_updated'));
    }

    public function destroy(Request $request, Gasto $gasto)
    {
        $permitido = false;

        DB::transaction(function () use ($gasto, &$permitido) {
            if ($gasto->turno_caja_id) {
                TurnoCaja::whereKey($gasto->turno_caja_id)->sharedLock()->first();
            }

            $locked = Gasto::whereKey($gasto->id)->lockForUpdate()->first();
            if (! $locked) {
                $permitido = true;

                return;
            }

            if (! $this->puedeModificarGasto($locked)) {
                return;
            }

            $permitido = true;

            $gastoData = [
                'monto' => $locked->monto,
                'descripcion' => $locked->descripcion,
                'categoria' => $locked->categoria,
            ];

            AuditoriaService::registrar(
                'gasto_eliminado',
                'gastos',
                $locked->id,
                'Gasto eliminado: ' . $locked->descripcion . ' - Monto: $' . number_format($locked->monto, 2),
                $gastoData,
                null
            );

            $gastoId = $locked->id;
            $turnoId = $locked->turno_caja_id;
            $desc = (string) $locked->descripcion;
            $emisorId = Auth::id();
            $locked->delete();

            DB::afterCommit(fn () => app(NotificacionCajaService::class)->registrarIdempotente(
                "gasto_eliminado:{$gastoId}",
                [
                    'tipo' => NotificacionCaja::TIPO_GASTO_ACTUALIZADO,
                    'turno_caja_id' => $turnoId,
                    'emisor_id' => $emisorId,
                    'titulo' => __('gastos.notif_deleted_title'),
                    'mensaje' => __('gastos.notif_deleted_msg', ['desc' => $desc]),
                    'mostrar_alerta' => false,
                    'payload' => ['accion' => 'gasto_eliminado', 'gasto_id' => $gastoId],
                ]
            ));
        }, 3);

        if (! $permitido) {
            if ($request->expectsJson()) {
                return response()->json(['success' => false, 'error' => __('common.expense_delete_current_turn')], 403);
            }

            return back()->withErrors(['error' => __('common.expense_delete_current_turn')]);
        }

        if ($request->expectsJson()) {
            return response()->json([
                'success' => true,
                'message' => __('common.expense_deleted')
            ]);
        }

        return redirect()->route('gastos.index')
            ->with('success', __('common.expense_deleted'));
    }

    public function listar()
    {
        $turnoCaja = $this->validarTurnoCajaAbierto();
        if (!$turnoCaja) {
            return response()->json(['success' => false, 'error' => __('gastos.no_open_cash_shift')], 400);
        }

        $gastos = Gasto::where('turno_caja_id', $turnoCaja->id)
            ->with('usuario')
            ->orderBy('fecha', 'desc')
            ->orderBy('created_at', 'desc')
            ->get();

        $totalGastos = $gastos->sum('monto');

        return response()->json([
            'success' => true,
            'gastos' => $gastos,
            'totalGastos' => $totalGastos
        ]);
    }

    private function puedeVerGasto(Gasto $gasto): bool
    {
        $user = Auth::user();
        if (!$user) {
            return false;
        }
        if ($user->isSupervisor() || $user->isAdministrador()) {
            return true;
        }
        if ($gasto->turno_caja_id === null) {
            return $gasto->usuario_id === $user->id;
        }
        $turnoCaja = TurnoCaja::getTurnoAbierto();
        return $turnoCaja && $gasto->turno_caja_id === $turnoCaja->id;
    }

    private function puedeModificarGasto(Gasto $gasto): bool
    {
        $user = Auth::user();
        if (!$user) {
            return false;
        }
        if ($gasto->turno_caja_id === null) {
            return $gasto->usuario_id === $user->id
                || $user->isSupervisor()
                || $user->isAdministrador();
        }
        $turnoCaja = TurnoCaja::getTurnoAbierto();
        if (!$turnoCaja || $gasto->turno_caja_id !== $turnoCaja->id) {
            return false;
        }
        return $gasto->usuario_id === $user->id
            || $turnoCaja->cajero_id === $user->id
            || $user->isSupervisor()
            || $user->isAdministrador();
    }

    private function validarTurnoCajaAbierto(): ?TurnoCaja
    {
        return TurnoCaja::getTurnoAbierto();
    }

    private function responderErrorTurnoCaja(Request $request)
    {
        $mensaje = __('common.cash_must_open');
        
        if ($request->expectsJson()) {
            return response()->json(['success' => false, 'error' => $mensaje], 400);
        }
        
        return back()->withErrors(['error' => $mensaje]);
    }
}
