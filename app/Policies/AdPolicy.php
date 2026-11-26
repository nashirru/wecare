<?php

namespace App\Policies;

use App\Models\Ad;
use App\Models\User;
use App\Policies\Concerns\ChecksUserRole;

class AdPolicy
{
    use ChecksUserRole;

    public function viewAny(User $user): bool
    {
        return $user->isEditorialStaff();
    }

    public function view(User $user, Ad $ad): bool
    {
        return $user->isEditorialStaff();
    }

    public function create(User $user): bool
    {
        return $user->isEditorialStaff();
    }

    public function update(User $user, Ad $ad): bool
    {
        return $user->isEditorialStaff();
    }

    public function delete(User $user, Ad $ad): bool
    {
        return $user->isEditorialStaff();
    }
}
