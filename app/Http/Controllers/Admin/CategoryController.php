<?php

namespace App\Http\Controllers\Admin;

use App\Concerns\InvalidatesPublicCache;
use App\Http\Controllers\Controller;
use App\Http\Requests\Admin\CategoryIndexRequest;
use App\Http\Requests\Admin\CategoryStoreRequest;
use App\Http\Requests\Admin\CategoryUpdateRequest;
use App\Models\ActivityLog;
use App\Models\Category;
use App\Services\SlugService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Gate;
use Illuminate\Validation\ValidationException;
use Inertia\Inertia;
use Inertia\Response;

class CategoryController extends Controller
{
    use InvalidatesPublicCache;

    public function __construct(private readonly SlugService $slugs) {}

    public function index(CategoryIndexRequest $request): Response
    {
        $user = $request->user();

        return Inertia::render('admin/categories/index', [
            'categories' => $this->presentCategories(),
            'can' => [
                'create' => $user !== null && Gate::forUser($user)->allows('create', Category::class),
            ],
        ]);
    }

    public function create(Request $request): Response
    {
        $this->authorize('create', Category::class);
        $user = $request->user();

        return Inertia::render('admin/categories/form', [
            'category' => null,
            'parents' => $this->parentOptions(null),
            'can' => [
                'update' => $user !== null && Gate::forUser($user)->allows('create', Category::class),
            ],
        ]);
    }

    public function store(CategoryStoreRequest $request): RedirectResponse
    {
        $this->invalidatePublicCache();
        $name = $request->string('name')->toString();

        $slug = $request->filled('slug')
            ? $request->string('slug')->toString()
            : $this->slugs->generateUnique($name, ignorePostId: null, ignoreCategoryId: null);

        $category = Category::create([
            'parent_id' => $request->input('parent_id') !== null ? $request->integer('parent_id') : null,
            'name' => $name,
            'slug' => $slug,
            'description' => $request->string('description')->toString() ?: null,
            'order' => $request->integer('order', 0),
            'show_in_menu' => $request->boolean('show_in_menu'),
            'menu_group' => $request->string('menu_group')->toString() ?: null,
        ]);

        ActivityLog::record($this->userId(), 'kategori.buat', $category->name, $request->ip());
        Inertia::flash('toast', ['type' => 'success', 'message' => 'Kategori berhasil disimpan.']);

        return to_route('admin.categories.index');
    }

    public function edit(Request $request, Category $category): Response
    {
        $this->authorize('update', $category);
        $user = $request->user();

        return Inertia::render('admin/categories/form', [
            'category' => $this->presentCategory($category),
            'parents' => $this->parentOptions($category),
            'can' => [
                'update' => $user !== null && Gate::forUser($user)->allows('update', $category),
            ],
        ]);
    }

    public function update(CategoryUpdateRequest $request, Category $category): RedirectResponse
    {
        $this->invalidatePublicCache();
        $name = $request->string('name')->toString();

        $slug = $request->filled('slug')
            ? $request->string('slug')->toString()
            : $this->slugs->generateUnique($name, ignorePostId: null, ignoreCategoryId: $category->id);

        $category->update([
            'parent_id' => $request->input('parent_id') !== null ? $request->integer('parent_id') : null,
            'name' => $name,
            'slug' => $slug,
            'description' => $request->string('description')->toString() ?: null,
            'order' => $request->integer('order', 0),
            'show_in_menu' => $request->boolean('show_in_menu'),
            'menu_group' => $request->string('menu_group')->toString() ?: null,
        ]);

        ActivityLog::record($this->userId(), 'kategori.ubah', $category->name, $request->ip());
        Inertia::flash('toast', ['type' => 'success', 'message' => 'Kategori berhasil diperbarui.']);

        return to_route('admin.categories.index');
    }

    public function destroy(Request $request, Category $category): RedirectResponse
    {
        $this->invalidatePublicCache();
        $this->authorize('delete', $category);

        if ($category->posts()->exists()) {
            throw ValidationException::withMessages([
                'category' => 'Kategori masih memiliki artikel. Pindahkan artikel terlebih dahulu.',
            ]);
        }

        if ($category->children()->exists()) {
            throw ValidationException::withMessages([
                'category' => 'Kategori masih memiliki subkategori. Hapus subkategori terlebih dahulu.',
            ]);
        }

        ActivityLog::record($this->userId(), 'kategori.hapus', $category->name, $request->ip());
        $category->delete();

        Inertia::flash('toast', ['type' => 'success', 'message' => 'Kategori berhasil dihapus.']);

        return to_route('admin.categories.index');
    }

    /**
     * @return list<array{id: int, name: string, slug: string, parent_id: int|null, order: int, show_in_menu: bool, menu_group: string|null, post_count: int}>
     */
    private function presentCategories(): array
    {
        return array_values(Category::query()
            ->withCount('posts')
            ->orderBy('order')
            ->orderBy('name')
            ->get()
            ->map(static fn (Category $category): array => [
                'id' => $category->id,
                'name' => $category->name,
                'slug' => $category->slug,
                'parent_id' => $category->parent_id,
                'order' => (int) $category->order,
                'show_in_menu' => (bool) $category->show_in_menu,
                'menu_group' => $category->menu_group,
                'post_count' => (int) $category->posts_count,
            ])
            ->all());
    }

    /**
     * @return list<array{id: int, name: string}>
     */
    private function parentOptions(?Category $category): array
    {
        $query = Category::query()->orderBy('order')->orderBy('name');

        if ($category !== null) {
            $query->where('id', '!=', $category->id);
        }

        return array_values($query
            ->get(['id', 'name'])
            ->map(static fn (Category $item): array => [
                'id' => $item->id,
                'name' => $item->name,
            ])
            ->all());
    }

    /**
     * @return array{id: int, name: string, slug: string, parent_id: int|null, description: string|null, order: int, show_in_menu: bool, menu_group: string|null}
     */
    private function presentCategory(Category $category): array
    {
        return [
            'id' => $category->id,
            'name' => $category->name,
            'slug' => $category->slug,
            'parent_id' => $category->parent_id,
            'description' => $category->description,
            'order' => (int) $category->order,
            'show_in_menu' => (bool) $category->show_in_menu,
            'menu_group' => $category->menu_group,
        ];
    }

    private function userId(): ?int
    {
        $id = auth()->id();

        return is_int($id) ? $id : null;
    }
}
