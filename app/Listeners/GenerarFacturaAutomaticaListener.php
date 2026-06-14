<?php

namespace App\Listeners;

use App\Events\PagoCompletado;
use App\Services\FacturacionService;
use App\Services\GreenterService;
use App\Models\Factura;
use Illuminate\Support\Facades\Log;

class GenerarFacturaAutomaticaListener
{
    public function __construct(
        private FacturacionService $facturacionService,
        private GreenterService $greenterService
    ) {}

    public function handle(PagoCompletado $event): void
    {
        $pedido = $event->pedido;

        // Recargar el pedido para asegurar que tenemos los datos más recientes
        $pedido->refresh();
        $pedido->load('cliente', 'factura');

        // Si ya tiene factura, no crear otra
        if ($pedido->factura) {
            Log::debug('Pedido ya tiene factura/boleta, no se creará otra', [
                'pedido_id' => $pedido->id,
                'factura_id' => $pedido->factura->id,
            ]);
            return;
        }

        // Determinar tipo de documento - CRÍTICO: leer directamente de la base de datos para asegurar el valor correcto
        $tipoDocumento = \App\Models\Pedido::find($pedido->id)->tipo_documento ?? 'boleta';
        
        // Log detallado para depuración
        Log::info('Generando comprobante automático', [
            'pedido_id' => $pedido->id,
            'tipo_documento_desde_pedido' => $pedido->tipo_documento,
            'tipo_documento_desde_db' => $tipoDocumento,
            'tiene_cliente' => $pedido->cliente !== null,
            'cliente_id' => $pedido->cliente_id,
        ]);
        
        // Validar que el tipo de documento sea válido
        if (!in_array($tipoDocumento, ['boleta', 'factura', 'nota_venta'])) {
            Log::warning('Tipo de documento inválido, usando boleta por defecto', [
                'pedido_id' => $pedido->id,
                'tipo_documento_recibido' => $tipoDocumento,
            ]);
            $tipoDocumento = 'boleta';
        }
        
        // Para facturas, se requiere cliente
        if ($tipoDocumento === 'factura' && !$pedido->cliente) {
            Log::warning('No se puede generar factura sin cliente', [
                'pedido_id' => $pedido->id,
            ]);
            return;
        }

        // Crear registro de factura/boleta/nota de venta
        try {
            if ($tipoDocumento === 'factura') {
                // Generar factura con emisión electrónica automática
                $factura = $this->facturacionService->generarFactura(
                    $pedido,
                    $pedido->cliente,
                    null,
                    null,
                    null,
                    null,
                    true
                );
                Log::info('Factura generada automáticamente', [
                    'pedido_id' => $pedido->id,
                    'factura_id' => $factura->id,
                    'numero_factura' => $factura->numero_factura,
                ]);
            } elseif ($tipoDocumento === 'nota_venta') {
                // Crear nota de venta (comprobante simple sin requisitos electrónicos)
                $numeroNota = 'NV-' . str_pad($pedido->id, 8, '0', STR_PAD_LEFT);
                
                $factura = Factura::create([
                    'pedido_id' => $pedido->id,
                    'numero_factura' => $numeroNota,
                    'cliente_nombre' => $pedido->cliente->nombre_completo ?? 'CLIENTE',
                    'cliente_nit' => $pedido->cliente->numero_documento ?? '-',
                    'subtotal' => $pedido->subtotal,
                    'impuesto' => $pedido->impuesto,
                    'descuento' => $pedido->descuento,
                    'total' => $pedido->total,
                    'estado' => 'emitida',
                    'fecha_emision' => $pedido->updated_at ?? now(),
                    'facturacion_electronica' => false,
                    'estado_electronico' => null,
                ]);
                
                Log::info('Nota de venta generada automáticamente', [
                    'pedido_id' => $pedido->id,
                    'factura_id' => $factura->id,
                    'numero_nota' => $numeroNota,
                ]);
            } else {
                // Crear boleta con emisión electrónica automática (igual que facturas)
                $numeroBoleta = 'B001-' . str_pad($pedido->id, 8, '0', STR_PAD_LEFT);
                
                $factura = Factura::create([
                    'pedido_id' => $pedido->id,
                    'numero_factura' => $numeroBoleta,
                    'cliente_nombre' => $pedido->cliente->nombre_completo ?? 'CONSUMIDOR FINAL',
                    'cliente_nit' => $pedido->cliente->numero_documento ?? '00000000',
                    'subtotal' => $pedido->subtotal,
                    'impuesto' => $pedido->impuesto,
                    'descuento' => $pedido->descuento,
                    'total' => $pedido->total,
                    'estado' => 'emitida',
                    'fecha_emision' => $pedido->updated_at ?? now(),
                    'facturacion_electronica' => false,
                    'estado_electronico' => null,
                ]);
                
                Log::info('Boleta generada automáticamente', [
                    'pedido_id' => $pedido->id,
                    'factura_id' => $factura->id,
                    'numero_boleta' => $numeroBoleta,
                ]);
                
                // Emitir boleta electrónica automáticamente (igual que facturas)
                if ($this->greenterService->estaHabilitado()) {
                    try {
                        Log::info('Emitiendo boleta electrónica automáticamente', [
                            'pedido_id' => $pedido->id,
                            'factura_id' => $factura->id,
                        ]);
                        
                        $resultado = $this->greenterService->emitirBoletaElectronica($pedido);
                        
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
                            Log::info('Boleta electrónica emitida automáticamente con éxito', [
                                'pedido_id' => $pedido->id,
                                'factura_id' => $factura->id,
                                'estado' => $resultado['estado'],
                            ]);
                        } else {
                            Log::warning('Boleta generada pero falló la emisión electrónica automática', [
                                'pedido_id' => $pedido->id,
                                'factura_id' => $factura->id,
                                'error' => $resultado['mensaje_error'],
                            ]);
                        }
                    } catch (\Exception $e) {
                        Log::error('Error al emitir boleta electrónica automáticamente', [
                            'pedido_id' => $pedido->id,
                            'factura_id' => $factura->id,
                            'error' => $e->getMessage(),
                            'trace' => $e->getTraceAsString(),
                        ]);
                        
                        // La boleta se crea igual, pero sin facturación electrónica
                        $factura->update([
                            'estado_electronico' => 'error',
                            'mensaje_error' => $e->getMessage(),
                        ]);
                    }
                } else {
                    Log::info('Facturación electrónica no habilitada, boleta creada sin emisión electrónica', [
                        'pedido_id' => $pedido->id,
                        'factura_id' => $factura->id,
                    ]);
                }
            }
        } catch (\Exception $e) {
            Log::error('Error al generar factura/boleta automáticamente', [
                'pedido_id' => $pedido->id,
                'tipo_documento' => $tipoDocumento,
                'error' => $e->getMessage(),
                'trace' => $e->getTraceAsString(),
            ]);
        }
    }
}
