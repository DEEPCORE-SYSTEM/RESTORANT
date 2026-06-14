<?php

namespace App\Policies;

use App\Models\Pedido;
use App\Models\User;

class PedidoPolicy
{
    
    public function viewPayment(User $user, Pedido $pedido): bool
    {

        return $user->isCajero() || $user->isSupervisor() || $user->isAdministrador();
    }

    
    public function processPayment(User $user, Pedido $pedido): bool
    {

        return $user->isCajero() || $user->isSupervisor() || $user->isAdministrador();
    }

    
    public function applyDiscount(User $user, Pedido $pedido): bool
    {

        return $user->isSupervisor() || $user->isAdministrador();
    }

    
    public function correctPaidOrder(User $user, Pedido $pedido): bool
    {

        return $user->isSupervisor() || $user->isAdministrador();
    }

    
    public function view(User $user, Pedido $pedido): bool
    {
        return $user->isCajero() || $user->isSupervisor() || $user->isAdministrador();
    }
}

