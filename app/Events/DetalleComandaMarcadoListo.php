<?php

namespace App\Events;

use App\Models\DetalleComanda;
use Illuminate\Foundation\Events\Dispatchable;
use Illuminate\Queue\SerializesModels;

class DetalleComandaMarcadoListo
{
    use Dispatchable, SerializesModels;

    public function __construct(
        public DetalleComanda $detalleComanda,
        public string $tipoComanda
    ) {}
}

