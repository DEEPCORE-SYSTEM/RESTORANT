<?php

namespace App\Events;

use App\Models\TurnoCaja;
use Illuminate\Foundation\Events\Dispatchable;
use Illuminate\Queue\SerializesModels;

class CajaAbierta
{
    use Dispatchable, SerializesModels;

    public function __construct(
        public TurnoCaja $turnoCaja
    ) {}
}

