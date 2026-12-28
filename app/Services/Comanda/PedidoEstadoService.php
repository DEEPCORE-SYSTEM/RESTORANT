<?php

namespace App\Services\Comanda;

use App\Events\PedidoListoParaCobro;
use App\Models\Pedido;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;

class PedidoEstadoService
{
    public function marcarComoLista(Pedido $pedido): void
    {
        DB::transaction(function () use ($pedido) {
            $locked = Pedido::whereKey($pedido->id)->lockForUpdate()->first();
            if (! $locked) {
                return;
            }

            // No sobrescribir pedidos ya pagados, parcialmente pagados o cancelados.
            if (in_array($locked->estado, ['pagado', 'parcialmente_pagado'], true)
                || str_starts_with((string) $locked->estado, 'cancelado')) {
                return;
            }

            $locked->update([
                'estado' => 'lista',
                'completado_at' => now(),
            ]);

            if ($locked->mesa_id) {
                $mesa = \App\Models\Mesa::whereKey($locked->mesa_id)->first();
                if ($mesa && $mesa->estado !== 'libre') {
                    $mesa->update(['estado' => 'lista']);
                }
            }

            $emisorId = Auth::id();
            $locked->refresh();
            DB::afterCommit(fn () => PedidoListoParaCobro::dispatch($locked, $emisorId));
        }, 3);
    }
}
