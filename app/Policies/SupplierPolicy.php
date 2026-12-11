<?php

namespace App\Policies;

use App\Models\Supplier;
use App\Models\User;

/** Todos consultam; só administradores alteram o cadastro. */
class SupplierPolicy
{
    public function viewAny(User $user): bool
    {
        return true;
    }

    public function view(User $user, Supplier $model): bool
    {
        return true;
    }

    public function create(User $user): bool
    {
        return $user->isAdmin();
    }

    public function update(User $user, Supplier $model): bool
    {
        return $user->isAdmin();
    }

    public function delete(User $user, Supplier $model): bool
    {
        return $user->isAdmin();
    }
}
