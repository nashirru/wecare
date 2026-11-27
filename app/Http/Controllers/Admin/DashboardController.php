<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\Post;
use App\Services\ViewCounterService;
use Illuminate\Http\Request;
use Inertia\Inertia;
use Inertia\Response;

class DashboardController extends Controller
{
    public function __construct(private readonly ViewCounterService $views) {}

    public function index(Request $request): Response
    {
        $author = $request->user();

        $baseQuery = Post::query()->when(
            ! $author->isEditorialStaff(),
            fn ($query) => $query->where('author_id', $author->id),
        );

        $statusCounts = (clone $baseQuery)
            ->selectRaw('status, COUNT(*) as total')
            ->groupBy('status')
            ->pluck('total', 'status');

        $reviewQueue = (clone $baseQuery)
            ->where('status', 'review')
            ->with(['author:id,name,slug', 'category:id,name,slug'])
            ->latest('updated_at')
            ->limit(5)
            ->get()
            ->map(fn (Post $post) => $this->presentPost($post));

        $scheduled = (clone $baseQuery)
            ->where(function ($query): void {
                $query->where('status', 'scheduled')
                    ->orWhere(function ($sub): void {
                        $sub->where('status', 'published')->where('published_at', '>', now());
                    });
            })
            ->with(['author:id,name,slug', 'category:id,name,slug'])
            ->orderBy('published_at')
            ->limit(5)
            ->get()
            ->map(fn (Post $post) => $this->presentPost($post));

        $popular = (clone $baseQuery)
            ->published()
            ->with(['category:id,name,slug', 'author:id,name,slug'])
            ->orderByDesc('views')
            ->limit(5)
            ->get()
            ->map(fn (Post $post) => $this->presentPost($post));

        $viewSeries = $this->views->series(30);

        return Inertia::render('dashboard', [
            'stats' => [
                'byStatus' => [
                    'draft' => (int) $statusCounts->get('draft', 0),
                    'review' => (int) $statusCounts->get('review', 0),
                    'scheduled' => (int) $statusCounts->get('scheduled', 0),
                    'published' => (int) $statusCounts->get('published', 0),
                ],
                'views_7_days' => $this->views->totalForDays($viewSeries, 7),
                'views_30_days' => $this->views->totalForDays($viewSeries, 30),
            ],
            'viewSeries' => $viewSeries,
            'reviewQueue' => $reviewQueue,
            'scheduledPosts' => $scheduled,
            'popularPosts' => $popular,
        ]);
    }

    /**
     * @return array<string, mixed>
     */
    private function presentPost(Post $post): array
    {
        return [
            'id' => $post->id,
            'title' => $post->title,
            'slug' => $post->slug,
            'status' => $post->status->value,
            'views' => $post->views,
            'published_at' => $post->published_at?->toIso8601String(),
            'updated_at' => $post->updated_at?->toIso8601String(),
            'author' => $post->author?->only(['id', 'name', 'slug']),
            'category' => $post->category?->only(['id', 'name', 'slug']),
            'edit_url' => route('admin.articles.edit', $post),
            'view_url' => $post->status->value === 'published' && $post->published_at?->isPast()
                ? url('/'.$post->slug)
                : null,
        ];
    }
}
