<!DOCTYPE html>
<html lang="id" class="scroll-smooth">

<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    @php
        $seo = $seo ?? [
            'title' => ($siteSettings['meta_title'] ?? null) ?: ($siteSettings['site_name'] ?? 'Wecare Jatim'),
            'description' => ($siteSettings['meta_description'] ?? null) ?: ($siteSettings['site_description'] ?? ''),
            'canonical' => url()->current(),
            'robots' => 'index,follow',
            'type' => 'website',
            'image' => ($siteLogo ?? null)?->url,
            'site_name' => $siteSettings['site_name'] ?? 'Wecare Jatim',
            'twitter_card' => 'summary',
            'json_ld' => null,
        ];
    @endphp

    <title>@yield('title', $seo['title'])</title>
    <meta name="description" content="@yield('meta_description', $seo['description'])">
    <meta name="robots" content="@yield('meta_robots', $seo['robots'])">
    <link rel="canonical" href="{{ $seo['canonical'] }}">
    <meta property="og:type" content="{{ $seo['type'] }}">
    <meta property="og:site_name" content="{{ $seo['site_name'] }}">
    <meta property="og:title" content="{{ $seo['title'] }}">
    <meta property="og:description" content="{{ $seo['description'] }}">
    <meta property="og:url" content="{{ $seo['canonical'] }}">
    @if(! empty($seo['image']))
        <meta property="og:image" content="{{ $seo['image'] }}">
    @endif
    <meta name="twitter:card" content="{{ $seo['twitter_card'] }}">
    <meta name="twitter:title" content="{{ $seo['title'] }}">
    <meta name="twitter:description" content="{{ $seo['description'] }}">
    @if(! empty($seo['image']))
        <meta name="twitter:image" content="{{ $seo['image'] }}">
    @endif
    @if(! empty($seo['json_ld']))
        <script type="application/ld+json">
            {!! json_encode($seo['json_ld'], JSON_UNESCAPED_SLASHES | JSON_UNESCAPED_UNICODE | JSON_HEX_TAG | JSON_HEX_AMP | JSON_HEX_APOS | JSON_HEX_QUOT) !!}
        </script>
    @endif
    @stack('meta')

    <script>
        (function () {
            try {
                const stored = localStorage.getItem('wecare_dark');
                if (stored === 'true' || (stored === null && window.matchMedia('(prefers-color-scheme: dark)').matches)) {
                    document.documentElement.classList.add('dark');
                }
            } catch (e) {}
        })();
    </script>

    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
    <link href="https://fonts.googleapis.com/css2?family=Merriweather:ital,wght@0,700;0,900;1,400&family=Plus+Jakarta+Sans:wght@400;500;600;700;800&display=swap" rel="stylesheet">

    @vite(['resources/css/public.css', 'resources/js/public.ts'])
</head>

<body class="bg-slate-50 text-slate-900 dark:bg-slate-950 dark:text-slate-100 font-sans antialiased transition-colors duration-200 selection:bg-brand-red selection:text-white"
      x-data="portalLayout">

    {{-- 1. TOP BAR: TICKER BERITA TERKINI & TANGGAL --}}
    <div class="bg-brand-navy text-white text-xs border-b border-slate-800">
        <div class="max-w-7xl mx-auto px-4 sm:px-6 lg:px-8 flex items-center justify-between h-9 gap-3">
            <div class="flex items-center flex-1 overflow-hidden gap-3">
                <span class="bg-brand-red text-white font-extrabold uppercase tracking-wider px-2.5 py-1 rounded text-[11px] shrink-0 flex items-center gap-1.5 shadow-sm">
                    <span class="w-1.5 h-1.5 rounded-full bg-white animate-pulse"></span>
                    Terkini
                </span>

                @if(isset($tickerPosts) && $tickerPosts->isNotEmpty())
                    <div class="ticker-wrapper overflow-hidden flex-1 relative">
                        <div class="animate-marquee gap-8 items-center">
                            @foreach($tickerPosts->concat($tickerPosts) as $item)
                                <a href="{{ route('content.show', $item->slug) }}"
                                   class="text-slate-200 hover:text-amber-400 transition whitespace-nowrap flex items-center gap-2">
                                    @if($item->category)
                                        <span class="text-amber-400 font-semibold">[{{ $item->category->name }}]</span>
                                    @endif
                                    <span>{{ $item->title }}</span>
                                    <span class="text-slate-600 mx-2" aria-hidden="true">&bull;</span>
                                </a>
                            @endforeach
                        </div>
                    </div>
                @else
                    <p class="text-slate-300 truncate">{{ $siteSettings['site_tagline'] ?? 'Inspirasi Jawa Timur' }}</p>
                @endif
            </div>

            <div class="hidden md:flex items-center gap-3 shrink-0">
                <time datetime="{{ now()->toDateString() }}" class="text-slate-300">
                    {{ now()->translatedFormat('l, d F Y') }}
                </time>
            </div>
        </div>
    </div>

    {{-- 2. HEADER UTAMA: LOGO, PENCARIAN, SOSIAL MEDIA & DARK MODE --}}
    <header class="bg-white dark:bg-slate-900 border-b border-slate-200 dark:border-slate-800 transition-colors">
        <div class="max-w-7xl mx-auto px-4 sm:px-6 lg:px-8 py-4 sm:py-5">
            <div class="flex flex-col md:flex-row items-center justify-between gap-4">
                <div class="w-full md:w-auto flex items-center justify-between">
                    <button type="button"
                            @click="mobileMenuOpen = true"
                            aria-label="Buka Menu"
                            class="lg:hidden min-w-[44px] min-h-[44px] inline-flex items-center justify-center rounded-lg text-slate-700 dark:text-slate-200 hover:bg-slate-100 dark:hover:bg-slate-800 transition">
                        <svg class="w-6 h-6" fill="none" stroke="currentColor" viewBox="0 0 24 24" aria-hidden="true">
                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M4 6h16M4 12h16M4 18h16" />
                        </svg>
                    </button>

                    <a href="{{ route('home') }}" class="flex items-center gap-3 group">
                        <img src="{{ ($siteLogo ?? null)?->url ?? '/images/logo-wecare.svg' }}"
                             alt="Logo {{ $siteSettings['site_name'] ?? 'Wecare Jatim' }}"
                             width="220"
                             height="60"
                             class="h-14 sm:h-16 w-auto object-contain transition-transform duration-200 group-hover:scale-[1.02] dark:bg-white dark:px-2 dark:py-1 dark:rounded-lg">
                        <div class="hidden sm:block border-l-2 border-brand-red pl-3">
                            <span class="block text-[11px] font-bold uppercase tracking-widest text-brand-red">Portal Berita</span>
                            <span class="block text-sm font-serif italic text-slate-600 dark:text-slate-300">{{ $siteSettings['site_tagline'] ?? 'Inspirasi Jawa Timur' }}</span>
                        </div>
                    </a>

                    <button type="button"
                            @click="toggleDarkMode()"
                            aria-label="Ganti Mode Gelap atau Terang"
                            class="md:hidden min-w-[44px] min-h-[44px] inline-flex items-center justify-center rounded-lg bg-slate-100 dark:bg-slate-800 text-slate-700 dark:text-amber-400">
                        <svg x-show="!darkMode" class="w-5 h-5" fill="none" stroke="currentColor" viewBox="0 0 24 24" aria-hidden="true">
                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M20.354 15.354A9 9 0 018.646 3.646 9.003 9.003 0 0012 21a9.003 9.003 0 008.354-5.646z" />
                        </svg>
                        <svg x-show="darkMode" x-cloak class="w-5 h-5" fill="none" stroke="currentColor" viewBox="0 0 24 24" aria-hidden="true">
                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 3v1m0 16v1m9-9h-1M4 12H3m15.364 6.364l-.707-.707M6.343 6.343l-.707-.707m12.728 0l-.707.707M6.343 17.657l-.707.707M16 12a4 4 0 11-8 0 4 4 0 018 0z" />
                        </svg>
                    </button>
                </div>

                <div class="w-full md:w-auto flex items-center gap-3 sm:gap-4">
                    <form action="{{ route('search') }}" method="GET" role="search" class="relative flex-1 md:w-72 lg:w-80">
                        <label for="header-search" class="sr-only">Cari berita Jawa Timur</label>
                        <input id="header-search"
                               type="search"
                               name="q"
                               value="{{ request('q', '') }}"
                               placeholder="Cari berita Jawa Timur..."
                               class="w-full min-h-[44px] pl-10 pr-4 py-2 text-base sm:text-sm rounded-xl bg-slate-100 dark:bg-slate-800 border border-slate-200 dark:border-slate-700 focus:bg-white dark:focus:bg-slate-900 focus:border-brand-red focus:ring-2 focus:ring-brand-red/20 outline-none transition">
                        <svg class="w-4 h-4 text-slate-400 absolute left-3.5 top-3.5 pointer-events-none" fill="none" stroke="currentColor" viewBox="0 0 24 24" aria-hidden="true">
                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M21 21l-6-6m2-5a7 7 0 11-14 0 7 7 0 0114 0z" />
                        </svg>
                    </form>

                    <div class="hidden sm:flex items-center gap-1.5">
                        @if(!empty($siteSettings['social_facebook']))
                            <a href="{{ $siteSettings['social_facebook'] }}" target="_blank" rel="noopener nofollow" aria-label="Facebook Wecare Jatim"
                               class="w-9 h-9 rounded-lg bg-slate-100 dark:bg-slate-800 hover:bg-[#1877F2] hover:text-white text-slate-600 dark:text-slate-300 flex items-center justify-center transition">
                                <svg class="w-4 h-4 fill-current" viewBox="0 0 24 24" aria-hidden="true">
                                    <path d="M22 12c0-5.52-4.48-10-10-10S2 6.48 2 12c0 4.84 3.44 8.87 8 9.8V15H8v-3h2V9.5C10 7.57 11.57 6 13.5 6H16v3h-2c-.55 0-1 .45-1 1v2h3v3h-3v6.95c5.05-.5 9-4.76 9-9.95z" />
                                </svg>
                            </a>
                        @endif
                        @if(!empty($siteSettings['social_x']))
                            <a href="{{ $siteSettings['social_x'] }}" target="_blank" rel="noopener nofollow" aria-label="Twitter / X Wecare Jatim"
                               class="w-9 h-9 rounded-lg bg-slate-100 dark:bg-slate-800 hover:bg-slate-900 dark:hover:bg-black hover:text-white text-slate-600 dark:text-slate-300 flex items-center justify-center transition">
                                <svg class="w-4 h-4 fill-current" viewBox="0 0 24 24" aria-hidden="true">
                                    <path d="M18.244 2.25h3.308l-7.227 8.26 8.502 11.24H16.17l-5.214-6.817L4.99 21.75H1.68l7.73-8.835L1.254 2.25H8.08l4.713 6.231zm-1.161 17.52h1.833L7.084 4.126H5.117z" />
                                </svg>
                            </a>
                        @endif
                        @if(!empty($siteSettings['social_youtube']))
                            <a href="{{ $siteSettings['social_youtube'] }}" target="_blank" rel="noopener nofollow" aria-label="YouTube Wecare Jatim"
                               class="w-9 h-9 rounded-lg bg-slate-100 dark:bg-slate-800 hover:bg-[#FF0000] hover:text-white text-slate-600 dark:text-slate-300 flex items-center justify-center transition">
                                <svg class="w-4 h-4 fill-current" viewBox="0 0 24 24" aria-hidden="true">
                                    <path d="M23.498 6.186a3.016 3.016 0 0 0-2.122-2.136C19.505 3.545 12 3.545 12 3.545s-7.505 0-9.377.505A3.017 3.017 0 0 0 .502 6.186C0 8.07 0 12 0 12s0 3.93.502 5.814a3.016 3.016 0 0 0 2.122 2.136c1.871.505 9.376.505 9.376.505s7.505 0 9.377-.505a3.015 3.015 0 0 0 2.122-2.136C24 15.93 24 12 24 12s0-3.93-.502-5.814zM9.545 15.568V8.432L15.818 12l-6.273 3.568z" />
                                </svg>
                            </a>
                        @endif
                    </div>

                    <button type="button"
                            @click="toggleDarkMode()"
                            aria-label="Ganti Mode Gelap atau Terang"
                            class="hidden md:flex items-center gap-2 px-3 py-2 min-h-[40px] rounded-lg bg-slate-100 dark:bg-slate-800 hover:bg-slate-200 dark:hover:bg-slate-700 text-slate-700 dark:text-amber-400 text-xs font-semibold transition">
                        <svg x-show="!darkMode" class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24" aria-hidden="true">
                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M20.354 15.354A9 9 0 018.646 3.646 9.003 9.003 0 0012 21a9.003 9.003 0 008.354-5.646z" />
                        </svg>
                        <svg x-show="darkMode" x-cloak class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24" aria-hidden="true">
                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 3v1m0 16v1m9-9h-1M4 12H3m15.364 6.364l-.707-.707M6.343 6.343l-.707-.707m12.728 0l-.707.707M6.343 17.657l-.707.707M16 12a4 4 0 11-8 0 4 4 0 018 0z" />
                        </svg>
                        <span x-text="darkMode ? 'Terang' : 'Gelap'">Gelap</span>
                    </button>
                </div>
            </div>
        </div>
    </header>

    {{-- SLOT IKLAN HEADER (di bawah header utama, di atas navbar) --}}
    @if(isset($headerAd) && $headerAd?->media)
        <div class="bg-slate-50 dark:bg-slate-950 border-b border-slate-200 dark:border-slate-800">
            <div class="py-3">
                @include('public.partials.ad-header', ['ad' => $headerAd])
            </div>
        </div>
    @endif

    {{-- 3. NAVBAR STICKY DENGAN DROPDOWN (DESKTOP) & SCROLL CEPAT (MOBILE) --}}
    <nav aria-label="Navigasi Utama" class="sticky top-0 z-40 bg-brand-red text-white shadow-md border-b border-red-800">
        <div class="max-w-7xl mx-auto px-4 sm:px-6 lg:px-8">
            <ul class="hidden lg:flex items-center justify-between text-[13px] font-bold tracking-wide">
                <li>
                    <a href="{{ route('home') }}"
                       class="px-3.5 py-3.5 flex items-center gap-1.5 transition {{ request()->routeIs('home') ? 'bg-brand-redDark text-amber-300' : 'hover:bg-brand-redDark' }}">
                        <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24" aria-hidden="true">
                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M3 12l2-2m0 0l7-7 7 7M5 10v10a1 1 0 001 1h3m10-11l2 2m-2-2v10a1 1 0 01-1 1h-3m-6 0a1 1 0 001-1v-4a1 1 0 011-1h2a1 1 0 011 1v4a1 1 0 001 1m-6 0h6" />
                        </svg>
                        <span>Beranda</span>
                    </a>
                </li>

                @foreach($rootMenuCategories ?? [] as $menuCat)
                    @php
                        $isCatActive = request()->is($menuCat->slug) || request()->is($menuCat->slug.'/*');
                    @endphp
                    <li class="relative group">
                        <a href="{{ route('content.show', $menuCat->slug) }}"
                           class="px-3 py-3.5 flex items-center gap-1 transition whitespace-nowrap {{ $isCatActive ? 'bg-brand-redDark text-amber-300' : 'hover:bg-brand-redDark' }}">
                            <span>{{ $menuCat->name }}</span>
                            @if($menuCat->children->isNotEmpty())
                                <svg class="w-3.5 h-3.5 opacity-80 group-hover:rotate-180 transition-transform" fill="none" stroke="currentColor" viewBox="0 0 24 24" aria-hidden="true">
                                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M19 9l-7 7-7-7" />
                                </svg>
                            @endif
                        </a>

                        @if($menuCat->children->isNotEmpty())
                            <div class="invisible opacity-0 group-hover:visible group-hover:opacity-100 group-focus-within:visible group-focus-within:opacity-100 absolute left-0 top-full w-48 bg-white dark:bg-slate-900 text-slate-800 dark:text-slate-100 rounded-b-xl shadow-xl border border-slate-200 dark:border-slate-800 py-1.5 transition-all duration-150 z-50">
                                @foreach($menuCat->children as $childCat)
                                    <a href="{{ route('subcategory.show', [$menuCat->slug, $childCat->slug]) }}"
                                       class="w-full text-left px-4 py-2.5 text-xs font-semibold hover:bg-red-50 dark:hover:bg-slate-800 hover:text-brand-red flex items-center justify-between transition">
                                        <span>{{ $childCat->name }}</span>
                                        <span class="text-slate-400 text-[10px]" aria-hidden="true">&rarr;</span>
                                    </a>
                                @endforeach
                            </div>
                        @endif
                    </li>
                @endforeach

                @foreach($groupedMenuCategories ?? [] as $groupName => $groupItems)
                    <li class="relative group">
                        <button type="button"
                                class="px-3 py-3.5 flex items-center gap-1 transition whitespace-nowrap hover:bg-brand-redDark">
                            <span>{{ $groupName }}</span>
                            <svg class="w-3.5 h-3.5 opacity-80 group-hover:rotate-180 transition-transform" fill="none" stroke="currentColor" viewBox="0 0 24 24" aria-hidden="true">
                                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M19 9l-7 7-7-7" />
                            </svg>
                        </button>
                        <div class="invisible opacity-0 group-hover:visible group-hover:opacity-100 group-focus-within:visible group-focus-within:opacity-100 absolute right-0 top-full w-48 bg-white dark:bg-slate-900 text-slate-800 dark:text-slate-100 rounded-b-xl shadow-xl border border-slate-200 dark:border-slate-800 py-1.5 transition-all duration-150 z-50">
                            @foreach($groupItems as $itemCat)
                                <a href="{{ route('content.show', $itemCat->slug) }}"
                                   class="w-full text-left px-4 py-2.5 text-xs font-semibold hover:bg-red-50 dark:hover:bg-slate-800 hover:text-brand-red flex items-center justify-between transition">
                                    <span>{{ $itemCat->name }}</span>
                                    <span class="text-slate-400 text-[10px]" aria-hidden="true">&rarr;</span>
                                </a>
                            @endforeach
                        </div>
                    </li>
                @endforeach
            </ul>

            {{-- Mobile Quick Scroll Horizontal Bar --}}
            <div class="flex lg:hidden items-center gap-2 py-2 overflow-x-auto no-scrollbar text-xs font-bold">
                <a href="{{ route('home') }}"
                   class="px-3 py-1.5 rounded-lg shrink-0 transition {{ request()->routeIs('home') ? 'bg-white text-brand-red' : 'bg-brand-redDark/70 text-white' }}">
                    Semua
                </a>
                @foreach($rootMenuCategories ?? [] as $menuCat)
                    <a href="{{ route('content.show', $menuCat->slug) }}"
                       class="px-3 py-1.5 rounded-lg shrink-0 transition {{ request()->is($menuCat->slug) ? 'bg-white text-brand-red' : 'bg-brand-redDark/70 text-white' }}">
                        {{ $menuCat->name }}
                    </a>
                @endforeach
            </div>
        </div>
    </nav>

    {{-- MOBILE DRAWER HAMBURGER DENGAN ACCORDION --}}
    <div x-show="mobileMenuOpen" x-cloak class="fixed inset-0 z-50 lg:hidden flex" role="dialog" aria-modal="true" aria-label="Menu Navigasi Mobile">
        <div @click="mobileMenuOpen = false" x-transition.opacity class="fixed inset-0 bg-slate-950/70"></div>

        <div x-transition:enter="transition ease-out duration-200 transform"
             x-transition:enter-start="-translate-x-full" x-transition:enter-end="translate-x-0"
             x-transition:leave="transition ease-in duration-150 transform"
             x-transition:leave-start="translate-x-0" x-transition:leave-end="-translate-x-full"
             class="relative w-80 max-w-[85vw] bg-white dark:bg-slate-900 h-full shadow-2xl flex flex-col overflow-y-auto z-10">

            <div class="p-4 bg-brand-navy text-white flex items-center justify-between">
                <div>
                    <span class="font-extrabold text-base tracking-tight uppercase">{{ $siteSettings['site_name'] ?? 'Wecare Jatim' }}</span>
                    <span class="block text-[11px] text-amber-400">{{ $siteSettings['site_tagline'] ?? 'Inspirasi Jawa Timur' }}</span>
                </div>
                <button type="button" @click="mobileMenuOpen = false" aria-label="Tutup Menu"
                        class="min-w-[44px] min-h-[44px] inline-flex items-center justify-center rounded-lg bg-slate-800 text-slate-300 hover:text-white">
                    <svg class="w-5 h-5" fill="none" stroke="currentColor" viewBox="0 0 24 24" aria-hidden="true">
                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M6 18L18 6M6 6l12 12" />
                    </svg>
                </button>
            </div>

            <div class="p-3 flex-1 divide-y divide-slate-100 dark:divide-slate-800">
                <a href="{{ route('home') }}" @click="mobileMenuOpen = false"
                   class="w-full text-left py-3 px-3 font-bold text-sm text-brand-red flex items-center justify-between">
                    <span>Beranda Utama</span>
                </a>

                @foreach($rootMenuCategories ?? [] as $menuCat)
                    <div class="py-1" x-data="{ openAcc: false }">
                        <div class="flex items-center justify-between">
                            <a href="{{ route('content.show', $menuCat->slug) }}" @click="mobileMenuOpen = false"
                               class="flex-1 text-left py-2.5 px-3 font-semibold text-sm text-slate-800 dark:text-slate-200 hover:text-brand-red">
                                {{ $menuCat->name }}
                            </a>
                            @if($menuCat->children->isNotEmpty())
                                <button type="button" @click="openAcc = !openAcc" aria-label="Tampilkan subkategori {{ $menuCat->name }}"
                                        class="min-w-[44px] min-h-[44px] inline-flex items-center justify-center text-slate-500 hover:text-brand-red">
                                    <svg class="w-4 h-4 transition-transform" :class="openAcc ? 'rotate-180' : ''" fill="none" stroke="currentColor" viewBox="0 0 24 24" aria-hidden="true">
                                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M19 9l-7 7-7-7" />
                                    </svg>
                                </button>
                            @endif
                        </div>

                        @if($menuCat->children->isNotEmpty())
                            <div x-show="openAcc" x-cloak class="pl-6 pr-2 pb-2 space-y-1 bg-slate-50 dark:bg-slate-800/50 rounded-lg mx-2">
                                @foreach($menuCat->children as $childCat)
                                    <a href="{{ route('subcategory.show', [$menuCat->slug, $childCat->slug]) }}" @click="mobileMenuOpen = false"
                                       class="w-full text-left py-2 px-3 text-xs font-medium text-slate-600 dark:text-slate-300 hover:text-brand-red block">
                                        &bull; {{ $childCat->name }}
                                    </a>
                                @endforeach
                            </div>
                        @endif
                    </div>
                @endforeach

                @foreach($groupedMenuCategories ?? [] as $groupName => $groupItems)
                    <div class="py-1" x-data="{ openAcc: false }">
                        <div class="flex items-center justify-between">
                            <button type="button" @click="openAcc = !openAcc"
                                    class="flex-1 text-left py-2.5 px-3 font-semibold text-sm text-slate-800 dark:text-slate-200 hover:text-brand-red">
                                {{ $groupName }}
                            </button>
                            <button type="button" @click="openAcc = !openAcc" aria-label="Tampilkan {{ $groupName }}"
                                    class="min-w-[44px] min-h-[44px] inline-flex items-center justify-center text-slate-500 hover:text-brand-red">
                                <svg class="w-4 h-4 transition-transform" :class="openAcc ? 'rotate-180' : ''" fill="none" stroke="currentColor" viewBox="0 0 24 24" aria-hidden="true">
                                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M19 9l-7 7-7-7" />
                                </svg>
                            </button>
                        </div>
                        <div x-show="openAcc" x-cloak class="pl-6 pr-2 pb-2 space-y-1 bg-slate-50 dark:bg-slate-800/50 rounded-lg mx-2">
                            @foreach($groupItems as $itemCat)
                                <a href="{{ route('content.show', $itemCat->slug) }}" @click="mobileMenuOpen = false"
                                   class="w-full text-left py-2 px-3 text-xs font-medium text-slate-600 dark:text-slate-300 hover:text-brand-red block">
                                    &bull; {{ $itemCat->name }}
                                </a>
                            @endforeach
                        </div>
                    </div>
                @endforeach
            </div>

            <div class="p-4 border-t border-slate-200 dark:border-slate-800 text-xs text-slate-500">
                <p class="font-semibold text-slate-700 dark:text-slate-300 mb-1">Redaksi {{ $siteSettings['site_name'] ?? 'Wecare Jatim' }}</p>
                <p>Bangkalan, Jawa Timur</p>
            </div>
        </div>
    </div>

    {{-- KONTEN UTAMA --}}
    <main class="max-w-7xl mx-auto px-4 sm:px-6 lg:px-8 py-6 sm:py-8">
        @yield('content')
    </main>

    {{-- SLOT IKLAN FOOTER (di atas footer utama) --}}
    @if(isset($footerAd) && $footerAd?->media)
        <div class="bg-white dark:bg-slate-900 border-t border-slate-200 dark:border-slate-800">
            @include('public.partials.ad-footer', ['ad' => $footerAd])
        </div>
    @endif

    {{-- FOOTER LENGKAP --}}
    <footer class="bg-brand-navy text-slate-300 border-t-4 border-brand-red mt-14">
        <div class="max-w-7xl mx-auto px-4 sm:px-6 lg:px-8 py-12">
            <div class="grid grid-cols-1 md:grid-cols-2 lg:grid-cols-12 gap-8 pb-10 border-b border-slate-800">
                <div class="lg:col-span-5 space-y-4">
                    <div class="bg-white inline-block p-2.5 rounded-xl">
                        <img src="{{ ($siteLogo ?? null)?->url ?? '/images/logo-wecare.svg' }}"
                             alt="{{ $siteSettings['site_name'] ?? 'Wecare Jatim' }}"
                             width="160"
                             height="44"
                             loading="lazy"
                             class="h-14 w-auto object-contain">
                    </div>
                    <p class="text-sm text-slate-300 font-serif italic">"{{ $siteSettings['site_tagline'] ?? 'Inspirasi Jawa Timur' }}"</p>
                    <div class="text-xs text-slate-400 space-y-1.5 leading-relaxed">
                        <p class="font-bold text-white uppercase tracking-wider">Alamat Redaksi:</p>
                        <p>{{ $siteSettings['contact_address'] ?? 'Kompleks Grand Smith, RT.01/RW.02, Blandungan, Mertajasah, Kec. Bangkalan, Kabupaten Bangkalan, Jawa Timur 69119' }}</p>
                        <p class="pt-1">
                            <span class="text-white font-semibold">Telp / WhatsApp:</span> {{ $siteSettings['contact_phone'] ?? '0877-7041-7721' }}
                        </p>
                        <p>
                            <span class="text-white font-semibold">Email:</span> {{ $siteSettings['contact_email'] ?? 'wecare.jatim@gmail.com' }}
                        </p>
                    </div>
                </div>

                <div class="lg:col-span-3">
                    <h3 class="text-white font-extrabold text-sm uppercase tracking-wider mb-4">Kanal Berita</h3>
                    <ul class="grid grid-cols-2 gap-2 text-xs">
                        @foreach($footerCategories ?? [] as $footerCat)
                            <li>
                                <a href="{{ route('content.show', $footerCat->slug) }}" class="hover:text-amber-400 transition">
                                    {{ $footerCat->name }}
                                </a>
                            </li>
                        @endforeach
                    </ul>
                </div>

                <div class="lg:col-span-4 space-y-4">
                    <h3 class="text-white font-extrabold text-sm uppercase tracking-wider">Tentang &amp; Kebijakan</h3>
                    <ul class="flex flex-wrap gap-x-4 gap-y-2 text-xs">
                        @foreach($footerPages ?? [] as $footerPage)
                            <li>
                                <a href="{{ route('content.show', $footerPage->slug) }}" class="hover:text-amber-400 transition">
                                    {{ $footerPage->title }}
                                </a>
                            </li>
                        @endforeach
                    </ul>

                    <div class="pt-2">
                        <p class="text-xs font-bold text-white mb-2.5">Ikuti Kanal Resmi Kami:</p>
                        <div class="flex items-center gap-2.5">
                            @if(!empty($siteSettings['social_facebook']))
                                <a href="{{ $siteSettings['social_facebook'] }}" target="_blank" rel="noopener nofollow" aria-label="Facebook"
                                   class="w-9 h-9 rounded-lg bg-slate-800 hover:bg-[#1877F2] text-white flex items-center justify-center transition">
                                    <svg class="w-4 h-4 fill-current" viewBox="0 0 24 24" aria-hidden="true">
                                        <path d="M22 12c0-5.52-4.48-10-10-10S2 6.48 2 12c0 4.84 3.44 8.87 8 9.8V15H8v-3h2V9.5C10 7.57 11.57 6 13.5 6H16v3h-2c-.55 0-1 .45-1 1v2h3v3h-3v6.95c5.05-.5 9-4.76 9-9.95z" />
                                    </svg>
                                </a>
                            @endif
                            @if(!empty($siteSettings['social_x']))
                                <a href="{{ $siteSettings['social_x'] }}" target="_blank" rel="noopener nofollow" aria-label="Twitter"
                                   class="w-9 h-9 rounded-lg bg-slate-800 hover:bg-black text-white flex items-center justify-center transition">
                                    <svg class="w-4 h-4 fill-current" viewBox="0 0 24 24" aria-hidden="true">
                                        <path d="M18.244 2.25h3.308l-7.227 8.26 8.502 11.24H16.17l-5.214-6.817L4.99 21.75H1.68l7.73-8.835L1.254 2.25H8.08l4.713 6.231zm-1.161 17.52h1.833L7.084 4.126H5.117z" />
                                    </svg>
                                </a>
                            @endif
                            @if(!empty($siteSettings['social_youtube']))
                                <a href="{{ $siteSettings['social_youtube'] }}" target="_blank" rel="noopener nofollow" aria-label="YouTube"
                                   class="w-9 h-9 rounded-lg bg-slate-800 hover:bg-[#FF0000] text-white flex items-center justify-center transition">
                                    <svg class="w-4 h-4 fill-current" viewBox="0 0 24 24" aria-hidden="true">
                                        <path d="M23.498 6.186a3.016 3.016 0 0 0-2.122-2.136C19.505 3.545 12 3.545 12 3.545s-7.505 0-9.377.505A3.017 3.017 0 0 0 .502 6.186C0 8.07 0 12 0 12s0 3.93.502 5.814a3.016 3.016 0 0 0 2.122 2.136c1.871.505 9.376.505 9.376.505s7.505 0 9.377-.505a3.015 3.015 0 0 0 2.122-2.136C24 15.93 24 12 24 12s0-3.93-.502-5.814zM9.545 15.568V8.432L15.818 12l-6.273 3.568z" />
                                    </svg>
                                </a>
                            @endif
                        </div>
                    </div>
                </div>
            </div>

            <div class="pt-6 flex flex-col sm:flex-row items-center justify-between gap-3 text-xs text-slate-400">
                <p>Copyright &copy; {{ now()->year }} - {{ $siteSettings['site_name'] ?? 'Wecare Jatim' }}. Seluruh hak cipta dilindungi.</p>
                <p>Portal Berita Regional Jawa Timur &amp; Madura</p>
            </div>
        </div>
    </footer>

    {{-- TOMBOL KEMBALI KE ATAS --}}
    <button type="button"
            x-show="showScrollTop"
            x-cloak
            x-transition
            @click="window.scrollTo({ top: 0, behavior: 'smooth' })"
            aria-label="Kembali ke atas"
            class="fixed bottom-6 right-6 z-40 w-11 h-11 rounded-full bg-brand-red hover:bg-brand-redDark text-white shadow-lg flex items-center justify-center transition transform hover:-translate-y-1">
        <svg class="w-5 h-5" fill="none" stroke="currentColor" viewBox="0 0 24 24" aria-hidden="true">
            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2.5" d="M5 15l7-7 7 7" />
        </svg>
    </button>

    {{-- NOTIFIKASI TOAST --}}
    <div x-show="toastMessage !== ''" x-cloak x-transition role="status" aria-live="polite"
         class="fixed bottom-6 left-1/2 -translate-x-1/2 z-50 bg-slate-900 dark:bg-white text-white dark:text-slate-900 px-4 py-2.5 rounded-xl shadow-xl text-xs font-bold flex items-center gap-2 border border-slate-700 dark:border-slate-200">
        <span class="w-2 h-2 rounded-full bg-emerald-400"></span>
        <span x-text="toastMessage"></span>
    </div>

    @if(! empty($siteSettings['analytics_id']))
        <script async src="https://www.googletagmanager.com/gtag/js?id={{ e($siteSettings['analytics_id']) }}"></script>
        <script>
            window.dataLayer = window.dataLayer || [];
            function gtag() { dataLayer.push(arguments); }
            gtag('js', new Date());
            gtag('config', @json($siteSettings['analytics_id']));
        </script>
    @endif
</body>

</html>

