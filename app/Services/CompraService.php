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
        DB::beginTransaction();
        try {
            
            $stockBackup = [];
            foreach ($compra->detalles as $detalle) {
                $inv = Inventario::where('producto_id', $detalle->producto_id)->first();
                $stockBackup[$detalle->producto_id] = $inv ? (float) $inv->stock_actual : 0.0;

                if ($inv) {
                    $this->inventarioService->salida(
                        $detalle->producto_id,
                        $detalle->cantidad,
                        'ajuste',
                        "Reversión antes de actualización Compra #{$compra->id}"
                    );
                }
            }

            
            $compra->detalles()->delete();

            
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

            DB::commit();

            return $compra;
        } catch (\Exception $e) {
            
            DB::rollBack();
            try {
                foreach ($stockBackup as $productoId => $stockOriginal) {
                    Inventario::updateOrCreate(
                        ['producto_id' => $productoId],
                        ['stock_actual' => $stockOriginal]
                    );
                }
            } catch (\Exception $restoreEx) {
                
            }

            throw $e;
        }
    }

    
    public function eliminarCompra(Compra $compra)
    {
        DB::beginTransaction();
        try {
            foreach ($compra->detalles as $detalle) {
                $this->inventarioService->salida(
                    $detalle->producto_id,
                    $detalle->cantidad,
                    'reverso_compra',
                    "Eliminación Compra #{$compra->id}"
                );
            }

            $compra->pagos()->delete();
            $compra->detalles()->delete();
            $compra->delete();

            AuditoriaService::registrar(
                'eliminar_compra',
                'compras',
                $compra->id,
                "Compra #{$compra->id} eliminada"
            );

            DB::commit();
            return true;
        } catch (\Exception $e) {
            DB::rollBack();
            throw $e;
        }
    }

}

