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

            $pedido->load(['mesa', 'pagos', 'detalles']);
            $pedido->calcularTotal();

            $this->actualizarDatosPedido($pedido, $requestData);

            $pedido->calcularTotal();

            $pagosAgregados = $this->procesarPagos($pedido, $requestData, $turnoCaja);

            $this->validarTotalPagos($pedido);

            $this->pagoService->actualizarEstadoPedido($pedido);

            $pedido->load(['mesa', 'mesero', 'cliente', 'detalles.producto.categoria', 'pagos.cajero', 'pagos.turnoCaja', 'factura']);

            $ticketHtml = $this->ticketService->generarTicketPago($pedido);

            $montoPagadoFinal = $pedido->pagos->sum('monto');
            if ($montoPagadoFinal >= $pedido->total) {
                // Asegurar que el pedido tiene los datos más recientes antes de disparar el evento
                $pedido->refresh();
                
                \Illuminate\Support\Facades\Log::info('Disparando evento PagoCompletado', [
                    'pedido_id' => $pedido->id,
                    'tipo_documento' => $pedido->tipo_documento,
                    'cliente_id' => $pedido->cliente_id,
                ]);
                
                $this->auditoriaService->registrar(
                    'pago_completo',
                    'pedidos',
                    $pedido->id,
                    "Pedido {$pedido->id} pagado completamente. Total: {$pedido->total}. Pagos: " . count($pagosAgregados)
                );
                event(new PagoCompletado($pedido, $pagosAgregados));
            } else {
                $totalNuevosPagos = array_sum(array_column($pagosAgregados, 'monto'));
                $this->auditoriaService->registrar(
                    'pago_parcial',
                    'pedidos',
                    $pedido->id,
                    "Pago parcial de {$totalNuevosPagos} sobre pedido {$pedido->id}. Pagos: " . count($pagosAgregados)
                );
                event(new PagoParcial($pedido, $pagosAgregados));
            }

            return [
                'pagos' => $pagosAgregados,
                'ticket_html' => $ticketHtml,
                'pedido' => $pedido,
                'mensaje' => count($pagosAgregados) > 1 
                    ? count($pagosAgregados) . ' pagos registrados correctamente'
                    : 'Pago registrado correctamente'
            ];
        });
    }

    
    private function actualizarDatosPedido(Pedido $pedido, array $requestData): void
    {
        $updates = [];
        
        // Validar y actualizar tipo_documento
        if (isset($requestData['tipo_documento'])) {
            $tipoDocumento = $requestData['tipo_documento'];
            
            // Validar que sea un tipo válido
            if (!in_array($tipoDocumento, ['boleta', 'factura', 'nota_venta'])) {
                \Illuminate\Support\Facades\Log::warning('Tipo de documento inválido recibido', [
                    'pedido_id' => $pedido->id,
                    'tipo_documento_recibido' => $tipoDocumento,
                ]);
                $tipoDocumento = 'boleta'; // Valor por defecto
            }
            
            $updates['tipo_documento'] = $tipoDocumento;
            
            \Illuminate\Support\Facades\Log::info('Actualizando tipo_documento en pedido', [
                'pedido_id' => $pedido->id,
                'tipo_documento' => $tipoDocumento,
                'tipo_documento_anterior' => $pedido->tipo_documento,
            ]);
        }
        
        if (isset($requestData['cliente_id'])) {
            $updates['cliente_id'] = $requestData['cliente_id'];
        }

        if (!empty($updates)) {
            $pedido->update($updates);
            // Forzar refresh para asegurar que los cambios se reflejen
            $pedido->refresh();
            
            // Verificar que se guardó correctamente leyendo desde la DB
            $pedidoDesdeDB = \App\Models\Pedido::find($pedido->id);
            
            \Illuminate\Support\Facades\Log::info('Datos del pedido actualizados', [
                'pedido_id' => $pedido->id,
                'tipo_documento_actualizado' => $pedido->tipo_documento,
                'tipo_documento_desde_db' => $pedidoDesdeDB->tipo_documento,
                'cliente_id_actualizado' => $pedido->cliente_id,
                'coincide' => $pedido->tipo_documento === $pedidoDesdeDB->tipo_documento,
            ]);
        } else {
            \Illuminate\Support\Facades\Log::debug('No hay actualizaciones para el pedido', [
                'pedido_id' => $pedido->id,
                'tipo_documento_actual' => $pedido->tipo_documento,
                'tipo_documento_en_request' => $requestData['tipo_documento'] ?? 'no enviado',
            ]);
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

