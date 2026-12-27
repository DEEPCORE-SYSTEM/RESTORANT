<?php

namespace App\Policies;

use App\Models\TurnoCaja;
use App\Models\User;

class TurnoCajaPolicy
{
    public function view(User $user, TurnoCaja $turnoCaja): bool
    {
        return $user->can('ver historial caja')
            || $user->isCajero()
            || $user->isSupervisor()
            || $user->isAdministrador();
    }

    public function delete(User $user, TurnoCaja $turnoCaja): bool
    {
        if (!$user->isSupervisor() && !$user->isAdministrador()) {
            return false;
        }

        if ($turnoCaja->estado !== 'cerrada') {
            return false;
        }

        return !$turnoCaja->pagos()->exists();
    }

    public function close(User $user, TurnoCaja $turnoCaja): bool
    {
        return $turnoCaja->cajero_id === $user->id
            || $user->isSupervisor()
            || $user->isAdministrador();
    }
}

