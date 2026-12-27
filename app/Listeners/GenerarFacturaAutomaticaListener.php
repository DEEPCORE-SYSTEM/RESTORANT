<?php

namespace App\Listeners;

use App\Events\PagoCompletado;
use App\Services\FacturacionService;
use App\Services\GreenterService;
use App\Models\Factura;
use App\Models\Pedido;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Log;

class GenerarFacturaAutomaticaListener
{
    public function __construct(
        private FacturacionService $facturacionService,
        private GreenterService $greenterService
    ) {}

    public function handle(PagoCompletado $event): void
    {
        $pedidoId = $event->pedido->id;

        // Crear comprobante de forma atómica e idempotente bajo lock de Pedido (sin llamadas HTTP dentro de la TX).
        $creacion = null;
        try {
            $creacion = DB::transaction(function () use ($pedidoId) {
                $pedido = Pedido::whereKey($pedidoId)->lockForUpdate()->first();
                if (! $pedido) {
                    return null;
                }

                if (Factura::where('pedido_id', $pedido->id)->exists()) {
                    return null;
                }

                $pedido->load('cliente');
                $tipoDocumento = $pedido->tipo_documento ?? 'boleta';

                if (! in_array($tipoDocumento, ['boleta', 'factura', 'nota_venta'], true)) {
                    Log::warning('Tipo de documento inválido al generar comprobante, usando boleta', [
                        'pedido_id' => $pedido->id,
                        'tipo_documento_recibido' => $tipoDocumento,
                    ]);
                    $tipoDocumento = 'boleta';
                }

                if ($tipoDocumento === 'factura' && ! $pedido->cliente) {
                    Log::warning('No se puede generar factura sin cliente', [
                        'pedido_id' => $pedido->id,
                    ]);

                    return null;
                }

                if ($tipoDocumento === 'factura') {
                    $factura = $this->facturacionService->generarFactura(
                        $pedido,
                        $pedido->cliente,
                        null,
                        null,
                        null,
                        null,
                        false
                    );

                    return ['tipo' => 'factura', 'factura' => $factura, 'pedido' => $pedido];
                }

                if ($tipoDocumento === 'nota_venta') {
                    $numeroNota = $this->facturacionService->generarNumeroComprobante('NV');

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

                    return ['tipo' => 'nota_venta', 'factura' => $factura, 'pedido' => $pedido];
                }

                $numeroBoleta = $this->facturacionService->generarNumeroComprobante('B001');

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

                return ['tipo' => 'boleta', 'factura' => $factura, 'pedido' => $pedido];
            }, 5);
        } catch (\Exception $e) {
            Log::error('Error al generar factura/boleta automáticamente', [
                'pedido_id' => $pedidoId,
                'error' => $e->getMessage(),
                'trace' => $e->getTraceAsString(),
            ]);

            return;
        }

        if (! $creacion) {
            return;
        }

        $factura = $creacion['factura'];
        $pedido = $creacion['pedido'];
        $tipoDocumento = $creacion['tipo'];

        if ($tipoDocumento === 'factura') {
            Log::info('Factura generada automáticamente', [
                'pedido_id' => $pedido->id,
                'factura_id' => $factura->id,
                'numero_factura' => $factura->numero_factura,
            ]);

            if ($this->greenterService->estaHabilitado()) {
                try {
                    $resultado = $this->greenterService->emitirFacturaElectronica($factura);
                    $factura->update([
                        'facturacion_electronica' => true,
                        'cufe' => $resultado['cufe'] ?? null,
                        'qr_code' => $resultado['qr_code'] ?? null,
                        'url_factura_electronica' => $resultado['url_factura'] ?? null,
                        'estado_electronico' => $resultado['estado'] ?? 'pendiente',
                        'mensaje_error' => $resultado['mensaje_error'] ?? null,
                        'respuesta_geeter' => $resultado['respuesta_completa'] ?? null,
                        'fecha_envio_electronico' => $resultado['exito'] ? now() : null,
                    ]);
                } catch (\Exception $e) {
                    Log::error('Error al emitir factura electrónica automáticamente', [
                        'pedido_id' => $pedido->id,
                        'factura_id' => $factura->id,
                        'error' => $e->getMessage(),
                    ]);
                    $factura->update([
                        'estado_electronico' => 'error',
                        'mensaje_error' => $e->getMessage(),
                    ]);
                }
            }

            return;
        }

        if ($tipoDocumento === 'nota_venta') {
            Log::info('Nota de venta generada automáticamente', [
                'pedido_id' => $pedido->id,
                'factura_id' => $factura->id,
                'numero_nota' => $factura->numero_factura,
            ]);

            return;
        }

        Log::info('Boleta generada automáticamente', [
            'pedido_id' => $pedido->id,
            'factura_id' => $factura->id,
            'numero_boleta' => $factura->numero_factura,
        ]);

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
            } catch (\Exception $e) {
                Log::error('Error al emitir boleta electrónica automáticamente', [
                    'pedido_id' => $pedido->id,
                    'factura_id' => $factura->id,
                    'error' => $e->getMessage(),
                    'trace' => $e->getTraceAsString(),
                ]);

                $factura->update([
                    'estado_electronico' => 'error',
                    'mensaje_error' => $e->getMessage(),
                ]);
            }
        }
    }
}
