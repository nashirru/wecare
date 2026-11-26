<?php

namespace App\Policies;

use App\Models\Page;
use App\Models\User;
use App\Policies\Concerns\ChecksUserRole;

class PagePolicy
{
    use ChecksUserRole;

    public function viewAny(User $user): bool
    {
        return $user->isEditorialStaff();
    }

    public function view(User $user, Page $page): bool
    {
        return $user->isEditorialStaff();
    }

    public function create(User $user): bool
    {
        return $user->isEditorialStaff();
    }

    public function update(User $user, Page $page): bool
    {
        return $user->isEditorialStaff();
    }

    public function delete(User $user, Page $page): bool
    {
        return $user->isEditorialStaff();
    }
}
