<?php

namespace App\Events;

use App\Models\Pedido;
use Illuminate\Foundation\Events\Dispatchable;
use Illuminate\Queue\SerializesModels;

class PagoParcial
{
    use Dispatchable, SerializesModels;

    public function __construct(
        public Pedido $pedido,
        public array $pagos
    ) {}
}

