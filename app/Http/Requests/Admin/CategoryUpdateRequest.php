<?php

namespace App\Http\Requests\Admin;

use App\Models\Category;
use App\Services\SlugService;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Validator;

class CategoryUpdateRequest extends FormRequest
{
    public function authorize(): bool
    {
        $category = $this->route('category');

        return $category instanceof Category && $this->user()?->can('update', $category) === true;
    }

    /**
     * @return array<string, mixed>
     */
    public function rules(): array
    {
        return [
            'name' => ['required', 'string', 'max:100'],
            'slug' => ['nullable', 'string', 'max:255', 'regex:/^[a-z0-9]+(?:-[a-z0-9]+)*$/'],
            'parent_id' => ['nullable', 'integer', 'exists:categories,id'],
            'description' => ['nullable', 'string', 'max:500'],
            'order' => ['nullable', 'integer', 'min:0', 'max:9999'],
            'show_in_menu' => ['nullable', 'boolean'],
            'menu_group' => ['nullable', 'string', 'max:50'],
        ];
    }

    public function withValidator(Validator $validator): void
    {
        $validator->after(function (Validator $validator): void {
            $category = $this->route('category');
            $slug = $this->input('slug');

            if ($category instanceof Category
                && is_string($slug)
                && $slug !== ''
                && app(SlugService::class)->isTaken($slug, null, $category->id)) {
                $validator->errors()->add('slug', 'Slug ini sudah dipakai artikel, kategori, atau halaman lain.');
            }
        });
    }
}
