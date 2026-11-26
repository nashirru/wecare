<?php

namespace App\Services;

use App\Models\Category;
use App\Models\Page;
use App\Models\Post;
use Illuminate\Support\Str;

class SlugService
{
    /**
     * Reserved top-level paths that cannot be used as post, category, or page slugs.
     *
     * @var list<string>
     */
    public const RESERVED_SLUGS = [
        'redaksi',
        'cari',
        'tag',
        'penulis',
        'sitemap.xml',
        'news-sitemap.xml',
        'feed',
        'robots.txt',
        'up',
        'storage',
        'api',
        'build',
    ];

    /**
     * Check whether a slug collides with posts, categories, pages, or reserved paths.
     */
    public function isTaken(
        string $slug,
        ?int $ignorePostId = null,
        ?int $ignoreCategoryId = null,
        ?int $ignorePageId = null,
    ): bool {
        $normalized = Str::lower(trim($slug));

        if ($normalized === '' || in_array($normalized, self::RESERVED_SLUGS, true)) {
            return true;
        }

        $postExists = Post::withTrashed()
            ->where('slug', $normalized)
            ->when($ignorePostId !== null, fn ($q) => $q->where('id', '!=', $ignorePostId))
            ->exists();

        if ($postExists) {
            return true;
        }

        $categoryExists = Category::query()
            ->where('slug', $normalized)
            ->when($ignoreCategoryId !== null, fn ($q) => $q->where('id', '!=', $ignoreCategoryId))
            ->exists();

        if ($categoryExists) {
            return true;
        }

        return Page::query()
            ->where('slug', $normalized)
            ->when($ignorePageId !== null, fn ($q) => $q->where('id', '!=', $ignorePageId))
            ->exists();
    }

    /**
     * Generate a globally unique slug across posts, categories, and pages.
     */
    public function generateUnique(
        string $source,
        ?int $ignorePostId = null,
        ?int $ignoreCategoryId = null,
        ?int $ignorePageId = null,
    ): string {
        $base = Str::slug($source) ?: 'item';
        $candidate = $base;
        $counter = 2;

        while ($this->isTaken($candidate, $ignorePostId, $ignoreCategoryId, $ignorePageId)) {
            $candidate = "{$base}-{$counter}";
            $counter++;
        }

        return $candidate;
    }
}
