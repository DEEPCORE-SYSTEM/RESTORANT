<?php

namespace App\Http\Controllers;

use App\Models\Compra;
use App\Models\Producto;
use App\Models\Proveedor;
use App\Services\CompraService;
use App\Services\CompraCalculoService;
use App\Services\CompraPagoService;
use App\Services\ProductoVistaService;
use Illuminate\Http\Request;

class ComprasController extends Controller
{
    protected $compraService;
    protected $compraPagoService;
    protected $productoVistaService;

    public function __construct(
        CompraService $compraService,
        CompraPagoService $compraPagoService,
        ProductoVistaService $productoVistaService
    ) {
        $this->compraService = $compraService;
        $this->compraPagoService = $compraPagoService;
        $this->productoVistaService = $productoVistaService;
    }

    public function index(Request $request)
    {
        $query = Compra::with(['proveedor', 'usuario']);

        if ($request->filled('search')) {
            $search = $request->search;
            $query->where(function ($q) use ($search) {
                $q->where('id', $search)
                    ->orWhere('numero_documento', 'like', '%' . $search . '%')
                    ->orWhereHas('proveedor', function ($q2) use ($search) {
                        $q2->where('nombre', 'like', '%' . $search . '%')
                            ->orWhere('razon_social', 'like', '%' . $search . '%');
                    });
            });
        }

        if ($request->filled('estado')) {
            $query->where('estado', $request->estado);
        }

        if ($request->filled('tipo_documento')) {
            $query->where('tipo_documento', $request->tipo_documento);
        }

        $columnasOrden = ['id', 'fecha_compra', 'fecha_vencimiento', 'total', 'estado', 'created_at'];
        $orden = $request->get('orden', 'fecha_compra');
        if (!in_array($orden, $columnasOrden, true)) {
            $orden = 'fecha_compra';
        }
        $direccion = strtolower((string) $request->get('direccion', 'desc')) === 'asc' ? 'asc' : 'desc';
        $query->orderBy($orden, $direccion);

        $compras = $query->paginate(20)->appends($request->except('page'));

        return view('compras.index', compact('compras'));
    }

    public function create()
    {
        $proveedores = Proveedor::activos()->orderByRaw('COALESCE(nombre, razon_social)')->get();
        $productos = Producto::where('activo', true)
            ->where('controlar_stock', true)
            ->with(['categoria', 'inventario'])
            ->orderBy('nombre')
            ->get();

        $productos = $this->productoVistaService->prepararProductosParaVista($productos);
        return view('compras.create', compact('proveedores', 'productos'));
    }

    public function calcularDetalle(Request $request)
    {
        $request->validate([
            'producto_id' => 'required|exists:productos,id',
            'cantidad' => 'required|numeric|min:0',
            'precio_unitario' => 'required|numeric|min:0',
            'descuento_porcentual' => 'nullable|numeric',
        ]);

        $producto = Producto::findOrFail($request->producto_id);
        $cantidad = (float) $request->cantidad;
        $precioUnitario = (float) $request->precio_unitario;
        $descuentoPorcentual = (float) ($request->descuento_porcentual ?? 0);

        $resultado = CompraCalculoService::calcularDetalleCompleto(
            $producto,
            $cantidad,
            $precioUnitario,
            $descuentoPorcentual
        );

        return response()->json($resultado);
    }

    public function calcularTotales(Request $request)
    {
        $request->validate([
            'productos' => 'required|array',
            'productos.*.producto_id' => 'required|exists:productos,id',
            'productos.*.cantidad' => 'required|numeric|min:0',
            'productos.*.precio_unitario' => 'required|numeric|min:0',
            'productos.*.descuento_porcentual' => 'nullable|numeric',
        ]);

        $resultado = CompraCalculoService::calcularTotalesCompleto($request->productos);

        return response()->json($resultado);
    }

    public function store(Request $request)
    {
        $validated = $request->validate([
            'proveedor_id' => 'nullable|exists:proveedores,id',
            'numero_documento' => 'nullable|string|max:255',
            'tipo_documento' => 'required|string|in:factura,boleta,nota',
            'fecha_compra' => 'required|date',
            'fecha_vencimiento' => 'nullable|date|after_or_equal:fecha_compra',
            'observaciones' => 'nullable|string|max:1000',
            'productos' => 'required|array|min:1',
            'productos.*.producto_id' => 'required|exists:productos,id',
            'productos.*.cantidad' => 'required|numeric|min:0.01',
            'productos.*.precio_unitario' => 'required|numeric|min:0',
            'productos.*.precio_venta' => 'nullable|numeric|min:0',
            'productos.*.descuento' => 'nullable|numeric|min:0',
            'productos.*.observaciones' => 'nullable|string|max:500',
        ]);

        try {
            $compra = $this->compraService->crearCompra($validated);

            return redirect()->route('compras.show', $compra)
                ->with('success', __('common.purchase_created'));
        } catch (\Exception $e) {
            return back()->withErrors(['error' => __('common.purchase_error_create', ['error' => $e->getMessage()])])
                ->withInput();
        }
    }

    public function show(Compra $compra)
    {
        $compra->load(['detalles.producto', 'proveedor', 'usuario', 'pagos.usuario']);
        
        return view('compras.show', compact('compra'));
    }

    public function edit(Compra $compra)
    {
        if ($compra->estado === 'pagada') {
            return redirect()->route('compras.show', $compra)
                ->withErrors(['error' => __('common.purchase_paid_cannot_edit')]);
        }

        $compra->load(['detalles.producto', 'proveedor']);
        
        $proveedores = Proveedor::activos()->orderByRaw('COALESCE(nombre, razon_social)')->get();

        $productos = Producto::where('activo', true)
            ->where('controlar_stock', true)
            ->with(['categoria', 'inventario'])
            ->orderBy('nombre')
            ->get();

        $productos = $this->productoVistaService->prepararProductosParaVista($productos);

        return view('compras.edit', compact('compra', 'proveedores', 'productos'));
    }

    public function update(Request $request, Compra $compra)
    {
        if ($compra->estado === 'pagada') {
            return back()->withErrors(['error' => __('common.purchase_paid_cannot_edit')]);
        }

        $validated = $request->validate([
            'proveedor_id' => 'nullable|exists:proveedores,id',
            'numero_documento' => 'nullable|string|max:255',
            'tipo_documento' => 'required|string|in:factura,boleta,nota',
            'fecha_compra' => 'required|date',
            'fecha_vencimiento' => 'nullable|date|after_or_equal:fecha_compra',
            'observaciones' => 'nullable|string|max:1000',
            'productos' => 'required|array|min:1',
            'productos.*.producto_id' => 'required|exists:productos,id',
            'productos.*.cantidad' => 'required|numeric|min:0.01',
            'productos.*.precio_unitario' => 'required|numeric|min:0',
            'productos.*.precio_venta' => 'nullable|numeric|min:0',
            'productos.*.descuento' => 'nullable|numeric|min:0',
            'productos.*.observaciones' => 'nullable|string|max:500',
        ]);

        try {
            $this->compraService->actualizarCompra($compra, $validated);

            return redirect()->route('compras.show', $compra)
                ->with('success', __('common.purchase_updated'));
        } catch (\Exception $e) {
            return back()->withErrors(['error' => __('common.purchase_error_update', ['error' => $e->getMessage()])])
                ->withInput();
        }
    }

    public function destroy(Compra $compra)
    {
        if ($compra->estado === 'pagada') {
            return back()->withErrors(['error' => __('common.purchase_paid_cannot_delete')]);
        }

        try {
            $this->compraService->eliminarCompra($compra);

            return redirect()->route('compras.index')
                ->with('success', __('common.purchase_deleted'));
        } catch (\Exception $e) {
            return back()->withErrors(['error' => __('common.purchase_error_delete', ['error' => $e->getMessage()])]);
        }
    }

    public function agregarPago(Request $request, Compra $compra)
    {
        $validated = $request->validate([
            'monto' => 'required|numeric|min:0.01',
            'fecha_pago' => 'required|date',
            'metodo_pago' => 'required|string|in:efectivo,transferencia,cheque,otro',
            'observaciones' => 'nullable|string|max:500',
        ]);

        try {
            $this->compraPagoService->validarMontoPago($compra, (float) $validated['monto']);
            $this->compraPagoService->registrarPago($compra, $validated);

            return back()->with('success', __('common.purchase_payment_added'));
        } catch (\Exception $e) {
            return back()->withErrors(['error' => __('common.purchase_payment_error', ['error' => $e->getMessage()])]);
        }
    }
}
