import Alpine from 'alpinejs';
import EmblaCarousel, { type EmblaCarouselType } from 'embla-carousel';
import Autoplay, { type AutoplayType } from 'embla-carousel-autoplay';

declare global {
    interface Window {
        Alpine: typeof Alpine;
    }
}

Alpine.data('portalLayout', () => ({
    darkMode: false,
    mobileMenuOpen: false,
    showScrollTop: false,
    toastMessage: '',
    toastTimeout: undefined as number | undefined,

    init() {
        const stored = localStorage.getItem('wecare_dark');
        if (stored === 'true') {
            this.darkMode = true;
            document.documentElement.classList.add('dark');
        } else if (stored === 'false') {
            this.darkMode = false;
            document.documentElement.classList.remove('dark');
        } else {
            this.darkMode = document.documentElement.classList.contains('dark');
        }

        window.addEventListener(
            'scroll',
            () => {
                this.showScrollTop = window.scrollY > 450;
            },
            { passive: true },
        );
    },

    toggleDarkMode() {
        this.darkMode = !this.darkMode;
        document.documentElement.classList.toggle('dark', this.darkMode);
        localStorage.setItem('wecare_dark', this.darkMode ? 'true' : 'false');
    },

    showToast(message: string) {
        this.toastMessage = message;
        if (this.toastTimeout) {
            window.clearTimeout(this.toastTimeout);
        }
        this.toastTimeout = window.setTimeout(() => {
            this.toastMessage = '';
        }, 3000);
    },

    async copyArticleLink(url: string) {
        try {
            if (navigator.clipboard && window.isSecureContext) {
                await navigator.clipboard.writeText(url);
            } else {
                const input = document.createElement('input');
                input.value = url;
                document.body.appendChild(input);
                input.select();
                document.execCommand('copy');
                document.body.removeChild(input);
            }
            this.showToast('Tautan artikel berhasil disalin!');
        } catch {
            this.showToast('Tautan siap dibagikan');
        }
    },
}));

Alpine.data('heroSlider', (totalSlides: number) => ({
    embla: null as EmblaCarouselType | null,
    autoplayPlugin: null as AutoplayType | null,
    selectedIndex: 0,
    slideCount: totalSlides,
    reducedMotion: false,
    didDrag: false,

    init() {
        if (this.slideCount <= 1) {
            return;
        }

        const viewport = this.$refs.viewport as HTMLElement | undefined;
        if (!viewport) {
            return;
        }

        // Cegah klik artikel terpicu saat pengguna menggeser slide.
        let pointerStart = { x: 0, y: 0 };
        viewport.addEventListener(
            'pointerdown',
            (event: PointerEvent) => {
                pointerStart = { x: event.clientX, y: event.clientY };
                this.didDrag = false;
            },
            { passive: true },
        );
        viewport.addEventListener(
            'pointermove',
            (event: PointerEvent) => {
                if (
                    Math.abs(event.clientX - pointerStart.x) > 8 ||
                    Math.abs(event.clientY - pointerStart.y) > 8
                ) {
                    this.didDrag = true;
                }
            },
            { passive: true },
        );

        this.reducedMotion = window.matchMedia(
            '(prefers-reduced-motion: reduce)',
        ).matches;

        const plugins = [];
        if (!this.reducedMotion) {
            this.autoplayPlugin = Autoplay({
                delay: 5000,
                stopOnInteraction: false,
                stopOnMouseEnter: true,
            });
            plugins.push(this.autoplayPlugin);
        }

        this.embla = EmblaCarousel(
            viewport,
            {
                loop: true,
                align: 'start',
                duration: this.reducedMotion ? 0 : 25,
            },
            plugins,
        );

        this.embla.on('select', () => {
            if (this.embla) {
                this.selectedIndex = this.embla.selectedScrollSnap();
            }
        });

        this.embla.on('pointerDown', () => {
            this.autoplayPlugin?.stop();
        });
    },

    prev() {
        this.embla?.scrollPrev();
        this.autoplayPlugin?.reset();
    },

    next() {
        this.embla?.scrollNext();
        this.autoplayPlugin?.reset();
    },

    goTo(index: number) {
        this.embla?.scrollTo(index);
        this.autoplayPlugin?.reset();
    },

    pause() {
        this.autoplayPlugin?.stop();
    },

    resume() {
        if (!this.reducedMotion) {
            this.autoplayPlugin?.play();
        }
    },

    handleLinkClick(event: MouseEvent) {
        if (this.didDrag) {
            event.preventDefault();
            this.didDrag = false;
        }
    },

    handleKeydown(event: KeyboardEvent) {
        if (event.key === 'ArrowLeft') {
            event.preventDefault();
            this.prev();
        } else if (event.key === 'ArrowRight') {
            event.preventDefault();
            this.next();
        }
    },
}));

Alpine.data(
    'loadMorePosts',
    (initialPage: number, lastPage: number, remainingCount: number) => ({
        currentPage: initialPage,
        lastPage,
        remaining: remainingCount,
        loading: false,

        async loadMore() {
            if (this.loading || this.currentPage >= this.lastPage) {
                return;
            }

            this.loading = true;
            const nextPage = this.currentPage + 1;

            try {
                const url = new URL(window.location.href);
                url.searchParams.set('page', String(nextPage));
                url.searchParams.set('partial', '1');

                const response = await fetch(url.toString(), {
                    headers: { 'X-Requested-With': 'XMLHttpRequest' },
                });

                if (!response.ok) {
                    throw new Error('Failed to load');
                }

                const html = await response.text();
                const container = document.getElementById('latest-posts-list');
                if (container) {
                    container.insertAdjacentHTML('beforeend', html);
                    const loadedCards = container.querySelectorAll(
                        `[data-page="${nextPage}"]`,
                    ).length;
                    this.remaining = Math.max(0, this.remaining - loadedCards);
                }

                this.currentPage = nextPage;
            } catch {
                window.location.href = `/?page=${nextPage}`;
            } finally {
                this.loading = false;
            }
        },
    }),
);

window.Alpine = Alpine;
Alpine.start();
