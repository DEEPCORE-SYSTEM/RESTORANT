<?php

namespace App\Http\Controllers;

use App\Models\Categoria;
use App\Models\Producto;

class MenuController extends Controller
{
    public function index()
    {
        $categorias = Categoria::query()
            ->where('activa', true)
            ->orderBy('orden')
            ->get();

        $mesa = null;

        return view('menu.categorias', compact('categorias', 'mesa'));
    }

    public function mesa(string $mesa)
    {
        $categorias = Categoria::query()
            ->where('activa', true)
            ->orderBy('orden')
            ->get();

        return view('menu.categorias', [
            'categorias' => $categorias,
            'mesa' => $mesa,
        ]);
    }

    public function categoria(Categoria $categoria)
    {
        $platos = $categoria->productos()
            ->where('activo', true)
            ->where('es_para_venta', true)
            ->where('disponible', true)
            ->with('inventario')
            ->orderBy('nombre')
            ->get();

        foreach ($platos as $plato) {
            $this->prepararDatosStock($plato);
        }

        return view('menu.platos', compact('categoria', 'platos'));
    }

    public function plato(Producto $plato)
    {
        $plato->load('inventario', 'categoria');
        $this->prepararDatosStock($plato);
        
        return view('menu.plato', compact('plato'));
    }

    private function prepararDatosStock(Producto $producto): void
    {
        $stockDisponible = $producto->inventario->stock_actual ?? 0;
        $requiereControlStock = $producto->requiereControlDeStockEnVenta();
        
        $producto->stock_disponible = $stockDisponible;
        $producto->mostrar_stock = $requiereControlStock;
        $producto->sin_stock = $requiereControlStock && $stockDisponible <= 0;
        
        if ($requiereControlStock) {
            if ($stockDisponible <= 0) {
                $producto->mensaje_stock = 'Sin stock';
                $producto->badge_stock_class = 'rose';
            } else {
                $producto->mensaje_stock = "Stock: {$stockDisponible}";
                $producto->badge_stock_class = 'emerald';
            }
        } else {
            $producto->mensaje_stock = null;
            $producto->badge_stock_class = null;
        }
    }
}
