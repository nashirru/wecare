@foreach($posts as $post)
    @php
        $mediaUrl = $post->featuredMedia?->url ?? '/images/placeholder-news.svg';
        $mediaSrcset = $post->featuredMedia?->srcset() ?? '';
        $mediaAlt = $post->featuredMedia?->alt ?? $post->title;
        $parentCat = $post->category?->parent;
        $mainCat = $parentCat ?? $post->category;
        $subCat = $parentCat ? $post->category : null;
    @endphp
    <article data-page="{{ $posts->currentPage() }}"
             class="bg-white dark:bg-slate-900 rounded-2xl p-4 sm:p-5 shadow-xs border border-slate-200/80 dark:border-slate-800 hover:border-brand-red/60 transition group">
        <a href="{{ route('content.show', $post->slug) }}" class="flex flex-col sm:flex-row gap-4 sm:gap-5">
            <div class="w-full sm:w-52 aspect-[4/3] sm:h-36 rounded-xl overflow-hidden shrink-0 bg-slate-200 dark:bg-slate-800 relative">
                <img src="{{ $mediaUrl }}"
                     srcset="{{ $mediaSrcset }}"
                     sizes="(max-width: 640px) 100vw, 208px"
                     alt="{{ $mediaAlt }}"
                     width="416"
                     height="288"
                     loading="lazy"
                     decoding="async"
                     class="w-full h-full object-cover group-hover:scale-105 transition duration-300">
            </div>

            <div class="flex-1 flex flex-col justify-between min-w-0">
                <div>
                    <div class="flex flex-wrap items-center gap-2 text-xs mb-1.5">
                        @if($mainCat)
                            <span class="font-extrabold text-brand-red uppercase tracking-wide">{{ $mainCat->name }}</span>
                        @endif
                        @if($subCat)
                            <span class="text-slate-400" aria-hidden="true">&bull;</span>
                            <span class="font-semibold text-slate-600 dark:text-slate-300">{{ $subCat->name }}</span>
                        @endif
                        @if($post->published_at)
                            <span class="text-slate-400" aria-hidden="true">&bull;</span>
                            <time datetime="{{ $post->published_at->toIso8601String() }}" class="text-slate-500 dark:text-slate-400">
                                {{ $post->published_at->diffForHumans() }}
                            </time>
                        @endif
                    </div>

                    <h3 class="font-serif text-lg sm:text-xl font-bold text-slate-900 dark:text-white group-hover:text-brand-red transition leading-snug line-clamp-2 mb-2">
                        {{ $post->title }}
                    </h3>

                    @if($post->excerpt)
                        <p class="text-slate-600 dark:text-slate-400 text-xs sm:text-sm line-clamp-2 leading-relaxed">
                            {{ $post->excerpt }}
                        </p>
                    @endif
                </div>

                <div class="mt-3 pt-2.5 border-t border-slate-100 dark:border-slate-800/80 flex items-center justify-between text-[11px] text-slate-500">
                    <span>Oleh {{ $post->author?->name ?? 'Redaksi' }}</span>
                    <span class="font-bold text-brand-red group-hover:translate-x-1 transition-transform">Baca selengkapnya &rarr;</span>
                </div>
            </div>
        </a>
    </article>
@endforeach

