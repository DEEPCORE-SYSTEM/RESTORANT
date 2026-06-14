<?php

namespace App\Listeners;

use App\Events\PagoCompletado;
use App\Events\PagoParcial;
use App\Services\AuditoriaService;
use Illuminate\Support\Facades\Auth;

class RegistrarAuditoriaPagoListener
{
    public function __construct(
        private AuditoriaService $auditoriaService
    ) {}

    public function handlePagoCompletado(PagoCompletado $event): void
    {
        $pedido = $event->pedido;
        $pagos = $event->pagos;

        $this->auditoriaService->registrar(
            'pago_completo',
            'pedidos',
            $pedido->id,
            "Pedido {$pedido->id} pagado completamente. Total: {$pedido->total}. Pagos: " . count($pagos)
        );
    }

    public function handlePagoParcial(PagoParcial $event): void
    {
        $pedido = $event->pedido;
        $pagos = $event->pagos;
        $totalNuevosPagos = array_sum(array_column($pagos, 'monto'));

        $this->auditoriaService->registrar(
            'pago_parcial',
            'pedidos',
            $pedido->id,
            "Pago parcial de {$totalNuevosPagos} sobre pedido {$pedido->id}. Pagos: " . count($pagos)
        );
    }
}
