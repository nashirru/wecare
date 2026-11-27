import { ChevronLeft, ChevronRight } from 'lucide-react';
import { Button } from '@/components/ui/button';

export type PaginationMeta = {
    current_page: number;
    last_page: number;
    per_page: number;
    total: number;
};

function pageList(current: number, last: number): (number | '…')[] {
    if (last <= 7) {
        return Array.from({ length: last }, (_, index) => index + 1);
    }

    const pages = new Set<number>([1, last, current, current - 1, current + 1]);

    const sorted = [...pages]
        .filter((page) => page >= 1 && page <= last)
        .sort((a, b) => a - b);

    const result: (number | '…')[] = [];
    let previous = 0;

    for (const page of sorted) {
        if (previous && page - previous > 1) {
            result.push('…');
        }
        result.push(page);
        previous = page;
    }

    return result;
}

export function Pagination({
    meta,
    onPageChange,
    disabled = false,
}: {
    meta: PaginationMeta;
    onPageChange: (page: number) => void;
    disabled?: boolean;
}) {
    if (meta.total === 0) {
        return null;
    }

    const from = (meta.current_page - 1) * meta.per_page + 1;
    const to = Math.min(meta.current_page * meta.per_page, meta.total);

    return (
        <nav
            aria-label="Navigasi halaman"
            className="flex flex-col-reverse items-center justify-between gap-3 sm:flex-row"
        >
            <p className="text-sm text-muted-foreground">
                Menampilkan <span className="font-medium text-foreground">{from}</span>–
                <span className="font-medium text-foreground">{to}</span> dari{' '}
                <span className="font-medium text-foreground">{meta.total}</span> data
            </p>

            <div className="flex flex-wrap items-center gap-1">
                <Button
                    type="button"
                    variant="outline"
                    size="sm"
                    disabled={disabled || meta.current_page <= 1}
                    onClick={() => onPageChange(meta.current_page - 1)}
                >
                    <ChevronLeft className="h-4 w-4" />
                    Sebelumnya
                </Button>

                {pageList(meta.current_page, meta.last_page).map((page, index) =>
                    page === '…' ? (
                        <span key={`gap-${index}`} className="px-1.5 text-sm text-muted-foreground">
                            …
                        </span>
                    ) : (
                        <Button
                            key={page}
                            type="button"
                            variant={page === meta.current_page ? 'secondary' : 'ghost'}
                            size="sm"
                            className="min-w-9"
                            disabled={disabled}
                            onClick={() => onPageChange(page)}
                        >
                            {page}
                        </Button>
                    ),
                )}

                <Button
                    type="button"
                    variant="outline"
                    size="sm"
                    disabled={disabled || meta.current_page >= meta.last_page}
                    onClick={() => onPageChange(meta.current_page + 1)}
                >
                    Berikutnya
                    <ChevronRight className="h-4 w-4" />
                </Button>
            </div>
        </nav>
    );
}
