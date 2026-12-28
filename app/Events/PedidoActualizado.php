<?php

namespace App\Events;

use App\Models\Pedido;
use Illuminate\Foundation\Events\Dispatchable;
use Illuminate\Queue\SerializesModels;
use Illuminate\Support\Str;

class PedidoActualizado
{
    use Dispatchable, SerializesModels;

    public readonly string $eventKey;

    public function __construct(
        public Pedido $pedido,
        public string $accion,
        public mixed $datoAdicional = null,
        public ?int $emisorId = null,
        ?string $eventKey = null
    ) {
        $this->eventKey = $eventKey ?? sprintf(
            'pedido_actualizado:%s:pedido:%d:%s',
            $accion,
            $pedido->id,
            Str::uuid()->toString()
        );
    }
}
