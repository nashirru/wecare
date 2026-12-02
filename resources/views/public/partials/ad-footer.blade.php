<div class="pt-8">
    <div class="bg-white dark:bg-slate-900 rounded-2xl p-4 border border-slate-200 dark:border-slate-800 shadow-xs text-center">
        <span class="block text-[10px] font-bold uppercase tracking-widest text-slate-400 mb-2">Iklan</span>
        @if($ad->url)
            <a href="{{ $ad->url }}" target="_blank" rel="noopener nofollow" class="block overflow-hidden rounded-xl">
                <img src="{{ $ad->media->url }}"
                     alt="{{ $ad->media->alt ?: 'Iklan' }}"
                     loading="lazy"
                     class="mx-auto w-full h-auto max-w-2xl object-contain">
            </a>
        @else
            <img src="{{ $ad->media->url }}"
                 alt="{{ $ad->media->alt ?: 'Iklan' }}"
                 loading="lazy"
                 class="mx-auto w-full h-auto max-w-2xl object-contain">
        @endif
    </div>
</div>
