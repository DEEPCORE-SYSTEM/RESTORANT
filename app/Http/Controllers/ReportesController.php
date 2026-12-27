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
        $validated = $request->validate([
            'fecha_inicio' => 'nullable|date',
            'fecha_fin' => 'nullable|date|after_or_equal:fecha_inicio',
            'search' => 'nullable|string|max:100',
        ]);

        $fechaInicio = isset($validated['fecha_inicio'])
            ? \Illuminate\Support\Carbon::parse($validated['fecha_inicio'])->startOfDay()
            : today()->subDays(7)->startOfDay();
        $fechaFin = isset($validated['fecha_fin'])
            ? \Illuminate\Support\Carbon::parse($validated['fecha_fin'])->endOfDay()
            : today()->endOfDay();

        $query = Pedido::whereBetween('created_at', [$fechaInicio, $fechaFin])
            ->where('estado', 'pagado')
            ->with(['mesa', 'mesero']);

        if (!empty($validated['search'])) {
            $search = $validated['search'];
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

        $ventas = $query->orderBy('created_at', 'desc')->limit(1000)->get();

        $totalVentas = $ventas->sum('total');
        $totalPedidos = $ventas->count();

        return view('reportes.ventas', [
            'ventas' => $ventas,
            'totalVentas' => $totalVentas,
            'totalPedidos' => $totalPedidos,
            'fechaInicio' => $fechaInicio->toDateString(),
            'fechaFin' => $fechaFin->toDateString(),
        ]);
    }

    public function productos(Request $request)
    {
        $validated = $request->validate([
            'fecha_inicio' => 'nullable|date',
            'fecha_fin' => 'nullable|date|after_or_equal:fecha_inicio',
        ]);

        $fechaInicio = isset($validated['fecha_inicio'])
            ? \Illuminate\Support\Carbon::parse($validated['fecha_inicio'])->startOfDay()
            : today()->subDays(7)->startOfDay();
        $fechaFin = isset($validated['fecha_fin'])
            ? \Illuminate\Support\Carbon::parse($validated['fecha_fin'])->endOfDay()
            : today()->endOfDay();

        $productos = \App\Models\DetallePedido::whereHas('pedido', function ($query) use ($fechaInicio, $fechaFin) {
                $query->whereBetween('created_at', [$fechaInicio, $fechaFin])
                      ->where('estado', 'pagado');
            })
            ->selectRaw('producto_id, SUM(cantidad) as total_vendido, SUM(subtotal) as total_ingresos')
            ->groupBy('producto_id')
            ->orderBy('total_vendido', 'desc')
            ->with('producto')
            ->limit(500)
            ->get();

        return view('reportes.productos', [
            'productos' => $productos,
            'fechaInicio' => $fechaInicio->toDateString(),
            'fechaFin' => $fechaFin->toDateString(),
        ]);
    }
}
