<?php

namespace App\Services\Comanda;

use App\Models\Pedido;
use Illuminate\Support\Facades\DB;

class PedidoEstadoService
{
    public function marcarComoLista(Pedido $pedido): void
    {
        DB::transaction(function () use ($pedido) {
            $pedido->update([
                'estado' => 'lista',
                'completado_at' => now(),
            ]);

            if ($pedido->mesa) {
                $pedido->mesa->update([
                    'estado' => 'lista',
                ]);
            }
        });
    }
}
