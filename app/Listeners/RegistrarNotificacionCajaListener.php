<?php

namespace App\Listeners;

use App\Events\CajaAbierta;
use App\Events\CajaCerrada;
use App\Events\ComandaCompletada;
use App\Events\ComandaGenerada;
use App\Events\CuentaSolicitada;
use App\Events\DetalleComandaMarcadoListo;
use App\Events\DetalleComandaMarcadoPreparando;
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
        $meseroNombre = $pedido->usuario?->name ?? __('caja.waiter');
        $primeraComandaId = $event->comandasCreadas[0]['id'] ?? null;

        $titulo = __('caja.notif_new_command_title', ['origin' => $origen]);
        $mensaje = __('caja.notif_new_command_msg', [
            'waiter' => $meseroNombre,
            'id' => $pedido->id,
            'commands' => $event->mensajeComandas,
            'total' => number_format((float) $pedido->total, 2),
        ]);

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
        $meseroNombre = $pedido->usuario?->name ?? __('caja.waiter');

        $titulo = __('caja.notif_bill_requested_title', ['origin' => $origen]);
        $mensaje = __('caja.notif_bill_requested_msg', [
            'waiter' => $meseroNombre,
            'id' => $pedido->id,
            'total' => number_format((float) $pedido->total, 2),
        ]);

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
        $meseroNombre = $pedido->usuario?->name ?? __('caja.waiter');

        $titulo = __('caja.notif_order_ready_title', ['origin' => $origen]);
        $mensaje = __('caja.notif_order_ready_msg', [
            'id' => $pedido->id,
            'waiter' => $meseroNombre,
            'total' => number_format((float) $pedido->total, 2),
        ]);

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

        $origen = $mesa
            ? __('common.table') . " {$mesa->numero}"
            : __('common.takeout');
        $titulo = $esCancelacion
            ? __('caja.notif_order_cancelled_title', ['origin' => $origen])
            : __('caja.notif_order_updated_title', ['origin' => $origen]);

        $mensaje = $datoAdicional['mensaje'] ?? __('caja.notif_order_updated_msg', [
            'id' => $event->pedido->id,
            'action' => str_replace('_', ' ', $event->accion),
        ]);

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
            'titulo' => __('caja.notif_payment_completed_title', ['origin' => $origen]),
            'mensaje' => __('caja.notif_payment_completed_msg', [
                'id' => $pedido->id,
                'total' => number_format((float) $pedido->total, 2),
            ]),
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
            'titulo' => __('caja.notif_partial_payment_title', ['origin' => $origen]),
            'mensaje' => __('caja.notif_partial_payment_msg', [
                'id' => $pedido->id,
                'total' => number_format((float) $pedido->total, 2),
            ]),
            'mostrar_alerta' => false,
            'payload' => [
                'accion' => 'pago_parcial',
                'origen' => $origen,
                'pedido' => $this->notificacionService->construirSnapshotPedido($pedido),
                'mesa' => $this->notificacionService->construirSnapshotMesa($pedido->mesa, $pedido),
            ],
        ]);
    }

    public function handleDetallePreparando(DetalleComandaMarcadoPreparando $event): void
    {
        $detalleComanda = $event->detalleComanda->fresh(['comanda.pedido.mesa', 'detallePedido.producto']);
        $pedido = $detalleComanda?->comanda?->pedido;
        if (! $detalleComanda || ! $pedido) {
            return;
        }

        $productoNombre = $detalleComanda->detallePedido?->producto?->nombre ?? __('common.product');
        $origen = $this->formatearOrigenPedido($pedido);
        $areaNombre = $event->tipoComanda === 'barra' ? __('menu.bar') : __('menu.kitchen');

        $this->notificacionService->registrarIdempotente(
            "detalle_preparando:dc:{$detalleComanda->id}",
            [
                'tipo' => NotificacionCaja::TIPO_DETALLE_PREPARANDO,
                'canal' => NotificacionCaja::CANAL_CAJA,
                'prioridad' => 'baja',
                'pedido_id' => $pedido->id,
                'mesa_id' => $pedido->mesa_id,
                'comanda_id' => $detalleComanda->comanda_id,
                'emisor_id' => Auth::id(),
                'titulo' => __('caja.notif_item_preparing_title', ['origin' => $origen]),
                'mensaje' => __('caja.notif_item_preparing_msg', [
                    'product' => $productoNombre,
                    'area' => $areaNombre,
                ]),
                'mostrar_alerta' => false,
                'payload' => [
                    'accion' => 'detalle_comanda_preparando',
                    'tipo_comanda' => $event->tipoComanda,
                    'detalle_comanda_id' => $detalleComanda->id,
                    'detalle_pedido_id' => $detalleComanda->detalle_pedido_id,
                    'estado_detalle' => 'preparando',
                    'pedido' => $this->notificacionService->construirSnapshotPedido($pedido),
                    'mesa' => $this->notificacionService->construirSnapshotMesa($pedido->mesa, $pedido),
                ],
            ]
        );
    }

    public function handleDetalleListo(DetalleComandaMarcadoListo $event): void
    {
        $detalleComanda = $event->detalleComanda->fresh(['comanda.pedido.mesa', 'detallePedido.producto']);
        $pedido = $detalleComanda?->comanda?->pedido;
        if (! $detalleComanda || ! $pedido) {
            return;
        }

        $productoNombre = $detalleComanda->detallePedido?->producto?->nombre ?? __('common.product');
        $origen = $this->formatearOrigenPedido($pedido);
        $areaNombre = $event->tipoComanda === 'barra' ? __('menu.bar') : __('menu.kitchen');

        $this->notificacionService->registrarIdempotente(
            "detalle_listo:dc:{$detalleComanda->id}",
            [
                'tipo' => NotificacionCaja::TIPO_DETALLE_LISTO,
                'canal' => NotificacionCaja::CANAL_CAJA,
                'prioridad' => 'baja',
                'pedido_id' => $pedido->id,
                'mesa_id' => $pedido->mesa_id,
                'comanda_id' => $detalleComanda->comanda_id,
                'emisor_id' => Auth::id(),
                'titulo' => __('caja.notif_item_ready_title', ['origin' => $origen]),
                'mensaje' => __('caja.notif_item_ready_msg', [
                    'product' => $productoNombre,
                    'area' => $areaNombre,
                ]),
                'mostrar_alerta' => false,
                'payload' => [
                    'accion' => 'detalle_comanda_listo',
                    'tipo_comanda' => $event->tipoComanda,
                    'detalle_comanda_id' => $detalleComanda->id,
                    'detalle_pedido_id' => $detalleComanda->detalle_pedido_id,
                    'estado_detalle' => 'listo',
                    'pedido' => $this->notificacionService->construirSnapshotPedido($pedido),
                    'mesa' => $this->notificacionService->construirSnapshotMesa($pedido->mesa, $pedido),
                ],
            ]
        );
    }

    public function handleComandaCompletada(ComandaCompletada $event): void
    {
        $comanda = $event->comanda->fresh(['pedido.mesa']);
        $pedido = $comanda?->pedido;
        if (! $comanda || ! $pedido) {
            return;
        }

        $origen = $this->formatearOrigenPedido($pedido);
        $areaNombre = $comanda->tipo === 'barra' ? __('menu.bar') : __('menu.kitchen');

        $this->notificacionService->registrarIdempotente(
            "comanda_completa:comanda:{$comanda->id}",
            [
                'tipo' => NotificacionCaja::TIPO_COMANDA_COMPLETA,
                'canal' => NotificacionCaja::CANAL_CAJA,
                'prioridad' => 'baja',
                'pedido_id' => $pedido->id,
                'mesa_id' => $pedido->mesa_id,
                'comanda_id' => $comanda->id,
                'emisor_id' => Auth::id(),
                'titulo' => __('caja.notif_command_completed_title', [
                    'number' => $comanda->numero_comanda,
                    'origin' => $origen,
                ]),
                'mensaje' => __('caja.notif_command_completed_msg', [
                    'area' => $areaNombre,
                    'number' => $comanda->numero_comanda,
                ]),
                'mostrar_alerta' => false,
                'payload' => [
                    'accion' => 'comanda_completa',
                    'tipo_comanda' => $comanda->tipo,
                    'comanda_id' => $comanda->id,
                    'numero_comanda' => $comanda->numero_comanda,
                    'pedido' => $this->notificacionService->construirSnapshotPedido($pedido),
                    'mesa' => $this->notificacionService->construirSnapshotMesa($pedido->mesa, $pedido),
                ],
            ]
        );
    }

    public function handleCajaAbierta(CajaAbierta $event): void
    {
        $turno = $event->turnoCaja;

        $this->notificacionService->registrarIdempotente(
            "caja_abierta:turno:{$turno->id}",
            [
                'tipo' => NotificacionCaja::TIPO_CAJA_ABIERTA,
                'canal' => NotificacionCaja::CANAL_CAJA,
                'prioridad' => 'normal',
                'turno_caja_id' => $turno->id,
                'emisor_id' => $turno->cajero_id ?? Auth::id(),
                'titulo' => __('caja.notif_cash_opened_title'),
                'mensaje' => __('caja.notif_cash_opened_msg', [
                    'id' => $turno->id,
                    'amount' => number_format((float) $turno->monto_apertura, 2),
                ]),
                'mostrar_alerta' => false,
                'payload' => [
                    'accion' => 'caja_abierta',
                    'turno_caja_id' => $turno->id,
                    'hay_caja_abierta' => true,
                ],
            ]
        );
    }

    public function handleCajaCerrada(CajaCerrada $event): void
    {
        $turno = $event->turnoCaja;

        $this->notificacionService->registrarIdempotente(
            "caja_cerrada:turno:{$turno->id}",
            [
                'tipo' => NotificacionCaja::TIPO_CAJA_CERRADA,
                'canal' => NotificacionCaja::CANAL_CAJA,
                'prioridad' => 'normal',
                'turno_caja_id' => $turno->id,
                'emisor_id' => $turno->cajero_id ?? Auth::id(),
                'titulo' => __('caja.notif_cash_closed_title'),
                'mensaje' => __('caja.notif_cash_closed_msg', ['id' => $turno->id]),
                'mostrar_alerta' => false,
                'payload' => [
                    'accion' => 'caja_cerrada',
                    'turno_caja_id' => $turno->id,
                    'hay_caja_abierta' => false,
                ],
            ]
        );
    }

    private function formatearOrigenPedido(Pedido $pedido): string
    {
        return $pedido->mesa
            ? __('common.table') . " {$pedido->mesa->numero}"
            : __('common.takeout');
    }
}
