<?php

namespace App\Policies;

use App\Models\Setting;
use App\Models\User;
use App\Policies\Concerns\ChecksUserRole;

class SettingPolicy
{
    use ChecksUserRole;

    public function viewAny(User $user): bool
    {
        return $user->isAdmin();
    }

    public function update(User $user, ?Setting $setting = null): bool
    {
        return $user->isAdmin();
    }
}
