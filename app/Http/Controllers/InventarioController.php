<?php

namespace App\Http\Controllers;

use App\Models\Inventario;
use App\Models\MovimientoInventario;
use App\Models\Producto;
use App\Services\AuditoriaService;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;

class InventarioController extends Controller
{
    
    public function index(Request $request)
    {
        $query = Producto::with(['categoria', 'inventario']);

        if ($request->filled('search')) {
            $search = $request->search;
            $query->where(function ($q) use ($search) {
                $q->where('nombre', 'like', '%' . $search . '%')
                    ->orWhere('id', $search);
            });
        }

        if ($request->filled('categoria_id')) {
            $query->where('categoria_id', $request->categoria_id);
        }

        if ($request->filled('estado_stock')) {
            if ($request->estado_stock === 'bajo') {
                $query->whereHas('inventario', function ($q) {
                    $q->whereColumn('stock_actual', '<', 'stock_minimo')
                      ->where('stock_actual', '>', 0);
                });
            } elseif ($request->estado_stock === 'sin_stock') {
                $query->whereHas('inventario', function ($q) {
                    $q->where('stock_actual', '<=', 0);
                });
            } elseif ($request->estado_stock === 'sin_inventario') {
                $query->whereDoesntHave('inventario');
            } elseif ($request->estado_stock === 'normal') {
                $query->whereHas('inventario', function ($q) {
                    $q->whereColumn('stock_actual', '>=', 'stock_minimo');
                });
            }
        }

        $columnasOrden = ['id', 'nombre', 'precio', 'stock_actual', 'created_at'];
        $orden = $request->get('orden', 'nombre');
        if (!in_array($orden, $columnasOrden, true)) {
            $orden = 'nombre';
        }
        $direccion = strtolower((string) $request->get('direccion', 'asc')) === 'desc' ? 'desc' : 'asc';

        if ($orden === 'stock_actual') {
            $query->orderByRaw('(SELECT stock_actual FROM inventario WHERE inventario.producto_id = productos.id) ' . $direccion);
        } else {
            $query->orderBy($orden, $direccion);
        }

        $productos = $query->paginate(20)->appends($request->except('page'));
        $categorias = \App\Models\Categoria::where('activa', true)->orderBy('nombre')->get();

        return view('inventario.index', compact('productos', 'categorias'));
    }

    
    public function create(Request $request)
    {
        $producto_id = $request->get('producto_id');
        $producto = $producto_id ? Producto::findOrFail($producto_id) : null;
        $productos = Producto::whereDoesntHave('inventario')->orderBy('nombre')->get();
        
        return view('inventario.create', compact('productos', 'producto'));
    }

    
    public function store(Request $request)
    {
        $request->validate([
            'producto_id' => 'required|exists:productos,id|unique:inventario,producto_id',
            'stock_actual' => 'required|numeric|min:0',
            'stock_minimo' => 'required|numeric|min:0',
            'unidad_medida' => 'required|string|max:50',
        ]);

        DB::transaction(function () use ($request) {
            $inventario = Inventario::create([
                'producto_id' => $request->producto_id,
                'stock_actual' => $request->stock_actual,
                'stock_minimo' => $request->stock_minimo,
                'unidad_medida' => $request->unidad_medida,
            ]);

            if ($request->stock_actual > 0) {
                MovimientoInventario::create([
                    'producto_id' => $inventario->producto_id,
                    'user_id' => Auth::id(),
                    'tipo' => 'entrada',
                    'cantidad' => $request->stock_actual,
                    'motivo' => 'inicial',
                    'observaciones' => 'Inventario inicial',
                ]);
            }

            AuditoriaService::registrar(
                'crear_inventario',
                'inventario',
                $inventario->id,
                "Inventario creado para producto {$inventario->producto->nombre}"
            );
        }, 3);

        return redirect()->route('inventario.index')->with('success', __('common.inventory_created'));
    }

    
    public function edit(Inventario $inventario)
    {
        $movimientos = MovimientoInventario::where('producto_id', $inventario->producto_id)
            ->orderBy('created_at', 'desc')
            ->limit(10)
            ->get();
        
        return view('inventario.edit', compact('inventario', 'movimientos'));
    }

    
    public function update(Request $request, Inventario $inventario)
    {
        $request->validate([
            'stock_actual' => 'required|numeric|min:0',
            'stock_minimo' => 'required|numeric|min:0',
            'unidad_medida' => 'required|string|max:50',
            'tipo_movimiento' => 'nullable|in:entrada,salida,ajuste',
            'cantidad_movimiento' => 'nullable|numeric|min:0.01',
            'motivo_movimiento' => 'nullable|string|max:255',
            'observaciones_movimiento' => 'nullable|string|max:500',
        ]);

        DB::transaction(function () use ($request, $inventario) {
            $inventarioBloqueado = Inventario::whereKey($inventario->id)->lockForUpdate()->firstOrFail();
            $stockAnterior = (float) $inventarioBloqueado->stock_actual;
            $nuevoStock = (float) $request->stock_actual;

            $inventarioBloqueado->update([
                'stock_actual' => $nuevoStock,
                'stock_minimo' => $request->stock_minimo,
                'unidad_medida' => $request->unidad_medida,
            ]);

            if ($request->tipo_movimiento && $request->cantidad_movimiento) {
                MovimientoInventario::create([
                    'producto_id' => $inventarioBloqueado->producto_id,
                    'user_id' => Auth::id(),
                    'tipo' => $request->tipo_movimiento,
                    'cantidad' => $request->cantidad_movimiento,
                    'motivo' => $request->motivo_movimiento ?? 'ajuste',
                    'observaciones' => $request->observaciones_movimiento,
                ]);
            } elseif ($stockAnterior != $nuevoStock) {
                $diferencia = $nuevoStock - $stockAnterior;
                MovimientoInventario::create([
                    'producto_id' => $inventarioBloqueado->producto_id,
                    'user_id' => Auth::id(),
                    'tipo' => $diferencia > 0 ? 'entrada' : 'salida',
                    'cantidad' => abs($diferencia),
                    'motivo' => 'ajuste',
                    'observaciones' => "Ajuste manual: de {$stockAnterior} a {$nuevoStock}",
                ]);
            }

            AuditoriaService::registrar(
                'actualizar_inventario',
                'inventario',
                $inventarioBloqueado->id,
                "Inventario actualizado para producto {$inventarioBloqueado->producto->nombre}"
            );
        });

        return redirect()->route('inventario.index')->with('success', __('common.inventory_updated'));
    }

    
    public function destroy(Inventario $inventario)
    {
        $productoNombre = $inventario->producto->nombre;
        
        AuditoriaService::registrar(
            'eliminar_inventario',
            'inventario',
            $inventario->id,
            "Inventario eliminado para producto {$productoNombre}"
        );

        $inventario->delete();

        return redirect()->route('inventario.index')->with('success', __('common.inventory_deleted'));
    }
}
