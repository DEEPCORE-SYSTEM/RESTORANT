<?php

namespace App\Events;

use App\Models\NotificacionCaja;
use Illuminate\Broadcasting\InteractsWithSockets;
use Illuminate\Broadcasting\PrivateChannel;
use Illuminate\Contracts\Broadcasting\ShouldBroadcastNow;
use Illuminate\Foundation\Events\Dispatchable;
use Illuminate\Queue\SerializesModels;

class NotificacionCajaBroadcasted implements ShouldBroadcastNow
{
    use Dispatchable, InteractsWithSockets, SerializesModels;

    public function __construct(
        public NotificacionCaja $notificacion
    ) {}

    /**
     * @return array<int, \Illuminate\Broadcasting\Channel>
     */
    public function broadcastOn(): array
    {
        $channels = [
            new PrivateChannel('caja.notificaciones'),
        ];

        if ($this->notificacion->mesa_id !== null) {
            $channels[] = new PrivateChannel('mesas.actualizaciones');
        }

        if ($this->notificacion->tipo === NotificacionCaja::TIPO_COMANDA_GENERADA) {
            $comandas = $this->notificacion->payload['comandas'] ?? [];
            $tipos = array_unique(array_column($comandas, 'tipo'));

            if (in_array('cocina', $tipos, true)) {
                $channels[] = new PrivateChannel('cocina.comandas');
            }
            if (in_array('barra', $tipos, true)) {
                $channels[] = new PrivateChannel('barra.comandas');
            }
        }

        return $channels;
    }

    public function broadcastAs(): string
    {
        return 'caja.notificacion';
    }

    public function broadcastWith(): array
    {
        return $this->notificacion->toBroadcastPayload();
    }
}
