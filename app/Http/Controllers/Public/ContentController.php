<?php

namespace App\Http\Controllers\Public;

use App\Http\Controllers\Controller;
use App\Models\Category;
use App\Models\Page;
use App\Models\Post;
use App\Services\PublicPortalService;
use App\Services\SeoService;
use App\Services\ViewCounterService;
use Illuminate\View\View;

class ContentController extends Controller
{
    public function __construct(
        private readonly PublicPortalService $portal,
        private readonly ArchiveController $archiveController,
        private readonly ViewCounterService $viewCounter,
        private readonly SeoService $seo,
    ) {}

    public function show(string $slug): View
    {
        $post = Post::query()
            ->published()
            ->where('slug', $slug)
            ->with(['category.parent', 'author', 'featuredMedia', 'tags'])
            ->first();

        if ($post) {
            $this->viewCounter->record($post);

            $relatedPosts = Post::query()
                ->published()
                ->where('id', '!=', $post->id)
                ->orderByRaw('CASE WHEN category_id = ? THEN 0 ELSE 1 END', [$post->category_id])
                ->with(['category', 'featuredMedia'])
                ->latest('published_at')
                ->limit(3)
                ->get();

            return view('public.posts.show', [
                ...$this->portal->sharedLayoutData(),
                'post' => $post,
                'relatedPosts' => $relatedPosts,
                'seo' => $this->seo->post($post),
            ]);
        }

        $page = Page::query()
            ->published()
            ->where('slug', $slug)
            ->first();

        if ($page) {
            return view('public.pages.show', [
                ...$this->portal->sharedLayoutData(),
                'page' => $page,
                'seo' => $this->seo->page($page),
            ]);
        }

        if (Category::query()->where('slug', $slug)->whereNull('parent_id')->exists()) {
            return $this->archiveController->category($slug);
        }

        abort(404);
    }
}
