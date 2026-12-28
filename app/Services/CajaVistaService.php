<?php

namespace App\Services;

use App\Models\TurnoCaja;
use App\Models\Pedido;
use App\Models\Mesa;

class CajaVistaService
{

    public function prepararDatosIndex(TurnoCaja $turnoCaja): array
    {
        $mesas = Mesa::with(['pedidoActivo' => function ($query) {
            $query->with(['usuario', 'detalles.producto', 'detalles.detallesComanda', 'pagos', 'comandas'])
                ->withCount('detalles');
        }])
            ->where('activa', true)
            ->orderBy('numero', 'asc')
            ->get();

        foreach ($mesas as $mesa) {
            if ($mesa->pedidoActivo) {
                $mesa->pedidoActivo->tiene_detalles = $mesa->pedidoActivo->detalles_count > 0;
                $mesa->pedidoActivo->puede_pagar = in_array($mesa->pedidoActivo->estado, ['pendiente_pago', 'parcialmente_pagado']);
                $mesa->pedidoActivo->total_detalles = $mesa->pedidoActivo->detalles_count;
            }
        }

        $historialVentas = Pedido::with(['mesa', 'usuario', 'cliente', 'pagos' => function ($query) use ($turnoCaja) {
            $query->where('turno_caja_id', $turnoCaja->id);
        }])
            ->where('estado', 'pagado')
            ->whereHas('pagos', function ($query) use ($turnoCaja) {
                $query->where('turno_caja_id', $turnoCaja->id);
            })
            ->orderBy('updated_at', 'desc')
            ->limit(50)
            ->get();

        foreach ($historialVentas as $venta) {
            $pagosTurno = $venta->pagos->where('turno_caja_id', $turnoCaja->id);
            $venta->metodos_pago = $pagosTurno->pluck('metodo_pago')->unique()->toArray();
        }

        $totalVentas = $turnoCaja->pagos()->sum('monto');
        $totalGastos = $turnoCaja->gastos()->sum('monto');
        $totalPedidos = Pedido::whereHas('pagos', function ($query) use ($turnoCaja) {
            $query->where('turno_caja_id', $turnoCaja->id);
        })->where('estado', 'pagado')->count();

        $pedidosBorrador = Pedido::with(['mesa', 'usuario', 'detalles'])
            ->where('estado', 'borrador')
            ->whereHas('detalles')
            ->orderBy('created_at', 'desc')
            ->get();

        // Calcular el total de cada pedido borrador
        foreach ($pedidosBorrador as $pedido) {
            if ($pedido->detalles->count() > 0) {
                $pedido->calcularTotal();
                $pedido->refresh();
            }
        }

        return [
            'mesas' => $mesas,
            'historialVentas' => $historialVentas,
            'totalVentas' => $totalVentas,
            'totalGastos' => $totalGastos,
            'totalPedidos' => $totalPedidos,
            'pedidosBorrador' => $pedidosBorrador,
        ];
    }


    public function prepararDatosVentaParaLlevar(): array
    {
        $categorias = \App\Models\Categoria::with([
            'productos' => function ($query) {
                $query->where('activo', true)
                    ->where('es_para_venta', true);
            },
            'productos.inventario.unidadMedida',
        ])->where('activa', true)
            ->orderBy('orden')
            ->get()
            ->filter(function ($categoria) {
                return $categoria->productos->count() > 0;
            });

        $cocinaHabilitada = \App\Models\Configuracion::obtener('cocina_habilitada', true);
        $barraHabilitada = \App\Models\Configuracion::obtener('barra_habilitada', true);

        foreach ($categorias as $categoria) {
            foreach ($categoria->productos as $producto) {
                $stockDisponible = $producto->inventario->stock_actual ?? 0;
                $stockFormateado = $producto->inventario ? $producto->inventario->stock_actual_formateado : '0';
                $requiereControlStock = $producto->requiereControlDeStockEnVenta();

                $producto->stock_disponible = $stockDisponible;
                $producto->mostrar_stock = $requiereControlStock;
                $producto->sin_stock = $requiereControlStock && $stockDisponible <= 0;

                if ($requiereControlStock) {
                    if ($stockDisponible <= 0) {
                        $producto->mensaje_stock = 'Sin stock';
                        $producto->badge_stock_class = 'danger';
                    } else {
                        $producto->mensaje_stock = "Stock: {$stockFormateado}";
                        $producto->badge_stock_class = 'info';
                    }
                } else {
                    $producto->mensaje_stock = null;
                    $producto->badge_stock_class = null;
                }
            }
        }

        $mesas = Mesa::where('activa', true)
            ->where('estado', 'libre')
            ->orderBy('numero', 'asc')
            ->get();

        $pedidosParaLlevar = Pedido::with(['detalles.producto', 'cliente', 'pagos', 'mesa'])
            ->withCount('detalles')
            ->where(function ($query) {
                $query->whereNull('mesa_id')
                    ->orWhere(function ($q) {
                        $q->whereNotNull('mesa_id')
                            ->where('estado', 'borrador')
                            ->where('enviado_a_cocina_at', null);
                    });
            })
            ->whereIn('estado', ['borrador', 'pendiente_pago', 'parcialmente_pagado', 'en_preparacion', 'lista'])
            ->where('user_id', \Illuminate\Support\Facades\Auth::id())
            ->orderBy('created_at', 'desc')
            ->get();

        foreach ($pedidosParaLlevar as $pedido) {
            $pedido->tiene_detalles = $pedido->detalles_count > 0;
            // Calcular el total si el pedido tiene detalles, especialmente para pedidos borradores
            if ($pedido->tiene_detalles) {
                $pedido->calcularTotal();
                $pedido->refresh();
            }
        }

        return [
            'categorias' => $categorias,
            'mesas' => $mesas,
            'pedidosParaLlevar' => $pedidosParaLlevar,
            'cocinaHabilitada' => $cocinaHabilitada,
            'barraHabilitada' => $barraHabilitada,
        ];
    }
}
