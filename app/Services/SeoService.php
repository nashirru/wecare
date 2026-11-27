<?php

namespace App\Services;

use App\Models\Category;
use App\Models\Media;
use App\Models\Page;
use App\Models\Post;
use App\Models\Setting;
use Illuminate\Support\Str;

class SeoService
{
    public function __construct(private readonly PublicCacheService $cache) {}

    /**
     * @return array<string, mixed>
     */
    public function home(): array
    {
        return $this->build([
            'title' => $this->setting('meta_title') ?: $this->siteName(),
            'description' => $this->defaultDescription(),
            'path' => '/',
            'type' => 'website',
            'json_ld' => [
                '@context' => 'https://schema.org',
                '@type' => 'WebSite',
                'name' => $this->siteName(),
                'url' => url('/'),
                'description' => $this->defaultDescription(),
                'publisher' => $this->publisher(),
            ],
        ]);
    }

    /**
     * @return array<string, mixed>
     */
    public function post(Post $post): array
    {
        $url = url('/'.$post->slug);
        $description = $post->seo_description ?: $post->excerpt ?: Str::limit(strip_tags($post->body), 155, '…');
        $image = $post->featuredMedia?->url;
        $category = $post->category;

        $breadcrumbs = [
            ['name' => 'Beranda', 'url' => url('/')],
        ];

        if ($category !== null) {
            $breadcrumbs[] = [
                'name' => $category->name,
                'url' => url('/'.$this->categoryPath($category)),
            ];
        }

        $breadcrumbs[] = ['name' => $post->title, 'url' => $url];

        return $this->build([
            'title' => $post->seo_title ?: $post->title,
            'description' => $description,
            'path' => '/'.$post->slug,
            'type' => 'article',
            'image' => $image,
            'json_ld' => [
                '@context' => 'https://schema.org',
                '@graph' => [
                    [
                        '@type' => 'NewsArticle',
                        '@id' => $url.'#article',
                        'headline' => $post->title,
                        'description' => $description,
                        'url' => $url,
                        'mainEntityOfPage' => [
                            '@type' => 'WebPage',
                            '@id' => $url,
                        ],
                        'datePublished' => $post->published_at?->toIso8601String(),
                        'dateModified' => $post->updated_at?->toIso8601String(),
                        'articleSection' => $category?->name,
                        'author' => [
                            '@type' => 'Person',
                            'name' => $post->author->name ?: $this->siteName(),
                        ],
                        'publisher' => $this->publisher(),
                        'image' => $image === null ? null : [$image],
                        'keywords' => $post->tags->pluck('name')->implode(', '),
                    ],
                    $this->breadcrumbs($breadcrumbs),
                ],
            ],
        ]);
    }

    /**
     * @return array<string, mixed>
     */
    public function page(Page $page): array
    {
        $url = url('/'.$page->slug);
        $description = Str::limit(strip_tags($page->body), 155, '…');

        return $this->build([
            'title' => $page->title,
            'description' => $description,
            'path' => '/'.$page->slug,
            'type' => 'website',
            'json_ld' => [
                '@context' => 'https://schema.org',
                '@graph' => [
                    [
                        '@type' => 'WebPage',
                        '@id' => $url,
                        'name' => $page->title,
                        'description' => $description,
                        'url' => $url,
                        'publisher' => $this->publisher(),
                    ],
                    $this->breadcrumbs([
                        ['name' => 'Beranda', 'url' => url('/')],
                        ['name' => $page->title, 'url' => $url],
                    ]),
                ],
            ],
        ]);
    }

    /**
     * @param  list<array{name: string, url: string}>|null  $breadcrumbs
     * @return array<string, mixed>
     */
    public function archive(
        string $title,
        string $description,
        string $path,
        bool $noindex = false,
        ?array $breadcrumbs = null,
    ): array {
        $url = url($path);

        return $this->build([
            'title' => $title,
            'description' => $description,
            'path' => $path,
            'type' => 'website',
            'robots' => $noindex ? 'noindex,follow' : 'index,follow',
            'json_ld' => [
                '@context' => 'https://schema.org',
                '@graph' => [
                    [
                        '@type' => 'CollectionPage',
                        '@id' => $url,
                        'name' => $title,
                        'description' => $description,
                        'url' => $url,
                        'publisher' => $this->publisher(),
                    ],
                    $this->breadcrumbs($breadcrumbs ?? [
                        ['name' => 'Beranda', 'url' => url('/')],
                        ['name' => $title, 'url' => $url],
                    ]),
                ],
            ],
        ]);
    }

    /**
     * @param  array<string, mixed>  $data
     * @return array<string, mixed>
     */
    private function build(array $data): array
    {
        $siteName = $this->siteName();
        $title = is_string($data['title'] ?? null) && $data['title'] !== ''
            ? $data['title']
            : ($this->setting('meta_title') ?: $siteName);

        if (! str_contains($title, $siteName)) {
            $title = "{$title} — {$siteName}";
        }

        $description = is_string($data['description'] ?? null) && $data['description'] !== ''
            ? $data['description']
            : $this->defaultDescription();
        $path = is_string($data['path'] ?? null) ? $data['path'] : '/';
        $canonical = url($path);
        $image = is_string($data['image'] ?? null) && $data['image'] !== ''
            ? $data['image']
            : $this->siteLogoUrl();

        return [
            'title' => $title,
            'description' => $description,
            'canonical' => $canonical,
            'robots' => is_string($data['robots'] ?? null) ? $data['robots'] : 'index,follow',
            'type' => is_string($data['type'] ?? null) ? $data['type'] : 'website',
            'image' => $image,
            'site_name' => $siteName,
            'twitter_card' => $image !== null ? 'summary_large_image' : 'summary',
            'json_ld' => $data['json_ld'] ?? null,
        ];
    }

    /**
     * @param  list<array{name: string, url: string}>  $items
     * @return array<string, mixed>
     */
    private function breadcrumbs(array $items): array
    {
        return [
            '@type' => 'BreadcrumbList',
            'itemListElement' => array_map(
                static fn (array $item, int $index): array => [
                    '@type' => 'ListItem',
                    'position' => $index + 1,
                    'name' => $item['name'],
                    'item' => $item['url'],
                ],
                $items,
                array_keys($items),
            ),
        ];
    }

    /**
     * @return array<string, mixed>
     */
    private function publisher(): array
    {
        $publisher = [
            '@type' => 'Organization',
            'name' => $this->siteName(),
            'url' => url('/'),
        ];

        $logo = $this->siteLogoUrl();

        if ($logo !== null) {
            $publisher['logo'] = [
                '@type' => 'ImageObject',
                'url' => $logo,
            ];
        }

        return $publisher;
    }

    private function categoryPath(Category $category): string
    {
        $parent = $category->parent;

        return $parent === null
            ? $category->slug
            : "{$parent->slug}/{$category->slug}";
    }

    private function siteName(): string
    {
        return $this->setting('site_name') ?: config('app.name', 'Wecare Jatim');
    }

    private function defaultDescription(): string
    {
        return $this->setting('meta_description')
            ?: $this->setting('site_description')
            ?: '';
    }

    private function siteLogoUrl(): ?string
    {
        $logoId = $this->setting('logo_media_id');

        if ($logoId === null || filter_var($logoId, FILTER_VALIDATE_INT) === false) {
            return null;
        }

        return Media::query()->find((int) $logoId)?->url;
    }

    private function setting(string $key): ?string
    {
        /** @var array<string, string|null> $settings */
        $settings = $this->cache->remember(
            'settings',
            600,
            static fn (): array => Setting::query()->pluck('value', 'key')->all(),
        );

        $value = $settings[$key] ?? null;

        return is_string($value) && $value !== '' ? $value : null;
    }
}
