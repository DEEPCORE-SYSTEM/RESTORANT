<?php

namespace App\Http\Controllers;

use App\Models\Gasto;
use App\Models\TurnoCaja;
use App\Services\AuditoriaService;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;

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

        $orden = $request->get('orden', 'fecha');
        $direccion = $request->get('direccion', 'desc');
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
        $turnoCaja = TurnoCaja::getTurnoAbierto();

        $request->validate([
            'monto' => 'required|numeric|min:0',
            'descripcion' => 'required|string|max:255',
            'categoria' => 'nullable|string|max:50',
            'fecha' => 'required|date',
            'observaciones' => 'nullable|string|max:500',
        ]);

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
        $gasto->load(['turnoCaja', 'usuario']);
        
        if ($request->expectsJson()) {
            return response()->json($gasto);
        }
        
        return view('gastos.show', compact('gasto'));
    }

    public function edit(Gasto $gasto)
    {
        $turnoCaja = TurnoCaja::getTurnoAbierto();
        
        if ($gasto->turno_caja_id && (!$turnoCaja || $gasto->turno_caja_id !== $turnoCaja->id)) {
            return redirect()->route('gastos.index')
                ->withErrors(['error' => __('common.expense_edit_current_turn')]);
        }

        return view('gastos.edit', [
            'gasto' => $gasto,
            'turnoCaja' => $turnoCaja,
            'categorias' => self::CATEGORIAS
        ]);
    }

    public function update(Request $request, Gasto $gasto)
    {
        $turnoCaja = TurnoCaja::getTurnoAbierto();
        
        // Solo permitir editar gastos del turno actual o gastos sin turno
        if ($gasto->turno_caja_id && (!$turnoCaja || $gasto->turno_caja_id !== $turnoCaja->id)) {
            if ($request->expectsJson()) {
                return response()->json(['success' => false, 'error' => __('common.expense_edit_current_turn')], 400);
            }
            return back()->withErrors(['error' => __('common.expense_edit_current_turn')]);
        }

        $request->validate([
            'monto' => 'required|numeric|min:0',
            'descripcion' => 'required|string|max:255',
            'categoria' => 'nullable|string|max:50',
            'fecha' => 'required|date',
            'observaciones' => 'nullable|string|max:500',
        ]);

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
        $turnoCaja = TurnoCaja::getTurnoAbierto();
        
        if ($gasto->turno_caja_id && (!$turnoCaja || $gasto->turno_caja_id !== $turnoCaja->id)) {
            if ($request->expectsJson()) {
                return response()->json(['success' => false, 'error' => __('common.expense_delete_current_turn')], 400);
            }
            return back()->withErrors(['error' => __('common.expense_delete_current_turn')]);
        }

        $gastoData = [
            'monto' => $gasto->monto,
            'descripcion' => $gasto->descripcion,
            'categoria' => $gasto->categoria,
        ];

        AuditoriaService::registrar(
            'gasto_eliminado',
            'gastos',
            $gasto->id,
            'Gasto eliminado: ' . $gasto->descripcion . ' - Monto: $' . number_format($gasto->monto, 2),
            $gastoData,
            null
        );

        $gasto->delete();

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
            return response()->json(['success' => false, 'error' => 'No hay una caja abierta.'], 400);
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
