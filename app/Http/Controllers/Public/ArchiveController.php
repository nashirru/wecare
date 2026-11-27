<?php

namespace App\Http\Controllers\Public;

use App\Http\Controllers\Controller;
use App\Models\Category;
use App\Models\Post;
use App\Models\Tag;
use App\Models\User;
use App\Services\PublicCacheService;
use App\Services\PublicPortalService;
use App\Services\SeoService;
use App\Support\EloquentPayload;
use Closure;
use Illuminate\Contracts\Pagination\LengthAwarePaginator;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Http\Request;
use Illuminate\View\View;
use LogicException;

class ArchiveController extends Controller
{
    public function __construct(
        private readonly PublicPortalService $portal,
        private readonly PublicCacheService $cache,
        private readonly SeoService $seo,
    ) {}

    public function category(string $category): View
    {
        $model = Category::query()
            ->where('slug', $category)
            ->whereNull('parent_id')
            ->with('children')
            ->firstOrFail();

        $ids = $model->children->pluck('id')->push($model->id)->all();

        $posts = $this->cachePosts(
            "category.{$model->slug}",
            fn (): array => $this->payload($this->postQuery()->whereIn('category_id', $ids)->paginate(12)),
        );

        return $this->render([
            'archiveType' => 'Kategori',
            'archiveTitle' => $model->name,
            'archiveDescription' => $model->description,
            'activeCategory' => $model,
            'posts' => $posts,
        ], $this->seo->archive(
            $model->name,
            $model->description ?: "Berita terbaru kategori {$model->name} di Wecare Jatim.",
            '/'.$model->slug,
        ));
    }

    public function subcategory(string $category, string $subcategory): View
    {
        $parent = Category::query()
            ->where('slug', $category)
            ->whereNull('parent_id')
            ->firstOrFail();

        $child = Category::query()
            ->where('slug', $subcategory)
            ->where('parent_id', $parent->id)
            ->firstOrFail();

        $posts = $this->cachePosts(
            "category.{$parent->slug}.{$child->slug}",
            fn (): array => $this->payload($this->postQuery()->where('category_id', $child->id)->paginate(12)),
        );

        return $this->render([
            'archiveType' => $parent->name,
            'archiveTitle' => $child->name,
            'archiveDescription' => $child->description,
            'activeCategory' => $child,
            'parentCategory' => $parent,
            'posts' => $posts,
        ], $this->seo->archive(
            $child->name,
            $child->description ?: "Berita terbaru kategori {$child->name} di Wecare Jatim.",
            '/'.$parent->slug.'/'.$child->slug,
            breadcrumbs: [
                ['name' => 'Beranda', 'url' => url('/')],
                ['name' => $parent->name, 'url' => url('/'.$parent->slug)],
                ['name' => $child->name, 'url' => url('/'.$parent->slug.'/'.$child->slug)],
            ],
        ));
    }

    public function tag(string $slug): View
    {
        $tag = Tag::query()->where('slug', $slug)->firstOrFail();

        $posts = $this->cachePosts(
            "tag.{$tag->slug}",
            fn (): array => $this->payload(
                $this->postQuery()
                    ->whereHas('tags', fn ($query) => $query->where('tags.id', $tag->id))
                    ->paginate(12),
            ),
        );

        return $this->render([
            'archiveType' => 'Tag',
            'archiveTitle' => '#'.$tag->name,
            'archiveDescription' => "Kumpulan berita bertopik {$tag->name} di Wecare Jatim.",
            'posts' => $posts,
        ], $this->seo->archive(
            '#'.$tag->name,
            "Kumpulan berita bertopik {$tag->name} di Wecare Jatim.",
            '/tag/'.$tag->slug,
        ));
    }

    public function author(string $slug): View
    {
        $author = User::query()
            ->where('slug', $slug)
            ->where('is_active', true)
            ->firstOrFail();

        $posts = $this->cachePosts(
            "author.{$author->slug}",
            fn (): array => $this->payload($this->postQuery()->where('author_id', $author->id)->paginate(12)),
        );

        return $this->render([
            'archiveType' => 'Penulis',
            'archiveTitle' => $author->name,
            'archiveDescription' => "Arsip tulisan dan liputan oleh {$author->name}.",
            'posts' => $posts,
        ], $this->seo->archive(
            $author->name,
            "Arsip tulisan dan liputan oleh {$author->name}.",
            '/penulis/'.$author->slug,
        ));
    }

    public function search(Request $request): View
    {
        $query = trim((string) $request->query('q', ''));
        $escaped = str_replace(['\\', '%', '_'], ['\\\\', '\\%', '\\_'], $query);

        $posts = $this->postQuery()
            ->when($escaped !== '', function ($q) use ($escaped): void {
                $pattern = "%{$escaped}%";
                $q->where(function ($sub) use ($pattern): void {
                    $sub->where('title', 'like', $pattern)
                        ->orWhere('excerpt', 'like', $pattern)
                        ->orWhere('body', 'like', $pattern);
                });
            })
            ->paginate(12)
            ->withQueryString();

        return $this->render([
            'archiveType' => 'Pencarian',
            'archiveTitle' => $query !== '' ? "Hasil pencarian: \"{$query}\"" : 'Cari Berita',
            'archiveDescription' => $query !== ''
                ? "Menampilkan berita terkait kata kunci \"{$query}\"."
                : 'Masukkan kata kunci untuk mencari berita Jawa Timur.',
            'searchQuery' => $query,
            'posts' => $posts,
        ], $this->seo->archive(
            $query !== '' ? "Hasil pencarian: \"{$query}\"" : 'Cari Berita',
            'Temukan berita di Wecare Jatim.',
            '/cari',
            noindex: true,
        ));
    }

    /**
     * @param  array<string, mixed>  $data
     * @param  array<string, mixed>  $seo
     */
    private function render(array $data, array $seo): View
    {
        return view('public.archive', [
            ...$this->portal->sharedLayoutData(),
            ...$data,
            'seo' => $seo,
        ]);
    }

    /**
     * @return Builder<Post>
     */
    private function postQuery(): Builder
    {
        return Post::query()
            ->published()
            ->with(['category.parent', 'author', 'featuredMedia'])
            ->latest('published_at');
    }

    /**
     * Halaman pertama arsip di-cache; halaman berikutnya diambil langsung.
     *
     * @param  Closure(): array<string, mixed>  $callback
     * @return LengthAwarePaginator<int, Model>
     */
    private function cachePosts(string $key, Closure $callback): LengthAwarePaginator
    {
        $page = max(1, (int) request()->query('page', '1'));

        if ($page !== 1) {
            return EloquentPayload::toPaginator($callback(), Post::class);
        }

        return EloquentPayload::toPaginator(
            $this->cache->remember("archive.{$key}", 300, $callback),
            Post::class,
        );
    }

    /**
     * Payload paginator dalam bentuk array agar aman disimpan di cache.
     *
     * @return array<string, mixed>
     */
    private function payload(mixed $paginator): array
    {
        if (! $paginator instanceof LengthAwarePaginator) {
            throw new LogicException('Arsip membutuhkan paginator.');
        }

        return EloquentPayload::paginatorPayload(
            $paginator->items(),
            $paginator->total(),
            $paginator->perPage(),
            $paginator->currentPage(),
        );
    }
}
