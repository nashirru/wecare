<?php

namespace App\Policies;

use App\Models\Tag;
use App\Models\User;
use App\Policies\Concerns\ChecksUserRole;

class TagPolicy
{
    use ChecksUserRole;

    public function viewAny(User $user): bool
    {
        return $user->isEditorialStaff();
    }

    public function view(User $user, Tag $tag): bool
    {
        return $user->isEditorialStaff();
    }

    public function create(User $user): bool
    {
        return $user->isEditorialStaff();
    }

    public function update(User $user, Tag $tag): bool
    {
        return $user->isEditorialStaff();
    }

    public function delete(User $user, Tag $tag): bool
    {
        return $user->isEditorialStaff();
    }
}
