<?php

namespace App\Policies;

use App\Models\Product;
use App\Models\User;

/** Todos consultam; só administradores alteram o cadastro. */
class ProductPolicy
{
    public function viewAny(User $user): bool
    {
        return true;
    }

    public function view(User $user, Product $model): bool
    {
        return true;
    }

    public function create(User $user): bool
    {
        return $user->isAdmin();
    }

    public function update(User $user, Product $model): bool
    {
        return $user->isAdmin();
    }

    public function delete(User $user, Product $model): bool
    {
        return $user->isAdmin();
    }
}
