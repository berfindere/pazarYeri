<?php

namespace App\Policies;

use App\Models\Product;
use App\Models\User;

/**
 * Satıcı paneli yetkileri: onaylı satıcı yalnızca kendi ürününü yönetir.
 */
class ProductPolicy
{
    public function viewAny(User $user): bool
    {
        return $user->isApprovedSeller();
    }

    public function create(User $user): bool
    {
        return $user->isApprovedSeller();
    }

    public function update(User $user, Product $product): bool
    {
        return $user->isApprovedSeller() && $product->seller_id === $user->seller?->id;
    }

    public function delete(User $user, Product $product): bool
    {
        return $this->update($user, $product);
    }
}
