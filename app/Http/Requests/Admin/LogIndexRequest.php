<?php

namespace App\Http\Requests\Admin;

use App\Models\ActivityLog;

class LogIndexRequest extends AdminIndexRequest
{
    /** @return class-string */
    protected function modelClass(): string
    {
        return ActivityLog::class;
    }

    /**
     * @return array<string, mixed>
     */
    public function rules(): array
    {
        return [
            ...parent::rules(),
            'action' => ['nullable', 'string', 'max:100'],
            'user_id' => ['nullable', 'integer', 'exists:users,id'],
            'date_from' => ['nullable', 'date'],
            'date_to' => ['nullable', 'date', 'after_or_equal:date_from'],
        ];
    }
}
