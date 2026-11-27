<?php

namespace App\Http\Controllers\Admin;

use App\Concerns\InvalidatesPublicCache;
use App\Http\Controllers\Controller;
use App\Http\Requests\Admin\TagIndexRequest;
use App\Http\Requests\Admin\TagStoreRequest;
use App\Http\Requests\Admin\TagUpdateRequest;
use App\Models\ActivityLog;
use App\Models\Tag;
use App\Services\SlugService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Gate;
use Inertia\Inertia;
use Inertia\Response;

class TagController extends Controller
{
    use InvalidatesPublicCache;

    public function __construct(private readonly SlugService $slugs) {}

    public function index(TagIndexRequest $request): Response
    {
        $user = $request->user();

        return Inertia::render('admin/tags/index', [
            'tags' => $this->presentTags(),
            'can' => [
                'create' => $user !== null && Gate::forUser($user)->allows('create', Tag::class),
            ],
        ]);
    }

    public function create(Request $request): Response
    {
        $this->authorize('create', Tag::class);
        $user = $request->user();

        return Inertia::render('admin/tags/form', [
            'tag' => null,
            'can' => [
                'update' => $user !== null && Gate::forUser($user)->allows('create', Tag::class),
            ],
        ]);
    }

    public function store(TagStoreRequest $request): RedirectResponse
    {
        $this->invalidatePublicCache();
        $name = $request->string('name')->toString();

        $slug = $request->filled('slug')
            ? $request->string('slug')->toString()
            : $this->slugs->generateUnique($name, ignorePostId: null);

        $tag = Tag::create([
            'name' => $name,
            'slug' => $slug,
        ]);

        ActivityLog::record($this->userId(), 'tag.buat', $tag->name, $request->ip());
        Inertia::flash('toast', ['type' => 'success', 'message' => 'Tag berhasil disimpan.']);

        return to_route('admin.tags.index');
    }

    public function edit(Request $request, Tag $tag): Response
    {
        $this->authorize('update', $tag);
        $user = $request->user();

        return Inertia::render('admin/tags/form', [
            'tag' => $this->presentTag($tag),
            'can' => [
                'update' => $user !== null && Gate::forUser($user)->allows('update', $tag),
            ],
        ]);
    }

    public function update(TagUpdateRequest $request, Tag $tag): RedirectResponse
    {
        $this->invalidatePublicCache();
        $name = $request->string('name')->toString();

        $slug = $request->filled('slug')
            ? $request->string('slug')->toString()
            : $this->slugs->generateUnique($name, ignorePostId: null);

        $tag->update([
            'name' => $name,
            'slug' => $slug,
        ]);

        ActivityLog::record($this->userId(), 'tag.ubah', $tag->name, $request->ip());
        Inertia::flash('toast', ['type' => 'success', 'message' => 'Tag berhasil diperbarui.']);

        return to_route('admin.tags.index');
    }

    public function destroy(Request $request, Tag $tag): RedirectResponse
    {
        $this->invalidatePublicCache();
        $this->authorize('delete', $tag);

        ActivityLog::record($this->userId(), 'tag.hapus', $tag->name, $request->ip());
        $tag->delete();

        Inertia::flash('toast', ['type' => 'success', 'message' => 'Tag berhasil dihapus.']);

        return to_route('admin.tags.index');
    }

    /**
     * @return list<array{id: int, name: string, slug: string, post_count: int}>
     */
    private function presentTags(): array
    {
        return array_values(Tag::query()
            ->withCount('posts')
            ->orderBy('name')
            ->get()
            ->map(static fn (Tag $tag): array => [
                'id' => $tag->id,
                'name' => $tag->name,
                'slug' => $tag->slug,
                'post_count' => (int) $tag->posts_count,
            ])
            ->all());
    }

    /**
     * @return array{id: int, name: string, slug: string}
     */
    private function presentTag(Tag $tag): array
    {
        return [
            'id' => $tag->id,
            'name' => $tag->name,
            'slug' => $tag->slug,
        ];
    }

    private function userId(): ?int
    {
        $id = auth()->id();

        return is_int($id) ? $id : null;
    }
}
