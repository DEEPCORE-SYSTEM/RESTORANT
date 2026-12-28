<?php

namespace App\Services;

use App\Models\Compra;
use App\Models\DetalleCompra;
use App\Models\Producto;

class DetalleCompraService
{
    
    public function crearDetalle(Compra $compra, array $productoData): DetalleCompra
    {
        $producto = Producto::findOrFail($productoData['producto_id']);
        $precioUnitario = (float) $productoData['precio_unitario'];
        $cantidad = (float) $productoData['cantidad'];
        $descuento = (float) ($productoData['descuento'] ?? 0);
        $subtotal = ($precioUnitario * $cantidad) - $descuento;

        return DetalleCompra::create([
            'compra_id' => $compra->id,
            'producto_id' => $producto->id,
            'cantidad' => $cantidad,
            'precio_unitario' => $precioUnitario,
            'subtotal' => $subtotal,
            'descuento' => $descuento,
            'observaciones' => $productoData['observaciones'] ?? null,
        ]);
    }

    
    public function crearDetalles(Compra $compra, array $productos): array
    {
        $detalles = [];
        foreach ($productos as $productoData) {
            $detalles[] = $this->crearDetalle($compra, $productoData);
        }
        return $detalles;
    }

    
    public function validarProductoData(array $productoData): void
    {
        if (!isset($productoData['producto_id'])) {
            throw new \InvalidArgumentException(__('compras.product_id_required'));
        }

        if (!isset($productoData['cantidad']) || $productoData['cantidad'] <= 0) {
            throw new \InvalidArgumentException(__('compras.quantity_must_be_positive'));
        }

        if (!isset($productoData['precio_unitario']) || $productoData['precio_unitario'] < 0) {
            throw new \InvalidArgumentException(__('compras.unit_price_non_negative'));
        }

        
        $producto = Producto::findOrFail($productoData['producto_id']);

        
        
        if (!$producto->requiereControlDeStockEnVenta()) {
            throw new \InvalidArgumentException(__('compras.product_no_stock_control', ['name' => $producto->nombre]));
        }
    }

    
    public function validarProductos(array $productos): void
    {
        if (empty($productos)) {
            throw new \InvalidArgumentException(__('compras.must_include_one_product'));
        }

        foreach ($productos as $productoData) {
            $this->validarProductoData($productoData);
        }
    }
}

