import { cn } from '@/lib/utils';

const styles: Record<string, string> = {
    draft: 'border-transparent bg-slate-100 text-slate-700 dark:bg-slate-800 dark:text-slate-200',
    review:
        'border-transparent bg-amber-100 text-amber-900 dark:bg-amber-950 dark:text-amber-200',
    scheduled:
        'border-transparent bg-sky-100 text-sky-900 dark:bg-sky-950 dark:text-sky-200',
    published:
        'border-transparent bg-emerald-100 text-emerald-900 dark:bg-emerald-950 dark:text-emerald-200',
};

const labels: Record<string, string> = {
    draft: 'Draft',
    review: 'Review',
    scheduled: 'Terjadwal',
    published: 'Terbit',
};

const dots: Record<string, string> = {
    draft: 'bg-slate-400',
    review: 'bg-amber-500',
    scheduled: 'bg-sky-500',
    published: 'bg-emerald-500',
};

export function StatusBadge({ status, className }: { status: string; className?: string }) {
    const label = labels[status] ?? status;

    return (
        <span
            className={cn(
                'inline-flex items-center gap-1.5 rounded-full border px-2.5 py-0.5 text-xs font-semibold whitespace-nowrap',
                styles[status] ?? styles.draft,
                className,
            )}
        >
            <span
                className={cn('size-1.5 rounded-full', dots[status] ?? dots.draft)}
                aria-hidden="true"
            />
            {label}
        </span>
    );
}
