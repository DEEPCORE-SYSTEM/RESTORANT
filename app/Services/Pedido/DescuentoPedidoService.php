<?php

namespace App\Services\Pedido;

use App\Models\Pedido;
use App\Services\AuditoriaService;
use App\Services\PedidoService;
use App\Events\PedidoActualizado;

class DescuentoPedidoService
{
    public function __construct(
        private AuditoriaService $auditoriaService,
        private PedidoService $pedidoService
    ) {}


    public function aplicar(Pedido $pedido, float $descuento, string $motivo): void
    {
        $pedido->update(['descuento' => $descuento]);
        $pedido->calcularTotal();

        // Si el pedido estaba pagado, actualizar estado según el nuevo total
        if (in_array($pedido->estado, ['pagado', 'parcialmente_pagado'])) {
            $this->pedidoService->actualizarEstadoSegunPagos($pedido);
        }

        $this->auditoriaService->registrar(
            'aplicar_descuento',
            'pedidos',
            $pedido->id,
            "Descuento de {$descuento} aplicado. Motivo: {$motivo}"
        );

        event(new PedidoActualizado($pedido, 'descuento_aplicado', $descuento));
    }
}
