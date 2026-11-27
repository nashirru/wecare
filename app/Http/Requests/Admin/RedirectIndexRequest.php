<?php

namespace App\Http\Requests\Admin;

use App\Models\Redirect;

class RedirectIndexRequest extends AdminIndexRequest
{
    /** @return class-string */
    protected function modelClass(): string
    {
        return Redirect::class;
    }
}
