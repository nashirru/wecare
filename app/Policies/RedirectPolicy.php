<?php

namespace App\Policies;

use App\Models\Redirect;
use App\Models\User;
use App\Policies\Concerns\ChecksUserRole;

class RedirectPolicy
{
    use ChecksUserRole;

    public function viewAny(User $user): bool
    {
        return $user->isAdmin();
    }

    public function view(User $user, Redirect $redirect): bool
    {
        return $user->isAdmin();
    }

    public function create(User $user): bool
    {
        return $user->isAdmin();
    }

    public function update(User $user, Redirect $redirect): bool
    {
        return $user->isAdmin();
    }

    public function delete(User $user, Redirect $redirect): bool
    {
        return $user->isAdmin();
    }
}
