<?php

namespace App\Http\Requests\Admin;

use App\Models\Category;

class CategoryIndexRequest extends AdminIndexRequest
{
    /** @return class-string */
    protected function modelClass(): string
    {
        return Category::class;
    }
}
