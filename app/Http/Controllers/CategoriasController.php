<?php

namespace App\Http\Controllers;

use App\Models\Categoria;
use App\Services\AuditoriaService;
use Illuminate\Http\Request;

class CategoriasController extends Controller
{
    
    public function index(Request $request)
    {
        $query = Categoria::withCount('productos');

        if ($request->filled('search')) {
            $search = $request->search;
            $query->where(function ($q) use ($search) {
                $q->where('nombre', 'like', '%' . $search . '%')
                    ->orWhere('descripcion', 'like', '%' . $search . '%');
            });
        }

        if ($request->filled('estado')) {
            if ($request->estado === 'activa') {
                $query->where('activa', true);
            } elseif ($request->estado === 'inactiva') {
                $query->where('activa', false);
            }
        }

        $columnasOrden = ['id', 'nombre', 'orden', 'activa', 'created_at'];
        $orden = $request->get('orden', 'orden');
        if (!in_array($orden, $columnasOrden, true)) {
            $orden = 'orden';
        }
        $direccion = strtolower((string) $request->get('direccion', 'asc')) === 'desc' ? 'desc' : 'asc';
        $query->orderBy($orden, $direccion);

        $categorias = $query->paginate(15)->appends($request->except('page'));

        return view('categorias.index', compact('categorias'));
    }

    
    public function create()
    {
        return redirect()->route('categorias.index');
    }

    
    public function store(Request $request)
    {
        $request->validate([
            'nombre' => 'required|string|max:255|unique:categorias,nombre',
            'descripcion' => 'nullable|string|max:1000',
            'orden' => 'nullable|integer|min:0',
            'activa' => 'boolean',
        ]);

        $categoria = Categoria::create([
            'nombre' => $request->nombre,
            'descripcion' => $request->descripcion,
            'orden' => $request->orden ?? 0,
            'activa' => $request->has('activa'),
        ]);

        AuditoriaService::registrar(
            'crear_categoria',
            'categorias',
            $categoria->id,
            "Categoría {$categoria->nombre} creada"
        );

        return redirect()->route('categorias.index')->with('success', __('categorias.created'));
    }

    
    public function edit(Categoria $categoria)
    {
        return redirect()->route('categorias.index');
    }

    
    public function update(Request $request, Categoria $categoria)
    {

        $request->merge(['categoria_id' => $categoria->id]);
        
        $request->validate([
            'nombre' => 'required|string|max:255|unique:categorias,nombre,' . $categoria->id,
            'descripcion' => 'nullable|string|max:1000',
            'orden' => 'nullable|integer|min:0',
            'activa' => 'boolean',
        ]);

        $categoria->update([
            'nombre' => $request->nombre,
            'descripcion' => $request->descripcion,
            'orden' => $request->orden ?? 0,
            'activa' => $request->has('activa'),
        ]);

        AuditoriaService::registrar(
            'actualizar_categoria',
            'categorias',
            $categoria->id,
            "Categoría {$categoria->nombre} actualizada"
        );

        return redirect()->route('categorias.index')->with('success', __('categorias.updated'));
    }

    
    public function destroy(Categoria $categoria)
    {
        
        if ($categoria->productos()->count() > 0) {
            return back()->withErrors(['error' => __('categorias.has_products')]);
        }

        $nombre = $categoria->nombre;
        $categoria->delete();

        AuditoriaService::registrar(
            'eliminar_categoria',
            'categorias',
            null,
            "Categoría {$nombre} eliminada"
        );

        return redirect()->route('categorias.index')->with('success', __('categorias.deleted'));
    }
}

