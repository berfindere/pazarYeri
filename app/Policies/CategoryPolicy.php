<?php

namespace App\Policies;

use App\Enums\UserRole;
use App\Models\Category;
use App\Models\User;

class CategoryPolicy
{
    public function viewAny(User $user): bool
    {
        return $user->hasRole(UserRole::Admin);
    }

    public function create(User $user): bool
    {
        return $user->hasRole(UserRole::Admin);
    }

    public function update(User $user, Category $category): bool
    {
        return $user->hasRole(UserRole::Admin);
    }

    public function delete(User $user, Category $category): bool
    {
        return $user->hasRole(UserRole::Admin);
    }
}
