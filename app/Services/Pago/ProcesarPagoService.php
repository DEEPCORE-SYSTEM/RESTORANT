<?php

namespace App\Services\Pago;

use App\Models\Pedido;
use App\Models\TurnoCaja;
use App\Services\ValidacionPedidoService;
use App\Services\PagoService;
use App\Services\FacturacionService;
use App\Services\TicketService;
use App\Services\AuditoriaService;
use App\Events\PagoCompletado;
use App\Events\PagoParcial;
use Illuminate\Support\Facades\DB;

class ProcesarPagoService
{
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

            $pedido->load(['mesa', 'pagos', 'detalles']);
            $pedido->calcularTotal();

            $this->actualizarDatosPedido($pedido, $requestData);

            $pedido->calcularTotal();

            $pagosAgregados = $this->procesarPagos($pedido, $requestData, $turnoCaja);

            $this->validarTotalPagos($pedido);

            $this->pagoService->actualizarEstadoPedido($pedido);

            $pedido->refresh();
            $pedido->load(['mesa', 'mesero', 'cliente', 'detalles.producto.categoria', 'pagos.cajero', 'pagos.turnoCaja', 'factura']);

            $ticketHtml = $this->ticketService->generarTicketPago($pedido);

            $montoPagadoFinal = (float) DB::table('pagos')->where('pedido_id', $pedido->id)->sum('monto');
            if ($montoPagadoFinal + 0.009 >= (float) $pedido->total) {
                $this->auditoriaService->registrar(
                    'pago_completo',
                    'pedidos',
                    $pedido->id,
                    "Pedido {$pedido->id} pagado completamente. Total: {$pedido->total}. Pagos: " . count($pagosAgregados)
                );
                DB::afterCommit(fn () => event(new PagoCompletado($pedido, $pagosAgregados)));
            } else {
                $totalNuevosPagos = array_sum(array_column($pagosAgregados, 'monto'));
                $this->auditoriaService->registrar(
                    'pago_parcial',
                    'pedidos',
                    $pedido->id,
                    "Pago parcial de {$totalNuevosPagos} sobre pedido {$pedido->id}. Pagos: " . count($pagosAgregados)
                );
                DB::afterCommit(fn () => event(new PagoParcial($pedido, $pagosAgregados)));
            }

            return [
                'pagos' => $pagosAgregados,
                'ticket_html' => $ticketHtml,
                'pedido' => $pedido,
                'mensaje' => count($pagosAgregados) > 1
                    ? count($pagosAgregados) . ' pagos registrados correctamente'
                    : 'Pago registrado correctamente',
            ];
        }, 3);
    }

    
    private function actualizarDatosPedido(Pedido $pedido, array $requestData): void
    {
        $updates = [];

        if (isset($requestData['tipo_documento'])) {
            $tipoDocumento = $requestData['tipo_documento'];

            if (!in_array($tipoDocumento, ['boleta', 'factura', 'nota_venta'])) {
                \Illuminate\Support\Facades\Log::warning('Tipo de documento inválido recibido, usando boleta', [
                    'pedido_id' => $pedido->id,
                ]);
                $tipoDocumento = 'boleta';
            }

            $updates['tipo_documento'] = $tipoDocumento;
        }

        if (isset($requestData['cliente_id'])) {
            $updates['cliente_id'] = $requestData['cliente_id'];
        }

        if (!empty($updates)) {
            $pedido->update($updates);
            $pedido->refresh();
        }
    }

    
    private function procesarPagos(Pedido $pedido, array $requestData, ?TurnoCaja $turnoCaja): array
    {

        if (!$pedido->relationLoaded('pagos')) {
            $pedido->load('pagos');
        }

        $pedido->calcularTotal();

        $montoPagado = $pedido->pagos->sum('monto');
        $montoPendiente = $pedido->total - $montoPagado;

        if (isset($requestData['pagos']) && is_array($requestData['pagos'])) {
            $totalPagos = array_sum(array_column($requestData['pagos'], 'monto'));
            
            if ($totalPagos > $montoPendiente) {
                throw new \InvalidArgumentException('El total de los pagos excede el total pendiente');
            }

            return $this->pagoService->procesarPagosMultiples($pedido, $requestData['pagos'], $turnoCaja);
        } else {
            if ($requestData['monto'] > $montoPendiente) {
                throw new \InvalidArgumentException('El monto excede el total pendiente');
            }

            return [$this->pagoService->procesarPagoSimple(
                $pedido,
                $requestData,
                $turnoCaja
            )];
        }
    }

    
    private function validarTotalPagos(Pedido $pedido): void
    {
        $pedido->load('pagos');
        $montoPagadoFinal = $pedido->pagos->sum('monto');

        if ($montoPagadoFinal > $pedido->total) {
            throw new \InvalidArgumentException('El total de los pagos excede el total del pedido');
        }
    }
}

