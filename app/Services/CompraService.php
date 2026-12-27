<?php

namespace App\Services;

use App\Models\Compra;
use App\Models\Inventario;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;

class CompraService
{
    protected $inventarioService;
    protected $detalleCompraService;

    public function __construct(InventarioService $inventarioService, DetalleCompraService $detalleCompraService)
    {
        $this->inventarioService = $inventarioService;
        $this->detalleCompraService = $detalleCompraService;
    }

    
    public function crearCompra(array $payload): Compra
    {
        DB::beginTransaction();
        try {
            $compra = Compra::create([
                'proveedor_id' => $payload['proveedor_id'] ?? null,
                'usuario_id' => Auth::id(),
                'numero_documento' => $payload['numero_documento'] ?? null,
                'tipo_documento' => $payload['tipo_documento'],
                'fecha_compra' => $payload['fecha_compra'],
                'fecha_vencimiento' => $payload['fecha_vencimiento'] ?? null,
                'observaciones' => $payload['observaciones'] ?? null,
                'estado' => 'pendiente',
                'subtotal' => 0,
                'impuesto' => 0,
                'descuento' => 0,
                'total' => 0,
                'monto_pagado' => 0,
                'monto_adeudado' => 0,
            ]);

            
            $this->detalleCompraService->validarProductos($payload['productos']);

            
            foreach ($payload['productos'] as $productoData) {
                $detalle = $this->detalleCompraService->crearDetalle($compra, $productoData);
                $detalle->load('producto');
                
                
                if (isset($productoData['precio_venta']) && $productoData['precio_venta'] !== null && $productoData['precio_venta'] !== '') {
                    $detalle->producto->update(['precio' => (float) $productoData['precio_venta']]);
                }
                
                
                $this->inventarioService->entrada(
                    $detalle->producto_id,
                    $detalle->cantidad,
                    'compra',
                    "Compra #{$compra->id} - {$detalle->producto->nombre}"
                );
            }

            
            $compra->calcularTotal();

            AuditoriaService::registrar(
                'crear_compra',
                'compras',
                $compra->id,
                "Compra #{$compra->id} creada"
            );

            DB::commit();

            return $compra;
        } catch (\Exception $e) {
            DB::rollBack();
            throw $e;
        }
    }

    
    public function actualizarCompra(Compra $compra, array $payload): Compra
    {
        return DB::transaction(function () use ($compra, $payload) {
            // Bloquear Compra para evitar ediciones/eliminaciones simultáneas y nunca pisar ventas en rollback.
            $compra = Compra::whereKey($compra->id)->lockForUpdate()->firstOrFail();

            $detallesActuales = $compra->detalles()->orderBy('producto_id')->get();
            foreach ($detallesActuales as $detalle) {
                $inv = Inventario::where('producto_id', $detalle->producto_id)->lockForUpdate()->first();

                if ($inv) {
                    $this->inventarioService->salida(
                        $detalle->producto_id,
                        (float) $detalle->cantidad,
                        'ajuste',
                        "Reversión antes de actualización Compra #{$compra->id}"
                    );
                }
            }

            $compra->detalles()->delete();

            $this->detalleCompraService->validarProductos($payload['productos']);

            $productosOrdenados = $payload['productos'];
            usort($productosOrdenados, fn ($a, $b) => ((int) ($a['producto_id'] ?? 0)) <=> ((int) ($b['producto_id'] ?? 0)));

            foreach ($productosOrdenados as $productoData) {
                $detalle = $this->detalleCompraService->crearDetalle($compra, $productoData);
                $detalle->load('producto');

                if (isset($productoData['precio_venta']) && $productoData['precio_venta'] !== null && $productoData['precio_venta'] !== '') {
                    $detalle->producto->update(['precio' => (float) $productoData['precio_venta']]);
                }

                $this->inventarioService->entrada(
                    $detalle->producto_id,
                    (float) $detalle->cantidad,
                    'compra',
                    "Compra #{$compra->id} - {$detalle->producto->nombre}"
                );
            }

            $compra->update([
                'proveedor_id' => $payload['proveedor_id'] ?? $compra->proveedor_id,
                'numero_documento' => $payload['numero_documento'] ?? null,
                'tipo_documento' => $payload['tipo_documento'],
                'fecha_compra' => $payload['fecha_compra'],
                'fecha_vencimiento' => $payload['fecha_vencimiento'] ?? null,
                'observaciones' => $payload['observaciones'] ?? null,
            ]);

            $compra->calcularTotal();

            AuditoriaService::registrar(
                'actualizar_compra',
                'compras',
                $compra->id,
                "Compra #{$compra->id} actualizada"
            );

            return $compra->fresh();
        }, 3);
    }

    
    public function eliminarCompra(Compra $compra)
    {
        return DB::transaction(function () use ($compra) {
            $locked = Compra::whereKey($compra->id)->lockForUpdate()->first();
            // Idempotencia: si una petición concurrente ya eliminó la compra, no revertir stock otra vez.
            if (! $locked) {
                return true;
            }

            foreach ($locked->detalles()->orderBy('producto_id')->get() as $detalle) {
                $this->inventarioService->salida(
                    $detalle->producto_id,
                    (float) $detalle->cantidad,
                    'reverso_compra',
                    "Eliminación Compra #{$locked->id}"
                );
            }

            $locked->pagos()->delete();
            $locked->detalles()->delete();
            $locked->delete();

            AuditoriaService::registrar(
                'eliminar_compra',
                'compras',
                $locked->id,
                "Compra #{$locked->id} eliminada"
            );

            return true;
        }, 3);
    }

}

