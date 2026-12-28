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
                    'error' => __('caja.must_send_before_payment')
                ];
            }
            
            if ($pedido->detalles->count() === 0 || $pedido->total <= 0) {
                return [
                    'valido' => false,
                    'error' => __('caja.order_no_products_for_payment')
                ];
            }
            
            if (!in_array($pedido->estado, ['pendiente_pago', 'parcialmente_pagado'])) {
                $pedido->update(['estado' => 'pendiente_pago']);
            }
        } elseif (!in_array($pedido->estado, ['pendiente_pago', 'parcialmente_pagado'])) {
            return [
                'valido' => false,
                'error' => __('caja.order_not_ready_waiter_bill')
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
                'error' => __('caja.must_send_before_payment')
            ];
        }
        
        if ($pedido->estado === 'pagado') {
            return [
                'valido' => false,
                'error' => __('caja.order_already_paid')
            ];
        }
        
        if ($pedido->detalles->count() === 0 || $pedido->total <= 0) {
            return [
                'valido' => false,
                'error' => __('caja.order_no_products_for_payment')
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
                    'error' => $mensajeError ?? __('caja.pending_products_kitchen_bar')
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
            $mensaje = __('caja.cannot_close_cash_pending_orders', ['count' => $pedidosPendientes->count()]) . '<br><br>';
            
            foreach ($pedidosPendientes as $pedido) {
                $origen = $pedido->mesa
                    ? __('common.table') . ' ' . $pedido->mesa->numero
                    : __('common.takeout');
                $mensaje .= '• ' . __('caja.pending_order_line', [
                    'id' => $pedido->id,
                    'origin' => $origen,
                    'status' => $pedido->estado_formateado,
                ]) . '<br>';
            }
            
            $mensaje .= '<br>' . __('caja.complete_all_orders_before_close');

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
                $detallesCompletamentePagados[] = $detalle ? $detalle->producto->nombre : __('caja.detail_number', ['id' => $detalleId]);
            }
        }
        
        if (!empty($detallesCompletamentePagados)) {
            return __('caja.products_already_fully_paid', ['products' => implode(', ', $detallesCompletamentePagados)]);
        }

        return null;
    }
}

