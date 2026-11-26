<?php

namespace App\Policies;

use App\Enums\PostStatus;
use App\Models\Post;
use App\Models\User;
use App\Policies\Concerns\ChecksUserRole;

class PostPolicy
{
    use ChecksUserRole;

    public function viewAny(User $user): bool
    {
        return $user->isAdmin() || $user->isRedaktur() || $user->isPenulis();
    }

    public function view(User $user, Post $post): bool
    {
        if ($user->isEditorialStaff()) {
            return true;
        }

        return $post->author_id === $user->id;
    }

    public function create(User $user): bool
    {
        return $user->isAdmin() || $user->isRedaktur() || $user->isPenulis();
    }

    public function update(User $user, Post $post): bool
    {
        if ($user->isEditorialStaff()) {
            return true;
        }

        return $post->author_id === $user->id
            && in_array($post->status, [PostStatus::Draft, PostStatus::Review], true);
    }

    public function publish(User $user, ?Post $post = null): bool
    {
        return $user->isEditorialStaff();
    }

    public function schedule(User $user, ?Post $post = null): bool
    {
        return $user->isEditorialStaff();
    }

    public function manageHeadline(User $user): bool
    {
        return $user->isEditorialStaff();
    }

    public function delete(User $user, Post $post): bool
    {
        if ($user->isEditorialStaff()) {
            return true;
        }

        return $post->author_id === $user->id && $post->status === PostStatus::Draft;
    }

    public function restore(User $user, Post $post): bool
    {
        return $user->isEditorialStaff();
    }

    public function forceDelete(User $user, Post $post): bool
    {
        return $user->isAdmin();
    }
}
