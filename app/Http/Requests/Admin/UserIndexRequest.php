<?php

namespace App\Http\Requests\Admin;

use App\Models\User;

class UserIndexRequest extends AdminIndexRequest
{
    /** @return class-string */
    protected function modelClass(): string
    {
        return User::class;
    }
}
