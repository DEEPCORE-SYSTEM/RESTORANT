<?php

namespace App\Policies;

use App\Models\Pedido;
use App\Models\User;

class PedidoPolicy
{
    public function viewPayment(User $user, Pedido $pedido): bool
    {
        return $user->can('procesar pagos')
            || $user->isCajero()
            || $user->isSupervisor()
            || $user->isAdministrador();
    }

    public function processPayment(User $user, Pedido $pedido): bool
    {
        if (!($user->can('procesar pagos') || $user->isCajero() || $user->isSupervisor() || $user->isAdministrador())) {
            return false;
        }

        if ($pedido->estado === 'pagado') {
            return false;
        }

        return true;
    }

    public function applyDiscount(User $user, Pedido $pedido): bool
    {
        return $user->can('aplicar descuentos')
            || $user->isSupervisor()
            || $user->isAdministrador();
    }

    public function correctPaidOrder(User $user, Pedido $pedido): bool
    {
        return $user->can('corregir pedidos pagados')
            || $user->isSupervisor()
            || $user->isAdministrador();
    }

    public function view(User $user, Pedido $pedido): bool
    {
        return $user->can('ver caja')
            || $user->isCajero()
            || $user->isSupervisor()
            || $user->isAdministrador();
    }
}

