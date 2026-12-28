<?php

namespace App\Services\Comanda;

use App\Events\ComandaCompletada;
use App\Models\Comanda;
use Illuminate\Support\Facades\DB;

class ComandaEstadoService
{
    public function estaCompleta(Comanda $comanda): bool
    {
        return $comanda->estaCompleta();
    }

    public function marcarComoCompleta(Comanda $comanda): void
    {
        DB::transaction(function () use ($comanda) {
            $comanda->update([
                'estado' => 'completa',
                'completada_at' => now(),
            ]);

            DB::afterCommit(fn () => ComandaCompletada::dispatch($comanda));
        });
    }

    public function todasLasComandasEstanCompletas(\App\Models\Pedido $pedido): bool
    {
        return $pedido->comandas()
            ->where('estado', '!=', 'completa')
            ->count() === 0;
    }
}
