<?php

namespace App\Services;

use App\Models\Ad;
use App\Models\Category;
use App\Models\Page;
use App\Models\Post;
use App\Models\Setting;
use Illuminate\Support\Collection;

class PublicPortalService
{
    /**
     * @return array<string, mixed>
     */
    public function sharedLayoutData(): array
    {
        $settings = Setting::query()->pluck('value', 'key')->all();

        $rootMenuCategories = Category::query()
            ->roots()
            ->menu()
            ->whereNull('menu_group')
            ->with(['children' => fn ($q) => $q->where('show_in_menu', true)->orderBy('order')])
            ->get();

        $groupedMenuCategories = Category::query()
            ->roots()
            ->menu()
            ->whereNotNull('menu_group')
            ->orderBy('order')
            ->get()
            ->groupBy('menu_group');

        $tickerPosts = Post::query()
            ->published()
            ->with('category')
            ->latest('published_at')
            ->limit(6)
            ->get();

        $popularPosts = Post::query()
            ->published()
            ->with('category')
            ->orderByDesc('views')
            ->latest('published_at')
            ->limit(5)
            ->get();

        $sidebarAd = Ad::query()
            ->active()
            ->where('slot', 'sidebar_top')
            ->with('media')
            ->latest('id')
            ->first();

        $footerCategories = Category::query()
            ->roots()
            ->whereIn('slug', ['madura', 'pemerintahan', 'pariwisata', 'pendidikan', 'politik', 'kesehatan', 'peristiwa', 'kuliner'])
            ->orderBy('order')
            ->get();

        $footerPages = Page::query()
            ->published()
            ->orderBy('id')
            ->get(['id', 'title', 'slug']);

        return [
            'siteSettings' => $settings,
            'rootMenuCategories' => $rootMenuCategories,
            'groupedMenuCategories' => $groupedMenuCategories,
            'tickerPosts' => $tickerPosts,
            'popularPosts' => $popularPosts,
            'sidebarAd' => $sidebarAd,
            'footerCategories' => $footerCategories,
            'footerPages' => $footerPages,
        ];
    }

    /**
     * @return Collection<int, Post>
     */
    public function categoryHighlightPosts(string $categorySlug, int $limit = 3): Collection
    {
        $category = Category::query()
            ->where('slug', $categorySlug)
            ->with('children:id,parent_id')
            ->first();

        if (! $category) {
            return collect();
        }

        $categoryIds = $category->children->pluck('id')->push($category->id)->all();

        return Post::query()
            ->published()
            ->whereIn('category_id', $categoryIds)
            ->with(['category.parent', 'featuredMedia'])
            ->latest('published_at')
            ->limit($limit)
            ->get();
    }
}
