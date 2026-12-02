<aside class="lg:col-span-4 lg:sticky lg:top-20 space-y-6">
    {{-- Widget Berita Terpopuler 1-5 --}}
    <div class="bg-white dark:bg-slate-900 rounded-2xl p-5 sm:p-6 shadow-xs border border-slate-200 dark:border-slate-800">
        <div class="flex items-center justify-between pb-3 mb-5 border-b-2 border-brand-red">
            <div class="flex items-center gap-2">
                <svg class="w-5 h-5 text-brand-red" fill="currentColor" viewBox="0 0 20 20" aria-hidden="true">
                    <path fill-rule="evenodd" d="M12.395 2.553a1 1 0 00-1.45-.385c-.345.23-.614.558-.822.88-.214.33-.403.713-.57 1.116-.334.804-.614 1.768-.84 2.734a31.365 31.365 0 00-.613 3.58 2.64 2.64 0 01-.945-1.067c-.328-.68-.398-1.534-.398-2.654A1 1 0 005.05 6.05 6.981 6.981 0 003 11a7 7 0 1011.95-4.95c-.592-.591-.98-.985-1.348-1.467-.363-.476-.724-1.063-1.207-2.03zM12.12 15.12A3 3 0 017 13s.879.5 2.5.5c0-1 .5-4 1.25-4.5.5 1 .786 1.293 1.371 1.879A2.99 2.99 0 0113 13a2.99 2.99 0 01-.879 2.121z" clip-rule="evenodd" />
                </svg>
                <h2 class="text-lg font-extrabold text-slate-900 dark:text-white tracking-tight">Berita Terpopuler</h2>
            </div>
            <span class="bg-red-100 dark:bg-red-950 text-brand-red text-[10px] font-extrabold uppercase px-2 py-0.5 rounded">Top 5</span>
        </div>

        @if(isset($popularPosts) && $popularPosts->isNotEmpty())
            <ol class="space-y-4 divide-y divide-slate-100 dark:divide-slate-800">
                @foreach($popularPosts as $idx => $pop)
                    <li class="pt-4 first:pt-0">
                        <a href="{{ route('content.show', $pop->slug) }}" class="flex items-start gap-3.5 group">
                            <span class="w-8 h-8 rounded-lg bg-slate-100 dark:bg-slate-800 group-hover:bg-brand-red group-hover:text-white text-slate-700 dark:text-slate-300 font-serif font-black text-base flex items-center justify-center shrink-0 transition">
                                {{ $idx + 1 }}
                            </span>
                            <div class="flex-1 min-w-0">
                                @if($pop->category)
                                    <span class="text-[10px] font-extrabold uppercase text-brand-red block mb-1">
                                        {{ $pop->category->name }}
                                    </span>
                                @endif
                                <h3 class="text-sm font-bold text-slate-900 dark:text-slate-100 group-hover:text-brand-red leading-snug line-clamp-3 transition">
                                    {{ $pop->title }}
                                </h3>
                            </div>
                        </a>
                    </li>
                @endforeach
            </ol>
        @else
            <p class="text-xs text-slate-500 dark:text-slate-400">Belum ada berita populer yang terbit.</p>
        @endif
    </div>

    {{-- Slot Iklan & Mitra --}}
    @if(isset($sidebarAd) && $sidebarAd?->media)
        <div class="bg-white dark:bg-slate-900 rounded-2xl p-4 shadow-xs border border-slate-200 dark:border-slate-800 text-center">
            <span class="inline-block text-[10px] font-bold uppercase tracking-widest text-slate-400 mb-2">Iklan &amp; Mitra</span>
            @if($sidebarAd->url)
                <a href="{{ $sidebarAd->url }}" target="_blank" rel="noopener nofollow" class="block overflow-hidden rounded-xl">
                    <img src="{{ $sidebarAd->media->url }}"
                         alt="{{ $sidebarAd->media->alt }}"
                         width="{{ $sidebarAd->media->width ?? 300 }}"
                         height="{{ $sidebarAd->media->height ?? 250 }}"
                         loading="lazy"
                         class="w-full h-auto object-cover rounded-xl">
                </a>
            @else
                <img src="{{ $sidebarAd->media->url }}"
                     alt="{{ $sidebarAd->media->alt }}"
                     width="{{ $sidebarAd->media->width ?? 300 }}"
                     height="{{ $sidebarAd->media->height ?? 250 }}"
                     loading="lazy"
                     class="w-full h-auto object-cover rounded-xl">
            @endif
        </div>
    @else
        <div class="bg-slate-100 dark:bg-slate-900/90 border-2 border-dashed border-slate-300 dark:border-slate-700 rounded-2xl p-6 text-center">
            <span class="inline-block text-[10px] font-bold uppercase tracking-widest text-slate-400 mb-2">Ruang Iklan &amp; Mitra</span>
            <div class="bg-gradient-to-br from-brand-navy to-slate-800 text-white rounded-xl p-5 shadow-inner">
                <p class="text-xs uppercase tracking-wider text-amber-400 font-bold mb-1">Wecare Jatim Media Partner</p>
                <h3 class="font-serif text-lg font-bold mb-2">Publikasi Kegiatan &amp; UMKM Jawa Timur</h3>
                <p class="text-xs text-slate-300 mb-4 leading-relaxed">Jangkau pembaca di seluruh Jawa Timur dan Madura melalui jaringan informasi terpercaya.</p>
                <a href="mailto:{{ $siteSettings['contact_email'] ?? 'wecare.jatim@gmail.com' }}"
                   class="inline-block px-4 py-2 rounded-lg bg-brand-red hover:bg-red-700 text-white text-xs font-bold transition">
                    Info Kerja Sama
                </a>
            </div>
            <span class="block text-[10px] text-slate-400 mt-2">Slot Banner 300&times;250 px</span>
        </div>
    @endif
    {{-- Slot Iklan Bawah: tampil hanya jika diisi --}}
    @if(isset($sidebarBottomAd) && $sidebarBottomAd?->media)
        <div class="bg-white dark:bg-slate-900 rounded-2xl p-4 shadow-xs border border-slate-200 dark:border-slate-800 text-center">
            <span class="inline-block text-[10px] font-bold uppercase tracking-widest text-slate-400 mb-2">Iklan &amp; Mitra</span>
            @if($sidebarBottomAd->url)
                <a href="{{ $sidebarBottomAd->url }}" target="_blank" rel="noopener nofollow" class="block overflow-hidden rounded-xl">
                    <img src="{{ $sidebarBottomAd->media->url }}"
                         alt="{{ $sidebarBottomAd->media->alt }}"
                         width="{{ $sidebarBottomAd->media->width ?? 300 }}"
                         height="{{ $sidebarBottomAd->media->height ?? 250 }}"
                         loading="lazy"
                         class="w-full h-auto object-cover rounded-xl">
                </a>
            @else
                <img src="{{ $sidebarBottomAd->media->url }}"
                     alt="{{ $sidebarBottomAd->media->alt }}"
                     width="{{ $sidebarBottomAd->media->width ?? 300 }}"
                     height="{{ $sidebarBottomAd->media->height ?? 250 }}"
                     loading="lazy"
                     class="w-full h-auto object-cover rounded-xl">
            @endif
        </div>
    @endif
</aside>

