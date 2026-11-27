<?xml version="1.0" encoding="UTF-8"?>
@php
    /** @var \Illuminate\Support\Collection<int, \App\Models\Page> $pages */
    /** @var \Illuminate\Support\Collection<int, \App\Models\Category> $categories */
    /** @var \Illuminate\Support\Collection<int, \App\Models\Tag> $tags */
    /** @var \Illuminate\Support\Collection<int, \App\Models\User> $authors */
    /** @var \Illuminate\Support\Collection<int, \App\Models\Post> $posts */
    $lastMod = $lastModified?->format('c') ?? now()->format('c');
@endphp
<urlset xmlns="http://www.sitemaps.org/schemas/sitemap/0.9">
    <url>
        <loc>{{ url('/') }}</loc>
        <lastmod>{{ $lastMod }}</lastmod>
        <changefreq>hourly</changefreq>
        <priority>1.0</priority>
    </url>

    @foreach($pages as $page)
        <url>
            <loc>{{ url('/'.$page->slug) }}</loc>
            <lastmod>{{ ($page->updated_at ?? $lastModified)?->format('c') ?? $lastMod }}</lastmod>
            <changefreq>monthly</changefreq>
            <priority>0.5</priority>
        </url>
    @endforeach

    @foreach($categories as $category)
        <url>
            <loc>{{ $category->parent_id && $category->parent ? url('/'.$category->parent->slug.'/'.$category->slug) : url('/'.$category->slug) }}</loc>
            <lastmod>{{ ($category->updated_at ?? $lastModified)?->format('c') ?? $lastMod }}</lastmod>
            <changefreq>hourly</changefreq>
            <priority>0.8</priority>
        </url>
    @endforeach

    @foreach($tags as $tag)
        <url>
            <loc>{{ url('/tag/'.$tag->slug) }}</loc>
            <lastmod>{{ ($tag->updated_at ?? $lastModified)?->format('c') ?? $lastMod }}</lastmod>
            <changefreq>weekly</changefreq>
            <priority>0.4</priority>
        </url>
    @endforeach

    @foreach($authors as $author)
        <url>
            <loc>{{ url('/penulis/'.$author->slug) }}</loc>
            <lastmod>{{ ($author->updated_at ?? $lastModified)?->format('c') ?? $lastMod }}</lastmod>
            <changefreq>weekly</changefreq>
            <priority>0.3</priority>
        </url>
    @endforeach

    @foreach($posts as $post)
        <url>
            <loc>{{ url('/'.$post->slug) }}</loc>
            <lastmod>{{ ($post->updated_at ?? $post->published_at)?->format('c') ?? $lastMod }}</lastmod>
            <changefreq>monthly</changefreq>
            <priority>0.7</priority>
        </url>
    @endforeach
</urlset>
