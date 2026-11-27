<?xml version="1.0" encoding="UTF-8"?>
@php
    /** @var \Illuminate\Support\Collection<int, \App\Models\Post> $posts */
    /** @var string $siteName */
@endphp
<urlset xmlns="http://www.sitemaps.org/schemas/sitemap/0.9"
        xmlns:news="http://www.google.com/schemas/sitemap-news/0.9">
    @foreach($posts as $post)
        <url>
            <loc>{{ url('/'.$post->slug) }}</loc>
            <lastmod>{{ ($post->published_at ?? $post->updated_at)?->format('c') }}</lastmod>
            <news:news>
                <news:publication>
                    <news:name>{{ $siteName }}</news:name>
                    <news:language>id</news:language>
                </news:publication>
                <news:publication_date>{{ ($post->published_at ?? $post->created_at)?->format('c') }}</news:publication_date>
                <news:title>{{ $post->seo_title ?: $post->title }}</news:title>
                @if($post->excerpt)
                    <news:keywords>{{ \Illuminate\Support\Str::limit(strip_tags($post->excerpt), 200, '') }}</news:keywords>
                @endif
            </news:news>
        </url>
    @endforeach
</urlset>
