<?php

namespace App\Policies;

use App\Enums\MovementType;
use App\Models\StockMovement;
use App\Models\User;

class StockMovementPolicy
{
    public function viewAny(User $user): bool
    {
        return true;
    }

    public function view(User $user, StockMovement $movement): bool
    {
        return true;
    }

    /** Operadores lançam entradas e saídas; ajuste de inventário é só para administradores. */
    public function create(User $user, MovementType $type): bool
    {
        return $type !== MovementType::Ajuste || $user->isAdmin();
    }
}
