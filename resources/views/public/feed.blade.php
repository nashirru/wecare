<?php /** @var \Illuminate\Support\Collection<int, \App\Models\Post> $posts */ ?>
<?php /** @var \Illuminate\Support\Carbon $lastBuildAt */ ?>
<?php
    $siteName = $siteSettings['site_name'] ?? config('app.name');
    $siteUrl = url('/');
    $siteDescription = $siteSettings['default_meta_description'] ?? config('app.description', 'Portal berita Jawa Timur');
?>
<?xml version="1.0" encoding="UTF-8"?>
<rss version="2.0" xmlns:atom="http://www.w3.org/2005/Atom">
    <channel>
        <title>{{ $siteName }}</title>
        <link>{{ $siteUrl }}</link>
        <description>{{ $siteDescription }}</description>
        <language>id</language>
        <lastBuildDate>{{ $lastBuildAt->toRfc7231String() }}</lastBuildDate>
        <atom:link href="{{ url('/feed') }}" rel="self" type="application/rss+xml" />

        @foreach($posts as $post)
            <item>
                <title>{{ $post->seo_title ?: $post->title }}</title>
                <link>{{ url('/'.$post->slug) }}</link>
                <guid isPermaLink="true">{{ url('/'.$post->slug) }}</guid>
                <pubDate>{{ ($post->published_at ?? $post->created_at)->toRfc7231String() }}</pubDate>
                @if($post->category)
                    <category>{{ $post->category->name }}</category>
                @endif
                @if($post->author)
                    <author>{{ $post->author->name }}</author>
                @endif
                <description>{{ \Illuminate\Support\Str::limit(strip_tags($post->excerpt ?: $post->body), 400, '…') }}</description>
            </item>
        @endforeach
    </channel>
</rss>
