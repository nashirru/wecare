<?php

namespace App\Http\Requests\Admin;

use App\Models\Post;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class HeadlineToggleRequest extends FormRequest
{
    public function authorize(): bool
    {
        return $this->user()?->can('manageHeadline', Post::class) ?? false;
    }

    /**
     * @return array<string, mixed>
     */
    public function rules(): array
    {
        return [
            'post_id' => ['required', 'integer', Rule::exists('posts', 'id')],
        ];
    }
}
