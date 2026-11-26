@extends('public.layouts.app')

@section('title', $archiveTitle.' — '.($siteSettings['site_name'] ?? 'Wecare Jatim'))
@section('meta_description', $archiveDescription ?: ($siteSettings['default_meta_description'] ?? 'Arsip Berita Wecare Jatim'))

@section('content')
    <div class="space-y-8">
        {{-- Banner Header Arsip / Pencarian --}}
        <div class="bg-white dark:bg-slate-900 border-l-4 border-brand-red rounded-xl p-5 shadow-xs flex flex-wrap items-center justify-between gap-4 border border-slate-200/80 dark:border-slate-800">
            <div>
                <p class="text-xs font-bold uppercase tracking-wider text-brand-red">{{ $archiveType }}</p>
                <h1 class="text-xl sm:text-2xl font-extrabold text-slate-900 dark:text-white mt-0.5">
                    {{ $archiveTitle }}
                    <span class="text-sm font-normal text-slate-500 ml-1">({{ $posts->total() }} artikel)</span>
                </h1>
                @if(!empty($archiveDescription))
                    <p class="text-xs sm:text-sm text-slate-600 dark:text-slate-400 mt-1">{{ $archiveDescription }}</p>
                @endif
            </div>
            <a href="{{ route('home') }}"
               class="px-4 py-2 min-h-[40px] inline-flex items-center rounded-lg bg-slate-100 dark:bg-slate-800 hover:bg-brand-red hover:text-white text-xs font-bold transition">
                &larr; Kembali ke Beranda
            </a>
        </div>

        @if(isset($activeCategory) && $activeCategory->children->isNotEmpty())
            <div class="flex flex-wrap items-center gap-2">
                <span class="text-xs font-semibold text-slate-500">Subkategori:</span>
                @foreach($activeCategory->children as $child)
                    <a href="{{ route('subcategory.show', [$activeCategory->slug, $child->slug]) }}"
                       class="px-3 py-1.5 rounded-lg text-xs font-bold bg-white dark:bg-slate-900 border border-slate-200 dark:border-slate-800 hover:border-brand-red hover:text-brand-red transition">
                        {{ $child->name }}
                    </a>
                @endforeach
            </div>
        @endif

        <section class="grid grid-cols-1 lg:grid-cols-12 gap-8 items-start">
            <div class="lg:col-span-8">
                @if($posts->isEmpty())
                    <div class="bg-white dark:bg-slate-900 rounded-2xl p-10 text-center border border-slate-200 dark:border-slate-800">
                        <p class="text-lg font-bold text-slate-800 dark:text-white mb-1">Berita tidak ditemukan</p>
                        <p class="text-sm text-slate-500 mb-5">Coba gunakan kata kunci lain atau jelajahi kategori di menu navigasi.</p>
                        <a href="{{ route('home') }}"
                           class="inline-flex items-center px-5 py-2.5 min-h-[44px] bg-brand-red hover:bg-brand-redDark text-white text-xs font-bold rounded-lg transition">
                            Tampilkan Semua Berita
                        </a>
                    </div>
                @else
                    <div class="space-y-5">
                        @include('public.partials.latest-posts-items', ['posts' => $posts])
                    </div>

                    @if($posts->hasPages())
                        <div class="mt-8">
                            {{ $posts->links() }}
                        </div>
                    @endif
                @endif
            </div>

            @include('public.partials.sidebar')
        </section>
    </div>
@endsection

