<?php

namespace App\Http\Controllers\Public;

use App\Http\Controllers\Controller;
use App\Models\Post;
use Illuminate\Http\Response;

class FeedController extends Controller
{
    public function index(): Response
    {
        $posts = Post::query()
            ->published()
            ->with(['category:id,name,slug', 'author:id,name,slug'])
            ->latest('published_at')
            ->limit(20)
            ->get();

        return response()
            ->view('public.feed', [
                'posts' => $posts,
                'lastBuildAt' => optional($posts->first())->published_at ?? now(),
            ], 200)
            ->header('Content-Type', 'application/rss+xml; charset=UTF-8');
    }
}
