<?php

namespace App\Services\Pago;

use App\Models\Pedido;
use App\Models\TurnoCaja;
use App\Models\Cliente;
use App\Services\DivisionCuentaService;
use App\Services\PagoService;
use App\Services\ValidacionPedidoService;
use App\Services\FacturacionService;
use App\Services\TicketService;
use App\Services\AuditoriaService;
use App\Events\PagoCompletado;
use Illuminate\Support\Facades\DB;

class CuentaSeparadaService
{
    private const TOLERANCIA_DIFERENCIA_PAGO = 0.01;

    public function __construct(
        private ValidacionPedidoService $validacionService,
        private PagoService $pagoService,
        private FacturacionService $facturacionService,
        private TicketService $ticketService,
        private AuditoriaService $auditoriaService
    ) {}

    
    public function procesar(Pedido $pedido, array $requestData, ?TurnoCaja $turnoCaja): array
    {
        return DB::transaction(function () use ($pedido, $requestData, $turnoCaja) {
            $pedido->load(['detalles.producto', 'pagos.detalles']);

            $this->validarDetallesPertenecenAlPedido($pedido, $requestData['detalle_ids']);

            $estadoDetalles = $this->pagoService->obtenerEstadoPagosDetalles($pedido);

            $errorDetalles = $this->validacionService->validarDetallesCompletamentePagados(
                $requestData['detalle_ids'],
                $estadoDetalles,
                $pedido
            );

            if ($errorDetalles) {
                throw new \InvalidArgumentException($errorDetalles);
            }

            $resultadoCalculo = DivisionCuentaService::calcularMontoCuentaSeparada(
                $requestData['detalle_ids'],
                $pedido,
                $estadoDetalles
            );

            $this->validarMontoPagos($requestData['pagos'], $resultadoCalculo['monto']);

            $pagosCreados = $this->pagoService->procesarCuentaSeparada(
                $pedido,
                $requestData['pagos'],
                $requestData['detalle_ids'],
                $estadoDetalles,
                $turnoCaja
            );

            $factura = null;
            if ($requestData['tipo_documento'] === 'factura' && isset($requestData['cliente_id'])) {
                $cliente = Cliente::findOrFail($requestData['cliente_id']);
                $factura = $this->facturacionService->generarFactura(
                    $pedido,
                    $cliente,
                    $resultadoCalculo['subtotal'],
                    $resultadoCalculo['impuesto_proporcional'],
                    $resultadoCalculo['descuento_proporcional'],
                    $resultadoCalculo['monto']
                );

                $this->auditoriaService->registrar(
                    'generar_factura_cuenta_separada',
                    'facturas',
                    null,
                    "Factura #{$factura->numero_factura} generada para cuenta separada del pedido {$pedido->id}"
                );
            }

            $this->pagoService->actualizarEstadoPedido($pedido);

            $pedido->load(['mesa', 'mesero', 'cliente', 'detalles.producto.categoria', 'pagos.cajero', 'pagos.turnoCaja', 'factura']);

            $detallesCuenta = $pedido->detalles->whereIn('id', $requestData['detalle_ids']);
            $clienteCuenta = $requestData['tipo_documento'] === 'factura' && isset($requestData['cliente_id'])
                ? Cliente::find($requestData['cliente_id'])
                : null;

            $ticketHtml = $this->ticketService->generarTicketCuentaSeparada(
                $pedido,
                $detallesCuenta,
                $pagosCreados,
                $factura,
                $clienteCuenta,
                $resultadoCalculo['monto'],
                $resultadoCalculo['subtotal'],
                $resultadoCalculo['impuesto_proporcional'],
                $resultadoCalculo['descuento_proporcional'],
                $requestData['tipo_documento']
            );

            $estadoDetallesActualizado = $this->pagoService->obtenerEstadoPagosDetalles($pedido);
            $detallesCompletamentePagados = array_keys(
                array_filter($estadoDetallesActualizado, fn($e) => $e['completamente_pagado'])
            );

            $montoPagadoTotal = $pedido->pagos->sum('monto');
            if ($montoPagadoTotal >= $pedido->total) {
                event(new PagoCompletado($pedido, $pagosCreados));
            }

            $this->auditoriaService->registrar(
                'procesar_cuenta_separada',
                'pedidos',
                $pedido->id,
                "Cuenta separada procesada. {$requestData['tipo_documento']} emitida. " . count($pagosCreados) . " pago(s). Monto: {$resultadoCalculo['monto']}"
            );

            return [
                'pagos' => $pagosCreados,
                'ticket_html' => $ticketHtml,
                'pedido' => $pedido,
                'detalles_completamente_pagados' => $detallesCompletamentePagados,
                'monto_pagado_total' => $montoPagadoTotal,
                'monto_pendiente' => max(0, $pedido->total - $montoPagadoTotal),
            ];
        });
    }

    
    private function validarDetallesPertenecenAlPedido(Pedido $pedido, array $detalleIds): void
    {
        $detallesPedido = $pedido->detalles->pluck('id')->toArray();
        
        foreach ($detalleIds as $detalleId) {
            if (!in_array($detalleId, $detallesPedido)) {
                throw new \InvalidArgumentException('Uno o más productos no pertenecen a este pedido');
            }
        }
    }

    
    private function validarMontoPagos(array $pagos, float $montoCuenta): void
    {
        $totalPagos = array_sum(array_column($pagos, 'monto'));
        $diferencia = abs($totalPagos - $montoCuenta);

        if ($diferencia > self::TOLERANCIA_DIFERENCIA_PAGO && $totalPagos < $montoCuenta) {
            throw new \InvalidArgumentException('El total de los pagos no coincide con el monto de la cuenta');
        }
    }
}

