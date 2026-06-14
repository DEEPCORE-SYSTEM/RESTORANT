<?php

namespace App\Listeners;

use App\Events\ComandaCompletada;
use App\Services\AuditoriaService;

class RegistrarAuditoriaComandaCompletadaListener
{
    public function handle(ComandaCompletada $event): void
    {
        $comanda = $event->comanda;
        $sufijo = $comanda->tipo === 'barra' ? '_barra' : '';
        
        AuditoriaService::registrar(
            "comanda_completa{$sufijo}",
            'comandas',
            $comanda->id,
            "Comanda {$comanda->tipo} #{$comanda->numero_comanda} completada"
        );
    }
}
