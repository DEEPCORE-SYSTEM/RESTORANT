<?php

namespace App\Http\Controllers;

use App\Models\Inventario;
use App\Models\MovimientoInventario;
use App\Models\Producto;
use App\Models\UnidadMedida;
use App\Services\AuditoriaService;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;

class InventarioController extends Controller
{
    public function index(Request $request)
    {
        $query = Producto::with(['categoria', 'inventario.unidadMedida']);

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
        if (! in_array($orden, $columnasOrden, true)) {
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
        $unidades = UnidadMedida::activas()->orderBy('nombre')->get();

        return view('inventario.create', compact('productos', 'producto', 'unidades'));
    }

    public function store(Request $request)
    {
        $request->validate([
            'producto_id' => 'required|exists:productos,id|unique:inventario,producto_id',
            'stock_actual' => 'required|numeric|min:0',
            'stock_minimo' => 'required|numeric|min:0',
            'unidad_medida_id' => 'nullable|exists:unidades_medida,id',
            'unidad_medida' => 'required_without:unidad_medida_id|nullable|string|max:50',
        ]);

        $unidad = $this->resolverUnidadDesdeRequest($request);
        $this->validarPrecisionSegunUnidad($unidad, [
            'stock_actual' => $request->input('stock_actual'),
            'stock_minimo' => $request->input('stock_minimo'),
        ]);

        $stockActual = $this->normalizarValorSegunUnidad((float) $request->stock_actual, $unidad);
        $stockMinimo = $this->normalizarValorSegunUnidad((float) $request->stock_minimo, $unidad);
        $codigoUnidad = $unidad?->codigo ?? (string) $request->unidad_medida;

        DB::transaction(function () use ($request, $unidad, $stockActual, $stockMinimo, $codigoUnidad) {
            $inventario = Inventario::create([
                'producto_id' => $request->producto_id,
                'stock_actual' => $stockActual,
                'stock_minimo' => $stockMinimo,
                'unidad_medida' => $codigoUnidad,
                'unidad_medida_id' => $unidad?->id,
            ]);

            if ($stockActual > 0) {
                MovimientoInventario::create([
                    'producto_id' => $inventario->producto_id,
                    'user_id' => Auth::id(),
                    'tipo' => 'entrada',
                    'cantidad' => $stockActual,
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
        $inventario->load(['producto', 'unidadMedida']);

        $movimientos = MovimientoInventario::with('user')
            ->where('producto_id', $inventario->producto_id)
            ->orderBy('created_at', 'desc')
            ->limit(10)
            ->get();

        $unidades = UnidadMedida::query()
            ->where(function ($q) use ($inventario) {
                $q->where('activa', true);
                if ($inventario->unidad_medida_id) {
                    $q->orWhere('id', $inventario->unidad_medida_id);
                }
            })
            ->orderBy('nombre')
            ->get();

        return view('inventario.edit', compact('inventario', 'movimientos', 'unidades'));
    }

    public function update(Request $request, Inventario $inventario)
    {
        $request->validate([
            'stock_actual' => 'required|numeric|min:0',
            'stock_minimo' => 'required|numeric|min:0',
            'unidad_medida_id' => 'nullable|exists:unidades_medida,id',
            'unidad_medida' => 'required_without:unidad_medida_id|nullable|string|max:50',
            'tipo_movimiento' => 'nullable|in:entrada,salida,ajuste',
            'cantidad_movimiento' => 'nullable|numeric|min:0.001',
            'motivo_movimiento' => 'nullable|string|max:255',
            'observaciones_movimiento' => 'nullable|string|max:500',
        ]);

        $unidad = $this->resolverUnidadDesdeRequest($request);
        $camposValidar = [
            'stock_actual' => $request->input('stock_actual'),
            'stock_minimo' => $request->input('stock_minimo'),
        ];
        if ($request->filled('cantidad_movimiento')) {
            $camposValidar['cantidad_movimiento'] = $request->input('cantidad_movimiento');
        }
        $this->validarPrecisionSegunUnidad($unidad, $camposValidar);

        $nuevoStock = $this->normalizarValorSegunUnidad((float) $request->stock_actual, $unidad);
        $stockMinimo = $this->normalizarValorSegunUnidad((float) $request->stock_minimo, $unidad);
        $cantidadMovimiento = $request->filled('cantidad_movimiento')
            ? $this->normalizarValorSegunUnidad((float) $request->cantidad_movimiento, $unidad)
            : null;
        $codigoUnidad = $unidad?->codigo ?? (string) $request->unidad_medida;

        DB::transaction(function () use ($request, $inventario, $unidad, $nuevoStock, $stockMinimo, $cantidadMovimiento, $codigoUnidad) {
            $inventarioBloqueado = Inventario::whereKey($inventario->id)->lockForUpdate()->firstOrFail();
            $stockAnterior = (float) $inventarioBloqueado->stock_actual;

            $inventarioBloqueado->update([
                'stock_actual' => $nuevoStock,
                'stock_minimo' => $stockMinimo,
                'unidad_medida' => $codigoUnidad,
                'unidad_medida_id' => $unidad?->id,
            ]);

            if ($request->tipo_movimiento && $cantidadMovimiento) {
                MovimientoInventario::create([
                    'producto_id' => $inventarioBloqueado->producto_id,
                    'user_id' => Auth::id(),
                    'tipo' => $request->tipo_movimiento,
                    'cantidad' => $cantidadMovimiento,
                    'motivo' => $request->motivo_movimiento ?? 'ajuste',
                    'observaciones' => $request->observaciones_movimiento,
                ]);
            } elseif (abs($stockAnterior - $nuevoStock) > 0.0001) {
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

    private function resolverUnidadDesdeRequest(Request $request): ?UnidadMedida
    {
        if ($request->filled('unidad_medida_id')) {
            return UnidadMedida::find($request->integer('unidad_medida_id'));
        }

        return UnidadMedida::buscarPorClave($request->input('unidad_medida'));
    }

    /**
     * @param array<string, mixed> $valores
     */
    private function validarPrecisionSegunUnidad(?UnidadMedida $unidad, array $valores): void
    {
        if (! $unidad || $unidad->permite_decimales) {
            return;
        }

        $errores = [];
        foreach ($valores as $campo => $valor) {
            if ($valor === null || $valor === '') {
                continue;
            }
            $num = (float) $valor;
            if (abs($num - round($num)) > 0.00001) {
                $errores[$campo] = "La unidad '{$unidad->nombre}' ({$unidad->abreviatura}) no permite decimales. Ingrese un número entero.";
            }
        }

        if (! empty($errores)) {
            throw ValidationException::withMessages($errores);
        }
    }

    private function normalizarValorSegunUnidad(float $valor, ?UnidadMedida $unidad): float
    {
        if (! $unidad) {
            return round($valor, 2);
        }

        if (! $unidad->permite_decimales) {
            return (float) round($valor);
        }

        return round($valor, $unidad->decimalesEfectivos());
    }
}
