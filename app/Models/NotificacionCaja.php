<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class NotificacionCaja extends Model
{
    protected $table = 'notificaciones_caja';

    public const TIPO_COMANDA_GENERADA = 'comanda_generada';
    public const TIPO_CUENTA_SOLICITADA = 'cuenta_solicitada';
    public const TIPO_PEDIDO_LISTO = 'pedido_listo';
    public const TIPO_PEDIDO_ACTUALIZADO = 'pedido_actualizado';
    public const TIPO_PEDIDO_CANCELADO = 'pedido_cancelado';
    public const TIPO_PAGO_PARCIAL = 'pago_parcial';
    public const TIPO_PAGO_COMPLETADO = 'pago_completado';
    public const TIPO_DETALLE_PREPARANDO = 'detalle_comanda_preparando';
    public const TIPO_DETALLE_LISTO = 'detalle_comanda_listo';
    public const TIPO_COMANDA_COMPLETA = 'comanda_completa';
    public const TIPO_CAJA_ABIERTA = 'caja_abierta';
    public const TIPO_CAJA_CERRADA = 'caja_cerrada';
    public const TIPO_GASTO_ACTUALIZADO = 'gasto_actualizado';

    public const CANAL_CAJA = 'caja';

    protected $fillable = [
        'event_key',
        'tipo',
        'canal',
        'prioridad',
        'pedido_id',
        'mesa_id',
        'comanda_id',
        'turno_caja_id',
        'emisor_id',
        'titulo',
        'mensaje',
        'payload',
        'mostrar_alerta',
        'leida_at',
        'leida_por',
    ];

    protected function casts(): array
    {
        return [
            'payload' => 'array',
            'mostrar_alerta' => 'boolean',
            'leida_at' => 'datetime',
        ];
    }

    public function pedido(): BelongsTo
    {
        return $this->belongsTo(Pedido::class);
    }

    public function mesa(): BelongsTo
    {
        return $this->belongsTo(Mesa::class);
    }

    public function comanda(): BelongsTo
    {
        return $this->belongsTo(Comanda::class);
    }

    public function turnoCaja(): BelongsTo
    {
        return $this->belongsTo(TurnoCaja::class, 'turno_caja_id');
    }

    public function emisor(): BelongsTo
    {
        return $this->belongsTo(User::class, 'emisor_id');
    }

    public function lector(): BelongsTo
    {
        return $this->belongsTo(User::class, 'leida_por');
    }

    public function scopeNoLeidas(Builder $query): Builder
    {
        return $query->whereNull('leida_at')->where('mostrar_alerta', true);
    }

    public function scopeParaCanal(Builder $query, string $canal = self::CANAL_CAJA): Builder
    {
        return $query->where('canal', $canal);
    }

    public function toBroadcastPayload(): array
    {
        $payload = is_array($this->payload) ? $this->payload : [];

        return [
            'id' => $this->id,
            'event_key' => $this->event_key,
            'tipo' => $this->tipo,
            'canal' => $this->canal,
            'prioridad' => $this->prioridad,
            'pedido_id' => $this->pedido_id,
            'mesa_id' => $this->mesa_id,
            'comanda_id' => $this->comanda_id,
            'turno_caja_id' => $this->turno_caja_id,
            'emisor_id' => $this->emisor_id,
            'titulo' => $this->titulo,
            'mensaje' => $this->mensaje,
            'mostrar_alerta' => (bool) $this->mostrar_alerta,
            'leida' => $this->leida_at !== null,
            'leida_at' => $this->leida_at?->toISOString(),
            'created_at' => $this->created_at?->toISOString(),
            'hora' => $this->created_at?->format('H:i:s'),
            'payload' => $payload,
        ];
    }
}
