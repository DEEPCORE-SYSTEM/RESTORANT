<?php

namespace App\Events;

use App\Models\Pedido;
use Illuminate\Foundation\Events\Dispatchable;
use Illuminate\Queue\SerializesModels;

class CuentaSolicitada
{
    use Dispatchable, SerializesModels;

    public readonly string $eventKey;

    public function __construct(
        public Pedido $pedido,
        public ?int $emisorId = null,
        ?string $eventKey = null
    ) {
        $version = $pedido->updated_at?->format('YmdHisu') ?? '0';
        $this->eventKey = $eventKey ?? "cuenta_solicitada:pedido:{$pedido->id}:{$version}";
    }
}
