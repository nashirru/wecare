declare module 'alpinejs' {
    export interface AlpineComponentContext {
        $refs: Record<string, HTMLElement | undefined>;
        $el: HTMLElement;
    }

    const Alpine: {
        data<T extends Record<string, unknown>>(
            name: string,
            callback: (...args: any[]) => T & ThisType<T & AlpineComponentContext>,
        ): void;
        start(): void;
    };

    export default Alpine;
}

