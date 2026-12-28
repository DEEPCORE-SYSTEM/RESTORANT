<?php

namespace App\Services;

use App\Models\Comanda;
use App\Models\DetallePedido;
use App\Models\Pedido;
use Illuminate\Support\Facades\DB;

class GenerarComandasPorAreaService
{
    private SecuenciaService $secuenciaService;

    public function __construct(?SecuenciaService $secuenciaService = null)
    {
        $this->secuenciaService = $secuenciaService ?? new SecuenciaService();
    }

    public function generar(Pedido $pedido): array
    {
        $pedido->load('detalles.producto.categoria', 'detalles.detallesComanda');

        $cocinaHabilitada = \App\Models\Configuracion::obtener('cocina_habilitada', true);
        $barraHabilitada = \App\Models\Configuracion::obtener('barra_habilitada', true);
        $sinCocinaNiBarra = !$cocinaHabilitada && !$barraHabilitada;

        $detallesPorArea = $this->agruparDetallesPorArea($pedido->detalles);

        if ($sinCocinaNiBarra) {
            foreach ($detallesPorArea as $detalles) {
                $this->marcarDetallesComoListos($detalles);
            }
            return [];
        }

        $comandasCreadas = [];

        foreach ($detallesPorArea as $area => $detalles) {
            if (empty($detalles)) {
                continue;
            }

            if (!$this->areaEstaHabilitada($area, $cocinaHabilitada, $barraHabilitada)) {
                $this->marcarDetallesComoListos($detalles);
                continue;
            }

            $tipoComanda = $this->mapearAreaATipoComanda($area);

            $comanda = DB::transaction(function () use ($pedido, $tipoComanda, $detalles) {
                $numeroComanda = $this->secuenciaService->siguiente(
                    'comanda',
                    fn (): int => (int) Comanda::max('numero_comanda')
                );

                $comanda = Comanda::create([
                    'pedido_id' => $pedido->id,
                    'numero_comanda' => $numeroComanda,
                    'tipo' => $tipoComanda,
                    'estado' => 'pendiente',
                    'enviada_at' => now(),
                ]);

                foreach ($detalles as $detalle) {
                    $comanda->detalles()->create([
                        'detalle_pedido_id' => $detalle->id,
                        'cantidad' => $detalle->cantidad,
                        'estado' => 'pendiente',
                    ]);
                }

                return $comanda;
            }, 5);

            $comandasCreadas[] = [
                'id' => $comanda->id,
                'tipo' => $tipoComanda,
                'numero' => $comanda->numero_comanda,
                'area' => $area,
                'cantidad_items' => count($detalles),
            ];
        }

        return $comandasCreadas;
    }


    private function agruparDetallesPorArea($detalles): array
    {
        $agrupados = [];

        foreach ($detalles as $detalle) {

            if ($detalle->detallesComanda()->exists()) {
                continue;
            }

            $areas = $this->obtenerAreasProduccion($detalle->producto);

            foreach ($areas as $area) {
                if (!isset($agrupados[$area])) {
                    $agrupados[$area] = [];
                }

                $agrupados[$area][] = $detalle;
            }
        }

        return $agrupados;
    }


    private function obtenerAreasProduccion($producto): array
    {

        if ($producto->area_produccion && $producto->area_produccion !== 'sin_area') {
            return [$producto->area_produccion];
        }

        if ($producto->categoria) {
            $tipoCategoria = $producto->categoria->tipo;

            if ($tipoCategoria === 'barra') {
                return ['barra'];
            } elseif ($tipoCategoria === 'ambos') {

                return ['cocina', 'barra'];
            }
        }

        return ['cocina'];
    }


    private function mapearAreaATipoComanda(string $area): string
    {

        return $area === 'barra' ? 'barra' : 'cocina';
    }


    private function areaEstaHabilitada(string $area, bool $cocinaHabilitada, bool $barraHabilitada): bool
    {
        if ($area === 'barra') {
            return $barraHabilitada;
        }

        return $cocinaHabilitada;
    }


    private function marcarDetallesComoListos(array $detalles): void
    {
        foreach ($detalles as $detalle) {
            $detalle->update(['estado' => 'listo']);
        }
    }
}
