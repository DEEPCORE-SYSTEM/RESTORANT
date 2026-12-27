<?php

namespace App\Services;

use App\Models\Factura;
use App\Models\Pedido;
use App\Models\Cliente;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Log;

class FacturacionService
{
    private SecuenciaService $secuenciaService;

    public function __construct(
        private GreenterService $greenterService,
        ?SecuenciaService $secuenciaService = null
    ) {
        $this->secuenciaService = $secuenciaService ?? new SecuenciaService();
    }
    
    /**
     * Genera una factura y opcionalmente la emite electrónicamente a través de Geeter
     */
    public function generarFactura(
        Pedido $pedido,
        Cliente $cliente,
        ?float $subtotal = null,
        ?float $impuesto = null,
        ?float $descuento = null,
        ?float $total = null,
        bool $emitirElectronica = true
    ): Factura {
        // Reservar correlativo y persistir dentro de transacción corta (sin llamadas HTTP).
        $factura = DB::transaction(function () use ($pedido, $cliente, $subtotal, $impuesto, $descuento, $total) {
            $numeroFactura = $this->generarNumeroFactura();

            return Factura::create([
                'pedido_id' => $pedido->id,
                'numero_factura' => $numeroFactura,
                'cliente_nombre' => $cliente->nombre_completo,
                'cliente_nit' => $cliente->numero_documento,
                'subtotal' => $subtotal ?? $pedido->subtotal,
                'impuesto' => $impuesto ?? $pedido->impuesto,
                'propina' => 0,
                'descuento' => $descuento ?? $pedido->descuento,
                'total' => $total ?? $pedido->total,
                'estado' => 'emitida',
                'fecha_emision' => now(),
                'facturacion_electronica' => false,
                'estado_electronico' => null,
            ]);
        }, 5);

        // Emitir hacia Greenter/SUNAT fuera de la transacción para no retener locks de BD durante I/O de red.
        if ($emitirElectronica && $this->greenterService->estaHabilitado()) {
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

                if (!$resultado['exito']) {
                    Log::warning('Factura generada pero falló la emisión electrónica', [
                        'factura_id' => $factura->id,
                        'error' => $resultado['mensaje_error'],
                    ]);
                }
            } catch (\Exception $e) {
                Log::error('Error al emitir factura electrónica', [
                    'factura_id' => $factura->id,
                    'error' => $e->getMessage(),
                ]);

                // La factura se crea igual, pero sin facturación electrónica
                $factura->update([
                    'estado_electronico' => 'error',
                    'mensaje_error' => $e->getMessage(),
                ]);
            }
        }

        return $factura->fresh();
    }

    
    public function generarNumeroComprobante(string $serie = 'F001'): string
    {
        $serieNormalizada = strtoupper(trim($serie));
        $correlativo = $this->secuenciaService->siguiente("comprobante:{$serieNormalizada}", function () use ($serieNormalizada): int {
            $prefijo = $serieNormalizada . '-';

            $numeros = Factura::where('numero_factura', 'like', $prefijo . '%')
                ->pluck('numero_factura');

            $maxCorrelativo = 0;
            foreach ($numeros as $numero) {
                $partes = explode('-', (string) $numero, 2);
                $correlativoActual = isset($partes[1]) ? (int) $partes[1] : (int) $numero;
                if ($correlativoActual > $maxCorrelativo) {
                    $maxCorrelativo = $correlativoActual;
                }
            }

            return $maxCorrelativo;
        });

        $siguiente = str_pad((string) $correlativo, 8, '0', STR_PAD_LEFT);

        return "{$serieNormalizada}-{$siguiente}";
    }

    private function generarNumeroFactura(): string
    {
        return $this->generarNumeroComprobante('F001');
    }
}

