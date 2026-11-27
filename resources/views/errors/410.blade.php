@extends('public.layouts.app')

@section('title', '410 Konten Dihapus Permanen — Wecare Jatim')
@section('meta_robots', 'noindex,follow')

@section('content')
    <div class="max-w-2xl mx-auto bg-white dark:bg-slate-900 rounded-2xl p-8 sm:p-12 text-center border border-slate-200 dark:border-slate-800 shadow-xs my-8">
        <span class="inline-block px-3 py-1 rounded-full bg-slate-100 dark:bg-slate-800 text-slate-600 dark:text-slate-300 text-xs font-extrabold uppercase tracking-widest mb-4">
            Status 410 Gone
        </span>
        <h1 class="font-serif text-3xl sm:text-4xl font-black text-slate-900 dark:text-white mb-3">
            Konten Telah Dihapus Permanen
        </h1>
        <p class="text-sm sm:text-base text-slate-600 dark:text-slate-400 mb-6 leading-relaxed">
            Tautan ini telah dihapus secara permanen dari portal Wecare Jatim sebagai bagian dari pembersihan arsip.
        </p>
        <a href="{{ route('home') }}"
           class="inline-flex items-center justify-center px-6 py-3 min-h-[44px] rounded-xl bg-brand-navy hover:bg-brand-red text-white font-bold text-sm transition">
            &larr; Kembali ke Beranda
        </a>
    </div>
@endsection

