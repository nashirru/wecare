<?php

namespace App\Http\Controllers\Admin;

use App\Concerns\InvalidatesPublicCache;
use App\Enums\PostStatus;
use App\Http\Controllers\Controller;
use App\Http\Requests\Admin\ArticleAutosaveRequest;
use App\Http\Requests\Admin\ArticleBulkRequest;
use App\Http\Requests\Admin\ArticleIndexRequest;
use App\Http\Requests\Admin\ArticleStoreRequest;
use App\Http\Requests\Admin\ArticleUpdateRequest;
use App\Models\ActivityLog;
use App\Models\Category;
use App\Models\Media;
use App\Models\Post;
use App\Models\Tag;
use App\Models\User;
use App\Services\ContentSanitizerService;
use App\Services\GamblingKeywordService;
use App\Services\ImageUploadService;
use App\Services\SlugService;
use App\Support\Pagination;
use Carbon\CarbonInterface;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Pagination\LengthAwarePaginator;
use Illuminate\Support\Facades\Gate;
use Illuminate\Support\Str;
use Inertia\Inertia;
use Inertia\Response;

class ArticleController extends Controller
{
    use InvalidatesPublicCache;

    public function __construct(
        private readonly ContentSanitizerService $sanitizer,
        private readonly GamblingKeywordService $gambling,
        private readonly SlugService $slugs,
        private readonly ImageUploadService $images,
    ) {}

    public function index(ArticleIndexRequest $request): Response
    {
        $user = $request->user();

        if (! $user instanceof User) {
            abort(401);
        }

        $query = Post::query()
            ->with(['author:id,name,slug', 'category:id,name,slug'])
            ->when(! $user->isEditorialStaff(), static fn ($builder) => $builder->where('author_id', $user->id))
            ->when($request->filled('q'), static function ($builder) use ($request): void {
                $search = '%'.$request->string('q')->toString().'%';
                $builder->where(static function ($nested) use ($search): void {
                    $nested->where('title', 'like', $search)
                        ->orWhere('slug', 'like', $search)
                        ->orWhere('excerpt', 'like', $search);
                });
            })
            ->when($request->filled('status'), static fn ($builder) => $builder->where('status', $request->string('status')->toString()))
            ->when($request->filled('category_id'), static fn ($builder) => $builder->where('category_id', $request->integer('category_id')))
            ->when($request->filled('date_from'), static fn ($builder) => $builder->whereDate('published_at', '>=', $request->date('date_from')))
            ->when($request->filled('date_to'), static fn ($builder) => $builder->whereDate('published_at', '<=', $request->date('date_to')))
            ->latest('updated_at');

        /** @var LengthAwarePaginator<int|string, mixed> $paginator */
        $paginator = $query->paginate($request->integer('per_page', 15))->withQueryString();

        return Inertia::render('admin/articles/index', [
            'articles' => Pagination::toArray($paginator),
            'filters' => [
                'q' => $request->string('q')->toString(),
                'status' => $request->string('status')->toString(),
                'category_id' => $request->input('category_id'),
                'date_from' => $request->string('date_from')->toString(),
                'date_to' => $request->string('date_to')->toString(),
            ],
            'categories' => $this->categoryOptions(),
            'can' => [
                'create' => Gate::forUser($user)->allows('create', Post::class),
                'publish' => Gate::forUser($user)->allows('publish', Post::class),
                'headline' => Gate::forUser($user)->allows('manageHeadline', Post::class),
                'bulk' => Gate::forUser($user)->allows('publish', Post::class),
            ],
        ]);
    }

    public function create(Request $request): Response
    {
        $this->authorize('create', Post::class);

        return Inertia::render('admin/articles/editor', [
            'post' => null,
            ...$this->editorOptions($request, null),
        ]);
    }

    private function featuredMediaId(Request $request): ?int
    {
        if ($request->hasFile('featured_image')) {
            $uploaded = $this->images->store($request->file('featured_image'));

            return Media::create([
                'path' => $uploaded['path'], 'alt' => $request->string('image_caption')->toString(),
                'mime' => $uploaded['mime'], 'size' => $uploaded['size'], 'width' => $uploaded['width'],
                'height' => $uploaded['height'], 'variants' => $uploaded['variants'], 'uploaded_by' => $this->userId(),
            ])->id;
        }

        return $request->input('featured_media_id') !== null ? $request->integer('featured_media_id') : null;
    }

    public function store(ArticleStoreRequest $request): RedirectResponse
    {
        $this->invalidatePublicCache();
        $user = $request->user();

        if (! $user instanceof User) {
            abort(401);
        }

        $status = PostStatus::from($request->string('status')->toString());
        $this->authorizeStatusChange($user, PostStatus::Draft, $status);

        if ($request->boolean('is_headline')) {
            $this->authorize('manageHeadline', Post::class);
        }

        $body = $this->sanitizer->sanitize($request->string('body')->toString());
        $plainBody = $this->sanitizer->plainText($body);
        $title = $request->string('title')->toString();
        $excerpt = $request->filled('excerpt')
            ? $request->string('excerpt')->toString()
            : Str::limit($plainBody, 220);

        $matches = $this->gambling->detect($title.' '.$plainBody.' '.$excerpt.' '.$request->string('seo_title')->toString());
        $held = $matches !== [] && $status->isPublishedOrScheduled();

        [$status, $publishedAt] = $this->resolvePublication($status, $request->date('published_at'));

        if ($held) {
            $status = PostStatus::Draft;
            $publishedAt = null;
        }

        $slug = $request->filled('slug')
            ? $request->string('slug')->toString()
            : $this->slugs->generateUnique($title);

        /** @var array<int, int> $tagIds */
        $tagIds = array_values(array_map('intval', $request->array('tags')));

        $featuredMediaId = $this->featuredMediaId($request);

        $post = Post::create([
            'author_id' => $user->id,
            'category_id' => $request->integer('category_id'),
            'title' => $title,
            'slug' => $slug,
            'excerpt' => $excerpt,
            'body' => $body,
            'featured_media_id' => $featuredMediaId,
            'image_caption' => $request->string('image_caption')->toString() ?: null,
            'status' => $status,
            'is_headline' => ! $held && $request->boolean('is_headline'),
            'headline_order' => $request->input('headline_order') !== null ? $request->integer('headline_order') : null,
            'published_at' => $publishedAt,
            'seo_title' => $request->string('seo_title')->toString() ?: null,
            'seo_description' => $request->string('seo_description')->toString() ?: null,
        ]);

        $post->tags()->sync($tagIds);

        if ($held) {
            ActivityLog::record(
                $user->id,
                'artikel.ditahan',
                $post->title.' — kata kunci: '.implode(', ', $matches),
                $request->ip(),
            );
            Inertia::flash('toast', [
                'type' => 'warning',
                'message' => 'Artikel ditahan sebagai draft karena kata kunci judi: '.implode(', ', $matches).'. Periksa kembali sebelum terbit.',
            ]);
        } else {
            ActivityLog::record($user->id, $status === PostStatus::Published ? 'artikel.terbit' : 'artikel.buat', $post->title, $request->ip());
            Inertia::flash('toast', [
                'type' => 'success',
                'message' => $status === PostStatus::Published ? 'Artikel berhasil diterbitkan.' : 'Artikel berhasil disimpan.',
            ]);
        }

        return to_route('admin.articles.edit', $post);
    }

    public function edit(Request $request, Post $post): Response
    {
        $user = $request->user();

        if (! $user instanceof User) {
            abort(401);
        }

        $this->authorize('view', $post);

        return Inertia::render('admin/articles/editor', [
            'post' => $this->presentPostForEditor($post),
            ...$this->editorOptions($request, $post),
        ]);
    }

    public function update(ArticleUpdateRequest $request, Post $post): RedirectResponse
    {
        $this->invalidatePublicCache();
        $user = $request->user();

        if (! $user instanceof User) {
            abort(401);
        }

        $status = PostStatus::from($request->string('status')->toString());
        $this->authorizeStatusChange($user, $post->status, $status);

        if ($request->boolean('is_headline')) {
            $this->authorize('manageHeadline', Post::class);
        }

        $body = $this->sanitizer->sanitize($request->string('body')->toString());
        $plainBody = $this->sanitizer->plainText($body);
        $title = $request->string('title')->toString();
        $excerpt = $request->filled('excerpt')
            ? $request->string('excerpt')->toString()
            : Str::limit($plainBody, 220);

        $matches = $this->gambling->detect($title.' '.$plainBody.' '.$excerpt.' '.$request->string('seo_title')->toString());
        $held = $matches !== [] && $status->isPublishedOrScheduled() && $post->status !== $status;

        [$status, $publishedAt] = $this->resolvePublication($status, $request->date('published_at'), $post->published_at);

        if ($held) {
            $status = PostStatus::Draft;
            $publishedAt = null;
        }

        $slug = $request->filled('slug')
            ? $request->string('slug')->toString()
            : ($post->slug !== '' ? $post->slug : $this->slugs->generateUnique($title, $post->id));

        /** @var array<int, int> $tagIds */
        $tagIds = array_values(array_map('intval', $request->array('tags')));

        $action = match (true) {
            $held => 'artikel.ditahan',
            $status === PostStatus::Published && $post->status !== PostStatus::Published => 'artikel.terbit',
            default => 'artikel.ubah',
        };

        if ($held) {
            Inertia::flash('toast', [
                'type' => 'warning',
                'message' => 'Terbitan ditahan karena kata kunci judi: '.implode(', ', $matches).'. Status dikembalikan ke draft.',
            ]);
        } else {
            Inertia::flash('toast', ['type' => 'success', 'message' => 'Artikel berhasil diperbarui.']);
        }

        $featuredMediaId = $this->featuredMediaId($request);

        $post->update([
            'category_id' => $request->integer('category_id'),
            'title' => $title,
            'slug' => $slug,
            'excerpt' => $excerpt,
            'body' => $body,
            'featured_media_id' => $featuredMediaId,
            'image_caption' => $request->string('image_caption')->toString() ?: null,
            'status' => $status,
            'is_headline' => ! $held && $request->boolean('is_headline'),
            'headline_order' => $request->input('headline_order') !== null ? $request->integer('headline_order') : null,
            'published_at' => $publishedAt,
            'seo_title' => $request->string('seo_title')->toString() ?: null,
            'seo_description' => $request->string('seo_description')->toString() ?: null,
        ]);

        $post->tags()->sync($tagIds);
        ActivityLog::record(
            $user->id,
            $action,
            $post->title.($held ? ' — kata kunci: '.implode(', ', $matches) : ''),
            $request->ip(),
        );

        return to_route('admin.articles.edit', $post);
    }

    public function autosave(ArticleAutosaveRequest $request, Post $post): JsonResponse
    {
        $this->invalidatePublicCache();
        $data = $request->validated();
        unset($data['tags']);

        if (array_key_exists('body', $data)) {
            $data['body'] = $this->sanitizer->sanitize($request->string('body')->toString());
        }

        if ($data !== []) {
            $post->fill($data)->save();
        }

        if ($request->has('tags')) {
            /** @var array<int, int> $tagIds */
            $tagIds = array_values(array_map('intval', $request->array('tags')));
            $post->tags()->sync($tagIds);
        }

        return response()->json([
            'saved_at' => now()->toISOString(),
            'title' => $post->title,
            'body' => $post->body,
        ]);
    }

    public function destroy(Request $request, Post $post): RedirectResponse
    {
        $this->invalidatePublicCache();
        $this->authorize('delete', $post);
        $user = $request->user();

        ActivityLog::record($user?->id, 'artikel.hapus', $post->title, $request->ip());
        $post->delete();

        Inertia::flash('toast', ['type' => 'success', 'message' => 'Artikel dipindahkan ke sampah.']);

        return to_route('admin.articles.index');
    }

    public function bulk(ArticleBulkRequest $request): RedirectResponse
    {
        $this->invalidatePublicCache();
        $user = $request->user();

        if (! $user instanceof User) {
            abort(401);
        }

        /** @var array<int, int> $ids */
        $ids = array_values(array_map('intval', $request->array('ids')));
        $action = $request->string('action')->toString();
        $posts = Post::query()->whereKey($ids)->get();
        $changed = 0;
        $skipped = 0;

        foreach ($posts as $post) {
            if ($action === 'delete' && Gate::forUser($user)->allows('delete', $post)) {
                ActivityLog::record($user->id, 'artikel.hapus', $post->title, $request->ip());
                $post->delete();
                $changed++;

                continue;
            }

            if ($action === 'draft' && Gate::forUser($user)->allows('update', $post)) {
                $post->update(['status' => PostStatus::Draft, 'published_at' => null, 'is_headline' => false]);
                ActivityLog::record($user->id, 'artikel.ubah', $post->title.' → draft', $request->ip());
                $changed++;

                continue;
            }

            if ($action === 'publish' && Gate::forUser($user)->allows('publish', $post)) {
                $plain = $this->sanitizer->plainText($post->body);
                $matches = $this->gambling->detect($post->title.' '.$plain.' '.$post->excerpt);

                if ($matches !== []) {
                    ActivityLog::record($user->id, 'artikel.ditahan', $post->title.' — kata kunci: '.implode(', ', $matches), $request->ip());
                    $skipped++;

                    continue;
                }

                $post->update([
                    'status' => PostStatus::Published,
                    'published_at' => $post->published_at?->isPast() ? $post->published_at : now(),
                ]);
                ActivityLog::record($user->id, 'artikel.terbit', $post->title, $request->ip());
                $changed++;

                continue;
            }

            $skipped++;
        }

        $message = $changed > 0 ? "{$changed} artikel berhasil diperbarui." : 'Tidak ada artikel yang diubah.';

        if ($skipped > 0) {
            $message .= " {$skipped} artikel dilewati karena aturan hak akses atau kata kunci judi.";
        }

        Inertia::flash('toast', ['type' => $skipped > 0 ? 'warning' : 'success', 'message' => $message]);

        return to_route('admin.articles.index');
    }

    /**
     * @return list<array{id: int, name: string, slug: string}>
     */
    private function categoryOptions(): array
    {
        return array_values(Category::query()
            ->orderBy('order')
            ->orderBy('name')
            ->get(['id', 'name', 'slug'])
            ->map(static fn (Category $category): array => [
                'id' => $category->id,
                'name' => $category->name,
                'slug' => $category->slug,
            ])
            ->all());
    }

    /**
     * @return array<string, mixed>
     */
    private function editorOptions(Request $request, ?Post $post): array
    {
        $user = $request->user();

        return [
            'categories' => $this->categoryOptions(),
            'tags' => Tag::query()->orderBy('name')->get(['id', 'name', 'slug'])->map(static fn (Tag $tag): array => [
                'id' => $tag->id,
                'name' => $tag->name,
                'slug' => $tag->slug,
            ])->all(),
            'media' => $user !== null && Gate::forUser($user)->allows('viewAny', Media::class)
                ? Media::query()->latest()->limit(100)->get(['id', 'path', 'alt', 'mime'])->map(static fn (Media $media): array => [
                    'id' => $media->id,
                    'url' => $media->url,
                    'alt' => $media->alt,
                ])->all()
                : [],
            'statusOptions' => array_map(static fn (PostStatus $status): array => [
                'value' => $status->value,
                'label' => $status->label(),
            ], PostStatus::cases()),
            'can' => [
                'createMedia' => $user !== null && Gate::forUser($user)->allows('create', Media::class),
                'update' => $post === null || ($user !== null && Gate::forUser($user)->allows('update', $post)),
                'publish' => $user !== null && Gate::forUser($user)->allows('publish', Post::class),
                'schedule' => $user !== null && Gate::forUser($user)->allows('schedule', Post::class),
                'headline' => $user !== null && Gate::forUser($user)->allows('manageHeadline', Post::class),
            ],
            'csrf_token' => csrf_token(),
        ];
    }

    /**
     * @return array<string, mixed>
     */
    private function presentPostForEditor(Post $post): array
    {
        return [
            'id' => $post->id,
            'title' => $post->title,
            'slug' => $post->slug,
            'excerpt' => $post->excerpt,
            'body' => $post->body,
            'category_id' => $post->category_id,
            'tags' => $post->tags->pluck('id')->all(),
            'featured_media_id' => $post->featured_media_id,
            'image_caption' => $post->image_caption,
            'status' => $post->status->value,
            'published_at' => $post->published_at?->format('Y-m-d\TH:i'),
            'is_headline' => $post->is_headline,
            'headline_order' => $post->headline_order,
            'seo_title' => $post->seo_title,
            'seo_description' => $post->seo_description,
            'views' => $post->views,
            'updated_at' => $post->updated_at?->toISOString(),
            'view_url' => $post->status === PostStatus::Published && $post->published_at?->isPast()
                ? url('/'.$post->slug)
                : null,
        ];
    }

    private function userId(): ?int
    {
        $id = auth()->id();

        return is_int($id) ? $id : null;
    }

    private function authorizeStatusChange(User $user, PostStatus $from, PostStatus $to): void
    {
        if ($to === PostStatus::Published && $from !== $to) {
            Gate::forUser($user)->authorize('publish', Post::class);
        }

        if ($to === PostStatus::Scheduled && $from !== $to) {
            Gate::forUser($user)->authorize('schedule', Post::class);
        }
    }

    /**
     * @return array{0: PostStatus, 1: CarbonInterface|null}
     */
    private function resolvePublication(PostStatus $status, ?CarbonInterface $publishedAt, ?CarbonInterface $existing = null): array
    {
        if ($status === PostStatus::Scheduled) {
            return [PostStatus::Scheduled, $publishedAt ?? $existing];
        }

        if ($status !== PostStatus::Published) {
            return [$status, null];
        }

        if ($publishedAt !== null && $publishedAt->isFuture()) {
            return [PostStatus::Scheduled, $publishedAt];
        }

        return [PostStatus::Published, $publishedAt ?? $existing ?? now()];
    }
}
