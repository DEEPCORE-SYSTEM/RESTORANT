<?php

namespace App\Services\Pedido;

use App\Events\ComandaGenerada;
use App\Models\Pedido;
use App\Models\TurnoCaja;
use App\Services\GenerarComandasPorAreaService;
use App\Services\AuditoriaService;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;

class PedidoEnvioService
{
    public function __construct(
        private readonly GenerarComandasPorAreaService $generarComandasService
    ) {}

    public function enviar(Pedido $pedido): array
    {
        if (! TurnoCaja::hayCajaAbierta()) {
            throw new \InvalidArgumentException('No se puede enviar el pedido. Debe abrir la caja primero.');
        }

        return DB::transaction(function () use ($pedido) {
            // Bloquear Pedido antes de verificar ítems sin enviar para impedir comandas duplicadas por doble envío.
            $pedido = Pedido::whereKey($pedido->id)->lockForUpdate()->firstOrFail();

            if ($pedido->estado === 'pagado') {
                throw new \InvalidArgumentException('No se puede enviar productos de un pedido que ya fue pagado completamente');
            }

            if (str_starts_with((string) $pedido->estado, 'cancelado')) {
                throw new \InvalidArgumentException('No se puede enviar un pedido cancelado');
            }

            $pedido->load('detalles.producto', 'detalles.detallesComanda', 'mesa');

            if ($pedido->detalles->isEmpty()) {
                throw new \InvalidArgumentException('No se puede enviar un pedido vacío');
            }

            $tieneProductosSinEnviar = $pedido->detalles->contains(function ($detalle) {
                return ! $detalle->detallesComanda()->exists();
            });

            $cocinaHabilitada = \App\Models\Configuracion::obtener('cocina_habilitada', true);
            $barraHabilitada = \App\Models\Configuracion::obtener('barra_habilitada', true);
            $sinCocinaNiBarra = ! $cocinaHabilitada && ! $barraHabilitada;

            if (! $tieneProductosSinEnviar && ! $sinCocinaNiBarra) {
                throw new \InvalidArgumentException('No hay productos nuevos para enviar. Todos los productos ya fueron enviados a cocina/barra.');
            }

            $comandasCreadas = $this->generarComandasService->generar($pedido);

            $mensajeComandas = $this->actualizarEstados($pedido, $comandasCreadas, $sinCocinaNiBarra);

            AuditoriaService::registrar(
                'enviar_pedido_cocina',
                'pedidos',
                $pedido->id,
                "Pedido {$pedido->id} enviado. Comandas: {$mensajeComandas}"
            );

            $pedido->refresh();
            $emisorId = Auth::id() ?? $pedido->user_id;

            DB::afterCommit(fn () => ComandaGenerada::dispatch(
                $pedido,
                $comandasCreadas,
                $mensajeComandas,
                $emisorId
            ));

            return [
                'comandas_creadas' => $comandasCreadas,
                'mensaje' => $mensajeComandas,
                'pedido' => $pedido,
            ];
        }, 3);
    }

    private function actualizarEstados(Pedido $pedido, array $comandasCreadas, bool $sinCocinaNiBarra): string
    {
        if (empty($comandasCreadas) && $sinCocinaNiBarra) {
            $pedido->update([
                'estado' => 'lista',
                'completado_at' => now(),
            ]);

            if ($pedido->mesa) {
                $pedido->mesa->update(['estado' => 'lista']);
            }

            return 'Venta';
        }

        if (!in_array($pedido->estado, ['en_preparacion', 'lista', 'pendiente_pago', 'parcialmente_pagado'])) {
            $pedido->update([
                'estado' => 'en_preparacion',
                'enviado_a_cocina_at' => now(),
            ]);
        } else {
            if (!$pedido->enviado_a_cocina_at) {
                $pedido->update(['enviado_a_cocina_at' => now()]);
            }
        }

        if ($pedido->mesa) {
            $pedido->mesa->update(['estado' => 'en_preparacion']);
        }

        if (!empty($comandasCreadas)) {
            $mensajeComandas = [];
            foreach ($comandasCreadas as $comanda) {
                $mensajeComandas[] = "{$comanda['tipo']} #{$comanda['numero']}";
            }
            return implode(', ', $mensajeComandas);
        }

        return 'Productos marcados como listos (módulos no disponibles)';
    }
}
