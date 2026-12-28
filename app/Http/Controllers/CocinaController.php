<?php

namespace App\Http\Controllers;

use App\Models\Comanda;
use App\Models\DetalleComanda;
use App\Services\Cocina\CocinaVistaService;
use App\Services\Comanda\CocinaComandaService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\View\View;

class CocinaController extends Controller
{
    public function __construct(
        private readonly CocinaVistaService $vistaService,
        private readonly CocinaComandaService $comandaService
    ) {}

    public function index(): View
    {
        $datos = $this->vistaService->prepararDatosIndex();

        return view('cocina.index', $datos);
    }

    public function marcarPreparando(DetalleComanda $detalle): RedirectResponse
    {
        try {
            $this->comandaService->marcarDetalleComoPreparando($detalle);

            return back()->with('success', __('caja.product_marked_preparing'));
        } catch (\InvalidArgumentException $e) {
            return back()->withErrors(['error' => $e->getMessage()]);
        } catch (\Exception $e) {
            return back()->withErrors(['error' => __('caja.error_marking_preparing')]);
        }
    }

    public function marcarListo(DetalleComanda $detalle): RedirectResponse
    {
        try {
            $this->comandaService->marcarDetalleComoListo($detalle);

            return back()->with('success', __('caja.product_marked_ready'));
        } catch (\InvalidArgumentException $e) {
            return back()->withErrors(['error' => $e->getMessage()]);
        } catch (\Exception $e) {
            return back()->withErrors(['error' => __('caja.error_marking_ready')]);
        }
    }

    public function show(Comanda $comanda): View|RedirectResponse
    {
        if (!$this->comandaService->validarTipoComandaComanda($comanda)) {
            abort(404, __('caja.command_not_found'));
        }

        if (!view()->exists('cocina.show')) {
            return redirect()->route('cocina.index');
        }

        $comanda->load(['pedido.mesa', 'pedido.usuario', 'detalles.detallePedido.producto']);

        return view('cocina.show', compact('comanda'));
    }
}
