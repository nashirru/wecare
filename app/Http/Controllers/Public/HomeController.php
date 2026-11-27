<?php

namespace App\Http\Controllers\Public;

use App\Http\Controllers\Controller;
use App\Models\Post;
use App\Services\PublicCacheService;
use App\Services\PublicPortalService;
use App\Services\SeoService;
use App\Support\EloquentPayload;
use Illuminate\Database\Eloquent\Collection as EloquentCollection;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Http\Request;
use Illuminate\Pagination\LengthAwarePaginator;
use Illuminate\View\View;

class HomeController extends Controller
{
    public function __construct(
        private readonly PublicPortalService $portal,
        private readonly PublicCacheService $cache,
        private readonly SeoService $seo,
    ) {}

    public function index(Request $request): View
    {
        $page = max(1, (int) $request->query('page', '1'));

        if ($request->boolean('partial')) {
            return view('public.partials.latest-posts-items', [
                'posts' => $this->latestPosts($page),
            ]);
        }

        return view('public.home', [
            ...$this->portal->sharedLayoutData(),
            ...$this->homeData($page),
            'seo' => $this->seo->home(),
        ]);
    }

    /**
     * Beranda di-cache untuk halaman pertama saja; halaman berikutnya diambil
     * langsung supaya "Muat Lebih Banyak" tidak pernah menampilkan data basi.
     *
     * @return array<string, mixed>
     */
    private function homeData(int $page): array
    {
        if ($page !== 1) {
            return $this->buildHomeData($page);
        }

        $payload = $this->cache->remember('home', 300, fn (): array => $this->encode($this->buildHomeData(1)));

        return $this->decode($payload);
    }

    /**
     * @return array<string, mixed>
     */
    private function buildHomeData(int $page): array
    {
        $heroSlides = Post::query()
            ->headlines()
            ->with(['category.parent', 'author', 'featuredMedia'])
            ->limit(5)
            ->get();

        if ($heroSlides->isEmpty()) {
            $heroSlides = Post::query()
                ->published()
                ->with(['category.parent', 'author', 'featuredMedia'])
                ->latest('published_at')
                ->limit(5)
                ->get();
        }

        $heroIds = $heroSlides->pluck('id')->all();

        $heroCompanions = Post::query()
            ->published()
            ->when($heroIds !== [], fn ($q) => $q->whereNotIn('id', $heroIds))
            ->with(['category.parent', 'featuredMedia'])
            ->latest('published_at')
            ->limit(3)
            ->get();

        if ($heroCompanions->isEmpty() && $heroSlides->count() > 1) {
            $heroCompanions = $heroSlides->slice(1, 3)->values();
        }

        $latestPosts = $this->latestPosts($page);

        return [
            'heroSlides' => $heroSlides,
            'heroCompanions' => $heroCompanions,
            'latestPosts' => $latestPosts,
            'categoryHighlights' => collect(['madura', 'pemerintahan', 'pariwisata'])
                ->mapWithKeys(fn (string $slug) => [$slug => $this->portal->categoryHighlightPosts($slug, 3)]),
        ];
    }

    /**
     * @param  array<string, mixed>  $data
     * @return array<string, mixed>
     */
    private function encode(array $data): array
    {
        return [
            'heroSlides' => EloquentPayload::collection($this->models($data['heroSlides'] ?? [])),
            'heroCompanions' => EloquentPayload::collection($this->models($data['heroCompanions'] ?? [])),
            'latestPosts' => $this->encodePaginator($data['latestPosts'] ?? null),
            'categoryHighlights' => collect($this->asArray($data['categoryHighlights'] ?? []))
                ->map(static fn (mixed $group): array => EloquentPayload::collection(self::models($group)))
                ->all(),
        ];
    }

    /**
     * @param  array<string, mixed>  $payload
     * @return array<string, mixed>
     */
    private function decode(array $payload): array
    {
        $highlights = $this->asArray($payload['categoryHighlights'] ?? []);

        return [
            'heroSlides' => EloquentPayload::toCollection($this->asArray($payload['heroSlides'] ?? []), Post::class),
            'heroCompanions' => EloquentPayload::toCollection($this->asArray($payload['heroCompanions'] ?? []), Post::class),
            'latestPosts' => EloquentPayload::toPaginator($this->asArray($payload['latestPosts'] ?? []), Post::class),
            'categoryHighlights' => collect($highlights)
                ->map(static fn (mixed $group): EloquentCollection => EloquentPayload::toCollection(
                    is_array($group) ? $group : [],
                    Post::class,
                )),
        ];
    }

    /**
     * @return array<string, mixed>
     */
    private function encodePaginator(mixed $paginator): array
    {
        if (! $paginator instanceof LengthAwarePaginator) {
            return EloquentPayload::paginatorPayload([], 0, 6, 1);
        }

        return EloquentPayload::paginatorPayload(
            $paginator->items(),
            $paginator->total(),
            $paginator->perPage(),
            $paginator->currentPage(),
        );
    }

    /**
     * @return array<int, Model>
     */
    private static function models(mixed $models): array
    {
        if (! is_iterable($models)) {
            return [];
        }

        $result = [];

        foreach ($models as $model) {
            if ($model instanceof Model) {
                $result[] = $model;
            }
        }

        return $result;
    }

    /**
     * @return array<string, mixed>
     */
    private function asArray(mixed $value): array
    {
        return is_array($value) ? $value : [];
    }

    /**
     * @return LengthAwarePaginator<int, Post>
     */
    private function latestPosts(int $page = 1): LengthAwarePaginator
    {
        return Post::query()
            ->published()
            ->with(['category.parent', 'author', 'featuredMedia'])
            ->latest('published_at')
            ->paginate(6, ['*'], 'page', $page)
            ->withQueryString();
    }
}
