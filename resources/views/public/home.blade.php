@extends('public.layouts.app')

@section('content')
    <div class="space-y-10">
        {{-- 4. HERO SECTION: SLIDER HEADLINE UTAMA (EMBLA CAROUSEL) + 3 HEADLINE PENDAMPING --}}
        @if($heroSlides->isNotEmpty())
            <section aria-label="Berita Utama">
                <div class="grid grid-cols-1 lg:grid-cols-12 gap-5">
                    {{-- Slider Headline Utama (Kiri - 7 Kolom) --}}
                    <div class="lg:col-span-7 relative rounded-2xl overflow-hidden shadow-md bg-slate-900 embla"
                         data-hero-carousel
                         x-data="heroSlider({{ $heroSlides->count() }})"
                         @mouseenter="pause()"
                         @mouseleave="resume()"
                         @focusin="pause()"
                         @focusout="resume()"
                         @keydown="handleKeydown($event)"
                         tabindex="0"
                         role="region"
                         aria-roledescription="carousel"
                         aria-label="Sorotan Utama Wecare Jatim">

                        <div class="embla__viewport cursor-grab active:cursor-grabbing" x-ref="viewport">
                            <div class="embla__container">
                                @foreach($heroSlides as $index => $slide)
                                    @php
                                        $slideMediaUrl = $slide->featuredMedia?->url ?? '/images/placeholder-news.svg';
                                        $slideMediaSrcset = $slide->featuredMedia?->srcset() ?? '';
                                        $slideMediaAlt = $slide->featuredMedia?->alt ?? $slide->title;
                                        $slideCategory = $slide->category?->parent ?? $slide->category;
                                    @endphp
                                    <article class="embla__slide relative aspect-[4/3] sm:aspect-video lg:aspect-auto lg:h-[430px] flex flex-col justify-end bg-slate-900 group">
                                        <a href="{{ route('content.show', $slide->slug) }}"
                                           data-slide-link
                                           @click="handleLinkClick($event)"
                                           class="absolute inset-0 z-10 flex flex-col justify-end">
                                            <img src="{{ $slideMediaUrl }}"
                                                 srcset="{{ $slideMediaSrcset }}"
                                                 sizes="(max-width: 640px) 100vw, (max-width: 1024px) 75vw, 900px"
                                                 alt="{{ $slideMediaAlt }}"
                                                 width="1200"
                                                 height="675"
                                                 @if($index === 0) fetchpriority="high" loading="eager" @else loading="lazy" @endif
                                                 decoding="async"
                                                 class="absolute inset-0 w-full h-full object-cover opacity-85 group-hover:scale-105 transition duration-500">
                                            <div class="absolute inset-0 bg-gradient-to-t from-slate-950 via-slate-950/60 to-transparent"></div>

                                            <div class="relative p-5 sm:p-8 pb-12 sm:pb-12 z-10">
                                                <div class="flex items-center gap-2 mb-3">
                                                    @if($slideCategory)
                                                        <span class="bg-brand-red text-white text-xs font-extrabold px-2.5 py-1 rounded uppercase tracking-wider">
                                                            {{ $slideCategory->name }}
                                                        </span>
                                                    @endif
                                                    @if($slide->published_at)
                                                        <time datetime="{{ $slide->published_at->toIso8601String() }}" class="text-slate-200 text-xs">
                                                            {{ $slide->published_at->diffForHumans() }}
                                                        </time>
                                                    @endif
                                                </div>
                                                <h1 class="font-serif text-xl sm:text-3xl font-black text-white leading-tight line-clamp-3 group-hover:text-amber-300 transition mb-2.5">
                                                    {{ $slide->title }}
                                                </h1>
                                                @if($slide->excerpt)
                                                    <p class="text-slate-200 text-xs sm:text-sm line-clamp-2 max-w-2xl">
                                                        {{ $slide->excerpt }}
                                                    </p>
                                                @endif
                                            </div>
                                        </a>
                                    </article>
                                @endforeach
                            </div>
                        </div>

                        @if($heroSlides->count() > 1)
                            {{-- Tombol Panah Kiri / Kanan --}}
                            <button type="button"
                                    @click="prev()"
                                    aria-label="Slide sebelumnya"
                                    class="hidden sm:inline-flex items-center justify-center w-11 h-11 rounded-full bg-slate-950/60 hover:bg-brand-red text-white backdrop-blur-xs absolute left-3 top-1/2 -translate-y-1/2 z-20 transition focus-visible:outline-2 focus-visible:outline-white">
                                <svg class="w-5 h-5" fill="none" stroke="currentColor" viewBox="0 0 24 24" aria-hidden="true">
                                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2.5" d="M15 19l-7-7 7-7" />
                                </svg>
                            </button>
                            <button type="button"
                                    @click="next()"
                                    aria-label="Slide berikutnya"
                                    class="hidden sm:inline-flex items-center justify-center w-11 h-11 rounded-full bg-slate-950/60 hover:bg-brand-red text-white backdrop-blur-xs absolute right-3 top-1/2 -translate-y-1/2 z-20 transition focus-visible:outline-2 focus-visible:outline-white">
                                <svg class="w-5 h-5" fill="none" stroke="currentColor" viewBox="0 0 24 24" aria-hidden="true">
                                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2.5" d="M9 5l7 7-7 7" />
                                </svg>
                            </button>

                            {{-- Dot Indikator (Area sentuh minimal 44px) --}}
                            <div class="absolute bottom-1 right-3 z-20 flex items-center" role="tablist" aria-label="Pilih slide headline">
                                @foreach($heroSlides as $dotIndex => $slide)
                                    <button type="button"
                                            @click="goTo({{ $dotIndex }})"
                                            role="tab"
                                            :aria-selected="selectedIndex === {{ $dotIndex }}"
                                            aria-label="Slide {{ $dotIndex + 1 }}: {{ $slide->title }}"
                                            class="min-w-[44px] min-h-[44px] inline-flex items-center justify-center focus-visible:outline-2 focus-visible:outline-white rounded-full">
                                        <span class="h-2 rounded-full transition-all duration-200"
                                              :class="selectedIndex === {{ $dotIndex }} ? 'w-6 bg-brand-red' : 'w-2 bg-white/60 hover:bg-white'"></span>
                                    </button>
                                @endforeach
                            </div>
                        @endif
                    </div>

                    {{-- 3 Headline Pendamping (Kanan - 5 Kolom) --}}
                    <div class="lg:col-span-5 flex flex-col justify-between gap-4">
                        @foreach($heroCompanions as $subHero)
                            @php
                                $subMediaUrl = $subHero->featuredMedia?->url ?? '/images/placeholder-news.svg';
                                $subMediaSrcset = $subHero->featuredMedia?->srcset() ?? '';
                                $subMediaAlt = $subHero->featuredMedia?->alt ?? $subHero->title;
                                $subCat = $subHero->category?->parent ?? $subHero->category;
                            @endphp
                            <article class="bg-white dark:bg-slate-900 rounded-2xl p-3.5 shadow-xs border border-slate-200/80 dark:border-slate-800 hover:border-brand-red dark:hover:border-brand-red transition group flex-1">
                                <a href="{{ route('content.show', $subHero->slug) }}" class="flex gap-3.5 items-center h-full">
                                    <div class="w-28 h-24 sm:w-32 sm:h-24 rounded-xl overflow-hidden shrink-0 bg-slate-200 dark:bg-slate-800">
                                        <img src="{{ $subMediaUrl }}"
                                             srcset="{{ $subMediaSrcset }}"
                                             sizes="(max-width: 640px) 112px, 128px"
                                             alt="{{ $subMediaAlt }}"
                                             width="256"
                                             height="192"
                                             loading="lazy"
                                             decoding="async"
                                             class="w-full h-full object-cover group-hover:scale-105 transition duration-300">
                                    </div>
                                    <div class="flex-1 min-w-0">
                                        @if($subCat)
                                            <span class="text-[11px] font-extrabold text-brand-red uppercase block mb-1">
                                                {{ $subCat->name }}
                                            </span>
                                        @endif
                                        <h2 class="font-bold text-sm sm:text-[15px] text-slate-900 dark:text-white leading-snug line-clamp-2 group-hover:text-brand-red transition">
                                            {{ $subHero->title }}
                                        </h2>
                                        @if($subHero->published_at)
                                            <time datetime="{{ $subHero->published_at->toIso8601String() }}" class="block text-[11px] text-slate-400 mt-1.5">
                                                {{ $subHero->published_at->diffForHumans() }}
                                            </time>
                                        @endif
                                    </div>
                                </a>
                            </article>
                        @endforeach
                    </div>
                </div>
            </section>
        @endif

        {{-- 5. LAYOUT 2 KOLOM: BERITA TERBARU (KIRI) & TERPOPULER + IKLAN (KANAN STICKY) --}}
        <section class="grid grid-cols-1 lg:grid-cols-12 gap-8 items-start">
            <div class="lg:col-span-8"
                 x-data="loadMorePosts({{ $latestPosts->currentPage() }}, {{ $latestPosts->lastPage() }}, {{ max(0, $latestPosts->total() - $latestPosts->count()) }})">
                <div class="flex items-center justify-between pb-3 mb-6 border-b-2 border-slate-200 dark:border-slate-800">
                    <div class="flex items-center gap-2.5">
                        <span class="w-2 h-7 bg-brand-red rounded-full"></span>
                        <h2 class="text-xl sm:text-2xl font-extrabold tracking-tight text-slate-900 dark:text-white">
                            Berita Terbaru
                        </h2>
                    </div>
                    <span class="text-xs font-semibold text-slate-500 dark:text-slate-400">Jawa Timur &amp; Sekitarnya</span>
                </div>

                @if($latestPosts->isEmpty())
                    <div class="bg-white dark:bg-slate-900 rounded-2xl p-10 text-center border border-slate-200 dark:border-slate-800">
                        <p class="text-lg font-bold text-slate-800 dark:text-white mb-1">Belum ada berita terbit</p>
                        <p class="text-sm text-slate-500">Artikel terbaru akan muncul di sini setelah diterbitkan redaksi.</p>
                    </div>
                @else
                    <div id="latest-posts-list" class="space-y-5">
                        @include('public.partials.latest-posts-items', ['posts' => $latestPosts])
                    </div>

                    @if($latestPosts->hasMorePages())
                        <div class="mt-8 text-center" x-show="currentPage < lastPage">
                            <a href="{{ $latestPosts->nextPageUrl() }}"
                               @click.prevent="loadMore()"
                               :aria-busy="loading"
                               class="px-6 py-3 min-h-[44px] rounded-xl bg-brand-navy hover:bg-brand-red text-white font-bold text-sm shadow-sm transition inline-flex items-center gap-2">
                                <span x-text="loading ? 'Memuat...' : 'Muat Lebih Banyak'">Muat Lebih Banyak</span>
                                <span class="text-xs bg-white/20 px-2 py-0.5 rounded-full" x-text="'+' + remaining">+{{ max(0, $latestPosts->total() - $latestPosts->count()) }}</span>
                            </a>
                        </div>
                    @endif
                @endif
            </div>

            @include('public.partials.sidebar')
        </section>

        {{-- 6. SECTION PER KATEGORI: MADURA, PEMERINTAHAN, PARIWISATA --}}
        <section class="space-y-10 pt-4" aria-label="Sorotan Kategori">
            @foreach(['madura' => 'Madura', 'pemerintahan' => 'Pemerintahan', 'pariwisata' => 'Pariwisata'] as $catSlug => $catLabel)
                @php
                    $sectionPosts = $categoryHighlights->get($catSlug, collect());
                @endphp
                @if($sectionPosts->isNotEmpty())
                    <div class="bg-white dark:bg-slate-900 rounded-2xl p-5 sm:p-7 shadow-xs border border-slate-200/80 dark:border-slate-800">
                        <div class="flex items-center justify-between pb-3 mb-6 border-b-2 border-slate-100 dark:border-slate-800">
                            <div class="flex items-center gap-2.5">
                                <span class="w-2 h-6 bg-brand-red rounded-full"></span>
                                <h2 class="text-lg sm:text-xl font-extrabold text-slate-900 dark:text-white uppercase tracking-wide">
                                    Sorotan {{ $catLabel }}
                                </h2>
                            </div>
                            <a href="{{ route('content.show', $catSlug) }}"
                               class="text-xs font-bold text-brand-red hover:underline flex items-center gap-1 min-h-[44px] px-2">
                                <span>Lihat Semua</span>
                                <span aria-hidden="true">&rarr;</span>
                            </a>
                        </div>

                        <div class="grid grid-cols-1 md:grid-cols-3 gap-6">
                            @foreach($sectionPosts as $item)
                                @php
                                    $itemMediaUrl = $item->featuredMedia?->url ?? '/images/placeholder-news.svg';
                                    $itemMediaSrcset = $item->featuredMedia?->srcset() ?? '';
                                    $itemMediaAlt = $item->featuredMedia?->alt ?? $item->title;
                                    $itemSub = $item->category?->parent ? $item->category : null;
                                @endphp
                                <article class="group flex flex-col">
                                    <a href="{{ route('content.show', $item->slug) }}" class="flex flex-col h-full">
                                        <div class="relative aspect-[16/10] rounded-xl overflow-hidden bg-slate-200 dark:bg-slate-800 mb-3">
                                            <img src="{{ $itemMediaUrl }}"
                                                 srcset="{{ $itemMediaSrcset }}"
                                                 sizes="(max-width: 768px) 100vw, 33vw"
                                                 alt="{{ $itemMediaAlt }}"
                                                 width="480"
                                                 height="300"
                                                 loading="lazy"
                                                 decoding="async"
                                                 class="w-full h-full object-cover group-hover:scale-105 transition duration-300">
                                            @if($itemSub)
                                                <span class="absolute bottom-2.5 left-2.5 bg-brand-red text-white text-[10px] font-bold px-2.5 py-0.5 rounded">
                                                    {{ $itemSub->name }}
                                                </span>
                                            @endif
                                        </div>
                                        @if($item->published_at)
                                            <time datetime="{{ $item->published_at->toIso8601String() }}" class="text-[11px] text-slate-400 mb-1">
                                                {{ $item->published_at->diffForHumans() }}
                                            </time>
                                        @endif
                                        <h3 class="font-bold text-base text-slate-900 dark:text-white group-hover:text-brand-red leading-snug line-clamp-2 transition mb-2">
                                            {{ $item->title }}
                                        </h3>
                                        @if($item->excerpt)
                                            <p class="text-xs text-slate-600 dark:text-slate-400 line-clamp-2 leading-relaxed">
                                                {{ $item->excerpt }}
                                            </p>
                                        @endif
                                    </a>
                                </article>
                            @endforeach
                        </div>
                    </div>
                @endif
            @endforeach
        </section>
    </div>
@endsection

