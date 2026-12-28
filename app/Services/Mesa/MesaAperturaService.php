<?php

namespace App\Services\Mesa;

use App\Events\PedidoActualizado;
use App\Models\Mesa;
use App\Models\Pedido;
use App\Models\TurnoCaja;
use App\Services\AuditoriaService;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;

class MesaAperturaService
{
    public function abrir(Mesa $mesa): array
    {
        if (! TurnoCaja::hayCajaAbierta()) {
            throw new \InvalidArgumentException(__('mesas.cannot_open_cash_closed'));
        }

        return DB::transaction(function () use ($mesa) {
            // Bloquear la mesa antes de validar/crear el pedido para evitar doble apertura simultánea.
            $mesaBloqueada = Mesa::whereKey($mesa->id)->lockForUpdate()->firstOrFail();

            $pedidoActivo = Pedido::where('mesa_id', $mesaBloqueada->id)
                ->activos()
                ->with('usuario')
                ->lockForUpdate()
                ->first();

            if ($pedidoActivo) {
                if ($pedidoActivo->user_id === Auth::id()) {
                    return [
                        'pedido' => $pedidoActivo,
                        'mensaje' => __('mesas.already_have_active_order'),
                        'ya_existe' => true,
                    ];
                }

                $meseroNombre = $pedidoActivo->usuario->name ?? __('mesas.another_waiter');
                throw new \InvalidArgumentException(__('mesas.occupied_by_cannot_open', ['waiter' => $meseroNombre]));
            }

            $pedido = Pedido::create([
                'mesa_id' => $mesaBloqueada->id,
                'user_id' => Auth::id(),
                'estado' => 'borrador',
                'subtotal' => 0,
                'impuesto' => 0,
                'descuento' => 0,
                'total' => 0,
            ]);

            if ($mesaBloqueada->estado === 'libre') {
                $mesaBloqueada->update(['estado' => 'ocupada']);
            }

            AuditoriaService::registrar(
                'abrir_mesa',
                'mesas',
                $mesaBloqueada->id,
                "Mesa {$mesaBloqueada->numero} abierta por " . Auth::user()->name
            );

            $emisorId = Auth::id();
            $mesaId = $mesaBloqueada->id;
            $mesaNumero = $mesaBloqueada->numero;
            DB::afterCommit(fn () => PedidoActualizado::dispatch(
                $pedido,
                'mesa_abierta',
                [
                    'mesa_id' => $mesaId,
                    'mensaje' => __('mesas.notif_table_opened', ['number' => $mesaNumero]),
                ],
                $emisorId
            ));

            return [
                'pedido' => $pedido,
                'mensaje' => __('mesas.table_opened_success'),
                'ya_existe' => false,
            ];
        }, 3);
    }
}
