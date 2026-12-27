<?php

namespace App\Http\Controllers;

use App\Models\Compra;
use App\Models\Proveedor;
use Illuminate\Http\Request;
use App\Services\AuditoriaService;

class ProveedoresController extends Controller
{
    public function index(Request $request)
    {
        $query = Proveedor::query();

        if ($request->filled('search')) {
            $search = $request->search;
            $query->where(function ($q) use ($search) {
                $q->where('nombre', 'like', '%' . $search . '%')
                    ->orWhere('razon_social', 'like', '%' . $search . '%')
                    ->orWhere('numero_documento', 'like', '%' . $search . '%')
                    ->orWhere('email', 'like', '%' . $search . '%')
                    ->orWhere('telefono', 'like', '%' . $search . '%')
                    ->orWhere('contacto', 'like', '%' . $search . '%');
            });
        }

        if ($request->filled('tipo_documento')) {
            $query->where('tipo_documento', $request->tipo_documento);
        }

        if ($request->filled('tipo_proveedor')) {
            if ($request->tipo_proveedor === 'empresa') {
                $query->whereNotNull('razon_social');
            } elseif ($request->tipo_proveedor === 'persona') {
                $query->whereNull('razon_social');
            }
        }

        if ($request->filled('estado')) {
            if ($request->estado === 'activo') {
                $query->where('activo', true);
            } elseif ($request->estado === 'inactivo') {
                $query->where('activo', false);
            }
        }

        $columnasOrden = ['id', 'nombre', 'razon_social', 'numero_documento', 'tipo_documento', 'email', 'activo', 'created_at'];
        $orden = $request->get('orden', 'nombre');
        if (!in_array($orden, $columnasOrden, true)) {
            $orden = 'nombre';
        }
        $direccion = strtolower((string) $request->get('direccion', 'asc')) === 'desc' ? 'desc' : 'asc';

        if ($orden === 'nombre') {
            $query->orderByRaw('COALESCE(nombre, razon_social) ' . $direccion);
        } else {
            $query->orderBy($orden, $direccion);
        }

        $proveedores = $query->paginate(20)->appends($request->except('page'));

        return view('proveedores.index', compact('proveedores'));
    }

    public function create()
    {
        return view('proveedores.create');
    }

    public function store(Request $request)
    {
        $rules = [
            'tipo_documento' => 'required|in:dni,ruc,ce,passport',
            'numero_documento' => 'required|string|max:50|unique:proveedores,numero_documento',
            'email' => 'nullable|email|max:255',
            'telefono' => 'nullable|string|max:20',
            'direccion' => 'nullable|string|max:500',
            'contacto' => 'nullable|string|max:255',
            'observaciones' => 'nullable|string',
            'activo' => 'sometimes|accepted',
        ];

        if ($request->tipo_documento === 'ruc') {
            $rules['razon_social'] = 'required|string|max:255';
            $rules['nombre'] = 'nullable|string|max:255';
        } else {
            $rules['nombre'] = 'required|string|max:255';
            $rules['razon_social'] = 'nullable|string|max:255';
        }

        $request->validate($rules);

        $nombre = $request->nombre;
        if ($request->tipo_documento === 'ruc' && $request->nombre_comercial) {
            $nombre = $request->nombre_comercial;
        }

        $proveedor = Proveedor::create([
            'tipo_documento' => $request->tipo_documento,
            'numero_documento' => $request->numero_documento,
            'nombre' => $nombre ?: null,
            'razon_social' => $request->razon_social ?: null,
            'email' => $request->email ?: null,
            'telefono' => $request->telefono ?: null,
            'direccion' => $request->direccion ?: null,
            'contacto' => $request->contacto ?: null,
            'observaciones' => $request->observaciones ?: null,
            'activo' => $request->has('activo') && $request->activo ? true : false,
        ]);

        AuditoriaService::registrar(
            'crear_proveedor',
            'proveedores',
            $proveedor->id,
            "Proveedor creado: {$proveedor->nombre_completo} ({$proveedor->numero_documento})"
        );

        return redirect()->route('proveedores.index')->with('success', __('proveedores.created'));
    }

    public function show(Proveedor $proveedor)
    {
        return view('proveedores.show', compact('proveedor'));
    }

    public function edit(Proveedor $proveedor)
    {
        return view('proveedores.edit', compact('proveedor'));
    }

    public function update(Request $request, Proveedor $proveedor)
    {
        $rules = [
            'tipo_documento' => 'required|in:dni,ruc,ce,passport',
            'numero_documento' => 'required|string|max:50|unique:proveedores,numero_documento,' . $proveedor->id,
            'email' => 'nullable|email|max:255',
            'telefono' => 'nullable|string|max:20',
            'direccion' => 'nullable|string|max:500',
            'contacto' => 'nullable|string|max:255',
            'observaciones' => 'nullable|string',
            'activo' => 'sometimes|accepted',
        ];

        if ($request->tipo_documento === 'ruc') {
            $rules['razon_social'] = 'required|string|max:255';
            $rules['nombre'] = 'nullable|string|max:255';
        } else {
            $rules['nombre'] = 'required|string|max:255';
            $rules['razon_social'] = 'nullable|string|max:255';
        }

        $validated = $request->validate($rules);

        $proveedor->update([
            'tipo_documento' => $validated['tipo_documento'],
            'numero_documento' => $validated['numero_documento'],
            'nombre' => $validated['nombre'] ?? null,
            'razon_social' => $validated['razon_social'] ?? null,
            'email' => $validated['email'] ?? null,
            'telefono' => $validated['telefono'] ?? null,
            'direccion' => $validated['direccion'] ?? null,
            'contacto' => $validated['contacto'] ?? null,
            'observaciones' => $validated['observaciones'] ?? null,
            'activo' => $request->has('activo') && $request->activo ? true : false,
        ]);

        AuditoriaService::registrar(
            'actualizar_proveedor',
            'proveedores',
            $proveedor->id,
            "Proveedor actualizado: {$proveedor->nombre_completo} ({$proveedor->numero_documento})"
        );

        return redirect()->route('proveedores.index')->with('success', __('proveedores.updated'));
    }

    public function destroy(Proveedor $proveedor)
    {
        if (Compra::where('proveedor_id', $proveedor->id)->exists()) {
            return back()->withErrors(['error' => 'No se puede eliminar un proveedor con compras registradas.']);
        }

        $proveedor->delete();

        AuditoriaService::registrar(
            'eliminar_proveedor',
            'proveedores',
            $proveedor->id,
            "Proveedor eliminado: {$proveedor->nombre_completo} ({$proveedor->numero_documento})"
        );

        return redirect()->route('proveedores.index')->with('success', __('proveedores.deleted'));
    }
}
