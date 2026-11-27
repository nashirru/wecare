<?php

namespace App\Http\Requests\Admin;

use App\Models\Ad;

class AdIndexRequest extends AdminIndexRequest
{
    /** @return class-string */
    protected function modelClass(): string
    {
        return Ad::class;
    }
}
