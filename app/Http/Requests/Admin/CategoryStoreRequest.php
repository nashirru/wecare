<?php

namespace App\Http\Requests\Admin;

use App\Models\Category;
use App\Services\SlugService;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Validator;

class CategoryStoreRequest extends FormRequest
{
    public function authorize(): bool
    {
        return $this->user()?->can('create', Category::class) ?? false;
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
            $slug = $this->input('slug');

            if (is_string($slug) && $slug !== '' && app(SlugService::class)->isTaken($slug)) {
                $validator->errors()->add('slug', 'Slug ini sudah dipakai artikel, kategori, atau halaman lain.');
            }
        });
    }
}
