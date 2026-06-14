<?php

namespace App\Events;

use App\Models\Comanda;
use Illuminate\Foundation\Events\Dispatchable;
use Illuminate\Queue\SerializesModels;

class ComandaCompletada
{
    use Dispatchable, SerializesModels;

    public function __construct(
        public Comanda $comanda
    ) {}
}

