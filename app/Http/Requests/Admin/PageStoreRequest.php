<?php

namespace App\Http\Requests\Admin;

use App\Models\Page;
use App\Services\SlugService;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Validator;

class PageStoreRequest extends FormRequest
{
    public function authorize(): bool
    {
        return $this->user()?->can('create', Page::class) ?? false;
    }

    /**
     * @return array<string, mixed>
     */
    public function rules(): array
    {
        return [
            'title' => ['required', 'string', 'max:255'],
            'slug' => ['nullable', 'string', 'max:255', 'regex:/^[a-z0-9]+(?:-[a-z0-9]+)*$/'],
            'body' => ['required', 'string'],
            'is_published' => ['nullable', 'boolean'],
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
