<?php

namespace App\Policies;

use App\Enums\UserRole;
use App\Models\Review;
use App\Models\User;

class ReviewPolicy
{
    public function viewAny(User $user): bool
    {
        return $user->hasRole(UserRole::Admin);
    }

    public function update(User $user, Review $review): bool
    {
        return $user->hasRole(UserRole::Admin);
    }

    public function delete(User $user, Review $review): bool
    {
        return $user->hasRole(UserRole::Admin);
    }
}
