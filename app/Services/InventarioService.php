<?php

namespace App\Services;

use App\Models\Inventario;
use App\Models\MovimientoInventario;
use Illuminate\Database\UniqueConstraintViolationException;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;

class InventarioService
{
    public function obtenerOCrearInventario(int $productoId): Inventario
    {
        $inventario = Inventario::where('producto_id', $productoId)->first();
        if ($inventario) {
            return $inventario;
        }

        try {
            return Inventario::create([
                'producto_id' => $productoId,
                'stock_actual' => 0,
                'stock_minimo' => 0,
                'unidad_medida' => 'unidad',
            ]);
        } catch (UniqueConstraintViolationException) {
            return Inventario::where('producto_id', $productoId)->firstOrFail();
        }
    }

    private function obtenerYBlocarInventario(int $productoId): Inventario
    {
        $inventario = Inventario::where('producto_id', $productoId)
            ->lockForUpdate()
            ->first();

        if ($inventario) {
            return $inventario;
        }

        $now = now();
        $unidadDefaultId = \App\Models\UnidadMedida::where('codigo', 'unidad')->value('id');
        DB::table('inventario')->insertOrIgnore([
            'producto_id' => $productoId,
            'stock_actual' => 0,
            'stock_minimo' => 0,
            'unidad_medida' => 'unidad',
            'unidad_medida_id' => $unidadDefaultId,
            'created_at' => $now,
            'updated_at' => $now,
        ]);

        return Inventario::where('producto_id', $productoId)
            ->lockForUpdate()
            ->firstOrFail();
    }

    public function entrada(int $productoId, float $cantidad, string $motivo, ?string $observaciones = null)
    {
        DB::transaction(function () use ($productoId, $cantidad, $motivo, $observaciones) {
            $inventario = $this->obtenerYBlocarInventario($productoId);
            $inventario->increment('stock_actual', $cantidad);

            MovimientoInventario::create([
                'producto_id' => $productoId,
                'user_id' => Auth::id(),
                'tipo' => 'entrada',
                'cantidad' => (float) $cantidad,
                'motivo' => $motivo,
                'observaciones' => $observaciones,
            ]);
        }, 3);
    }

    public function salida(int $productoId, float $cantidad, string $motivo, ?string $observaciones = null)
    {
        DB::transaction(function () use ($productoId, $cantidad, $motivo, $observaciones) {
            $inventario = $this->obtenerYBlocarInventario($productoId);

            $nuevo = max(0, (float) $inventario->stock_actual - $cantidad);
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
        }, 3);
    }

    public function devolverStock(int $productoId, float $cantidad, ?int $pedidoId = null, string $motivo = 'devolucion_pedido_pagado'): void
    {
        DB::transaction(function () use ($productoId, $cantidad, $pedidoId, $motivo) {
            $inventario = $this->obtenerYBlocarInventario($productoId);
            $inventario->increment('stock_actual', $cantidad);

            MovimientoInventario::create([
                'producto_id' => $productoId,
                'user_id' => Auth::id(),
                'tipo' => 'entrada',
                'cantidad' => $cantidad,
                'motivo' => $motivo,
                'pedido_id' => $pedidoId,
            ]);
        }, 3);
    }
}

