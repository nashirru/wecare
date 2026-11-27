<?php

namespace App\Http\Requests\Admin;

use Illuminate\Foundation\Http\FormRequest;

abstract class AdminIndexRequest extends FormRequest
{
    /** @return class-string */
    abstract protected function modelClass(): string;

    public function authorize(): bool
    {
        $user = $this->user();

        return $user !== null && $user->can('viewAny', $this->modelClass());
    }

    /**
     * @return array<string, mixed>
     */
    public function rules(): array
    {
        return [
            'q' => ['nullable', 'string', 'max:100'],
            'per_page' => ['nullable', 'integer', 'in:10,15,25,50'],
            'page' => ['nullable', 'integer', 'min:1'],
        ];
    }
}
