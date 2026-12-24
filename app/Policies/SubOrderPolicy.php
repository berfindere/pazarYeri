<?php

namespace App\Policies;

use App\Models\SubOrder;
use App\Models\User;

/**
 * Satıcı yalnızca kendi alt siparişini görür ve yönetir.
 */
class SubOrderPolicy
{
    public function viewAny(User $user): bool
    {
        return $user->isApprovedSeller();
    }

    public function view(User $user, SubOrder $subOrder): bool
    {
        return $user->isApprovedSeller() && $subOrder->seller_id === $user->seller?->id;
    }

    public function update(User $user, SubOrder $subOrder): bool
    {
        return $this->view($user, $subOrder);
    }
}
