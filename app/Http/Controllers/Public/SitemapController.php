<?php

namespace App\Http\Controllers\Public;

use App\Http\Controllers\Controller;
use App\Models\Category;
use App\Models\Page;
use App\Models\Post;
use App\Models\Tag;
use App\Models\User;
use Illuminate\Http\Response;
use Illuminate\Support\Carbon;

class SitemapController extends Controller
{
    public function index(): Response
    {
        $pages = Page::query()->published()->get(['slug', 'updated_at']);
        $categories = Category::query()->with('parent:id,slug')->orderBy('order')->get();
        $tags = Tag::query()->orderBy('name')->get(['slug', 'updated_at']);
        $authors = User::query()->where('is_active', true)->whereNotNull('slug')->orderBy('name')->get(['slug', 'updated_at']);

        return response()
            ->view('public.sitemap', [
                'pages' => $pages,
                'categories' => $categories,
                'tags' => $tags,
                'authors' => $authors,
                'posts' => Post::query()
                    ->published()
                    ->with(['category:id,slug,parent_id'])
                    ->orderByDesc('published_at')
                    ->limit(5000)
                    ->get(),
                'lastModified' => $this->latestUpdate(),
            ], 200)
            ->header('Content-Type', 'application/xml; charset=UTF-8');
    }

    private function latestUpdate(): ?Carbon
    {
        $value = Post::query()->published()->max('updated_at');

        return $value ? Carbon::parse($value) : null;
    }

    public function news(): Response
    {
        $posts = Post::query()
            ->published()
            ->where('published_at', '>=', now()->subHours(48))
            ->with('category:id,name,slug')
            ->latest('published_at')
            ->limit(1000)
            ->get();

        return response()
            ->view('public.news-sitemap', [
                'posts' => $posts,
                'siteName' => config('app.name'),
            ], 200)
            ->header('Content-Type', 'application/xml; charset=UTF-8');
    }
}
