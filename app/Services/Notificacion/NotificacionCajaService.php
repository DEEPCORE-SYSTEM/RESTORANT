<?php

namespace App\Services\Notificacion;

use App\Events\NotificacionCajaBroadcasted;
use App\Models\Configuracion;
use App\Models\Mesa;
use App\Models\NotificacionCaja;
use App\Models\Pedido;
use App\Models\TurnoCaja;
use App\Models\User;
use Illuminate\Database\QueryException;
use Illuminate\Database\UniqueConstraintViolationException;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\Log;

class NotificacionCajaService
{
    /**
     * Registra una notificación de forma estrictamente idempotente usando event_key UNIQUE.
     * Solo emite el evento de broadcasting si la notificación fue recién creada.
     *
     * @return array{notificacion: NotificacionCaja, creada: bool}
     */
    public function registrarIdempotente(string $eventKey, array $atributos): array
    {
        $turnoCajaId = $atributos['turno_caja_id']
            ?? TurnoCaja::getTurnoAbierto()?->id
            ?? TurnoCaja::getCualquierCajaAbierta()?->id;

        $datos = array_merge([
            'canal' => NotificacionCaja::CANAL_CAJA,
            'prioridad' => 'normal',
            'mostrar_alerta' => true,
            'turno_caja_id' => $turnoCajaId,
        ], $atributos, [
            'event_key' => mb_substr($eventKey, 0, 191),
        ]);

        $existente = NotificacionCaja::where('event_key', $datos['event_key'])->first();
        if ($existente) {
            return [
                'notificacion' => $existente,
                'creada' => false,
            ];
        }

        try {
            $notificacion = NotificacionCaja::create($datos);
            $creada = true;
        } catch (UniqueConstraintViolationException) {
            $notificacion = NotificacionCaja::where('event_key', $datos['event_key'])->firstOrFail();
            $creada = false;
        } catch (QueryException $e) {
            $sqlState = (string) ($e->errorInfo[0] ?? '');
            $driverCode = (int) ($e->errorInfo[1] ?? 0);
            if ($sqlState === '23000' || $sqlState === '23505' || $driverCode === 1062 || $driverCode === 19) {
                $existente = NotificacionCaja::where('event_key', $datos['event_key'])->first();
                if ($existente) {
                    $notificacion = $existente;
                    $creada = false;
                } else {
                    throw $e;
                }
            } else {
                throw $e;
            }
        }

        if ($creada) {
            $this->propagarBroadcastSeguro($notificacion);
        }

        return [
            'notificacion' => $notificacion,
            'creada' => $creada,
        ];
    }

    /**
     * Propaga la notificación por el broadcaster configurado (Reverb/Pusher/Log/Null)
     * sin permitir que un fallo del broker externo interrumpa la operación del mesero.
     */
    private function propagarBroadcastSeguro(NotificacionCaja $notificacion): void
    {
        try {
            NotificacionCajaBroadcasted::dispatch($notificacion);
        } catch (\Throwable $e) {
            Log::warning('Fallo al propagar notificación por broadcast externo; persistida en outbox para SSE/polling.', [
                'notificacion_id' => $notificacion->id,
                'event_key' => $notificacion->event_key,
                'error' => $e->getMessage(),
            ]);
        }
    }

    /**
     * Construye el snapshot consistente de una mesa y su pedido activo para actualizar
     * la vista del cajero sin peticiones N+1 adicionales.
     */
    public function construirSnapshotMesa(?Mesa $mesa, ?Pedido $pedidoReferencia = null): ?array
    {
        if (! $mesa) {
            return null;
        }

        $mesa->refresh();
        $mesa->load(['pedidoActivo' => function ($query) {
            $query->with(['usuario', 'comandas', 'detalles.producto', 'detalles.detallesComanda'])
                ->withCount('detalles');
        }]);

        $pedidoActivo = $mesa->pedidoActivo;

        if (! $pedidoActivo && $mesa->estado !== 'libre') {
            $mesa->update(['estado' => 'libre']);
            $mesa->refresh();
        }

        $pedidoData = null;
        if ($pedidoActivo) {
            $detallesCount = (int) ($pedidoActivo->detalles_count ?? $pedidoActivo->detalles->count());
            $pedidoData = [
                'id' => $pedidoActivo->id,
                'estado' => $pedidoActivo->estado,
                'estado_formateado' => $pedidoActivo->estado_formateado,
                'badge_class' => $pedidoActivo->badge_class,
                'subtotal' => round((float) $pedidoActivo->subtotal, 2),
                'impuesto' => round((float) $pedidoActivo->impuesto, 2),
                'descuento' => round((float) $pedidoActivo->descuento, 2),
                'total' => round((float) $pedidoActivo->total, 2),
                'detalles_count' => $detallesCount,
                'tiene_detalles' => $detallesCount > 0,
                'puede_pagar' => in_array($pedidoActivo->estado, ['pendiente_pago', 'parcialmente_pagado'], true),
                'mesero_id' => $pedidoActivo->user_id,
                'mesero_nombre' => $pedidoActivo->usuario?->name,
                'comandas_count' => $pedidoActivo->comandas->count(),
                'comandas_pendientes' => $pedidoActivo->comandas->where('estado', '!=', 'completa')->count(),
                'enviado_a_cocina_at' => $pedidoActivo->enviado_a_cocina_at?->toISOString(),
                'detalles' => $this->formatearDetallesSnapshot($pedidoActivo),
            ];
        }

        return [
            'id' => $mesa->id,
            'numero' => $mesa->numero,
            'ubicacion' => $mesa->ubicacion,
            'capacidad' => $mesa->capacidad,
            'estado' => $mesa->estado,
            'estado_formateado' => $mesa->estado_formateado,
            'badge_class' => $mesa->badge_class,
            'pedido_activo' => $pedidoData,
        ];
    }

    /**
     * Construye el snapshot del pedido (soporta tanto mesas como pedidos para llevar).
     */
    public function construirSnapshotPedido(Pedido $pedido): array
    {
        $pedido->loadMissing(['mesa', 'usuario', 'comandas', 'detalles.producto', 'detalles.detallesComanda']);
        $detallesFormateados = $this->formatearDetallesSnapshot($pedido);

        return [
            'id' => $pedido->id,
            'mesa_id' => $pedido->mesa_id,
            'mesa_numero' => $pedido->mesa?->numero,
            'es_para_llevar' => $pedido->mesa_id === null,
            'estado' => $pedido->estado,
            'estado_formateado' => $pedido->estado_formateado,
            'badge_class' => $pedido->badge_class,
            'subtotal' => round((float) $pedido->subtotal, 2),
            'impuesto' => round((float) $pedido->impuesto, 2),
            'descuento' => round((float) $pedido->descuento, 2),
            'total' => round((float) $pedido->total, 2),
            'detalles_count' => count($detallesFormateados),
            'puede_pagar' => in_array($pedido->estado, ['pendiente_pago', 'parcialmente_pagado'], true),
            'mesero_id' => $pedido->user_id,
            'mesero_nombre' => $pedido->usuario?->name ?? 'Sistema',
            'enviado_a_cocina_at' => $pedido->enviado_a_cocina_at?->toISOString(),
            'resumen_items' => array_slice($detallesFormateados, 0, 8),
            'detalles' => $detallesFormateados,
        ];
    }

    /**
     * Formatea el desglose de productos de un pedido para sincronización en vivo.
     *
     * @return array<int, array<string, mixed>>
     */
    public function formatearDetallesSnapshot(Pedido $pedido): array
    {
        $pedido->loadMissing(['detalles.producto', 'detalles.detallesComanda']);

        return $pedido->detalles->map(function ($detalle): array {
            $enviado = $detalle->detallesComanda->isNotEmpty();
            $estadoProduccion = $detalle->estado ?: ($enviado ? 'pendiente' : 'sin_enviar');

            return [
                'id' => $detalle->id,
                'producto_id' => $detalle->producto_id,
                'nombre' => $detalle->producto?->nombre ?? 'Producto',
                'cantidad' => (float) $detalle->cantidad,
                'precio_unitario' => round((float) $detalle->precio_unitario, 2),
                'subtotal' => round((float) $detalle->subtotal, 2),
                'descuento' => round((float) ($detalle->descuento ?? 0), 2),
                'subtotal_neto' => round(max(0, (float) $detalle->subtotal - (float) ($detalle->descuento ?? 0)), 2),
                'estado' => $estadoProduccion,
                'enviado' => $enviado,
                'observaciones' => $detalle->observaciones,
            ];
        })->values()->all();
    }

    /**
     * Obtiene eventos posteriores a un cursor estrictamente monotónico (id > $lastEventId).
     */
    public function obtenerDesdeCursor(int $lastEventId, int $limit = 50, ?int $turnoCajaId = null): Collection
    {
        $query = NotificacionCaja::paraCanal(NotificacionCaja::CANAL_CAJA)
            ->where('id', '>', $lastEventId)
            ->orderBy('id', 'asc')
            ->limit($limit);

        if ($turnoCajaId !== null) {
            $query->where(function ($q) use ($turnoCajaId) {
                $q->where('turno_caja_id', $turnoCajaId)
                    ->orWhereNull('turno_caja_id');
            });
        }

        return $query->get();
    }

    /**
     * Obtiene el estado inicial para el panel de notificaciones de caja.
     */
    public function obtenerResumenCaja(int $limit = 25, ?int $turnoCajaId = null): array
    {
        $baseQuery = NotificacionCaja::paraCanal(NotificacionCaja::CANAL_CAJA);

        // El stream usa el canal completo. Solo la bandeja y su contador se filtran por turno.
        $ultimoId = (int) ((clone $baseQuery)->max('id') ?? 0);

        if ($turnoCajaId !== null) {
            $baseQuery->where(function ($q) use ($turnoCajaId) {
                $q->where('turno_caja_id', $turnoCajaId)
                    ->orWhereNull('turno_caja_id');
            });
        }

        $alertas = (clone $baseQuery)
            ->where('mostrar_alerta', true)
            ->orderByDesc('id')
            ->limit($limit)
            ->get()
            ->map(fn (NotificacionCaja $n) => $n->toBroadcastPayload())
            ->values()
            ->all();

        $noLeidas = (clone $baseQuery)
            ->noLeidas()
            ->count();

        return [
            'last_event_id' => $ultimoId,
            'no_leidas' => $noLeidas,
            'notificaciones' => $alertas,
            'config' => $this->obtenerConfiguracionNotificaciones(),
        ];
    }

    public function obtenerConfiguracionNotificaciones(): array
    {
        return [
            'notificar_nuevo_pedido' => filter_var(
                Configuracion::obtener('notificar_nuevo_pedido', true),
                FILTER_VALIDATE_BOOLEAN
            ),
            'notificar_pedido_listo' => filter_var(
                Configuracion::obtener('notificar_pedido_listo', true),
                FILTER_VALIDATE_BOOLEAN
            ),
            'sonido_notificacion' => filter_var(
                Configuracion::obtener('sonido_notificacion', true),
                FILTER_VALIDATE_BOOLEAN
            ),
        ];
    }

    public function marcarLeida(NotificacionCaja $notificacion, User $usuario): NotificacionCaja
    {
        if ($notificacion->leida_at === null) {
            $notificacion->update([
                'leida_at' => now(),
                'leida_por' => $usuario->id,
            ]);
        }

        return $notificacion->fresh();
    }

    public function marcarTodasLeidas(User $usuario, ?int $turnoCajaId = null): int
    {
        $query = NotificacionCaja::paraCanal(NotificacionCaja::CANAL_CAJA)
            ->noLeidas();

        if ($turnoCajaId !== null) {
            $query->where(function ($q) use ($turnoCajaId) {
                $q->where('turno_caja_id', $turnoCajaId)
                    ->orWhereNull('turno_caja_id');
            });
        }

        return $query->update([
            'leida_at' => now(),
            'leida_por' => $usuario->id,
            'updated_at' => now(),
        ]);
    }

    public function obtenerSnapshotTodasLasMesas(): array
    {
        $mesas = Mesa::with(['pedidoActivo' => function ($query) {
            $query->with(['usuario', 'comandas', 'detalles.producto', 'detalles.detallesComanda'])
                ->withCount('detalles');
        }])
            ->where('activa', true)
            ->orderBy('numero', 'asc')
            ->get();

        return $mesas->map(function (Mesa $mesa) {
            $pedidoActivo = $mesa->pedidoActivo;
            $pedidoData = null;

            if ($pedidoActivo) {
                $detallesCount = (int) ($pedidoActivo->detalles_count ?? 0);
                $pedidoData = [
                    'id' => $pedidoActivo->id,
                    'estado' => $pedidoActivo->estado,
                    'estado_formateado' => $pedidoActivo->estado_formateado,
                    'badge_class' => $pedidoActivo->badge_class,
                    'subtotal' => round((float) $pedidoActivo->subtotal, 2),
                    'impuesto' => round((float) $pedidoActivo->impuesto, 2),
                    'descuento' => round((float) $pedidoActivo->descuento, 2),
                    'total' => round((float) $pedidoActivo->total, 2),
                    'detalles_count' => $detallesCount,
                    'tiene_detalles' => $detallesCount > 0,
                    'puede_pagar' => in_array($pedidoActivo->estado, ['pendiente_pago', 'parcialmente_pagado'], true),
                    'mesero_id' => $pedidoActivo->user_id,
                    'mesero_nombre' => $pedidoActivo->usuario?->name,
                    'comandas_count' => $pedidoActivo->comandas->count(),
                    'comandas_pendientes' => $pedidoActivo->comandas->where('estado', '!=', 'completa')->count(),
                    'enviado_a_cocina_at' => $pedidoActivo->enviado_a_cocina_at?->toISOString(),
                    'detalles' => $this->formatearDetallesSnapshot($pedidoActivo),
                ];
            }

            return [
                'id' => $mesa->id,
                'numero' => $mesa->numero,
                'ubicacion' => $mesa->ubicacion,
                'capacidad' => $mesa->capacidad,
                'estado' => $mesa->estado,
                'estado_formateado' => $mesa->estado_formateado,
                'badge_class' => $mesa->badge_class,
                'pedido_activo' => $pedidoData,
            ];
        })->values()->all();
    }

    /**
     * Devuelve eventos desde un cursor filtrados por los permisos del usuario autenticado
     * para sincronización en vivo de todos los módulos del sistema.
     */
    public function obtenerEventosParaUsuario(User $usuario, int $lastEventId, int $limit = 50): Collection
    {
        $tiposPermitidos = $this->resolverTiposPermitidosParaUsuario($usuario);
        if (empty($tiposPermitidos)) {
            return collect();
        }

        $eventos = NotificacionCaja::paraCanal(NotificacionCaja::CANAL_CAJA)
            ->where('id', '>', $lastEventId)
            ->whereIn('tipo', $tiposPermitidos)
            ->orderBy('id', 'asc')
            ->limit($limit)
            ->get();

        // Si el usuario SOLO tiene acceso a cocina o barra (sin caja/mesas), filtrar por su área
        $puedeVerTodo = $usuario->can('ver caja')
            || $usuario->can('procesar pagos')
            || $usuario->can('ver mesas')
            || $usuario->can('ver mesas admin')
            || $usuario->can('ver dashboard');

        if ($puedeVerTodo) {
            return $eventos;
        }

        $puedeCocina = $usuario->can('ver cocina');
        $puedeBarra = $usuario->can('ver barra');

        return $eventos->filter(function (NotificacionCaja $n) use ($puedeCocina, $puedeBarra): bool {
            if ($n->tipo === NotificacionCaja::TIPO_PEDIDO_CANCELADO) {
                return true;
            }

            $payload = is_array($n->payload) ? $n->payload : [];
            $tipoComanda = $payload['tipo_comanda'] ?? null;

            if ($tipoComanda !== null) {
                return ($tipoComanda === 'cocina' && $puedeCocina)
                    || ($tipoComanda === 'barra' && $puedeBarra);
            }

            if ($n->tipo === NotificacionCaja::TIPO_COMANDA_GENERADA) {
                $tipos = array_column($payload['comandas'] ?? [], 'tipo');

                return ($puedeCocina && in_array('cocina', $tipos, true))
                    || ($puedeBarra && in_array('barra', $tipos, true));
            }

            return true;
        })->values();
    }

    /**
     * @return array<int, string>
     */
    public function resolverTiposPermitidosParaUsuario(User $usuario): array
    {
        $tipos = [];

        if ($usuario->can('ver caja') || $usuario->can('procesar pagos')) {
            $tipos = array_merge($tipos, [
                NotificacionCaja::TIPO_COMANDA_GENERADA,
                NotificacionCaja::TIPO_CUENTA_SOLICITADA,
                NotificacionCaja::TIPO_PEDIDO_LISTO,
                NotificacionCaja::TIPO_PEDIDO_ACTUALIZADO,
                NotificacionCaja::TIPO_PEDIDO_CANCELADO,
                NotificacionCaja::TIPO_PAGO_PARCIAL,
                NotificacionCaja::TIPO_PAGO_COMPLETADO,
                NotificacionCaja::TIPO_DETALLE_PREPARANDO,
                NotificacionCaja::TIPO_DETALLE_LISTO,
                NotificacionCaja::TIPO_COMANDA_COMPLETA,
                NotificacionCaja::TIPO_CAJA_ABIERTA,
                NotificacionCaja::TIPO_CAJA_CERRADA,
                NotificacionCaja::TIPO_GASTO_ACTUALIZADO,
            ]);
        }

        if ($usuario->can('ver mesas') || $usuario->can('ver mesas admin') || $usuario->can('editar pedidos')) {
            $tipos = array_merge($tipos, [
                NotificacionCaja::TIPO_COMANDA_GENERADA,
                NotificacionCaja::TIPO_CUENTA_SOLICITADA,
                NotificacionCaja::TIPO_PEDIDO_LISTO,
                NotificacionCaja::TIPO_PEDIDO_ACTUALIZADO,
                NotificacionCaja::TIPO_PEDIDO_CANCELADO,
                NotificacionCaja::TIPO_PAGO_PARCIAL,
                NotificacionCaja::TIPO_PAGO_COMPLETADO,
                NotificacionCaja::TIPO_DETALLE_PREPARANDO,
                NotificacionCaja::TIPO_DETALLE_LISTO,
                NotificacionCaja::TIPO_COMANDA_COMPLETA,
                NotificacionCaja::TIPO_CAJA_ABIERTA,
                NotificacionCaja::TIPO_CAJA_CERRADA,
            ]);
        }

        if ($usuario->can('ver cocina') || $usuario->can('ver barra')) {
            $tipos = array_merge($tipos, [
                NotificacionCaja::TIPO_COMANDA_GENERADA,
                NotificacionCaja::TIPO_DETALLE_PREPARANDO,
                NotificacionCaja::TIPO_DETALLE_LISTO,
                NotificacionCaja::TIPO_COMANDA_COMPLETA,
                NotificacionCaja::TIPO_PEDIDO_CANCELADO,
            ]);
        }

        if ($usuario->can('ver dashboard')) {
            $tipos = array_merge($tipos, [
                NotificacionCaja::TIPO_COMANDA_GENERADA,
                NotificacionCaja::TIPO_PAGO_PARCIAL,
                NotificacionCaja::TIPO_PAGO_COMPLETADO,
                NotificacionCaja::TIPO_PEDIDO_CANCELADO,
                NotificacionCaja::TIPO_CAJA_ABIERTA,
                NotificacionCaja::TIPO_CAJA_CERRADA,
                NotificacionCaja::TIPO_GASTO_ACTUALIZADO,
            ]);
        }

        return array_values(array_unique($tipos));
    }
}
