<?php

namespace App\Http\Controllers\Public;

use App\Http\Controllers\Controller;
use App\Models\Category;
use App\Models\Post;
use App\Models\Tag;
use App\Models\User;
use App\Services\PublicPortalService;
use Illuminate\Http\Request;
use Illuminate\View\View;

class ArchiveController extends Controller
{
    public function __construct(private readonly PublicPortalService $portal) {}

    public function category(string $category): View
    {
        $categoryModel = Category::query()
            ->where('slug', $category)
            ->whereNull('parent_id')
            ->with('children')
            ->firstOrFail();

        $categoryIds = $categoryModel->children->pluck('id')->push($categoryModel->id)->all();

        $posts = Post::query()
            ->published()
            ->whereIn('category_id', $categoryIds)
            ->with(['category.parent', 'author', 'featuredMedia'])
            ->latest('published_at')
            ->paginate(12);

        return view('public.archive', [
            ...$this->portal->sharedLayoutData(),
            'archiveType' => 'Kategori',
            'archiveTitle' => $categoryModel->name,
            'archiveDescription' => $categoryModel->description,
            'activeCategory' => $categoryModel,
            'posts' => $posts,
        ]);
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

        $posts = Post::query()
            ->published()
            ->where('category_id', $child->id)
            ->with(['category.parent', 'author', 'featuredMedia'])
            ->latest('published_at')
            ->paginate(12);

        return view('public.archive', [
            ...$this->portal->sharedLayoutData(),
            'archiveType' => $parent->name,
            'archiveTitle' => $child->name,
            'archiveDescription' => $child->description,
            'activeCategory' => $child,
            'parentCategory' => $parent,
            'posts' => $posts,
        ]);
    }

    public function tag(string $slug): View
    {
        $tag = Tag::query()->where('slug', $slug)->firstOrFail();

        $posts = $tag->posts()
            ->published()
            ->with(['category.parent', 'author', 'featuredMedia'])
            ->latest('published_at')
            ->paginate(12);

        return view('public.archive', [
            ...$this->portal->sharedLayoutData(),
            'archiveType' => 'Tag',
            'archiveTitle' => '#'.$tag->name,
            'archiveDescription' => "Kumpulan berita bertopik {$tag->name} di Wecare Jatim.",
            'posts' => $posts,
        ]);
    }

    public function author(string $slug): View
    {
        $author = User::query()
            ->where('slug', $slug)
            ->where('is_active', true)
            ->firstOrFail();

        $posts = Post::query()
            ->published()
            ->where('author_id', $author->id)
            ->with(['category.parent', 'author', 'featuredMedia'])
            ->latest('published_at')
            ->paginate(12);

        return view('public.archive', [
            ...$this->portal->sharedLayoutData(),
            'archiveType' => 'Penulis',
            'archiveTitle' => $author->name,
            'archiveDescription' => "Arsip tulisan dan liputan oleh {$author->name}.",
            'posts' => $posts,
        ]);
    }

    public function search(Request $request): View
    {
        $query = trim((string) $request->query('q', ''));
        $escaped = str_replace(['\\', '%', '_'], ['\\\\', '\\%', '\\_'], $query);

        $posts = Post::query()
            ->published()
            ->when($escaped !== '', function ($q) use ($escaped): void {
                $pattern = "%{$escaped}%";
                $q->where(function ($sub) use ($pattern): void {
                    $sub->where('title', 'like', $pattern)
                        ->orWhere('excerpt', 'like', $pattern)
                        ->orWhere('body', 'like', $pattern);
                });
            })
            ->with(['category.parent', 'author', 'featuredMedia'])
            ->latest('published_at')
            ->paginate(12)
            ->withQueryString();

        return view('public.archive', [
            ...$this->portal->sharedLayoutData(),
            'archiveType' => 'Pencarian',
            'archiveTitle' => $query !== '' ? "Hasil pencarian: \"{$query}\"" : 'Cari Berita',
            'archiveDescription' => $query !== '' ? "Menampilkan berita terkait kata kunci \"{$query}\"." : 'Masukkan kata kunci untuk mencari berita Jawa Timur.',
            'searchQuery' => $query,
            'posts' => $posts,
        ]);
    }
}
