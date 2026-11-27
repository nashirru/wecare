import { createContext, useContext, useId, useState } from 'react';
import type { ReactNode } from 'react';
import { cn } from '@/lib/utils';

type TabsContextValue = {
    value: string;
    setValue: (value: string) => void;
    id: string;
};

const TabsContext = createContext<TabsContextValue | null>(null);

function useTabs() {
    const context = useContext(TabsContext);
    if (!context) {
        throw new Error('Komponen Tabs harus dibungkus <Tabs>.');
    }
    return context;
}

function Tabs({
    defaultValue,
    value: controlledValue,
    onValueChange,
    className,
    children,
}: {
    defaultValue?: string;
    value?: string;
    onValueChange?: (value: string) => void;
    className?: string;
    children: ReactNode;
}) {
    const [internal, setInternal] = useState(defaultValue ?? '');
    const value = controlledValue ?? internal;

    const setValue = (next: string) => {
        if (controlledValue === undefined) {
            setInternal(next);
        }
        onValueChange?.(next);
    };

    const id = useId();

    return (
        <TabsContext.Provider value={{ value, setValue, id }}>
            <div className={className}>{children}</div>
        </TabsContext.Provider>
    );
}

function TabsList({ className, children }: { className?: string; children: ReactNode }) {
    return (
        <div
            role="tablist"
            className={cn(
                'inline-flex h-9 items-center justify-center rounded-lg bg-muted p-1 text-muted-foreground',
                className,
            )}
        >
            {children}
        </div>
    );
}

function TabsTrigger({
    value,
    className,
    children,
}: {
    value: string;
    className?: string;
    children: ReactNode;
}) {
    const context = useTabs();
    const active = context.value === value;

    return (
        <button
            type="button"
            role="tab"
            aria-selected={active}
            onClick={() => context.setValue(value)}
            className={cn(
                'inline-flex items-center justify-center gap-1.5 whitespace-nowrap rounded-md px-3 py-1 text-sm font-medium transition-all focus-visible:ring-2 focus-visible:ring-ring focus-visible:outline-none disabled:pointer-events-none disabled:opacity-50',
                active
                    ? 'bg-background text-foreground shadow-sm'
                    : 'hover:text-foreground',
                className,
            )}
        >
            {children}
        </button>
    );
}

function TabsContent({
    value,
    className,
    children,
}: {
    value: string;
    className?: string;
    children: ReactNode;
}) {
    const context = useTabs();
    if (context.value !== value) {
        return null;
    }

    return (
        <div role="tabpanel" className={cn('mt-3 focus-visible:outline-none', className)}>
            {children}
        </div>
    );
}

export { Tabs, TabsContent, TabsList, TabsTrigger };
