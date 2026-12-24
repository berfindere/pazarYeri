<?php

namespace App\Policies;

use App\Enums\SellerStatus;
use App\Enums\UserRole;
use App\Models\Seller;
use App\Models\User;

class SellerPolicy
{
    public function viewAny(User $user): bool
    {
        return $user->hasRole(UserRole::Admin);
    }

    /**
     * Mağazası olmayan veya başvurusu reddedilen kullanıcı başvurabilir.
     */
    public function apply(User $user): bool
    {
        return $user->seller === null || $user->seller->status === SellerStatus::Rejected;
    }

    public function review(User $user, Seller $seller): bool
    {
        return $user->hasRole(UserRole::Admin);
    }

    public function update(User $user, Seller $seller): bool
    {
        return $user->hasRole(UserRole::Admin);
    }
}
