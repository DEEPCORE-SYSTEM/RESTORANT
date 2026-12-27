<?php

namespace App\Http\Controllers;

use App\Models\Cliente;
use Illuminate\Http\Request;
use App\Services\AuditoriaService;
use App\Services\ConsultaDocumentoService;

class ClientesController extends Controller
{
    
    public function index(Request $request)
    {
        $query = Cliente::query();

        if ($request->filled('search')) {
            $search = $request->search;
            $query->where(function ($q) use ($search) {
                $q->where('nombre', 'like', '%' . $search . '%')
                    ->orWhere('razon_social', 'like', '%' . $search . '%')
                    ->orWhere('numero_documento', 'like', '%' . $search . '%')
                    ->orWhere('email', 'like', '%' . $search . '%')
                    ->orWhere('telefono', 'like', '%' . $search . '%');
            });
        }

        if ($request->filled('tipo_documento')) {
            $query->where('tipo_documento', $request->tipo_documento);
        }

        if ($request->filled('tipo_cliente')) {
            if ($request->tipo_cliente === 'empresa') {
                $query->whereNotNull('razon_social');
            } elseif ($request->tipo_cliente === 'persona') {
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

        $clientes = $query->paginate(20)->appends($request->except('page'));

        return view('clientes.index', compact('clientes'));
    }

    
    public function create()
    {
        return view('clientes.create');
    }

    
    public function store(Request $request)
    {
        $rules = [
            'tipo_documento' => 'required|in:dni,ruc,ce,passport',
            'numero_documento' => 'required|string|max:50|unique:clientes,numero_documento',
            'email' => 'nullable|email|max:255',
            'telefono' => 'nullable|string|max:20',
            'direccion' => 'nullable|string|max:500',
            'nombre_comercial' => 'nullable|string|max:255',
            'estado' => 'nullable|string|max:100',
            'condicion' => 'nullable|string|max:100',
            'ubigeo' => 'nullable|string|max:20',
            'distrito' => 'nullable|string|max:100',
            'provincia' => 'nullable|string|max:100',
            'departamento' => 'nullable|string|max:100',
            'activo' => 'sometimes|accepted',
        ];

        if ($request->tipo_documento === 'ruc') {
            $rules['razon_social'] = 'required|string|max:255';
            $rules['nombre'] = 'nullable|string|max:255';
        } else {
            $rules['nombre'] = 'required|string|max:255';
            $rules['razon_social'] = 'nullable|string|max:255';
        }

        // Validar y obtener mensajes de error personalizados
        try {
            $request->validate($rules);
        } catch (\Illuminate\Validation\ValidationException $e) {
            // Si es una petición AJAX, devolver JSON con errores
            if ($request->ajax() || $request->wantsJson()) {
                $respuesta = [
                    'success' => false,
                    'message' => 'Error de validación',
                    'errors' => $e->errors()
                ];

                // Si el documento ya está registrado, devolver el cliente existente
                // para que el frontend pueda seleccionarlo en lugar de duplicarlo
                if (isset($e->errors()['numero_documento'])) {
                    $clienteExistente = Cliente::where('numero_documento', $request->numero_documento)->first();
                    if ($clienteExistente) {
                        $respuesta['cliente_existente'] = [
                            'id' => $clienteExistente->id,
                            'nombre_completo' => $clienteExistente->nombre_completo,
                            'numero_documento' => $clienteExistente->numero_documento,
                        ];
                    }
                }

                return response()->json($respuesta, 422);
            }
            throw $e;
        }

        
        $nombre = $request->nombre;
        if ($request->tipo_documento === 'ruc' && $request->nombre_comercial) {
            $nombre = $request->nombre_comercial;
        }

        $cliente = Cliente::create([
            'tipo_documento' => $request->tipo_documento,
            'numero_documento' => $request->numero_documento,
            'nombre' => $nombre ?: null,
            'razon_social' => $request->razon_social ?: null,
            'email' => $request->email ?: null,
            'telefono' => $request->telefono ?: null,
            'direccion' => $request->direccion ?: null,
            'estado' => $request->estado ?: null,
            'condicion' => $request->condicion ?: null,
            'ubigeo' => $request->ubigeo ?: null,
            'distrito' => $request->distrito ?: null,
            'provincia' => $request->provincia ?: null,
            'departamento' => $request->departamento ?: null,
            'activo' => $request->has('activo') && $request->activo ? true : false,
        ]);

        AuditoriaService::registrar(
            'crear_cliente',
            'clientes',
            $cliente->id,
            "Cliente creado: {$cliente->nombre_completo} ({$cliente->numero_documento})"
        );

        // Si es una petición AJAX, devolver JSON
        if ($request->ajax() || $request->wantsJson()) {
            return response()->json([
                'success' => true,
                'message' => __('common.client_created'),
                'cliente' => [
                    'id' => $cliente->id,
                    'nombre_completo' => $cliente->nombre_completo,
                    'numero_documento' => $cliente->numero_documento,
                ]
            ]);
        }

        return redirect()->route('clientes.index')->with('success', __('common.client_created'));
    }

    /**
     * Consulta datos de un documento (RUC o DNI) desde SUNAT/RENIEC
     */
    public function consultarDocumento(Request $request)
    {
        try {
            $request->validate([
                'tipo_documento' => 'required|in:dni,ruc',
                'numero_documento' => 'required|string',
            ]);

            $consultaService = app(ConsultaDocumentoService::class);
            $datos = $consultaService->consultar(
                $request->tipo_documento,
                $request->numero_documento
            );

            if ($datos) {
                return response()->json([
                    'success' => true,
                    'data' => $datos,
                ]);
            }

            return response()->json([
                'success' => false,
                'message' => 'No se encontraron datos para el documento ingresado',
            ], 200); // Cambiar a 200 para que no sea error HTTP
        } catch (\Illuminate\Validation\ValidationException $e) {
            return response()->json([
                'success' => false,
                'message' => 'Datos de documento inválidos.',
                'errors' => $e->errors(),
            ], 422);
        } catch (\Exception $e) {
            \Illuminate\Support\Facades\Log::error('Error al consultar documento', ['error' => $e->getMessage()]);
            return response()->json([
                'success' => false,
                'message' => 'No se pudo realizar la consulta en este momento.',
            ], 500);
        }
    }

    
    public function show(Cliente $cliente)
    {
        $cliente->load(['pedidos' => function($query) {
            $query->with('mesa')->orderBy('created_at', 'desc');
        }])->loadCount('pedidos');

        $cliente->total_pedidos = $cliente->pedidos_count;
        $cliente->pedidos_recientes = $cliente->pedidos->take(10);
        
        return view('clientes.show', compact('cliente'));
    }

    
    public function edit(Cliente $cliente)
    {
        return view('clientes.edit', compact('cliente'));
    }

    
    public function update(Request $request, Cliente $cliente)
    {
        $rules = [
            'tipo_documento' => 'required|in:dni,ruc,ce,passport',
            'numero_documento' => 'required|string|max:50|unique:clientes,numero_documento,' . $cliente->id,
            'email' => 'nullable|email|max:255',
            'telefono' => 'nullable|string|max:20',
            'direccion' => 'nullable|string|max:500',
            'estado' => 'nullable|string|max:100',
            'condicion' => 'nullable|string|max:100',
            'ubigeo' => 'nullable|string|max:20',
            'distrito' => 'nullable|string|max:100',
            'provincia' => 'nullable|string|max:100',
            'departamento' => 'nullable|string|max:100',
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

        $cliente->update([
            'tipo_documento' => $validated['tipo_documento'],
            'numero_documento' => $validated['numero_documento'],
            'nombre' => $validated['nombre'] ?? null,
            'razon_social' => $validated['razon_social'] ?? null,
            'email' => $validated['email'] ?? null,
            'telefono' => $validated['telefono'] ?? null,
            'direccion' => $validated['direccion'] ?? null,
            'estado' => ($validated['estado'] ?? null) ?: null,
            'condicion' => ($validated['condicion'] ?? null) ?: null,
            'ubigeo' => ($validated['ubigeo'] ?? null) ?: null,
            'distrito' => ($validated['distrito'] ?? null) ?: null,
            'provincia' => ($validated['provincia'] ?? null) ?: null,
            'departamento' => ($validated['departamento'] ?? null) ?: null,
            'activo' => $request->has('activo') && $request->activo ? true : false,
        ]);

        AuditoriaService::registrar(
            'actualizar_cliente',
            'clientes',
            $cliente->id,
            "Cliente actualizado: {$cliente->nombre_completo} ({$cliente->numero_documento})"
        );

        return redirect()->route('clientes.index')->with('success', __('common.client_updated'));
    }

    
    public function destroy(Cliente $cliente)
    {
        
        if ($cliente->pedidos()->count() > 0) {
            return back()->withErrors(['error' => __('common.client_has_orders')]);
        }

        $cliente->delete();

        AuditoriaService::registrar(
            'eliminar_cliente',
            'clientes',
            $cliente->id,
            "Cliente eliminado: {$cliente->nombre_completo} ({$cliente->numero_documento})"
        );

        return redirect()->route('clientes.index')->with('success', __('common.client_deleted'));
    }

    
    public function buscar(Request $request)
    {
        $search = trim((string) $request->get('q', ''));
        $page = max(1, (int) $request->get('page', 1));
        $perPage = 20;
        $tipoDocumento = $request->get('tipo_documento'); // 'boleta' o 'factura'

        $query = Cliente::where('activo', true);

        // Filtrar por tipo de documento según el tipo de comprobante
        if ($tipoDocumento === 'boleta') {
            // Solo DNI (8 dígitos)
            $query->whereRaw('LENGTH(REPLACE(REPLACE(REPLACE(REPLACE(numero_documento, "-", ""), ".", ""), " ", ""), "/", "")) = 8')
                  ->where('tipo_documento', 'dni');
        } elseif ($tipoDocumento === 'factura') {
            // Solo RUC (11 dígitos)
            $query->whereRaw('LENGTH(REPLACE(REPLACE(REPLACE(REPLACE(numero_documento, "-", ""), ".", ""), " ", ""), "/", "")) = 11')
                  ->where('tipo_documento', 'ruc');
        }

        if (!empty($search) && strlen($search) >= 1) {
            $searchTerm = '%' . $search . '%';
            $query->where(function($q) use ($searchTerm) {
                $q->where('nombre', 'like', $searchTerm)
                  ->orWhere('razon_social', 'like', $searchTerm)
                  ->orWhere('numero_documento', 'like', $searchTerm)
                  ->orWhere('email', 'like', $searchTerm);
            });
        }

        $total = $query->count();
        
        $clientes = $query->orderByRaw('COALESCE(nombre, razon_social) ASC')
            ->skip(($page - 1) * $perPage)
            ->take($perPage)
            ->get();

        $results = $clientes->map(function($cliente) {
            return [
                'id' => $cliente->id,
                'text' => $cliente->nombre_completo . ' (' . $cliente->numero_documento . ')',
                'numero_documento' => $cliente->numero_documento
            ];
        })->values()->toArray();

        return response()->json([
            'results' => $results,
            'pagination' => [
                'more' => ($page * $perPage) < $total
            ]
        ]);
    }
}
