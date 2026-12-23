<?php

namespace App\Policies;

use App\Models\CheckoutAttempt;
use App\Models\User;

class CheckoutAttemptPolicy
{
    public function view(User $user, CheckoutAttempt $attempt): bool
    {
        return $attempt->user_id === $user->id;
    }
}
