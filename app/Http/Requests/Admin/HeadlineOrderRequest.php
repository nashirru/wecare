<?php

namespace App\Http\Requests\Admin;

use App\Models\Post;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class HeadlineOrderRequest extends FormRequest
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
            'ids' => ['required', 'array', 'min:1', 'max:5'],
            'ids.*' => ['integer', 'distinct', Rule::exists('posts', 'id')],
        ];
    }
}
