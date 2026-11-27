<?php

namespace App\Http\Requests\Admin;

use App\Models\Media;

class MediaIndexRequest extends AdminIndexRequest
{
    /** @return class-string */
    protected function modelClass(): string
    {
        return Media::class;
    }
}
