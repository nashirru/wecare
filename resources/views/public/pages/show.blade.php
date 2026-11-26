@extends('public.layouts.app')

@section('title', $page->title.' — '.($siteSettings['site_name'] ?? 'Wecare Jatim'))
@section('meta_description', Str::limit(strip_tags($page->body), 155))

@section('content')
    <div class="grid grid-cols-1 lg:grid-cols-12 gap-8 items-start">
        <article class="lg:col-span-8 bg-white dark:bg-slate-900 rounded-2xl p-5 sm:p-8 shadow-xs border border-slate-200 dark:border-slate-800">
            <nav aria-label="Breadcrumb" class="flex items-center gap-2 text-xs text-slate-500 dark:text-slate-400 mb-5">
                <a href="{{ route('home') }}" class="hover:text-brand-red font-semibold">Beranda</a>
                <span aria-hidden="true">/</span>
                <span class="text-slate-800 dark:text-slate-200 font-semibold">{{ $page->title }}</span>
            </nav>

            <h1 class="font-serif text-2xl sm:text-3xl font-black text-slate-900 dark:text-white leading-tight pb-4 mb-6 border-b border-slate-200 dark:border-slate-800">
                {{ $page->title }}
            </h1>

            <div class="prose-article text-slate-800 dark:text-slate-200">
                {!! $page->body !!}
            </div>
        </article>

        @include('public.partials.sidebar')
    </div>
@endsection

