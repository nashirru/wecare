<?php

namespace App\Policies;

use App\Models\Media;
use App\Models\User;
use App\Policies\Concerns\ChecksUserRole;

class MediaPolicy
{
    use ChecksUserRole;

    public function viewAny(User $user): bool
    {
        return $user->isAdmin() || $user->isRedaktur() || $user->isPenulis();
    }

    public function view(User $user, Media $media): bool
    {
        if ($user->isEditorialStaff()) {
            return true;
        }

        return $media->uploaded_by === $user->id;
    }

    public function create(User $user): bool
    {
        return $user->isAdmin() || $user->isRedaktur() || $user->isPenulis();
    }

    public function update(User $user, Media $media): bool
    {
        if ($user->isEditorialStaff()) {
            return true;
        }

        return $media->uploaded_by === $user->id;
    }

    public function delete(User $user, Media $media): bool
    {
        return $user->isEditorialStaff();
    }
}
