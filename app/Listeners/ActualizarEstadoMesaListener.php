<?php

namespace App\Listeners;

use App\Events\PagoCompletado;
use App\Models\Mesa;
use App\Models\Pedido;
use Illuminate\Support\Facades\DB;

class ActualizarEstadoMesaListener
{
    public function handle(PagoCompletado $event): void
    {
        $pedido = $event->pedido;

        if (! $pedido->mesa_id) {
            return;
        }

        DB::transaction(function () use ($pedido) {
            $mesa = Mesa::whereKey($pedido->mesa_id)->lockForUpdate()->first();
            if (! $mesa) {
                return;
            }

            $tienePedidosActivos = Pedido::where('mesa_id', $mesa->id)
                ->activos()
                ->exists();

            if (! $tienePedidosActivos && $mesa->estado !== 'libre') {
                $mesa->update(['estado' => 'libre']);
            }
        }, 3);
    }
}
