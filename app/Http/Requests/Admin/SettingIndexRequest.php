<?php

namespace App\Http\Requests\Admin;

use App\Models\Setting;

class SettingIndexRequest extends AdminIndexRequest
{
    /** @return class-string */
    protected function modelClass(): string
    {
        return Setting::class;
    }
}
