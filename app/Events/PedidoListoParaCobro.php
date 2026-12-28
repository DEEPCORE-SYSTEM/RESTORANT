<?php

namespace App\Events;

use App\Models\Pedido;
use Illuminate\Foundation\Events\Dispatchable;
use Illuminate\Queue\SerializesModels;

class PedidoListoParaCobro
{
    use Dispatchable, SerializesModels;

    public readonly string $eventKey;

    public function __construct(
        public Pedido $pedido,
        public ?int $emisorId = null,
        ?string $eventKey = null
    ) {
        $version = $pedido->completado_at?->format('YmdHis') ?? $pedido->updated_at?->format('YmdHis') ?? '0';
        $this->eventKey = $eventKey ?? "pedido_listo:pedido:{$pedido->id}:{$version}";
    }
}
