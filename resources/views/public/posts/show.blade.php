@extends('public.layouts.app')

@section('title', ($post->seo_title ?: $post->title).' — '.($siteSettings['site_name'] ?? 'Wecare Jatim'))
@section('meta_description', $post->seo_description ?: ($post->excerpt ?: Str::limit(strip_tags($post->body), 155)))

@section('content')
    @php
        $parentCat = $post->category?->parent;
        $mainCat = $parentCat ?? $post->category;
        $subCat = $parentCat ? $post->category : null;
        $wordCount = str_word_count(strip_tags($post->body));
        $readMinutes = max(1, (int) ceil($wordCount / 200));
        $authorName = $post->author?->name ?? 'Redaksi';
        $authorInitials = collect(explode(' ', $authorName))
            ->filter()
            ->take(2)
            ->map(fn (string $part) => mb_strtoupper(mb_substr($part, 0, 1)))
            ->implode('');
        $shareUrl = urlencode(url()->current());
        $shareTitle = urlencode($post->title);
    @endphp

    <div class="grid grid-cols-1 lg:grid-cols-12 gap-8 items-start">
        <article class="lg:col-span-8 bg-white dark:bg-slate-900 rounded-2xl p-5 sm:p-8 shadow-xs border border-slate-200 dark:border-slate-800">
            {{-- Breadcrumb --}}
            <nav aria-label="Breadcrumb" class="flex flex-wrap items-center gap-2 text-xs text-slate-500 dark:text-slate-400 mb-5">
                <a href="{{ route('home') }}" class="hover:text-brand-red font-semibold">Beranda</a>
                <span aria-hidden="true">/</span>
                @if($mainCat)
                    <a href="{{ route('content.show', $mainCat->slug) }}" class="text-brand-red font-bold hover:underline">
                        {{ $mainCat->name }}
                    </a>
                    <span aria-hidden="true">/</span>
                @endif
                @if($subCat && $mainCat)
                    <a href="{{ route('subcategory.show', [$mainCat->slug, $subCat->slug]) }}" class="hover:text-brand-red font-semibold">
                        {{ $subCat->name }}
                    </a>
                    <span aria-hidden="true">/</span>
                @endif
                <span class="truncate max-w-[200px] sm:max-w-xs">{{ $post->title }}</span>
            </nav>

            {{-- Badge Kategori --}}
            <div class="flex flex-wrap items-center gap-2 mb-3">
                @if($mainCat)
                    <a href="{{ route('content.show', $mainCat->slug) }}"
                       class="bg-brand-red text-white text-xs font-bold px-3 py-1 rounded-md uppercase tracking-wider">
                        {{ $mainCat->name }}
                    </a>
                @endif
                @if($subCat && $mainCat)
                    <a href="{{ route('subcategory.show', [$mainCat->slug, $subCat->slug]) }}"
                       class="bg-slate-100 dark:bg-slate-800 text-slate-700 dark:text-slate-300 text-xs font-semibold px-2.5 py-1 rounded-md">
                        {{ $subCat->name }}
                    </a>
                @endif
            </div>

            {{-- Judul Artikel --}}
            <h1 class="font-serif text-2xl sm:text-3xl lg:text-4xl font-black text-slate-900 dark:text-white leading-tight mb-4">
                {{ $post->title }}
            </h1>

            {{-- Meta Penulis, Tanggal & Share --}}
            <div class="flex flex-wrap items-center justify-between gap-4 py-3.5 border-y border-slate-200 dark:border-slate-800 mb-6 text-xs sm:text-sm text-slate-600 dark:text-slate-400">
                <div class="flex items-center gap-3">
                    <div class="w-9 h-9 rounded-full bg-brand-navy text-white font-bold flex items-center justify-center text-xs shrink-0">
                        {{ $authorInitials ?: 'WJ' }}
                    </div>
                    <div>
                        @if($post->author)
                            <a href="{{ route('author.show', $post->author->slug) }}" class="font-bold text-slate-900 dark:text-slate-100 hover:text-brand-red">
                                {{ $authorName }}
                            </a>
                        @else
                            <p class="font-bold text-slate-900 dark:text-slate-100">{{ $authorName }}</p>
                        @endif
                        <p class="text-xs">
                            @if($post->published_at)
                                <time datetime="{{ $post->published_at->toIso8601String() }}">
                                    {{ $post->published_at->translatedFormat('l, d F Y • H:i') }} WIB
                                </time>
                            @endif
                            &bull; {{ $readMinutes }} menit baca
                        </p>
                    </div>
                </div>

                <div class="flex flex-wrap items-center gap-2">
                    <span class="text-xs font-semibold hidden sm:inline">Bagikan:</span>
                    <a href="https://wa.me/?text={{ $shareTitle }}%20{{ $shareUrl }}"
                       target="_blank"
                       rel="noopener nofollow"
                       class="px-3 py-2 min-h-[36px] inline-flex items-center rounded-lg bg-emerald-600 hover:bg-emerald-700 text-white text-xs font-bold transition">
                        WhatsApp
                    </a>
                    <a href="https://www.facebook.com/sharer/sharer.php?u={{ $shareUrl }}"
                       target="_blank"
                       rel="noopener nofollow"
                       class="px-3 py-2 min-h-[36px] inline-flex items-center rounded-lg bg-blue-600 hover:bg-blue-700 text-white text-xs font-bold transition">
                        Facebook
                    </a>
                    <button type="button"
                            @click="copyArticleLink('{{ url()->current() }}')"
                            class="px-3 py-2 min-h-[36px] inline-flex items-center rounded-lg bg-slate-200 dark:bg-slate-800 hover:bg-slate-300 dark:hover:bg-slate-700 text-slate-800 dark:text-slate-200 text-xs font-bold transition">
                        Salin Tautan
                    </button>
                </div>
            </div>

            {{-- Gambar Utama 16:9 --}}
            @if($post->featuredMedia)
                <figure class="mb-6">
                    <div class="aspect-video w-full overflow-hidden rounded-xl bg-slate-200 dark:bg-slate-800">
                        <img src="{{ $post->featuredMedia->url }}"
                             srcset="{{ $post->featuredMedia->srcset() }}"
                             sizes="(max-width: 768px) 100vw, 800px"
                             alt="{{ $post->featuredMedia->alt }}"
                             width="{{ $post->featuredMedia->width ?? 1200 }}"
                             height="{{ $post->featuredMedia->height ?? 675 }}"
                             fetchpriority="high"
                             decoding="async"
                             class="w-full h-full object-cover">
                    </div>
                    @if($post->image_caption)
                        <figcaption class="text-xs text-slate-500 dark:text-slate-400 mt-2 italic">
                            {{ $post->image_caption }}
                        </figcaption>
                    @endif
                </figure>
            @endif

            {{-- Isi Artikel --}}
            <div class="prose-article text-slate-800 dark:text-slate-200">
                {!! $post->body !!}
            </div>

            {{-- Tag & Kembali --}}
            <div class="mt-8 pt-6 border-t border-slate-200 dark:border-slate-800 flex flex-wrap items-center justify-between gap-4">
                <a href="{{ route('home') }}"
                   class="inline-flex items-center gap-2 px-4 py-2.5 min-h-[44px] rounded-xl bg-slate-100 dark:bg-slate-800 hover:bg-brand-red hover:text-white font-bold text-sm transition">
                    <span>&larr; Kembali ke Beranda</span>
                </a>

                @if($post->tags->isNotEmpty())
                    <div class="flex flex-wrap items-center gap-2">
                        <span class="text-xs font-semibold text-slate-500">Tag:</span>
                        @foreach($post->tags as $tag)
                            <a href="{{ route('tag.show', $tag->slug) }}"
                               class="text-xs font-semibold px-2.5 py-1 rounded-lg bg-slate-100 dark:bg-slate-800 text-slate-700 dark:text-slate-300 hover:bg-brand-red hover:text-white transition">
                                #{{ $tag->name }}
                            </a>
                        @endforeach
                    </div>
                @endif
            </div>

            {{-- Berita Terkait --}}
            @if($relatedPosts->isNotEmpty())
                <div class="mt-10 pt-8 border-t-2 border-slate-200 dark:border-slate-800">
                    <h2 class="text-lg font-extrabold text-slate-900 dark:text-white mb-4 flex items-center gap-2">
                        <span class="w-1.5 h-6 bg-brand-red rounded-full"></span>
                        Berita Terkait Lainnya
                    </h2>
                    <div class="grid grid-cols-1 sm:grid-cols-3 gap-4">
                        @foreach($relatedPosts as $rel)
                            <article class="group bg-slate-50 dark:bg-slate-800/50 rounded-xl overflow-hidden border border-slate-200/70 dark:border-slate-800 hover:border-brand-red transition">
                                <a href="{{ route('content.show', $rel->slug) }}" class="block h-full">
                                    <div class="aspect-[16/10] bg-slate-200 dark:bg-slate-800 overflow-hidden">
                                        <img src="{{ $rel->featuredMedia?->url ?? '/images/placeholder-news.svg' }}"
                                             srcset="{{ $rel->featuredMedia?->srcset() ?? '' }}"
                                             sizes="(max-width: 640px) 100vw, 33vw"
                                             alt="{{ $rel->featuredMedia?->alt ?? $rel->title }}"
                                             width="400"
                                             height="250"
                                             loading="lazy"
                                             decoding="async"
                                             class="w-full h-full object-cover group-hover:scale-105 transition duration-300">
                                    </div>
                                    <div class="p-3">
                                        @if($rel->category)
                                            <span class="text-[10px] font-bold text-brand-red uppercase">{{ $rel->category->name }}</span>
                                        @endif
                                        <h3 class="font-bold text-sm text-slate-900 dark:text-white line-clamp-2 group-hover:text-brand-red mt-1">
                                            {{ $rel->title }}
                                        </h3>
                                    </div>
                                </a>
                            </article>
                        @endforeach
                    </div>
                </div>
            @endif
        </article>

        @include('public.partials.sidebar')
    </div>
@endsection

