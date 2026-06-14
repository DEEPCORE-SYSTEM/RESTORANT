<?php

namespace App\Services\Comanda;

use App\Models\Comanda;
use App\Models\DetalleComanda;
use App\Services\Comanda\ComandaEstadoService;
use App\Services\Comanda\DetalleComandaEstadoService;
use App\Services\Comanda\PedidoEstadoService;
use Illuminate\Support\Facades\DB;

class CocinaComandaService
{
    public function __construct(
        private readonly DetalleComandaEstadoService $detalleEstadoService,
        private readonly ComandaEstadoService $comandaEstadoService,
        private readonly PedidoEstadoService $pedidoEstadoService
    ) {}

    public function validarTipoComanda(DetalleComanda $detalleComanda): bool
    {
        return $detalleComanda->comanda->tipo === 'cocina';
    }

    public function validarTipoComandaComanda(Comanda $comanda): bool
    {
        return $comanda->tipo === 'cocina';
    }

    public function marcarDetalleComoPreparando(DetalleComanda $detalleComanda): void
    {
        if (!$this->validarTipoComanda($detalleComanda)) {
            throw new \InvalidArgumentException('Esta comanda no es de cocina');
        }

        $this->detalleEstadoService->marcarComoPreparando($detalleComanda, 'cocina');
    }

    public function marcarDetalleComoListo(DetalleComanda $detalleComanda): void
    {
        if (!$this->validarTipoComanda($detalleComanda)) {
            throw new \InvalidArgumentException('Esta comanda no es de cocina');
        }

        DB::transaction(function () use ($detalleComanda) {
            $this->detalleEstadoService->marcarComoListo($detalleComanda, 'cocina');

            $comanda = $detalleComanda->comanda->fresh();
            
            if ($this->comandaEstadoService->estaCompleta($comanda)) {
                $this->comandaEstadoService->marcarComoCompleta($comanda);

                $pedido = $comanda->pedido->fresh();
                
                if ($this->comandaEstadoService->todasLasComandasEstanCompletas($pedido)) {
                    $this->pedidoEstadoService->marcarComoLista($pedido);
                }
            }
        });
    }
}
