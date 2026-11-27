<?php

namespace App\Http\Requests\Admin;

use App\Models\Page;
use App\Services\SlugService;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Validator;

class PageUpdateRequest extends FormRequest
{
    public function authorize(): bool
    {
        $page = $this->route('page');

        return $page instanceof Page && $this->user()?->can('update', $page) === true;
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
            $page = $this->route('page');
            $slug = $this->input('slug');

            if ($page instanceof Page
                && is_string($slug)
                && $slug !== ''
                && app(SlugService::class)->isTaken($slug, null, null, $page->id)) {
                $validator->errors()->add('slug', 'Slug ini sudah dipakai artikel, kategori, atau halaman lain.');
            }
        });
    }
}
