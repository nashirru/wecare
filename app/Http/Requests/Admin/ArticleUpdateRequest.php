<?php

namespace App\Http\Requests\Admin;

use App\Models\Post;
use App\Services\SlugService;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;
use Illuminate\Validation\Validator;

class ArticleUpdateRequest extends FormRequest
{
    public function authorize(): bool
    {
        $post = $this->route('post');

        return $post instanceof Post && $this->user()?->can('update', $post) === true;
    }

    /**
     * @return array<string, mixed>
     */
    public function rules(): array
    {
        return [
            'title' => ['required', 'string', 'max:255'],
            'slug' => ['nullable', 'string', 'max:255', 'regex:/^[a-z0-9]+(?:-[a-z0-9]+)*$/'],
            'excerpt' => ['nullable', 'string', 'max:500'],
            'body' => ['required', 'string'],
            'category_id' => ['required', 'integer', 'exists:categories,id'],
            'tags' => ['nullable', 'array', 'max:10'],
            'tags.*' => ['integer', 'distinct', 'exists:tags,id'],
            'featured_media_id' => ['nullable', 'integer', 'exists:media,id'],
            'featured_image' => ['nullable', 'image', 'mimes:jpg,jpeg,png,webp', 'max:5120'],
            'image_caption' => ['nullable', 'string', 'max:255'],
            'status' => ['required', 'string', Rule::in(['draft', 'review', 'scheduled', 'published'])],
            'published_at' => ['nullable', 'date'],
            'is_headline' => ['nullable', 'boolean'],
            'headline_order' => ['nullable', 'integer', 'min:1', 'max:5'],
            'seo_title' => ['nullable', 'string', 'max:255'],
            'seo_description' => ['nullable', 'string', 'max:320'],
        ];
    }

    public function withValidator(Validator $validator): void
    {
        $validator->after(function (Validator $validator): void {
            $post = $this->route('post');
            $slug = $this->input('slug');

            if ($post instanceof Post
                && is_string($slug)
                && $slug !== ''
                && app(SlugService::class)->isTaken($slug, $post->id)) {
                $validator->errors()->add('slug', 'Slug ini sudah dipakai artikel, kategori, atau halaman lain.');
            }

            if ($this->input('status') === 'scheduled' && ! $this->filled('published_at')) {
                $validator->errors()->add('published_at', 'Tanggal terbit wajib diisi untuk artikel terjadwal.');
            }
        });
    }
}
