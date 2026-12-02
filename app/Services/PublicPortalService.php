<?php

namespace App\Services;

use App\Models\Ad;
use App\Models\Category;
use App\Models\Media;
use App\Models\Page;
use App\Models\Post;
use App\Models\Setting;
use App\Support\EloquentPayload;
use Illuminate\Database\Eloquent\Collection as EloquentCollection;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Collection;

class PublicPortalService
{
    public function __construct(private readonly PublicCacheService $cache) {}

    /**
     * Data yang dipakai layout publik di setiap halaman.
     *
     * Payload disimpan sebagai array (lihat EloquentPayload) lalu dihidupkan
     * kembali menjadi model, karena cache store menolak unserialize objek PHP.
     *
     * @return array<string, mixed>
     */
    public function sharedLayoutData(): array
    {
        $payload = $this->cache->remember('layout', 600, function (): array {
            $groupedMenuCategories = $this->groupedMenuCategories();

            return [
                'siteSettings' => Setting::query()->pluck('value', 'key')->all(),
                'siteLogo' => EloquentPayload::nullableModel($this->siteLogo()),
                'rootMenuCategories' => EloquentPayload::collection($this->rootMenuCategories()),
                'groupedMenuCategories' => $groupedMenuCategories
                    ->map(static fn (Collection $group): array => EloquentPayload::collection($group))
                    ->all(),
                'tickerPosts' => EloquentPayload::collection($this->tickerPosts()),
                'popularPosts' => EloquentPayload::collection($this->popularPosts()),
                'sidebarAd' => EloquentPayload::nullableModel($this->slotAd('sidebar_top')),
                'sidebarBottomAd' => EloquentPayload::nullableModel($this->slotAd('sidebar_bottom')),
                'headerAd' => EloquentPayload::nullableModel($this->slotAd('header')),
                'footerAd' => EloquentPayload::nullableModel($this->slotAd('footer')),
                'footerCategories' => EloquentPayload::collection($this->footerCategories()),
                'footerPages' => EloquentPayload::collection($this->footerPages()),
            ];
        });

        $siteSettings = $this->asArray($payload['siteSettings'] ?? null);
        $grouped = $this->asArray($payload['groupedMenuCategories'] ?? null);
        $logo = $payload['siteLogo'] ?? null;
        $sidebarAd = $payload['sidebarAd'] ?? null;
        $sidebarBottomAd = $payload['sidebarBottomAd'] ?? null;
        $headerAd = $payload['headerAd'] ?? null;
        $footerAd = $payload['footerAd'] ?? null;

        return [
            'siteSettings' => $siteSettings,
            'siteLogo' => EloquentPayload::toNullableModel(is_array($logo) ? $logo : null, Media::class),
            'rootMenuCategories' => EloquentPayload::toCollection($this->asArray($payload['rootMenuCategories'] ?? null), Category::class),
            'groupedMenuCategories' => collect($grouped)
                ->map(static fn (mixed $group): EloquentCollection => EloquentPayload::toCollection(
                    is_array($group) ? $group : [],
                    Category::class,
                ))
                ->all(),
            'tickerPosts' => EloquentPayload::toCollection($this->asArray($payload['tickerPosts'] ?? null), Post::class),
            'popularPosts' => EloquentPayload::toCollection($this->asArray($payload['popularPosts'] ?? null), Post::class),
            'sidebarAd' => EloquentPayload::toNullableModel(is_array($sidebarAd) ? $sidebarAd : null, Ad::class),
            'sidebarBottomAd' => EloquentPayload::toNullableModel(is_array($sidebarBottomAd) ? $sidebarBottomAd : null, Ad::class),
            'headerAd' => EloquentPayload::toNullableModel(is_array($headerAd) ? $headerAd : null, Ad::class),
            'footerAd' => EloquentPayload::toNullableModel(is_array($footerAd) ? $footerAd : null, Ad::class),
            'footerCategories' => EloquentPayload::toCollection($this->asArray($payload['footerCategories'] ?? null), Category::class),
            'footerPages' => EloquentPayload::toCollection($this->asArray($payload['footerPages'] ?? null), Page::class),
        ];
    }

    /**
     * @return Collection<int, Model>
     */
    public function categoryHighlightPosts(string $categorySlug, int $limit = 3): Collection
    {
        return $this->cache->rememberCollection(
            "highlight.{$categorySlug}.{$limit}",
            600,
            fn (): EloquentCollection => $this->queryCategoryHighlightPosts($categorySlug, $limit),
            Post::class,
        );
    }

    /**
     * @return EloquentCollection<int, Post>
     */
    private function queryCategoryHighlightPosts(string $categorySlug, int $limit = 3): EloquentCollection
    {
        $category = Category::query()
            ->where('slug', $categorySlug)
            ->with('children:id,parent_id')
            ->first();

        if (! $category) {
            return new EloquentCollection;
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

    /**
     * @return array<string, mixed>
     */
    private function asArray(mixed $value): array
    {
        return is_array($value) ? $value : [];
    }

    private function siteLogo(): ?Media
    {
        $logoId = Setting::query()->where('key', 'logo_media_id')->value('value');

        if (! is_string($logoId) || filter_var($logoId, FILTER_VALIDATE_INT) === false) {
            return null;
        }

        return Media::query()->find((int) $logoId);
    }

    /**
     * @return EloquentCollection<int, Category>
     */
    private function rootMenuCategories(): EloquentCollection
    {
        return Category::query()
            ->roots()
            ->menu()
            ->whereNull('menu_group')
            ->with(['children' => fn ($q) => $q->where('show_in_menu', true)->orderBy('order')])
            ->get();
    }

    /**
     * @return Collection<string, EloquentCollection<int, Category>>
     */
    private function groupedMenuCategories(): Collection
    {
        return Category::query()
            ->roots()
            ->menu()
            ->whereNotNull('menu_group')
            ->orderBy('order')
            ->get()
            ->groupBy('menu_group');
    }

    /**
     * @return EloquentCollection<int, Post>
     */
    private function tickerPosts(): EloquentCollection
    {
        return Post::query()
            ->published()
            ->with('category')
            ->latest('published_at')
            ->limit(6)
            ->get();
    }

    /**
     * @return EloquentCollection<int, Post>
     */
    private function popularPosts(): EloquentCollection
    {
        return Post::query()
            ->published()
            ->with('category')
            ->orderByDesc('views')
            ->latest('published_at')
            ->limit(5)
            ->get();
    }

    /**
     * Iklan aktif terbaru untuk satu slot (header, sidebar_top, sidebar_bottom, footer).
     */
    private function slotAd(string $slot): ?Ad
    {
        return Ad::query()
            ->active()
            ->where('slot', $slot)
            ->with('media')
            ->latest('id')
            ->first();
    }

    /**
     * @return EloquentCollection<int, Category>
     */
    private function footerCategories(): EloquentCollection
    {
        return Category::query()
            ->roots()
            ->whereIn('slug', ['madura', 'pemerintahan', 'pariwisata', 'pendidikan', 'politik', 'kesehatan', 'peristiwa', 'kuliner'])
            ->orderBy('order')
            ->get();
    }

    /**
     * @return EloquentCollection<int, Page>
     */
    private function footerPages(): EloquentCollection
    {
        return Page::query()
            ->published()
            ->orderBy('id')
            ->get(['id', 'title', 'slug']);
    }
}
