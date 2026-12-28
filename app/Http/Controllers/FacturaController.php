<?php

namespace App\Http\Controllers;

use App\Models\Pedido;
use App\Models\Factura;
use App\Models\Configuracion;
use App\Services\FacturacionService;
use App\Services\GreenterService;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Log;

class FacturaController extends Controller
{
    public function boleta(Pedido $pedido)
    {
        $pedido->load([
            'mesa',
            'usuario',
            'cliente',
            'detalles.producto.categoria',
            'pagos.cajero',
            'pagos.turnoCaja',
            'factura'
        ]);

        $datosConfiguracion = $this->obtenerDatosConfiguracion();
        $datosDocumento = $this->prepararDatosBoleta($pedido);

        return view('facturas.boleta', array_merge(
            ['pedido' => $pedido],
            $datosConfiguracion,
            $datosDocumento
        ));
    }

    public function notaVenta(Pedido $pedido)
    {
        $pedido->load([
            'mesa',
            'usuario',
            'cliente',
            'detalles.producto.categoria',
            'pagos.cajero',
            'pagos.turnoCaja',
            'factura'
        ]);

        $datosConfiguracion = $this->obtenerDatosConfiguracion();
        $datosDocumento = $this->prepararDatosNotaVenta($pedido);

        return view('facturas.nota-venta', array_merge(
            ['pedido' => $pedido],
            $datosConfiguracion,
            $datosDocumento
        ));
    }

    /**
     * Emite una boleta electrónica para un pedido
     */
    public function emitirBoletaElectronica(Request $request, Pedido $pedido)
    {
        try {
            $greenterService = app(GreenterService::class);

            if (!$greenterService->estaHabilitado()) {
                return redirect()->back()
                    ->with('error', __('facturas.electronic_not_enabled_config'));
            }

            // Reservar o recuperar la boleta bajo lock de Pedido (sin llamadas HTTP dentro de la transacción).
            $factura = \Illuminate\Support\Facades\DB::transaction(function () use ($pedido) {
                $lockedPedido = Pedido::whereKey($pedido->id)->lockForUpdate()->firstOrFail();
                $lockedPedido->load('cliente');

                $existente = Factura::where('pedido_id', $lockedPedido->id)->lockForUpdate()->first();
                if ($existente) {
                    return $existente;
                }

                $numeroBoleta = app(FacturacionService::class)->generarNumeroComprobante('B001');

                return Factura::create([
                    'pedido_id' => $lockedPedido->id,
                    'numero_factura' => $numeroBoleta,
                    'cliente_nombre' => $lockedPedido->cliente->nombre_completo ?? 'CONSUMIDOR FINAL',
                    'cliente_nit' => $lockedPedido->cliente->numero_documento ?? '00000000',
                    'subtotal' => $lockedPedido->subtotal,
                    'impuesto' => $lockedPedido->impuesto,
                    'descuento' => $lockedPedido->descuento,
                    'total' => $lockedPedido->total,
                    'estado' => 'emitida',
                    'fecha_emision' => now(),
                ]);
            }, 5);

            if ($factura->estaAceptadaElectronica()) {
                return redirect()->route('facturas.boleta', $pedido)
                    ->with('info', __('facturas.receipt_already_issued_accepted'));
            }

            $resultado = $greenterService->emitirBoletaElectronica($pedido->fresh(['cliente', 'detalles.producto', 'factura']));

            // Actualizar estado electrónico (igual que en el listener)
            $factura->update([
                'facturacion_electronica' => true,
                'cufe' => $resultado['cufe'] ?? null,
                'qr_code' => $resultado['qr_code'] ?? null,
                'estado_electronico' => $resultado['estado'] ?? 'error',
                'mensaje_error' => $resultado['mensaje_error'] ?? null,
                'respuesta_geeter' => $resultado['respuesta_completa'] ?? null,
                'fecha_envio_electronico' => $resultado['exito'] ? now() : null,
            ]);

            if ($resultado['exito']) {
                return redirect()->route('facturas.boleta', $pedido)
                    ->with('success', __('facturas.receipt_issued_success'))
                    ->with('resultado_electronico', $resultado);
            } else {
                return redirect()->back()
                    ->with('error', __('facturas.receipt_issue_error', ['error' => $resultado['mensaje_error'] ?? __('common.unknown_error')]))
                    ->with('resultado_electronico', $resultado);
            }
        } catch (\Exception $e) {
            Log::error('Error al emitir boleta electrónica', [
                'pedido_id' => $pedido->id,
                'error' => $e->getMessage(),
            ]);

            return redirect()->back()
                ->with('error', __('facturas.receipt_issue_error', ['error' => $e->getMessage()]));
        }
    }

    public function factura(Pedido $pedido)
    {
        if (!$pedido->factura) {
            return redirect()->route('caja.ticket', $pedido)
                ->with('error', __('common.invoice_not_associated'));
        }

        $pedido->load([
            'mesa',
            'usuario',
            'cliente',
            'detalles.producto.categoria',
            'pagos.cajero',
            'pagos.turnoCaja',
            'factura'
        ]);

        $datosConfiguracion = $this->obtenerDatosConfiguracion();
        $datosDocumento = $this->prepararDatosFactura($pedido);

        return view('facturas.factura', array_merge(
            ['pedido' => $pedido],
            $datosConfiguracion,
            $datosDocumento
        ));
    }

    private function obtenerDatosConfiguracion(): array
    {
        $tamañoTicket = Configuracion::obtener('tamaño_ticket', '80mm');
        
        return [
            'nombreEmpresa' => Configuracion::obtener('nombre_empresa', 'Moca Moza'),
            'ruc' => Configuracion::obtener('ruc', ''),
            'direccion' => Configuracion::obtener('direccion', ''),
            'telefono' => Configuracion::obtener('telefono', ''),
            'email' => Configuracion::obtener('email', ''),
            'mostrarLogo' => Configuracion::obtener('mostrar_logo_ticket', true),
            'logo' => Configuracion::obtener('logo', ''),
            'porcentajeImpuesto' => Configuracion::obtener('porcentaje_impuesto', 18),
            'tamañoTicket' => $tamañoTicket,
            'esTicket58mm' => $tamañoTicket === '58mm',
        ];
    }

    private function prepararDatosNotaVenta(Pedido $pedido): array
    {
        $numeroDocumento = $pedido->factura 
            ? $pedido->factura->numero_factura 
            : 'NV-' . str_pad($pedido->id, 8, '0', STR_PAD_LEFT);
        
        // Parsear serie y correlativo
        $serie = 'NV';
        $correlativo = str_pad($pedido->id, 8, '0', STR_PAD_LEFT);
        if (strpos($numeroDocumento, '-') !== false) {
            [$serie, $correlativo] = explode('-', $numeroDocumento, 2);
        }
        
        $fechaEmision = $pedido->factura 
            ? $pedido->factura->fecha_emision 
            : $pedido->created_at;
        
        $cliente = $pedido->cliente;
        
        // Obtener monto en letras
        $greenterService = app(\App\Services\GreenterService::class);
        $montoEnLetras = $greenterService->numeroALetras($pedido->total);
        
        // Obtener datos adicionales de configuración
        $nombreComercial = Configuracion::obtener('greenter_nombre_comercial', Configuracion::obtener('nombre_comercial', ''));
        
        // Tipo de documento del cliente
        $tipoDocCliente = '0'; // Sin documento para nota de venta
        $clienteNombre = 'CLIENTE';
        $clienteNit = '-';
        
        if ($cliente) {
            $clienteNombre = $cliente->nombre_completo ?? 'CLIENTE';
            $clienteNit = $cliente->numero_documento ?? '-';
        }
        
        // Preparar detalles
        $detallesCompletos = [];
        foreach ($pedido->detalles as $detalle) {
            $producto = $detalle->producto;
            $cantidad = $detalle->cantidad;
            $precioUnitario = $detalle->precio_unitario;
            $subtotalItem = $detalle->subtotal;
            
            $detallesCompletos[] = [
                'cantidad' => $cantidad,
                'descripcion' => $producto->nombre ?? 'Producto',
                'precio_unitario' => $precioUnitario,
                'subtotal' => $subtotalItem,
                'observaciones' => $detalle->observaciones ?? null,
            ];
        }

        return [
            'numeroDocumento' => $numeroDocumento,
            'serie' => $serie,
            'correlativo' => $correlativo,
            'tipoDocumento' => 'nota_venta',
            'fechaEmision' => $fechaEmision,
            'clienteNombre' => $clienteNombre,
            'clienteNit' => $clienteNit,
            'clienteTipoDoc' => $tipoDocCliente,
            'clienteDireccion' => $cliente->direccion ?? '',
            'detalles' => $detallesCompletos,
            'subtotal' => $pedido->subtotal,
            'impuesto' => $pedido->impuesto,
            'descuento' => $pedido->descuento,
            'total' => $pedido->total,
            'pagos' => $pedido->pagos,
            'nombreComercial' => $nombreComercial,
            'montoEnLetras' => $montoEnLetras,
        ];
    }

    private function prepararDatosBoleta(Pedido $pedido): array
    {
        $numeroDocumento = $pedido->factura 
            ? $pedido->factura->numero_factura 
            : 'B001-' . str_pad($pedido->id, 8, '0', STR_PAD_LEFT);
        
        // Parsear serie y correlativo
        $serie = 'B001';
        $correlativo = str_pad($pedido->id, 8, '0', STR_PAD_LEFT);
        if (strpos($numeroDocumento, '-') !== false) {
            [$serie, $correlativo] = explode('-', $numeroDocumento, 2);
        }
        
        $fechaEmision = $pedido->factura 
            ? $pedido->factura->fecha_emision 
            : $pedido->created_at;
        
        $cliente = $pedido->cliente;
        
        // Calcular montos según SUNAT garantizando mtoOperGravadas + mtoIGV = mtoImpVenta
        $mtoImpVenta = round((float) $pedido->total, 2);
        $mtoIGV = round((float) $pedido->impuesto, 2);
        $mtoOperGravadas = max(0, round($mtoImpVenta - $mtoIGV, 2));
        $valorVenta = $mtoOperGravadas;
        $mtoOperExoneradas = 0; // Por defecto, todos gravados
        
        // Obtener monto en letras
        $greenterService = app(\App\Services\GreenterService::class);
        $montoEnLetras = $greenterService->numeroALetras($pedido->total);
        
        // Obtener datos adicionales de configuración
        $nombreComercial = Configuracion::obtener('greenter_nombre_comercial', Configuracion::obtener('nombre_comercial', ''));
        $ubigeo = Configuracion::obtener('greenter_ubigeo', '');
        $departamento = Configuracion::obtener('greenter_departamento', '');
        $provincia = Configuracion::obtener('greenter_provincia', '');
        $distrito = Configuracion::obtener('greenter_distrito', '');
        $codLocal = Configuracion::obtener('greenter_codigo_local', '0000');
        $urbanizacion = Configuracion::obtener('greenter_urbanizacion', '-');
        
        // Tipo de documento del cliente (puede ser DNI, CE, o 0 para "Clientes Varios")
        $tipoDocCliente = '1'; // DNI por defecto para boletas
        $clienteNombre = 'CLIENTES VARIOS';
        $clienteNit = '-';
        
        // Si el monto es mayor a S/ 700, el documento es obligatorio
        if ($pedido->total > 700) {
            if ($cliente && $cliente->numero_documento) {
                $tipoDocCliente = match(strtoupper($cliente->tipo_documento ?? '')) {
                    'DNI', '1' => '1',
                    'CE', '4' => '4',
                    'PASAPORTE', '7' => '7',
                    'RUC', '6' => '6',
                    default => '1',
                };
                $clienteNombre = $cliente->nombre_completo ?? 'CLIENTES VARIOS';
                $clienteNit = $cliente->numero_documento;
            } else {
                $tipoDocCliente = '0'; // Sin documento
            }
        } else {
            // Si es menor a S/ 700, puede ser opcional
            if ($cliente && $cliente->numero_documento) {
                $tipoDocCliente = match(strtoupper($cliente->tipo_documento ?? '')) {
                    'DNI', '1' => '1',
                    'CE', '4' => '4',
                    'PASAPORTE', '7' => '7',
                    'RUC', '6' => '6',
                    default => '1',
                };
                $clienteNombre = $cliente->nombre_completo ?? 'CLIENTES VARIOS';
                $clienteNit = $cliente->numero_documento;
            } else {
                $tipoDocCliente = '0'; // Sin documento / Clientes Varios
            }
        }
        
        // Preparar detalles con información completa
        $detallesCompletos = [];
        $porcentajeIGV = (float) Configuracion::obtener('porcentaje_impuesto', 18.00);
        
        foreach ($pedido->detalles as $detalle) {
            // IMPORTANTE: El precio que ingresa el usuario ya incluye IGV (precio final de venta)
            // Necesitamos hacer el cálculo inverso: dividir entre 1.18 para obtener el valor sin IGV
            $precioUnitarioConIGV = (float) ($detalle->precio_unitario ?? ($detalle->subtotal / $detalle->cantidad));
            
            // Cálculo inverso: dividir entre 1.18 para obtener el valor unitario SIN IGV
            $valorUnitarioSinIGV = (float) round($precioUnitarioConIGV / (1 + $porcentajeIGV / 100), 2);
            
            // Calcular base imponible (sin IGV) por ítem
            $mtoBaseItem = (float) round($valorUnitarioSinIGV * $detalle->cantidad, 2);
            
            // Aplicar descuento si existe
            $descuentoItem = (float) ($detalle->descuento ?? 0);
            $mtoBase = $mtoBaseItem - $descuentoItem;
            
            // Calcular IGV sobre la base con descuento
            $igvDetalle = (float) round($mtoBase * ($porcentajeIGV / 100), 2);
            
            // Total del ítem (base + IGV)
            $totalItem = $mtoBase + $igvDetalle;
            
            $detallesCompletos[] = [
                'detalle' => $detalle,
                'cantidad' => $detalle->cantidad,
                'unidad' => 'NIU', // Unidad de medida según catálogo SUNAT
                'codigo' => $detalle->producto->codigo ?? 'P' . str_pad($detalle->producto_id, 4, '0', STR_PAD_LEFT),
                'descripcion' => $detalle->producto->nombre,
                'valor_unitario' => $valorUnitarioSinIGV, // SIN IGV (cálculo inverso)
                'precio_unitario' => $precioUnitarioConIGV, // CON IGV (precio de venta)
                'tipo_afe_igv' => '10', // Gravado Op. Onerosa - Catalog. 07
                'igv_item' => $igvDetalle,
                'mto_base' => $mtoBase,
                'subtotal' => $totalItem,
                'descuento' => $descuentoItem,
            ];
        }

        return [
            'numeroDocumento' => $numeroDocumento,
            'serie' => $serie,
            'correlativo' => $correlativo,
            'tipoDocumento' => '03', // Boleta de Venta
            'fechaEmision' => $fechaEmision,
            'clienteNombre' => $clienteNombre,
            'clienteNit' => $clienteNit,
            'clienteTipoDoc' => $tipoDocCliente,
            'clienteDireccion' => $cliente->direccion ?? '',
            'detalles' => $detallesCompletos,
            'subtotal' => $pedido->subtotal,
            'impuesto' => $pedido->impuesto,
            'descuento' => $pedido->descuento,
            'total' => $pedido->total,
            'pagos' => $pedido->pagos,
            // Datos adicionales SUNAT
            'nombreComercial' => $nombreComercial,
            'ubigeo' => $ubigeo,
            'departamento' => $departamento,
            'provincia' => $provincia,
            'distrito' => $distrito,
            'urbanizacion' => $urbanizacion,
            'codLocal' => $codLocal,
            'montoEnLetras' => $montoEnLetras,
            'mtoOperGravadas' => $mtoOperGravadas,
            'mtoOperExoneradas' => $mtoOperExoneradas,
            'mtoIGV' => $mtoIGV,
            'valorVenta' => $valorVenta,
            'mtoImpVenta' => $mtoImpVenta,
            'tipoOperacion' => '0101', // Venta
            'formaPago' => 'Contado',
            'tipoMoneda' => 'PEN',
        ];
    }

    private function prepararDatosFactura(Pedido $pedido): array
    {
        $factura = $pedido->factura;
        $cliente = $pedido->cliente;
        
        // Parsear serie y correlativo del número de factura
        $numeroFactura = $factura->numero_factura;
        $serie = 'F001';
        $correlativo = $numeroFactura;
        if (strpos($numeroFactura, '-') !== false) {
            [$serie, $correlativo] = explode('-', $numeroFactura, 2);
        }
        
        // Calcular montos según SUNAT garantizando mtoOperGravadas + mtoIGV = mtoImpVenta
        $mtoImpVenta = round((float) $factura->total, 2);
        $mtoIGV = round((float) $factura->impuesto, 2);
        $mtoOperGravadas = max(0, round($mtoImpVenta - $mtoIGV, 2));
        $valorVenta = $mtoOperGravadas;
        $mtoOperExoneradas = 0; // Por defecto, todos gravados
        
        // Obtener monto en letras
        $greenterService = app(\App\Services\GreenterService::class);
        $montoEnLetras = $greenterService->numeroALetras($factura->total);
        
        // Obtener datos adicionales de configuración
        $nombreComercial = Configuracion::obtener('greenter_nombre_comercial', Configuracion::obtener('nombre_comercial', ''));
        $ubigeo = Configuracion::obtener('greenter_ubigeo', '');
        $departamento = Configuracion::obtener('greenter_departamento', '');
        $provincia = Configuracion::obtener('greenter_provincia', '');
        $distrito = Configuracion::obtener('greenter_distrito', '');
        $codLocal = Configuracion::obtener('greenter_codigo_local', '0000');
        $urbanizacion = Configuracion::obtener('greenter_urbanizacion', '-');
        
        // Tipo de documento del cliente (RUC para facturas, pero puede ser sin documento si no tiene RUC)
        $tipoDocCliente = '6'; // RUC por defecto para facturas
        if (!$cliente || !$cliente->numero_documento || empty($cliente->numero_documento)) {
            $tipoDocCliente = '0'; // Sin documento si no tiene RUC
        }
        $clienteDireccion = $cliente->direccion ?? '';
        
        // Preparar detalles con información completa
        $detallesCompletos = [];
        $porcentajeIGV = (float) Configuracion::obtener('porcentaje_impuesto', 18.00);
        
        foreach ($pedido->detalles as $detalle) {
            // IMPORTANTE: El precio que ingresa el usuario ya incluye IGV (precio final de venta)
            // Necesitamos hacer el cálculo inverso: dividir entre 1.18 para obtener el valor sin IGV
            $precioUnitarioConIGV = (float) ($detalle->precio_unitario ?? ($detalle->subtotal / $detalle->cantidad));
            
            // Cálculo inverso: dividir entre 1.18 para obtener el valor unitario SIN IGV
            $valorUnitarioSinIGV = (float) round($precioUnitarioConIGV / (1 + $porcentajeIGV / 100), 2);
            
            // Calcular base imponible (sin IGV) por ítem
            $mtoBaseItem = (float) round($valorUnitarioSinIGV * $detalle->cantidad, 2);
            
            // Aplicar descuento si existe
            $descuentoItem = (float) ($detalle->descuento ?? 0);
            $mtoBase = $mtoBaseItem - $descuentoItem;
            
            // Calcular IGV sobre la base con descuento
            $igvDetalle = (float) round($mtoBase * ($porcentajeIGV / 100), 2);
            
            // Total del ítem (base + IGV)
            $totalItem = $mtoBase + $igvDetalle;
            
            $detallesCompletos[] = [
                'detalle' => $detalle,
                'cantidad' => $detalle->cantidad,
                'unidad' => 'NIU', // Unidad de medida según catálogo SUNAT
                'codigo' => $detalle->producto->codigo ?? 'P' . str_pad($detalle->producto_id, 4, '0', STR_PAD_LEFT),
                'descripcion' => $detalle->producto->nombre,
                'valor_unitario' => $valorUnitarioSinIGV, // SIN IGV (cálculo inverso)
                'precio_unitario' => $precioUnitarioConIGV, // CON IGV (precio de venta)
                'tipo_afe_igv' => '10', // Gravado Op. Onerosa - Catalog. 07
                'igv_item' => $igvDetalle,
                'mto_base' => $mtoBase,
                'subtotal' => $totalItem,
                'descuento' => $descuentoItem,
            ];
        }

        return [
            'numeroDocumento' => $factura->numero_factura,
            'serie' => $serie,
            'correlativo' => $correlativo,
            'tipoDocumento' => '01', // Factura
            'fechaEmision' => $factura->fecha_emision,
            'clienteNombre' => $factura->cliente_nombre ?? $cliente->nombre_completo ?? 'Cliente Genérico',
            'clienteNit' => $factura->cliente_nit ?? $cliente->numero_documento ?? null,
            'clienteTipoDoc' => $tipoDocCliente,
            'clienteDireccion' => $clienteDireccion,
            'detalles' => $detallesCompletos,
            'subtotal' => $factura->subtotal,
            'impuesto' => $factura->impuesto,
            'descuento' => $factura->descuento,
            'total' => $factura->total,
            'pagos' => $pedido->pagos,
            // Datos adicionales SUNAT
            'nombreComercial' => $nombreComercial,
            'ubigeo' => $ubigeo,
            'departamento' => $departamento,
            'provincia' => $provincia,
            'distrito' => $distrito,
            'urbanizacion' => $urbanizacion,
            'codLocal' => $codLocal,
            'montoEnLetras' => $montoEnLetras,
            'mtoOperGravadas' => $mtoOperGravadas,
            'mtoOperExoneradas' => $mtoOperExoneradas,
            'mtoIGV' => $mtoIGV,
            'valorVenta' => $valorVenta,
            'mtoImpVenta' => $mtoImpVenta,
            'tipoOperacion' => '0101', // Venta
            'formaPago' => 'Contado',
            'tipoMoneda' => 'PEN',
        ];
    }

    /**
     * Muestra la vista para probar la facturación electrónica
     */
    public function probarElectronica(Request $request)
    {
        // Consultar solo facturas y boletas (excluir notas de venta que son solo para control interno)
        $query = Factura::with('pedido.cliente')
            ->where('numero_factura', 'not like', 'NV-%'); // Excluir notas de venta

        // Filtro opcional por tipo de documento
        if ($request->filled('tipo_documento')) {
            $tipo = $request->tipo_documento;
            if ($tipo === 'boleta') {
                $query->where('numero_factura', 'like', 'B%');
            } elseif ($tipo === 'factura') {
                $query->where(function($q) {
                    $q->where('numero_factura', 'like', 'F%')
                      ->orWhere(function($q2) {
                          $q2->where('numero_factura', 'not like', 'B%')
                             ->where('numero_factura', 'not like', 'NV-%');
                      });
                });
            }
        }

        // Búsqueda por número de factura o cliente
        if ($request->filled('buscar')) {
            $buscar = $request->buscar;
            $query->where(function($q) use ($buscar) {
                $q->where('numero_factura', 'like', "%{$buscar}%")
                  ->orWhere('cliente_nombre', 'like', "%{$buscar}%")
                  ->orWhere('cliente_nit', 'like', "%{$buscar}%");
            });
        }

        // Filtro por estado electrónico
        if ($request->filled('estado_electronico')) {
            $query->where('estado_electronico', $request->estado_electronico);
        }

        // Filtro por fecha
        if ($request->filled('fecha_inicio')) {
            $query->whereDate('fecha_emision', '>=', $request->fecha_inicio);
        }
        if ($request->filled('fecha_fin')) {
            $query->whereDate('fecha_emision', '<=', $request->fecha_fin);
        }

        // Ordenar antes de contar para asegurar consistencia
        $query->orderBy('created_at', 'desc')
            ->orderBy('id', 'desc'); // Ordenar también por ID para asegurar orden consistente
        
        // Obtener total después de aplicar todos los filtros
        $totalRegistros = $query->count();
        
        // Paginar
        $facturas = $query->paginate(50)
            ->withQueryString();

        $configuracion = $this->verificarConfiguracionGreenter();

        return view('facturas.probar-electronica', [
            'facturas' => $facturas,
            'configuracion' => $configuracion,
            'buscar' => $request->buscar,
            'tipo_documento' => $request->tipo_documento,
            'estado_electronico' => $request->estado_electronico,
            'fecha_inicio' => $request->fecha_inicio,
            'fecha_fin' => $request->fecha_fin,
            'total_registros' => $totalRegistros,
        ]);
    }

    /**
     * Procesa la prueba de facturación electrónica
     */
    public function procesarPruebaElectronica(Request $request, Factura $factura)
    {
        // La factura ya viene validada por route model binding
        // No necesitamos validar factura_id porque viene en la URL

        try {
            $greenterService = app(GreenterService::class);
            
            if (!$greenterService->estaHabilitado()) {
                return back()->with('error', __('facturas.greenter_not_enabled'));
            }

            // Determinar si es boleta o factura basándose en el número
            $esBoleta = str_starts_with($factura->numero_factura, 'B');
            
            // Cargar el pedido si existe
            $factura->load('pedido');
            $pedido = $factura->pedido;
            
            if ($esBoleta && $pedido) {
                // Emitir boleta electrónica
                $resultado = $greenterService->emitirBoletaElectronica($pedido);
            } else {
                // Emitir factura electrónica
                $resultado = $greenterService->emitirFacturaElectronica($factura);
            }

            // Actualizar el registro de factura con los resultados (igual para boletas y facturas)
            $factura->update([
                'facturacion_electronica' => true,
                'cufe' => $resultado['cufe'] ?? null,
                'qr_code' => $resultado['qr_code'] ?? null,
                'estado_electronico' => $resultado['estado'] ?? 'error',
                'mensaje_error' => $resultado['mensaje_error'] ?? null,
                'respuesta_geeter' => $resultado['respuesta_completa'] ?? null,
                'fecha_envio_electronico' => $resultado['exito'] ? now() : null,
            ]);

            if ($resultado['exito']) {
                $tipoDoc = $esBoleta ? __('caja.receipt') : __('caja.invoice');
                return back()->with('success', __('facturas.electronic_issued_success', [
                    'type' => $tipoDoc,
                    'status' => __('facturas.status_' . ($resultado['estado'] ?? 'pendiente')),
                ]))
                    ->with('resultado', $resultado);
            } else {
                $tipoDoc = $esBoleta ? __('caja.receipt') : __('caja.invoice');
                return back()->with('error', __('facturas.electronic_issue_error', [
                    'type' => $tipoDoc,
                    'error' => $resultado['mensaje_error'] ?? __('common.unknown_error'),
                ]))
                    ->with('resultado', $resultado);
            }
        } catch (\Exception $e) {
            Log::error('Error al procesar prueba de facturación electrónica', [
                'factura_id' => $factura->id,
                'numero_factura' => $factura->numero_factura,
                'error' => $e->getMessage(),
            ]);

            return back()->with('error', __('common.error') . ': ' . $e->getMessage());
        }
    }

    /**
     * Verifica la configuración de Greenter
     */
    private function verificarConfiguracionGreenter(): array
    {
        $habilitado = Configuracion::obtener('greenter_habilitado', false);
        $rutaCertificado = Configuracion::obtener('greenter_ruta_certificado', '');
        $ruc = Configuracion::obtener('greenter_ruc', '');
        $usuarioSol = Configuracion::obtener('greenter_usuario_sol', '');
        $claveSol = Configuracion::obtener('greenter_clave_sol', '');
        $modoPruebas = Configuracion::obtener('greenter_modo_pruebas', true);

        // En modo pruebas, verificar si existe el certificado de prueba por defecto
        $certificadoExiste = false;
        if (!empty($rutaCertificado) && file_exists($rutaCertificado)) {
            $certificadoExiste = true;
        } elseif ($modoPruebas) {
            // En modo pruebas, verificar certificado por defecto
            $certificadoPrueba = storage_path('app/certificados/certificate.pem');
            $certificadoExiste = file_exists($certificadoPrueba);
            if ($certificadoExiste && empty($rutaCertificado)) {
                $rutaCertificado = $certificadoPrueba;
            }
        }
        
        // En modo pruebas, si no hay credenciales configuradas, usar las de prueba
        if ($modoPruebas && empty($ruc)) {
            $ruc = '20000000001';
            $usuarioSol = 'MODDATOS';
            $claveSol = 'moddatos';
            $credencialesCompletas = true;
        } else {
            $credencialesCompletas = !empty($ruc) && !empty($usuarioSol) && !empty($claveSol);
        }
        
        $configuracionOk = $habilitado && $certificadoExiste && $credencialesCompletas;

        return [
            'habilitado' => $habilitado,
            'modo_pruebas' => $modoPruebas,
            'ruta_certificado' => $rutaCertificado,
            'certificado_existe' => $certificadoExiste,
            'ruc' => $ruc,
            'usuario_sol' => $usuarioSol,
            'credenciales_completas' => $credencialesCompletas,
            'configuracion_ok' => $configuracionOk,
        ];
    }
}
