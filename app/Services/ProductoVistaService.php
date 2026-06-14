<?php

namespace App\Services;

use App\Models\Producto;
use Illuminate\Support\Collection;

class ProductoVistaService
{
    
    public function prepararProductosParaVista(Collection $productos): Collection
    {
        foreach ($productos as $producto) {
            $inventario = $producto->inventario;
            $stockActual = $inventario ? (float) $inventario->stock_actual : 0;
            $precioVenta = (float) $producto->precio;
            $costeUnitario = (float) $producto->precio;
            
            
            $profitMargin = $precioVenta > 0 && $costeUnitario > 0 
                ? (($precioVenta - $costeUnitario) / $precioVenta * 100) 
                : 0;

            
            $producto->stock_actual = $stockActual;
            $producto->precio_venta = $precioVenta;
            $producto->coste_unitario = $costeUnitario;
            $producto->profit_margin = $profitMargin;
        }

        return $productos;
    }
}

