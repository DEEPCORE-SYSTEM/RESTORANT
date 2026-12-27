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
        $transaccion = DB::transaction(function () use ($pedido, $requestData, $turnoCaja) {
            // Orden canónico de bloqueo: turno_caja (sharedLock) -> pedido (lockForUpdate).
            if ($turnoCaja) {
                $turnoActual = TurnoCaja::whereKey($turnoCaja->id)->sharedLock()->first();
                if (! $turnoActual || $turnoActual->estado !== 'abierta') {
                    throw new \InvalidArgumentException('La caja no está abierta. No se puede registrar el pago.');
                }
                $turnoCaja = $turnoActual;
            }

            $pedido = Pedido::whereKey($pedido->id)->lockForUpdate()->firstOrFail();

            if ($pedido->estado === 'pagado') {
                throw new \InvalidArgumentException('Este pedido ya fue pagado completamente.');
            }

            if (str_starts_with((string) $pedido->estado, 'cancelado')) {
                throw new \InvalidArgumentException('No se puede cobrar un pedido cancelado.');
            }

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

            $this->pagoService->actualizarEstadoPedido($pedido);

            $pedido->refresh();
            $pedido->load(['mesa', 'mesero', 'cliente', 'detalles.producto.categoria', 'pagos.cajero', 'pagos.turnoCaja', 'factura']);

            $estadoDetallesActualizado = $this->pagoService->obtenerEstadoPagosDetalles($pedido);
            $detallesCompletamentePagados = array_keys(
                array_filter($estadoDetallesActualizado, fn($e) => $e['completamente_pagado'])
            );

            $montoPagadoTotal = (float) DB::table('pagos')->where('pedido_id', $pedido->id)->sum('monto');
            $pagoCompleto = $montoPagadoTotal + 0.009 >= (float) $pedido->total;

            $this->auditoriaService->registrar(
                'procesar_cuenta_separada',
                'pedidos',
                $pedido->id,
                'Pago de cuenta separada registrado. Monto: ' . $resultadoCalculo['monto']
            );

            return [
                'pedido' => $pedido,
                'pagos_creados' => $pagosCreados,
                'resultado_calculo' => $resultadoCalculo,
                'detalles_completamente_pagados' => $detallesCompletamentePagados,
                'monto_pagado_total' => $montoPagadoTotal,
                'pago_completo' => $pagoCompleto,
            ];
        }, 3);

        $pedido = $transaccion['pedido'];
        $pagosCreados = $transaccion['pagos_creados'];
        $resultadoCalculo = $transaccion['resultado_calculo'];
        $montoPagadoTotal = $transaccion['monto_pagado_total'];

        // Generar factura (y su envío HTTP a SUNAT) fuera de la transacción de cobro.
        $factura = null;
        $clienteCuenta = null;
        if (($requestData['tipo_documento'] ?? null) === 'factura' && isset($requestData['cliente_id'])) {
            $clienteCuenta = Cliente::findOrFail($requestData['cliente_id']);
            $factura = $this->facturacionService->generarFactura(
                $pedido,
                $clienteCuenta,
                $resultadoCalculo['subtotal'],
                $resultadoCalculo['impuesto_proporcional'],
                $resultadoCalculo['descuento_proporcional'],
                $resultadoCalculo['monto']
            );

            $this->auditoriaService->registrar(
                'generar_factura_cuenta_separada',
                'facturas',
                $factura->id,
                "Factura #{$factura->numero_factura} generada para cuenta separada del pedido {$pedido->id}"
            );
        }

        if ($transaccion['pago_completo']) {
            event(new PagoCompletado($pedido, $pagosCreados));
            $pedido->refresh();
        }

        $detallesCuenta = $pedido->detalles->whereIn('id', $requestData['detalle_ids']);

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

        return [
            'pagos' => $pagosCreados,
            'ticket_html' => $ticketHtml,
            'pedido' => $pedido,
            'detalles_completamente_pagados' => $transaccion['detalles_completamente_pagados'],
            'monto_pagado_total' => $montoPagadoTotal,
            'monto_pendiente' => max(0, (float) $pedido->total - $montoPagadoTotal),
        ];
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

