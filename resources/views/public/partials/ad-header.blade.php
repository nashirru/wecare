<div class="max-w-7xl mx-auto px-4 sm:px-6 lg:px-8">
    <div class="bg-white dark:bg-slate-900 rounded-2xl p-3 border border-slate-200 dark:border-slate-800 shadow-xs text-center">
        <span class="block text-[10px] font-bold uppercase tracking-widest text-slate-400 mb-1.5">Iklan</span>
        @if($ad->url)
            <a href="{{ $ad->url }}" target="_blank" rel="noopener nofollow" class="block overflow-hidden rounded-xl">
                <img src="{{ $ad->media->url }}"
                     alt="{{ $ad->media->alt ?: 'Iklan' }}"
                     loading="lazy"
                     class="w-full h-auto max-h-40 object-contain">
            </a>
        @else
            <img src="{{ $ad->media->url }}"
                 alt="{{ $ad->media->alt ?: 'Iklan' }}"
                 loading="lazy"
                 class="w-full h-auto max-h-40 object-contain">
        @endif
    </div>
</div>
