<?php

namespace App\Services;

use App\Models\Producto;

class CompraCalculoService
{
    
    public static function calcularLineaConDescuentoPorcentual(float $precioUnitario, float $cantidad, float $descuentoPorcentual): array
    {
        $descuentoMonto = ($precioUnitario * $cantidad) * ($descuentoPorcentual / 100);
        $costoUnitarioFinal = $precioUnitario - ($precioUnitario * ($descuentoPorcentual / 100));
        $lineaTotal = $costoUnitarioFinal * $cantidad;

        return [
            'descuento_monto' => round($descuentoMonto, 2),
            'costo_unitario_final' => round($costoUnitarioFinal, 2),
            'linea_total' => round($lineaTotal, 2),
        ];
    }

    
    public static function calcularProfitMargin(float $precioVenta, float $costoUnitarioFinal): float
    {
        if ($precioVenta > 0 && $costoUnitarioFinal > 0) {
            return (($precioVenta - $costoUnitarioFinal) / $precioVenta * 100);
        }
        return 0;
    }

    
    public static function calcularTotalesConDescuentoPorcentual(array $productos): array
    {
        $totalArticulos = 0;
        $importeTotalNeto = 0;

        foreach ($productos as $productoData) {
            $cantidad = (float) ($productoData['cantidad'] ?? 0);
            $precioUnitario = (float) ($productoData['precio_unitario'] ?? 0);
            $descuentoPorcentual = (float) ($productoData['descuento_porcentual'] ?? 0);

            $linea = self::calcularLineaConDescuentoPorcentual($precioUnitario, $cantidad, $descuentoPorcentual);

            $totalArticulos += $cantidad;
            $importeTotalNeto += $linea['linea_total'];
        }

        return [
            'total_articulos' => round($totalArticulos, 2),
            'importe_total_neto' => round($importeTotalNeto, 2),
        ];
    }

    
    public static function calcularTotalesDesdeItems(array $items): array
    {
        $totalArticulos = 0;
        $importeTotalNeto = 0;

        foreach ($items as $it) {
            $cantidad = (float) ($it['cantidad'] ?? 0);
            $precioUnitario = (float) ($it['precio_unitario'] ?? 0);
            $descuento = (float) ($it['descuento'] ?? 0);

            $subtotalLinea = ($precioUnitario * $cantidad) - $descuento;

            $totalArticulos += $cantidad;
            $importeTotalNeto += $subtotalLinea;
        }

        return [
            'total_articulos' => round($totalArticulos, 2),
            'importe_total_neto' => round($importeTotalNeto, 2),
        ];
    }

    
    public static function calcularDetalleCompleto(Producto $producto, float $cantidad, float $precioUnitario, float $descuentoPorcentual): array
    {
        $linea = self::calcularLineaConDescuentoPorcentual($precioUnitario, $cantidad, $descuentoPorcentual);
        
        $precioVenta = (float) $producto->precio;
        $profitMargin = self::calcularProfitMargin($precioVenta, $linea['costo_unitario_final']);

        return [
            'success' => true,
            'costo_unitario_final' => $linea['costo_unitario_final'],
            'linea_total' => $linea['linea_total'],
            'profit_margin' => round($profitMargin, 2),
            'precio_venta' => round($precioVenta, 2),
            'descuento_monto' => $linea['descuento_monto'],
        ];
    }

    
    public static function calcularTotalesCompleto(array $productos): array
    {
        $totales = self::calcularTotalesConDescuentoPorcentual($productos);

        return [
            'success' => true,
            'total_articulos' => $totales['total_articulos'],
            'importe_total_neto' => $totales['importe_total_neto'],
        ];
    }
}

