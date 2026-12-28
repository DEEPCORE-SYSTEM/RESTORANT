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
            $query->with(['usuario', 'comandas'])
                ->withCount('detalles');
        }]);

        $pedidoActivo = $mesa->pedidoActivo;

        if (! $pedidoActivo && $mesa->estado !== 'libre') {
            $mesa->update(['estado' => 'libre']);
            $mesa->refresh();
        }

        $pedidoData = null;
        if ($pedidoActivo) {
            $detallesCount = (int) ($pedidoActivo->detalles_count ?? $pedidoActivo->detalles()->count());
            $pedidoData = [
                'id' => $pedidoActivo->id,
                'estado' => $pedidoActivo->estado,
                'estado_formateado' => $pedidoActivo->estado_formateado,
                'badge_class' => $pedidoActivo->badge_class,
                'total' => round((float) $pedidoActivo->total, 2),
                'detalles_count' => $detallesCount,
                'tiene_detalles' => $detallesCount > 0,
                'puede_pagar' => in_array($pedidoActivo->estado, ['pendiente_pago', 'parcialmente_pagado'], true),
                'mesero_id' => $pedidoActivo->user_id,
                'mesero_nombre' => $pedidoActivo->usuario?->name,
                'comandas_count' => $pedidoActivo->comandas->count(),
                'comandas_pendientes' => $pedidoActivo->comandas->where('estado', '!=', 'completa')->count(),
                'enviado_a_cocina_at' => $pedidoActivo->enviado_a_cocina_at?->toISOString(),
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
        $pedido->loadMissing(['mesa', 'usuario', 'comandas', 'detalles.producto']);
        $detallesCount = $pedido->detalles->count();

        return [
            'id' => $pedido->id,
            'mesa_id' => $pedido->mesa_id,
            'mesa_numero' => $pedido->mesa?->numero,
            'es_para_llevar' => $pedido->mesa_id === null,
            'estado' => $pedido->estado,
            'estado_formateado' => $pedido->estado_formateado,
            'badge_class' => $pedido->badge_class,
            'total' => round((float) $pedido->total, 2),
            'detalles_count' => $detallesCount,
            'puede_pagar' => in_array($pedido->estado, ['pendiente_pago', 'parcialmente_pagado'], true),
            'mesero_id' => $pedido->user_id,
            'mesero_nombre' => $pedido->usuario?->name ?? 'Sistema',
            'enviado_a_cocina_at' => $pedido->enviado_a_cocina_at?->toISOString(),
            'resumen_items' => $pedido->detalles->take(5)->map(fn ($d) => [
                'nombre' => $d->producto?->nombre ?? 'Producto',
                'cantidad' => (float) $d->cantidad,
                'estado' => $d->estado,
            ])->values()->all(),
        ];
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

        if ($turnoCajaId !== null) {
            $baseQuery->where(function ($q) use ($turnoCajaId) {
                $q->where('turno_caja_id', $turnoCajaId)
                    ->orWhereNull('turno_caja_id');
            });
        }

        $ultimoId = (int) ((clone $baseQuery)->max('id') ?? 0);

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
            $query->with(['usuario', 'comandas'])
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
                    'total' => round((float) $pedidoActivo->total, 2),
                    'detalles_count' => $detallesCount,
                    'tiene_detalles' => $detallesCount > 0,
                    'puede_pagar' => in_array($pedidoActivo->estado, ['pendiente_pago', 'parcialmente_pagado'], true),
                    'mesero_id' => $pedidoActivo->user_id,
                    'mesero_nombre' => $pedidoActivo->usuario?->name,
                    'comandas_count' => $pedidoActivo->comandas->count(),
                    'comandas_pendientes' => $pedidoActivo->comandas->where('estado', '!=', 'completa')->count(),
                    'enviado_a_cocina_at' => $pedidoActivo->enviado_a_cocina_at?->toISOString(),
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
}
