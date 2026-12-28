<?php

namespace App\Services\Comanda;

use App\Events\DetalleComandaMarcadoListo;
use App\Events\DetalleComandaMarcadoPreparando;
use App\Models\DetalleComanda;
use Illuminate\Support\Facades\DB;

class DetalleComandaEstadoService
{
    public function marcarComoPreparando(DetalleComanda $detalleComanda, string $tipoComanda): void
    {
        DB::transaction(function () use ($detalleComanda, $tipoComanda) {
            $detalleComanda->update([
                'estado' => 'preparando',
            ]);

            $detalleComanda->detallePedido->update([
                'estado' => 'preparando',
            ]);

            DB::afterCommit(fn () => DetalleComandaMarcadoPreparando::dispatch($detalleComanda, $tipoComanda));
        });
    }

    public function marcarComoListo(DetalleComanda $detalleComanda, string $tipoComanda): void
    {
        DB::transaction(function () use ($detalleComanda, $tipoComanda) {
            $detalleComanda->update([
                'estado' => 'listo',
                'marcado_listo_at' => now(),
            ]);

            $detalleComanda->detallePedido->update([
                'estado' => 'listo',
            ]);

            DB::afterCommit(fn () => DetalleComandaMarcadoListo::dispatch($detalleComanda, $tipoComanda));
        });
    }
}
