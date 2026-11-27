<?php

namespace App\Http\Controllers\Public;

use App\Http\Controllers\Controller;
use App\Models\Post;
use App\Services\PublicCacheService;
use App\Services\PublicPortalService;
use App\Services\SeoService;
use Illuminate\Contracts\Pagination\LengthAwarePaginator;
use Illuminate\Http\Request;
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

        $data = $page === 1
            ? $this->cache->remember('home', 300, fn (): array => $this->homeData())
            : $this->homeData($page);

        return view('public.home', [
            ...$this->portal->sharedLayoutData(),
            ...$data,
            'seo' => $this->seo->home(),
        ]);
    }

    /**
     * @return array<string, mixed>
     */
    private function homeData(int $page = 1): array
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

        return [
            'heroSlides' => $heroSlides,
            'heroCompanions' => $heroCompanions,
            'latestPosts' => $this->latestPosts($page),
            'categoryHighlights' => collect(['madura', 'pemerintahan', 'pariwisata'])
                ->mapWithKeys(fn (string $slug) => [$slug => $this->portal->categoryHighlightPosts($slug, 3)]),
        ];
    }

    /**
     * @return LengthAwarePaginator<int, Post>
     */
    private function latestPosts(int $page = 1)
    {
        return Post::query()
            ->published()
            ->with(['category.parent', 'author', 'featuredMedia'])
            ->latest('published_at')
            ->paginate(6, ['*'], 'page', $page)
            ->withQueryString();
    }
}
