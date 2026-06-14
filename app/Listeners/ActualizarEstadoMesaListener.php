<?php

namespace App\Listeners;

use App\Events\PagoCompletado;
use App\Models\Pedido;

class ActualizarEstadoMesaListener
{
    public function handle(PagoCompletado $event): void
    {
        $pedido = $event->pedido;

        if (!$pedido->mesa) {
            return;
        }

        $pedidosMesa = Pedido::where('mesa_id', $pedido->mesa_id)
            ->whereIn('estado', ['pendiente_pago', 'parcialmente_pagado', 'pagado'])
            ->get();

        $todosPagados = $pedidosMesa->every(fn($p) => $p->estado === 'pagado');

        if ($todosPagados) {
            $pedido->mesa->refresh();
            $pedidoActivo = $pedido->mesa->pedidoActivo;
            if (!$pedidoActivo) {
                $pedido->mesa->update(['estado' => 'libre']);
            }
        }
    }
}
