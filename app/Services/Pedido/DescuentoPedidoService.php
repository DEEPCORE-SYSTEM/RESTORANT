<?php

namespace App\Services\Pedido;

use App\Events\PedidoActualizado;
use App\Models\Pedido;
use App\Services\AuditoriaService;
use App\Services\PedidoService;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;

class DescuentoPedidoService
{
    public function __construct(
        private AuditoriaService $auditoriaService,
        private PedidoService $pedidoService
    ) {}


    public function aplicar(Pedido $pedido, float $descuento, string $motivo): void
    {
        DB::transaction(function () use ($pedido, $descuento, $motivo) {
            $locked = Pedido::whereKey($pedido->id)->lockForUpdate()->firstOrFail();
            $locked->update(['descuento' => $descuento]);
            $locked->calcularTotal();

            if (in_array($locked->estado, ['pagado', 'parcialmente_pagado'], true)) {
                $this->pedidoService->actualizarEstadoSegunPagos($locked);
            }

            $this->auditoriaService->registrar(
                'aplicar_descuento',
                'pedidos',
                $locked->id,
                "Descuento de {$descuento} aplicado. Motivo: {$motivo}"
            );

            $pedidoSnap = $locked->fresh();
            $emisorId = Auth::id();
            DB::afterCommit(fn () => PedidoActualizado::dispatch(
                $pedidoSnap,
                'descuento_aplicado',
                [
                    'mesa_id' => $pedidoSnap->mesa_id,
                    'mensaje' => __('pedidos.notif_discount_applied', ['id' => $pedidoSnap->id]),
                ],
                $emisorId
            ));
        }, 3);
    }
}
