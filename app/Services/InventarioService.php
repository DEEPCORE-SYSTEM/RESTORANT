<?php

namespace App\Services;

use App\Models\Inventario;
use App\Models\MovimientoInventario;
use Illuminate\Support\Facades\Auth;

class InventarioService
{
    
    public function obtenerOCrearInventario(int $productoId): Inventario
    {
        return Inventario::firstOrCreate(
            ['producto_id' => $productoId],
            ['stock_actual' => 0, 'stock_minimo' => 0, 'unidad_medida' => 'unidad']
        );
    }

    
    public function entrada(int $productoId, float $cantidad, string $motivo, ?string $observaciones = null)
    {
        $inventario = $this->obtenerOCrearInventario($productoId);
        $inventario->increment('stock_actual', $cantidad);

        MovimientoInventario::create([
            'producto_id' => $productoId,
            'user_id' => Auth::id(),
            'tipo' => 'entrada',
            'cantidad' => (float) $cantidad,
            'motivo' => $motivo,
            'observaciones' => $observaciones,
        ]);
    }

    
    public function salida(int $productoId, float $cantidad, string $motivo, ?string $observaciones = null)
    {
        $inventario = $this->obtenerOCrearInventario($productoId);
        
        $nuevo = max(0, $inventario->stock_actual - $cantidad);
        $inventario->stock_actual = $nuevo;
        $inventario->save();

        MovimientoInventario::create([
            'producto_id' => $productoId,
            'user_id' => Auth::id(),
            'tipo' => 'salida',
            'cantidad' => (float) $cantidad,
            'motivo' => $motivo,
            'observaciones' => $observaciones,
        ]);
    }

    
    public function devolverStock(int $productoId, float $cantidad, ?int $pedidoId = null, string $motivo = 'devolucion_pedido_pagado'): void
    {
        $inventario = $this->obtenerOCrearInventario($productoId);
        $stockAnterior = $inventario->stock_actual;
        $nuevoStock = $stockAnterior + $cantidad;
        
        $inventario->update(['stock_actual' => $nuevoStock]);

        MovimientoInventario::create([
            'producto_id' => $productoId,
            'user_id' => Auth::id(),
            'tipo' => 'entrada',
            'cantidad' => $cantidad,
            'motivo' => $motivo,
            'pedido_id' => $pedidoId,
        ]);
    }
}

