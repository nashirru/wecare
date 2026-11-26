<?php

namespace App\Policies\Concerns;

use App\Models\User;

trait ChecksUserRole
{
    public function before(User $user, string $ability): ?bool
    {
        if (! $user->is_active) {
            return false;
        }

        return null;
    }
}
