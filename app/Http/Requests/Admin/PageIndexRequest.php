<?php

namespace App\Http\Requests\Admin;

use App\Models\Page;

class PageIndexRequest extends AdminIndexRequest
{
    /** @return class-string */
    protected function modelClass(): string
    {
        return Page::class;
    }
}
