<?php

namespace App\Services;

use App\Models\Factura;
use App\Models\Pedido;
use App\Models\Cliente;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Log;

class FacturacionService
{
    public function __construct(
        private GreenterService $greenterService
    ) {}
    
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
        return DB::transaction(function () use ($pedido, $cliente, $subtotal, $impuesto, $descuento, $total, $emitirElectronica) {
            $numeroFactura = $this->generarNumeroFactura();

            $factura = Factura::create([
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

            // Si está habilitada la facturación electrónica y se solicita, emitir a través de Greenter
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
        });
    }

    
    private function generarNumeroFactura(): string
    {
        // Buscar solo facturas (excluir boletas que empiezan con 'B' y notas de venta que empiezan con 'NV-')
        // Ordenar por el correlativo numérico (extraer el número después del guión o el número completo)
        $ultimaFactura = Factura::where('numero_factura', 'not like', 'B%')
            ->where('numero_factura', 'not like', 'NV-%')
            ->orderByRaw('CAST(
                CASE 
                    WHEN numero_factura LIKE "%-%" 
                    THEN SUBSTRING_INDEX(numero_factura, "-", -1)
                    ELSE numero_factura
                END AS UNSIGNED
            ) DESC')
            ->first();
        
        $serie = 'F001'; // Serie por defecto para facturas
        $correlativo = 1;
        
        if ($ultimaFactura) {
            $numeroFactura = $ultimaFactura->numero_factura;
            
            // Si tiene formato SERIE-CORRELATIVO (ej: F001-00000001)
            if (strpos($numeroFactura, '-') !== false) {
                $partes = explode('-', $numeroFactura, 2);
                $serie = trim($partes[0] ?? 'F001');
                $correlativoStr = trim($partes[1] ?? '0');
                $correlativo = intval($correlativoStr) + 1;
            } else {
                // Si solo es un número (ej: 00000031), extraer el correlativo
                $correlativo = intval($numeroFactura) + 1;
            }
        }
        
        // Asegurar que el correlativo tenga 8 dígitos
        $correlativoFormateado = str_pad($correlativo, 8, '0', STR_PAD_LEFT);
        
        return "{$serie}-{$correlativoFormateado}";
    }
}

