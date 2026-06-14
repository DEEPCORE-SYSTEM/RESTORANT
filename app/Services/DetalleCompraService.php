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
            throw new \InvalidArgumentException('El producto_id es requerido');
        }

        if (!isset($productoData['cantidad']) || $productoData['cantidad'] <= 0) {
            throw new \InvalidArgumentException('La cantidad debe ser mayor a 0');
        }

        if (!isset($productoData['precio_unitario']) || $productoData['precio_unitario'] < 0) {
            throw new \InvalidArgumentException('El precio_unitario debe ser mayor o igual a 0');
        }

        
        $producto = Producto::findOrFail($productoData['producto_id']);

        
        
        if (!$producto->requiereControlDeStockEnVenta()) {
            throw new \InvalidArgumentException("No se pueden hacer compras del producto '{$producto->nombre}' porque no requiere control de stock. Solo se pueden comprar productos que necesitan stock.");
        }
    }

    
    public function validarProductos(array $productos): void
    {
        if (empty($productos)) {
            throw new \InvalidArgumentException('Debe incluir al menos un producto');
        }

        foreach ($productos as $productoData) {
            $this->validarProductoData($productoData);
        }
    }
}

