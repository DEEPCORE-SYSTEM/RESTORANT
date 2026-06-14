<?php

namespace App\Listeners;

use App\Events\DetalleComandaMarcadoPreparando;
use App\Events\DetalleComandaMarcadoListo;
use App\Services\AuditoriaService;

class RegistrarAuditoriaDetalleComandaListener
{
    public function handleDetalleComandaMarcadoPreparando(DetalleComandaMarcadoPreparando $event): void
    {
        $detalle = $event->detalleComanda;
        $tipoComanda = $event->tipoComanda;
        $sufijo = $tipoComanda === 'barra' ? '_barra' : '';
        
        AuditoriaService::registrar(
            "marcar_preparando{$sufijo}",
            'detalle_comanda',
            $detalle->id,
            "Producto marcado como preparando en comanda {$tipoComanda} #{$detalle->comanda->numero_comanda}"
        );
    }

    public function handleDetalleComandaMarcadoListo(DetalleComandaMarcadoListo $event): void
    {
        $detalle = $event->detalleComanda;
        $tipoComanda = $event->tipoComanda;
        $sufijo = $tipoComanda === 'barra' ? '_barra' : '';
        
        AuditoriaService::registrar(
            "marcar_listo{$sufijo}",
            'detalle_comanda',
            $detalle->id,
            "Producto marcado como listo en comanda {$tipoComanda} #{$detalle->comanda->numero_comanda}"
        );
    }
}
