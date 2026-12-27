<?php

namespace App\Http\Controllers;

use App\Models\Producto;
use App\Models\Categoria;
use Illuminate\Http\Request;

class ProductosController extends Controller
{
    public function index(Request $request)
    {
        $search = $request->query('search', '');
        $categoriaId = $request->query('categoria_id', '');
        $estadoActivo = $request->query('estado_activo', '');
        $estadoDisponible = $request->query('estado_disponible', '');
        $esParaVenta = $request->query('es_para_venta', '');
        $controlarStock = $request->query('controlar_stock', '');
        $columnasOrden = ['id', 'nombre', 'precio', 'tiempo_preparacion', 'activo', 'disponible', 'created_at'];
        $orden = $request->query('orden', 'id');
        if (!in_array($orden, $columnasOrden, true)) {
            $orden = 'id';
        }
        $direccion = strtolower((string) $request->query('direccion', 'asc')) === 'desc' ? 'desc' : 'asc';

        $query = Producto::with('categoria');

        if ($search !== '') {
            $query->where(function ($q) use ($search) {
                $q->where('nombre', 'like', '%' . $search . '%')
                    ->orWhere('id', $search);
            });
        }

        if ($categoriaId !== '') {
            $query->where('categoria_id', $categoriaId);
        }

        if ($estadoActivo === 'activo') {
            $query->where('activo', true);
        } elseif ($estadoActivo === 'inactivo') {
            $query->where('activo', false);
        }

        if ($estadoDisponible === 'disponible') {
            $query->where('disponible', true);
        } elseif ($estadoDisponible === 'no_disponible') {
            $query->where('disponible', false);
        }

        if ($esParaVenta !== '') {
            $query->where('es_para_venta', (bool) $esParaVenta);
        }

        if ($controlarStock !== '') {
            $query->where('controlar_stock', (bool) $controlarStock);
        }

        $query->orderBy($orden, $direccion);

        $productos = $query->paginate(10)->appends($request->query());
        $categorias = Categoria::orderBy('nombre')->get();

        return view('productos.index', compact(
            'productos',
            'categorias',
            'search',
            'categoriaId',
            'estadoActivo',
            'estadoDisponible',
            'esParaVenta',
            'controlarStock',
            'orden',
            'direccion'
        ));
    }

    public function create()
    {
        $categorias = Categoria::where('activa', true)
            ->orderBy('orden')
            ->orderBy('nombre')
            ->get();

        return view('productos.create', compact('categorias'));
    }

    public function store(Request $request)
    {
        $data = $request->validate([
            'nombre' => 'required|string|max:255',
            'precio' => 'required|numeric|min:0',
            'categoria_id' => 'required|exists:categorias,id',
            'area_produccion' => 'nullable|in:cocina,barra,parrilla,postres,sin_area',
            'tiempo_preparacion' => 'required|integer|min:0',
            'imagen' => 'nullable|image|mimes:jpeg,jpg,png,gif,webp,bmp|max:5120',
            'activo' => 'nullable|boolean',
            'disponible' => 'nullable|boolean',
            'es_para_venta' => 'nullable|boolean',
            'controlar_stock' => 'nullable|boolean',
        ]);

        $data = $this->normalizarDatos($data, $request);

        if ($request->hasFile('imagen')) {
            $data['imagen'] = $this->procesarImagen($request->file('imagen'));
        }

        Producto::create($data);

        return redirect()->route('productos.index')->with('success', __('productos.product_created'));
    }

    public function edit(Producto $producto)
    {
        $categorias = Categoria::where('activa', true)
            ->orderBy('orden')
            ->orderBy('nombre')
            ->get();

        return view('productos.edit', compact('producto', 'categorias'));
    }

    public function update(Request $request, Producto $producto)
    {
        $data = $request->validate([
            'nombre' => 'required|string|max:255',
            'precio' => 'required|numeric|min:0',
            'categoria_id' => 'required|exists:categorias,id',
            'area_produccion' => 'nullable|in:cocina,barra,parrilla,postres,sin_area',
            'tiempo_preparacion' => 'required|integer|min:0',
            'imagen' => 'nullable|image|mimes:jpeg,jpg,png,gif,webp,bmp|max:5120',
            'activo' => 'nullable|boolean',
            'disponible' => 'nullable|boolean',
            'es_para_venta' => 'nullable|boolean',
            'controlar_stock' => 'nullable|boolean',
        ]);

        $data = $this->normalizarDatos($data, $request, $producto);

        if ($request->hasFile('imagen')) {
            $data['imagen'] = $this->procesarImagen($request->file('imagen'));
        } else {
            unset($data['imagen']);
        }

        $producto->update($data);

        return redirect()->route('productos.index')->with('success', __('productos.product_updated'));
    }

    public function destroy(Producto $producto)
    {
        $producto->delete();

        return redirect()->route('productos.index')->with('success', __('productos.product_deleted'));
    }

    private function normalizarDatos(array $data, Request $request, ?Producto $producto = null): array
    {
        $data['activo'] = $request->has('activo') ? (bool) $request->input('activo') : false;
        $data['disponible'] = $request->has('disponible')
            ? (bool) $request->input('disponible')
            : ($producto ? $producto->disponible : true);
        $data['es_para_venta'] = $request->has('es_para_venta') ? (bool) $request->input('es_para_venta') : false;
        $data['controlar_stock'] = $request->has('controlar_stock') ? (bool) $request->input('controlar_stock') : false;

        if (empty($data['area_produccion'])) {
            $data['area_produccion'] = null;
        }

        return $data;
    }

    private function procesarImagen($imagen): string
    {
        return 'data:' . $imagen->getMimeType() . ';base64,' . base64_encode(file_get_contents($imagen->getRealPath()));
    }
}
