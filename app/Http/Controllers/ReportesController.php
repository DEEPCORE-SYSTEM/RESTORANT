<?php

namespace App\Http\Controllers;

use App\Models\Factura;
use App\Models\Pedido;
use App\Models\Producto;
use Illuminate\Http\Request;

class ReportesController extends Controller
{
    
    public function index()
    {
        $ventasHoy = Pedido::whereDate('created_at', today())
            ->where('estado', 'pagado')
            ->sum('total');

        $pedidosHoy = Pedido::whereDate('created_at', today())
            ->where('estado', 'pagado')
            ->count();

        $cancelacionesHoy = Pedido::whereDate('created_at', today())
            ->whereIn('estado', ['cancelado_sin_consumo', 'cancelado_con_consumo'])
            ->count();

        return view('reportes.index', compact('ventasHoy', 'pedidosHoy', 'cancelacionesHoy'));
    }

    
    public function ventas(Request $request)
    {
        $fechaInicio = $request->fecha_inicio ?? today()->subDays(7);
        $fechaFin = $request->fecha_fin ?? today();

        $query = Pedido::whereBetween('created_at', [$fechaInicio, $fechaFin])
            ->where('estado', 'pagado')
            ->with(['mesa', 'mesero']);

        if ($request->filled('search')) {
            $search = $request->search;
            $query->where(function ($q) use ($search) {
                $q->where('id', $search)
                    ->orWhereHas('mesa', function ($q2) use ($search) {
                        $q2->where('numero', 'like', '%' . $search . '%');
                    })
                    ->orWhereHas('mesero', function ($q3) use ($search) {
                        $q3->where('name', 'like', '%' . $search . '%');
                    });
            });
        }

        $ventas = $query->orderBy('created_at', 'desc')->get();

        $totalVentas = $ventas->sum('total');
        $totalPedidos = $ventas->count();

        return view('reportes.ventas', compact('ventas', 'totalVentas', 'totalPedidos', 'fechaInicio', 'fechaFin'));
    }

    
    public function productos(Request $request)
    {
        $fechaInicio = $request->fecha_inicio ?? today()->subDays(7);
        $fechaFin = $request->fecha_fin ?? today();

        $productos = \App\Models\DetallePedido::whereHas('pedido', function($query) use ($fechaInicio, $fechaFin) {
                $query->whereBetween('created_at', [$fechaInicio, $fechaFin])
                      ->where('estado', 'pagado');
            })
            ->selectRaw('producto_id, SUM(cantidad) as total_vendido, SUM(subtotal) as total_ingresos')
            ->groupBy('producto_id')
            ->orderBy('total_vendido', 'desc')
            ->with('producto')
            ->get();

        return view('reportes.productos', compact('productos', 'fechaInicio', 'fechaFin'));
    }
}
