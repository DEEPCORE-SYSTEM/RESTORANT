<?php

namespace App\Services\Pedido;

use App\Models\Pedido;
use App\Services\AuditoriaService;
use App\Services\PedidoService;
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
            $pedido->update(['descuento' => $descuento]);
            $pedido->calcularTotal();

            if (in_array($pedido->estado, ['pagado', 'parcialmente_pagado'])) {
                $this->pedidoService->actualizarEstadoSegunPagos($pedido);
            }

            $this->auditoriaService->registrar(
                'aplicar_descuento',
                'pedidos',
                $pedido->id,
                "Descuento de {$descuento} aplicado. Motivo: {$motivo}"
            );
        });
    }
}
