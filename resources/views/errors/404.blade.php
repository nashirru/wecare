@extends('public.layouts.app')

@section('title', '404 Halaman Tidak Ditemukan — Wecare Jatim')
@section('meta_robots', 'noindex,follow')

@section('content')
    <div class="max-w-2xl mx-auto bg-white dark:bg-slate-900 rounded-2xl p-8 sm:p-12 text-center border border-slate-200 dark:border-slate-800 shadow-xs my-8">
        <span class="inline-block px-3 py-1 rounded-full bg-red-100 dark:bg-red-950 text-brand-red text-xs font-extrabold uppercase tracking-widest mb-4">
            Kesalahan 404
        </span>
        <h1 class="font-serif text-3xl sm:text-4xl font-black text-slate-900 dark:text-white mb-3">
            Halaman Tidak Ditemukan
        </h1>
        <p class="text-sm sm:text-base text-slate-600 dark:text-slate-400 mb-6 leading-relaxed">
            Maaf, berita atau halaman yang Anda cari tidak tersedia atau telah dipindahkan. Silakan kembali ke beranda atau gunakan kotak pencarian.
        </p>
        <a href="{{ route('home') }}"
           class="inline-flex items-center justify-center px-6 py-3 min-h-[44px] rounded-xl bg-brand-red hover:bg-brand-redDark text-white font-bold text-sm transition">
            &larr; Kembali ke Beranda
        </a>
    </div>
@endsection

