<?php

namespace App\Http\Requests\Admin;

use App\Models\Tag;

class TagIndexRequest extends AdminIndexRequest
{
    /** @return class-string */
    protected function modelClass(): string
    {
        return Tag::class;
    }
}
