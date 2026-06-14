<?php

namespace App\Services\Cocina;

use App\Models\Comanda;

class CocinaVistaService
{
    
    private const TIPO_COMANDA = 'cocina';

    
    private const ESTADOS_ACTIVOS = ['pendiente', 'en_preparacion'];

    
    private const LIMITE_HISTORIAL = 50;

    
    public function obtenerComandasActivas()
    {
        return Comanda::with(['pedido.mesa', 'pedido.usuario', 'detalles.detallePedido.producto'])
            ->withCount('detalles')
            ->where('tipo', self::TIPO_COMANDA)
            ->whereIn('estado', self::ESTADOS_ACTIVOS)
            ->orderBy('enviada_at', 'asc')
            ->get();
    }

    
    public function obtenerHistorial()
    {
        return Comanda::with(['pedido.mesa', 'pedido.usuario', 'detalles.detallePedido.producto'])
            ->withCount('detalles')
            ->where('tipo', self::TIPO_COMANDA)
            ->where('estado', 'completa')
            ->orderBy('completada_at', 'desc')
            ->limit(self::LIMITE_HISTORIAL)
            ->get();
    }

    
    public function prepararDatosIndex(): array
    {
        return [
            'comandas' => $this->obtenerComandasActivas(),
            'historial' => $this->obtenerHistorial(),
        ];
    }
}

