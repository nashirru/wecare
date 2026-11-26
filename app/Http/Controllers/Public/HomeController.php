<?php

namespace App\Http\Controllers\Public;

use App\Http\Controllers\Controller;
use App\Models\Post;
use App\Services\PublicPortalService;
use Illuminate\Http\Request;
use Illuminate\View\View;

class HomeController extends Controller
{
    public function __construct(private readonly PublicPortalService $portal) {}

    public function index(Request $request): View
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

        $excludeHeroIds = $heroSlides->pluck('id')->all();

        $heroCompanions = Post::query()
            ->published()
            ->when($excludeHeroIds !== [], fn ($q) => $q->whereNotIn('id', $excludeHeroIds))
            ->with(['category.parent', 'featuredMedia'])
            ->latest('published_at')
            ->limit(3)
            ->get();

        if ($heroCompanions->isEmpty() && $heroSlides->count() > 1) {
            $heroCompanions = $heroSlides->slice(1, 3)->values();
        }

        $latestPosts = Post::query()
            ->published()
            ->with(['category.parent', 'author', 'featuredMedia'])
            ->latest('published_at')
            ->paginate(6)
            ->withQueryString();

        if ($request->boolean('partial')) {
            return view('public.partials.latest-posts-items', [
                'posts' => $latestPosts,
            ]);
        }

        $categoryHighlights = collect(['madura', 'pemerintahan', 'pariwisata'])
            ->mapWithKeys(fn (string $slug) => [$slug => $this->portal->categoryHighlightPosts($slug, 3)]);

        return view('public.home', [
            ...$this->portal->sharedLayoutData(),
            'heroSlides' => $heroSlides,
            'heroCompanions' => $heroCompanions,
            'latestPosts' => $latestPosts,
            'categoryHighlights' => $categoryHighlights,
        ]);
    }
}
