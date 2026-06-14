<?php

namespace App\Services;

use App\Models\Pedido;
use App\Models\Configuracion;

class TicketService
{
    
    public function generarTicketPago(Pedido $pedido): string
    {
        $configuracion = $this->obtenerConfiguracion();
        
        return view('caja.ticket', array_merge(
            ['pedido' => $pedido],
            $configuracion
        ))->render();
    }

    
    public function generarTicketCuentaSeparada(
        Pedido $pedido,
        $detallesCuenta,
        $pagosCuenta,
        $facturaCuenta,
        $clienteCuenta,
        float $montoCuenta,
        float $subtotalCuenta,
        float $impuestoProporcional,
        float $descuentoProporcional,
        string $tipoDocumento
    ): string {
        $configuracion = $this->obtenerConfiguracion();
        
        return view('facturas.cuenta-separada', array_merge([
            'pedido' => $pedido,
            'detallesCuenta' => $detallesCuenta,
            'pagosCuenta' => $pagosCuenta,
            'facturaCuenta' => $facturaCuenta,
            'clienteCuenta' => $clienteCuenta,
            'montoCuenta' => $montoCuenta,
            'subtotalCuenta' => $subtotalCuenta,
            'impuestoProporcional' => $impuestoProporcional,
            'descuentoProporcional' => $descuentoProporcional,
            'tipoDocumento' => $tipoDocumento,
        ], $configuracion))->render();
    }

    
    protected function obtenerConfiguracion(): array
    {
        return [
            'nombreEmpresa' => Configuracion::obtener('nombre_empresa', 'Moca Moza'),
            'ruc' => Configuracion::obtener('ruc', ''),
            'direccion' => Configuracion::obtener('direccion', ''),
            'telefono' => Configuracion::obtener('telefono', ''),
            'mostrarLogo' => Configuracion::obtener('mostrar_logo_ticket', true),
            'logo' => Configuracion::obtener('logo', ''),
            'tamañoTicket' => Configuracion::obtener('tamaño_ticket', '80mm'),
            'esTicket58mm' => Configuracion::obtener('tamaño_ticket', '80mm') === '58mm',
            'porcentajeImpuesto' => Configuracion::obtener('porcentaje_impuesto', 19),
        ];
    }
}

