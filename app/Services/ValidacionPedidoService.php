<?php

namespace App\Services;

use App\Models\Pedido;

class ValidacionPedidoService
{
    
    public function puedeProcesarPago(Pedido $pedido): array
    {

        $pedido->load(['mesa', 'detalles']);

        $pedido->calcularTotal();
        
        if ($pedido->mesa) {
            return $this->validarPedidoMesa($pedido);
        } else {
            return $this->validarPedidoParaLlevar($pedido);
        }
    }

    
    protected function validarPedidoMesa(Pedido $pedido): array
    {

        if (!$pedido->relationLoaded('detalles')) {
            $pedido->load('detalles');
        }

        $pedido->calcularTotal();
        
        if ($pedido->estado === 'borrador' && !$pedido->enviado_a_cocina_at) {
            $cocinaHabilitada = \App\Models\Configuracion::obtener('cocina_habilitada', true);
            $barraHabilitada = \App\Models\Configuracion::obtener('barra_habilitada', true);
            
            if ($cocinaHabilitada || $barraHabilitada) {
                return [
                    'valido' => false,
                    'error' => 'Debe enviar el pedido a cocina/barra antes de procesar el pago.'
                ];
            }
            
            if ($pedido->detalles->count() === 0 || $pedido->total <= 0) {
                return [
                    'valido' => false,
                    'error' => 'Este pedido no tiene productos para procesar pago.'
                ];
            }
            
            if (!in_array($pedido->estado, ['pendiente_pago', 'parcialmente_pagado'])) {
                $pedido->update(['estado' => 'pendiente_pago']);
            }
        } elseif (!in_array($pedido->estado, ['pendiente_pago', 'parcialmente_pagado'])) {
            return [
                'valido' => false,
                'error' => 'Este pedido no está listo para procesar pago. El mesero debe solicitar la cuenta primero.'
            ];
        }

        return $this->validarProductosListos($pedido);
    }

    
    protected function validarPedidoParaLlevar(Pedido $pedido): array
    {

        if (!$pedido->relationLoaded('detalles')) {
            $pedido->load('detalles');
        }

        $pedido->calcularTotal();
        
        $cocinaHabilitada = \App\Models\Configuracion::obtener('cocina_habilitada', true);
        $barraHabilitada = \App\Models\Configuracion::obtener('barra_habilitada', true);
        
        if (($cocinaHabilitada || $barraHabilitada) && !$pedido->enviado_a_cocina_at) {
            return [
                'valido' => false,
                'error' => 'Debe enviar el pedido a cocina/barra antes de procesar el pago.'
            ];
        }
        
        if ($pedido->estado === 'pagado') {
            return [
                'valido' => false,
                'error' => 'Este pedido ya fue pagado.'
            ];
        }
        
        if ($pedido->detalles->count() === 0 || $pedido->total <= 0) {
            return [
                'valido' => false,
                'error' => 'Este pedido no tiene productos para procesar pago.'
            ];
        }
        
        if (!in_array($pedido->estado, ['pendiente_pago', 'parcialmente_pagado'])) {
            $pedido->update(['estado' => 'pendiente_pago']);
        }

        return $this->validarProductosListos($pedido);
    }

    
    protected function validarProductosListos(Pedido $pedido): array
    {

        if ($pedido->enviado_a_cocina_at) {
            if (!$pedido->relationLoaded('detalles.detallesComanda')) {
                $pedido->load('detalles.detallesComanda');
            }
            
            if (!$pedido->todosLosProductosEstanListos()) {
                $mensajeError = $pedido->obtenerMensajeProductosPendientes();
                return [
                    'valido' => false,
                    'error' => $mensajeError ?? 'No se puede procesar el pago. Hay productos pendientes en cocina/barra.'
                ];
            }
        }

        return ['valido' => true];
    }

    
    public function validarPedidosPendientes(): array
    {
        $pedidosPendientes = Pedido::whereIn('estado', ['borrador', 'en_preparacion', 'lista', 'pendiente_pago', 'parcialmente_pagado'])
            ->whereHas('detalles')
            ->with(['mesa', 'usuario', 'detalles'])
            ->get();
        
        if ($pedidosPendientes->count() > 0) {
            $mensaje = "No se puede cerrar la caja. Hay {$pedidosPendientes->count()} pedido(s) pendiente(s) o sin procesar pago:<br><br>";
            
            foreach ($pedidosPendientes as $pedido) {
                if ($pedido->mesa) {
                    $mensaje .= "• Pedido #{$pedido->id} - Mesa {$pedido->mesa->numero} - Estado: " . ucfirst(str_replace('_', ' ', $pedido->estado)) . "<br>";
                } else {
                    $mensaje .= "• Pedido #{$pedido->id} - Para llevar - Estado: " . ucfirst(str_replace('_', ' ', $pedido->estado)) . "<br>";
                }
            }
            
            $mensaje .= "<br>Por favor, complete todos los pedidos antes de cerrar la caja.";

            return [
                'valido' => false,
                'mensaje' => $mensaje,
                'pedidos' => $pedidosPendientes
            ];
        }

        return ['valido' => true, 'pedidos' => collect()];
    }

    
    public function validarDetallesCompletamentePagados(array $detalleIds, array $estadoDetalles, Pedido $pedido): ?string
    {
        $detallesCompletamentePagados = [];
        foreach ($detalleIds as $detalleId) {
            if (isset($estadoDetalles[$detalleId]) && $estadoDetalles[$detalleId]['completamente_pagado']) {
                $detalle = $pedido->detalles->firstWhere('id', $detalleId);
                $detallesCompletamentePagados[] = $detalle ? $detalle->producto->nombre : "Detalle #{$detalleId}";
            }
        }
        
        if (!empty($detallesCompletamentePagados)) {
            return 'Los siguientes productos ya están completamente pagados: ' . implode(', ', $detallesCompletamentePagados);
        }

        return null;
    }
}

