<?php

namespace App\Listeners;

use App\Events\ComandaGenerada;
use App\Events\CuentaSolicitada;
use App\Events\PagoCompletado;
use App\Events\PagoParcial;
use App\Events\PedidoActualizado;
use App\Events\PedidoListoParaCobro;
use App\Models\Configuracion;
use App\Models\Mesa;
use App\Models\NotificacionCaja;
use App\Models\Pedido;
use App\Services\Notificacion\NotificacionCajaService;
use Illuminate\Support\Facades\Auth;

class RegistrarNotificacionCajaListener
{
    public function __construct(
        private readonly NotificacionCajaService $notificacionService
    ) {}

    public function handleComandaGenerada(ComandaGenerada $event): void
    {
        $pedido = $event->pedido->fresh(['mesa', 'usuario', 'detalles.producto', 'comandas']);
        if (! $pedido) {
            return;
        }

        $notificarNuevoPedido = filter_var(
            Configuracion::obtener('notificar_nuevo_pedido', true),
            FILTER_VALIDATE_BOOLEAN
        );

        $origen = $this->formatearOrigenPedido($pedido);
        $meseroNombre = $pedido->usuario?->name ?? 'Mesero';
        $primeraComandaId = $event->comandasCreadas[0]['id'] ?? null;

        $titulo = "Nueva comanda · {$origen}";
        $mensaje = sprintf(
            '%s envió Pedido #%d (%s) · Total S/. %s',
            $meseroNombre,
            $pedido->id,
            $event->mensajeComandas,
            number_format((float) $pedido->total, 2)
        );

        $this->notificacionService->registrarIdempotente($event->eventKey, [
            'tipo' => NotificacionCaja::TIPO_COMANDA_GENERADA,
            'canal' => NotificacionCaja::CANAL_CAJA,
            'prioridad' => 'alta',
            'pedido_id' => $pedido->id,
            'mesa_id' => $pedido->mesa_id,
            'comanda_id' => $primeraComandaId,
            'emisor_id' => $event->emisorId ?? $pedido->user_id ?? Auth::id(),
            'titulo' => $titulo,
            'mensaje' => $mensaje,
            'mostrar_alerta' => $notificarNuevoPedido,
            'payload' => [
                'accion' => 'comanda_generada',
                'origen' => $origen,
                'mesero_nombre' => $meseroNombre,
                'mensaje_comandas' => $event->mensajeComandas,
                'comandas' => $event->comandasCreadas,
                'pedido' => $this->notificacionService->construirSnapshotPedido($pedido),
                'mesa' => $this->notificacionService->construirSnapshotMesa($pedido->mesa, $pedido),
            ],
        ]);
    }

    public function handleCuentaSolicitada(CuentaSolicitada $event): void
    {
        $pedido = $event->pedido->fresh(['mesa', 'usuario', 'detalles.producto', 'comandas']);
        if (! $pedido) {
            return;
        }

        $origen = $this->formatearOrigenPedido($pedido);
        $meseroNombre = $pedido->usuario?->name ?? 'Mesero';

        $titulo = "Cuenta solicitada · {$origen}";
        $mensaje = sprintf(
            '%s solicitó cuenta para Pedido #%d · S/. %s listo para cobrar',
            $meseroNombre,
            $pedido->id,
            number_format((float) $pedido->total, 2)
        );

        $this->notificacionService->registrarIdempotente($event->eventKey, [
            'tipo' => NotificacionCaja::TIPO_CUENTA_SOLICITADA,
            'canal' => NotificacionCaja::CANAL_CAJA,
            'prioridad' => 'alta',
            'pedido_id' => $pedido->id,
            'mesa_id' => $pedido->mesa_id,
            'emisor_id' => $event->emisorId ?? $pedido->user_id ?? Auth::id(),
            'titulo' => $titulo,
            'mensaje' => $mensaje,
            'mostrar_alerta' => true,
            'payload' => [
                'accion' => 'cuenta_solicitada',
                'origen' => $origen,
                'mesero_nombre' => $meseroNombre,
                'pedido' => $this->notificacionService->construirSnapshotPedido($pedido),
                'mesa' => $this->notificacionService->construirSnapshotMesa($pedido->mesa, $pedido),
            ],
        ]);
    }

    public function handlePedidoListo(PedidoListoParaCobro $event): void
    {
        $pedido = $event->pedido->fresh(['mesa', 'usuario', 'detalles.producto', 'comandas']);
        if (! $pedido) {
            return;
        }

        $notificarPedidoListo = filter_var(
            Configuracion::obtener('notificar_pedido_listo', true),
            FILTER_VALIDATE_BOOLEAN
        );

        $origen = $this->formatearOrigenPedido($pedido);
        $meseroNombre = $pedido->usuario?->name ?? 'Mesero';

        $titulo = "Pedido listo · {$origen}";
        $mensaje = sprintf(
            'Todas las comandas del Pedido #%d (%s) están listas · S/. %s',
            $pedido->id,
            $meseroNombre,
            number_format((float) $pedido->total, 2)
        );

        $this->notificacionService->registrarIdempotente($event->eventKey, [
            'tipo' => NotificacionCaja::TIPO_PEDIDO_LISTO,
            'canal' => NotificacionCaja::CANAL_CAJA,
            'prioridad' => 'normal',
            'pedido_id' => $pedido->id,
            'mesa_id' => $pedido->mesa_id,
            'emisor_id' => $event->emisorId ?? Auth::id(),
            'titulo' => $titulo,
            'mensaje' => $mensaje,
            'mostrar_alerta' => $notificarPedidoListo,
            'payload' => [
                'accion' => 'pedido_listo',
                'origen' => $origen,
                'mesero_nombre' => $meseroNombre,
                'pedido' => $this->notificacionService->construirSnapshotPedido($pedido),
                'mesa' => $this->notificacionService->construirSnapshotMesa($pedido->mesa, $pedido),
            ],
        ]);
    }

    public function handlePedidoActualizado(PedidoActualizado $event): void
    {
        $pedido = Pedido::with(['mesa', 'usuario', 'detalles.producto', 'comandas'])
            ->find($event->pedido->id);

        $datoAdicional = is_array($event->datoAdicional) ? $event->datoAdicional : [];
        $mesaId = $pedido?->mesa_id ?? ($datoAdicional['mesa_id'] ?? $event->pedido->mesa_id);
        $mesa = $mesaId ? Mesa::find($mesaId) : null;

        $mesaOrigenId = $datoAdicional['mesa_origen_id'] ?? null;
        $mesaOrigen = $mesaOrigenId ? Mesa::find($mesaOrigenId) : null;

        $esCancelacion = in_array($event->accion, ['pedido_anulado', 'pedido_cancelado', 'mesa_liberada', 'borrador_eliminado'], true);
        $tipo = $esCancelacion
            ? NotificacionCaja::TIPO_PEDIDO_CANCELADO
            : NotificacionCaja::TIPO_PEDIDO_ACTUALIZADO;

        $origen = $mesa ? "Mesa {$mesa->numero}" : 'Para llevar';
        $titulo = $esCancelacion
            ? "Pedido cancelado · {$origen}"
            : "Actualización · {$origen}";

        $mensaje = $datoAdicional['mensaje'] ?? sprintf(
            'Pedido #%d actualizado (%s)',
            $event->pedido->id,
            str_replace('_', ' ', $event->accion)
        );

        $mesasAfectadas = [];
        if ($mesa) {
            $mesasAfectadas[] = $this->notificacionService->construirSnapshotMesa($mesa, $pedido);
        }
        if ($mesaOrigen && $mesaOrigen->id !== $mesa?->id) {
            $mesasAfectadas[] = $this->notificacionService->construirSnapshotMesa($mesaOrigen);
        }

        $this->notificacionService->registrarIdempotente($event->eventKey, [
            'tipo' => $tipo,
            'canal' => NotificacionCaja::CANAL_CAJA,
            'prioridad' => $esCancelacion ? 'normal' : 'baja',
            'pedido_id' => $pedido?->id,
            'mesa_id' => $mesa?->id,
            'emisor_id' => $event->emisorId ?? $pedido?->user_id ?? Auth::id(),
            'titulo' => $titulo,
            'mensaje' => $mensaje,
            'mostrar_alerta' => $esCancelacion,
            'payload' => [
                'accion' => $event->accion,
                'origen' => $origen,
                'dato_adicional' => $datoAdicional,
                'pedido' => $pedido ? $this->notificacionService->construirSnapshotPedido($pedido) : null,
                'mesa' => $mesasAfectadas[0] ?? null,
                'mesas_afectadas' => array_values(array_filter($mesasAfectadas)),
            ],
        ]);
    }

    public function handlePagoCompletado(PagoCompletado $event): void
    {
        $pedido = $event->pedido->fresh(['mesa', 'usuario', 'detalles.producto', 'comandas', 'pagos']);
        if (! $pedido) {
            return;
        }

        $origen = $this->formatearOrigenPedido($pedido);

        $this->notificacionService->registrarIdempotente("pago_completado:pedido:{$pedido->id}", [
            'tipo' => NotificacionCaja::TIPO_PAGO_COMPLETADO,
            'canal' => NotificacionCaja::CANAL_CAJA,
            'prioridad' => 'baja',
            'pedido_id' => $pedido->id,
            'mesa_id' => $pedido->mesa_id,
            'emisor_id' => Auth::id(),
            'titulo' => "Pago completado · {$origen}",
            'mensaje' => sprintf(
                'Pedido #%d cobrado por S/. %s',
                $pedido->id,
                number_format((float) $pedido->total, 2)
            ),
            'mostrar_alerta' => false,
            'payload' => [
                'accion' => 'pago_completado',
                'origen' => $origen,
                'pedido' => $this->notificacionService->construirSnapshotPedido($pedido),
                'mesa' => $this->notificacionService->construirSnapshotMesa($pedido->mesa, $pedido),
            ],
        ]);
    }

    public function handlePagoParcial(PagoParcial $event): void
    {
        $pedido = $event->pedido->fresh(['mesa', 'usuario', 'detalles.producto', 'comandas', 'pagos']);
        if (! $pedido) {
            return;
        }

        $pagoIds = array_map(fn ($p) => is_object($p) ? ($p->id ?? 0) : ($p['id'] ?? 0), $event->pagos);
        sort($pagoIds);
        $eventKey = "pago_parcial:pedido:{$pedido->id}:pagos:" . implode(',', $pagoIds);
        $origen = $this->formatearOrigenPedido($pedido);

        $this->notificacionService->registrarIdempotente($eventKey, [
            'tipo' => NotificacionCaja::TIPO_PAGO_PARCIAL,
            'canal' => NotificacionCaja::CANAL_CAJA,
            'prioridad' => 'baja',
            'pedido_id' => $pedido->id,
            'mesa_id' => $pedido->mesa_id,
            'emisor_id' => Auth::id(),
            'titulo' => "Pago parcial · {$origen}",
            'mensaje' => sprintf(
                'Pago parcial registrado en Pedido #%d · Total S/. %s',
                $pedido->id,
                number_format((float) $pedido->total, 2)
            ),
            'mostrar_alerta' => false,
            'payload' => [
                'accion' => 'pago_parcial',
                'origen' => $origen,
                'pedido' => $this->notificacionService->construirSnapshotPedido($pedido),
                'mesa' => $this->notificacionService->construirSnapshotMesa($pedido->mesa, $pedido),
            ],
        ]);
    }

    private function formatearOrigenPedido(Pedido $pedido): string
    {
        return $pedido->mesa
            ? "Mesa {$pedido->mesa->numero}"
            : 'Para llevar';
    }
}
