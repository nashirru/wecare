<?php

namespace App\Http\Controllers\Admin;

use App\Concerns\InvalidatesPublicCache;
use App\Http\Controllers\Controller;
use App\Http\Requests\Admin\PageIndexRequest;
use App\Http\Requests\Admin\PageStoreRequest;
use App\Http\Requests\Admin\PageUpdateRequest;
use App\Models\ActivityLog;
use App\Models\Page;
use App\Services\ContentSanitizerService;
use App\Services\SlugService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Gate;
use Inertia\Inertia;
use Inertia\Response;

class PageController extends Controller
{
    use InvalidatesPublicCache;

    public function __construct(
        private readonly ContentSanitizerService $sanitizer,
        private readonly SlugService $slugs,
    ) {}

    public function index(PageIndexRequest $request): Response
    {
        $user = $request->user();

        return Inertia::render('admin/pages/index', [
            'pages' => $this->presentPages(),
            'can' => [
                'create' => $user !== null && Gate::forUser($user)->allows('create', Page::class),
            ],
        ]);
    }

    public function create(Request $request): Response
    {
        $this->authorize('create', Page::class);
        $user = $request->user();

        return Inertia::render('admin/pages/form', [
            'page' => null,
            'can' => [
                'update' => $user !== null && Gate::forUser($user)->allows('create', Page::class),
            ],
        ]);
    }

    public function store(PageStoreRequest $request): RedirectResponse
    {
        $this->invalidatePublicCache();
        $title = $request->string('title')->toString();

        $slug = $request->filled('slug')
            ? $request->string('slug')->toString()
            : $this->slugs->generateUnique($title, ignorePostId: null, ignorePageId: null);

        $page = Page::create([
            'title' => $title,
            'slug' => $slug,
            'body' => $this->sanitizer->sanitize($request->string('body')->toString()),
            'is_published' => $request->boolean('is_published'),
        ]);

        ActivityLog::record($this->userId(), 'halaman.buat', $page->title, $request->ip());
        Inertia::flash('toast', ['type' => 'success', 'message' => 'Halaman berhasil disimpan.']);

        return to_route('admin.pages.index');
    }

    public function edit(Request $request, Page $page): Response
    {
        $this->authorize('update', $page);
        $user = $request->user();

        return Inertia::render('admin/pages/form', [
            'page' => $this->presentPage($page),
            'can' => [
                'update' => $user !== null && Gate::forUser($user)->allows('update', $page),
            ],
        ]);
    }

    public function update(PageUpdateRequest $request, Page $page): RedirectResponse
    {
        $this->invalidatePublicCache();
        $title = $request->string('title')->toString();

        $slug = $request->filled('slug')
            ? $request->string('slug')->toString()
            : $this->slugs->generateUnique($title, ignorePostId: null, ignorePageId: $page->id);

        $page->update([
            'title' => $title,
            'slug' => $slug,
            'body' => $this->sanitizer->sanitize($request->string('body')->toString()),
            'is_published' => $request->boolean('is_published'),
        ]);

        ActivityLog::record($this->userId(), 'halaman.ubah', $page->title, $request->ip());
        Inertia::flash('toast', ['type' => 'success', 'message' => 'Halaman berhasil diperbarui.']);

        return to_route('admin.pages.index');
    }

    public function destroy(Request $request, Page $page): RedirectResponse
    {
        $this->invalidatePublicCache();
        $this->authorize('delete', $page);

        ActivityLog::record($this->userId(), 'halaman.hapus', $page->title, $request->ip());
        $page->delete();

        Inertia::flash('toast', ['type' => 'success', 'message' => 'Halaman berhasil dihapus.']);

        return to_route('admin.pages.index');
    }

    /**
     * @return list<array{id: int, title: string, slug: string, is_published: bool, updated_at: string|null}>
     */
    private function presentPages(): array
    {
        return array_values(Page::query()
            ->latest('updated_at')
            ->get(['id', 'title', 'slug', 'is_published', 'updated_at'])
            ->map(static fn (Page $page): array => [
                'id' => $page->id,
                'title' => $page->title,
                'slug' => $page->slug,
                'is_published' => (bool) $page->is_published,
                'updated_at' => $page->updated_at?->toISOString(),
            ])
            ->all());
    }

    /**
     * @return array{id: int, title: string, slug: string, body: string, is_published: bool}
     */
    private function presentPage(Page $page): array
    {
        return [
            'id' => $page->id,
            'title' => $page->title,
            'slug' => $page->slug,
            'body' => $page->body,
            'is_published' => (bool) $page->is_published,
        ];
    }

    private function userId(): ?int
    {
        $id = auth()->id();

        return is_int($id) ? $id : null;
    }
}
