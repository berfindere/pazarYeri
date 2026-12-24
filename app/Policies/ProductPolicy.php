<?php

namespace App\Policies;

use App\Enums\UserRole;
use App\Models\Product;
use App\Models\User;

/**
 * Onaylı satıcı yalnızca kendi ürününü, admin bütün ürünleri yönetir.
 */
class ProductPolicy
{
    public function viewAny(User $user): bool
    {
        return $user->isApprovedSeller() || $user->hasRole(UserRole::Admin);
    }

    public function create(User $user): bool
    {
        return $user->isApprovedSeller();
    }

    public function update(User $user, Product $product): bool
    {
        return $user->hasRole(UserRole::Admin)
            || ($user->isApprovedSeller() && $product->seller_id === $user->seller?->id);
    }

    public function delete(User $user, Product $product): bool
    {
        return $this->update($user, $product);
    }
}
