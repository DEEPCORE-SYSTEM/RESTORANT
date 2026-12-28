<?php

namespace App\Services;

use App\Models\Pedido;
use App\Models\Pago;
use App\Models\Cliente;
use App\Models\DetallePedido;
use App\Models\Inventario;
use App\Models\Compra;
use App\Models\Gasto;
use App\Models\DetalleCompra;
use Carbon\Carbon;
use Illuminate\Support\Facades\Cache;

class DashboardService
{
    private const CACHE_TTL = 5;

    public function obtenerDatosCompletos(): array
    {
        return Cache::remember('dashboard_data', self::CACHE_TTL, function () {
            return [
                'metricas_principales' => $this->obtenerMetricasPrincipales(),
                'metricas_diarias' => $this->obtenerMetricasDiarias(),
                'metricas_mensuales' => $this->obtenerMetricasMensuales(),
                'crecimiento_ventas' => $this->calcularCrecimientoVentas(),
                'margen_promedio' => $this->calcularMargenPromedio(),
                'graficos_ventas' => $this->obtenerDatosGraficoVentas(),
                'graficos_pedidos' => $this->obtenerDatosGraficoPedidos(),
                'graficos_anuales' => $this->obtenerDatosGraficosAnuales(),
                'top_productos' => $this->obtenerTopProductos(),
                'productos_stock_bajo' => $this->obtenerProductosStockBajo(),
                'ordenes_recientes' => $this->obtenerOrdenesRecientes(),
            ];
        });
    }

    private function obtenerMetricasPrincipales(): array
    {
        return [
            'total_ventas' => Pago::sum('monto'),
            'total_compras' => Compra::sum('total'),
            'compras_adeudadas' => Compra::whereIn('estado', ['pendiente', 'parcialmente_pagada'])
                ->sum('monto_adeudado'),
            'gastos' => Gasto::sum('monto'),
            'clientes_activos' => Cliente::where('activo', true)->count(),
            'productos_vendidos' => DetallePedido::whereHas('pedido', function ($query) {
                $query->where('estado', 'pagado');
            })->sum('cantidad'),
        ];
    }

    private function obtenerMetricasDiarias(): array
    {
        $ventasHoy = Pago::whereDate('created_at', today())->sum('monto');
        $pedidosHoy = Pedido::whereDate('created_at', today())
            ->where('estado', 'pagado')
            ->count();

        return [
            'ventas_hoy' => $ventasHoy,
            'pedidos_hoy' => $pedidosHoy,
        ];
    }

    private function obtenerMetricasMensuales(): array
    {
        $pedidosMes = Pedido::whereMonth('created_at', now()->month)
            ->whereYear('created_at', now()->year)
            ->where('estado', 'pagado')
            ->count();

        return [
            'pedidos_mes' => $pedidosMes,
        ];
    }

    private function calcularCrecimientoVentas(): float
    {
        $ventasMesActual = Pago::whereMonth('created_at', now()->month)
            ->whereYear('created_at', now()->year)
            ->sum('monto');

        $ventasMesAnterior = Pago::whereMonth('created_at', now()->subMonth()->month)
            ->whereYear('created_at', now()->subMonth()->year)
            ->sum('monto');

        if ($ventasMesAnterior > 0) {
            return (($ventasMesActual - $ventasMesAnterior) / $ventasMesAnterior) * 100;
        } elseif ($ventasMesActual > 0) {
            return 100;
        }

        return 0;
    }

    private function calcularMargenPromedio(): float
    {
        $totalVentas = Pago::sum('monto');
        
        if ($totalVentas <= 0) {
            return 0;
        }

        $costosProductos = DetalleCompra::selectRaw('producto_id, AVG(precio_unitario) as costo_promedio')
            ->groupBy('producto_id')
            ->pluck('costo_promedio', 'producto_id')
            ->toArray();
        
        $costoProductosVendidos = DetallePedido::whereHas('pedido', function ($query) {
                $query->where('estado', 'pagado');
            })
            ->with('producto')
            ->get()
            ->sum(function ($detalle) use ($costosProductos) {
                $costoUnitario = $costosProductos[$detalle->producto_id] ?? 0;
                return $costoUnitario * $detalle->cantidad;
            });
        
        $utilidad = $totalVentas - $costoProductosVendidos;
        
        return $totalVentas > 0 ? ($utilidad / $totalVentas) * 100 : 0;
    }

    private function obtenerDatosGraficoVentas(): array
    {
        $fechas = [];
        $datos = [];
        
        for ($i = 5; $i >= 0; $i--) {
            $fecha = Carbon::now()->subDays($i);
            $fechas[] = $fecha->format('M d');
            $datos[] = Pago::whereDate('created_at', $fecha)->sum('monto');
        }
        
        return [
            'labels' => $fechas,
            'data' => $datos,
            'total' => array_sum($datos),
        ];
    }

    private function obtenerDatosGraficoPedidos(): array
    {
        $labels = [];
        $datos = [];
        
        for ($i = 5; $i >= 0; $i--) {
            $fecha = Carbon::now()->subMonths($i);
            $labels[] = $fecha->format('M');
            $datos[] = Pedido::whereMonth('created_at', $fecha->month)
                ->whereYear('created_at', $fecha->year)
                ->where('estado', 'pagado')
                ->count();
        }
        
        return [
            'labels' => $labels,
            'data' => $datos,
        ];
    }

    private function obtenerDatosGraficosAnuales(): array
    {
        $meses = [];
        $ventas = [];
        $compras = [];
        
        for ($i = 11; $i >= 0; $i--) {
            $fecha = Carbon::now()->subMonths($i);
            $meses[] = $fecha->format('M');
            
            $ventas[] = Pago::whereMonth('created_at', $fecha->month)
                ->whereYear('created_at', $fecha->year)
                ->sum('monto');
            
            $compras[] = Compra::whereMonth('fecha_compra', $fecha->month)
                ->whereYear('fecha_compra', $fecha->year)
                ->sum('total');
        }
        
        return [
            'meses' => $meses,
            'ventas' => $ventas,
            'compras' => $compras,
        ];
    }

    private function obtenerTopProductos(): array
    {
        return DetallePedido::whereHas('pedido', function ($query) {
                $query->where('estado', 'pagado');
            })
            ->with('producto')
            ->selectRaw('producto_id, SUM(cantidad) as total_vendido')
            ->groupBy('producto_id')
            ->orderBy('total_vendido', 'desc')
            ->limit(5)
            ->get()
            ->map(function ($item) {
                return [
                    'producto_id' => $item->producto_id,
                    'nombre' => $item->producto->nombre ?? 'Producto eliminado',
                    'total_vendido' => (int)$item->total_vendido,
                ];
            })
            ->values()
            ->toArray();
    }

    private function obtenerProductosStockBajo(): array
    {
        return Inventario::whereColumn('stock_actual', '<=', 'stock_minimo')
            ->with(['producto', 'unidadMedida'])
            ->get()
            ->map(function ($inventario) {
                return [
                    'name' => $inventario->producto->nombre ?? 'N/A',
                    'location_id' => '-',
                    'qty_available' => $inventario->stock_actual_formateado . ' ' . $inventario->unidad_etiqueta
                ];
            })
            ->values()
            ->toArray();
    }

    private function obtenerOrdenesRecientes(): array
    {
        return Pedido::with(['mesa', 'usuario', 'cliente', 'pagos'])
            ->where('estado', 'pagado')
            ->orderBy('updated_at', 'desc')
            ->limit(10)
            ->get()
            ->map(function ($pedido) {
                return [
                    'id' => $pedido->id,
                    'fecha' => $pedido->updated_at->format('d/m/Y H:i'),
                    'cliente' => $pedido->cliente->nombre_completo ?? ($pedido->mesa ? 'Mesa ' . $pedido->mesa->numero : 'Sin cliente'),
                    'contacto' => $pedido->cliente->telefono ?? '-',
                    'ubicacion' => $pedido->mesa ? 'Mesa ' . $pedido->mesa->numero : 'Para Llevar',
                    'estado' => ucfirst(str_replace('_', ' ', $pedido->estado)),
                    'mesero' => $pedido->usuario->name ?? '-',
                    'total' => $pedido->total,
                ];
            })
            ->values()
            ->toArray();
    }

    public function formatearDatosParaRespuesta(array $datos): array
    {
        $metricas = $datos['metricas_principales'];
        $diarias = $datos['metricas_diarias'];
        $mensuales = $datos['metricas_mensuales'];
        $graficoVentas = $datos['graficos_ventas'];
        $graficoPedidos = $datos['graficos_pedidos'];
        $graficosAnuales = $datos['graficos_anuales'];

        return [
            'total_purchases' => $metricas['total_compras'],
            'total_sales' => $metricas['total_ventas'],
            'purchase_due' => $metricas['compras_adeudadas'],
            'invoice_due' => $metricas['compras_adeudadas'],
            'total_expense' => $metricas['gastos'],
            'total_customers' => $metricas['clientes_activos'],
            'total_products' => $metricas['productos_vendidos'],
            'sales_growth' => round($datos['crecimiento_ventas'], 2),
            'average_margin' => round($datos['margen_promedio'], 2),
            'total_revenue' => $metricas['total_ventas'],
            'today_sales_amount' => $diarias['ventas_hoy'],
            'today_sales_count' => $diarias['pedidos_hoy'],
            'monthly_orders' => $mensuales['pedidos_mes'],
            'today_orders' => $diarias['pedidos_hoy'],
            'sales_6days_total' => $graficoVentas['total'],
            'orders_chart_labels' => $graficoPedidos['labels'],
            'satisfied_percent' => 75,
            'unsatisfied_percent' => 15,
            'na_percent' => 10,
            'sales_chart_labels' => $graficoVentas['labels'],
            'sales_chart_data' => $graficoVentas['data'],
            'orders_chart_data' => $graficoPedidos['data'],
            'yearly_sales_data' => $graficosAnuales['ventas'],
            'yearly_month_labels' => $graficosAnuales['meses'],
            'yearly_purchases_data' => $graficosAnuales['compras'],
            'low_stock_products' => $datos['productos_stock_bajo'],
            'recent_orders' => $datos['ordenes_recientes'],
            'top_products' => $datos['top_productos'],
        ];
    }
}
