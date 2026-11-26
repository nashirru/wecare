<?php

namespace App\Policies;

use App\Models\Category;
use App\Models\User;
use App\Policies\Concerns\ChecksUserRole;

class CategoryPolicy
{
    use ChecksUserRole;

    public function viewAny(User $user): bool
    {
        return $user->isEditorialStaff();
    }

    public function view(User $user, Category $category): bool
    {
        return $user->isEditorialStaff();
    }

    public function create(User $user): bool
    {
        return $user->isEditorialStaff();
    }

    public function update(User $user, Category $category): bool
    {
        return $user->isEditorialStaff();
    }

    public function delete(User $user, Category $category): bool
    {
        return $user->isEditorialStaff();
    }
}
