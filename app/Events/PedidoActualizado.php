<?php

namespace App\Events;

use App\Models\Pedido;
use Illuminate\Foundation\Events\Dispatchable;
use Illuminate\Queue\SerializesModels;

class PedidoActualizado
{
    use Dispatchable, SerializesModels;

    public function __construct(
        public Pedido $pedido,
        public string $accion,
        public $datoAdicional = null
    ) {}
}

