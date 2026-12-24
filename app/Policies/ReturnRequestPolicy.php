<?php

namespace App\Policies;

use App\Models\ReturnRequest;
use App\Models\User;

class ReturnRequestPolicy
{
    public function viewAny(User $user): bool
    {
        return $user->isApprovedSeller();
    }

    public function review(User $user, ReturnRequest $returnRequest): bool
    {
        return $user->isApprovedSeller()
            && $returnRequest->orderItem->subOrder->seller_id === $user->seller?->id;
    }
}
