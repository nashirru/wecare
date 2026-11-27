import { Link, router, usePage } from '@inertiajs/react';
import { PenLine, Search } from 'lucide-react';
import { useState, type FormEvent } from 'react';
import { Breadcrumbs } from '@/components/breadcrumbs';
import { Button } from '@/components/ui/button';
import { SidebarTrigger } from '@/components/ui/sidebar';
import { adminRoutes } from '@/lib/admin-routes';
import type { BreadcrumbItem as BreadcrumbItemType } from '@/types';

export function AppSidebarHeader({
    breadcrumbs = [],
}: {
    breadcrumbs?: BreadcrumbItemType[];
}) {
    const { auth } = usePage().props;
    const [query, setQuery] = useState('');

    const submitSearch = (event: FormEvent<HTMLFormElement>) => {
        event.preventDefault();
        router.get(
            adminRoutes.articles,
            query.trim() ? { q: query.trim() } : {},
            { preserveState: true },
        );
    };

    return (
        <header className="flex h-16 shrink-0 items-center gap-2 border-b border-sidebar-border/50 px-4 transition-[width,height] ease-linear group-has-data-[collapsible=icon]/sidebar-wrapper:h-12 md:px-4">
            <div className="flex min-w-0 items-center gap-2">
                <SidebarTrigger className="-ml-1" />
                <Breadcrumbs breadcrumbs={breadcrumbs} />
            </div>

            <div className="ml-auto flex items-center gap-2">
                <form
                    onSubmit={submitSearch}
                    role="search"
                    className="relative hidden md:block"
                >
                    <label htmlFor="admin-search" className="sr-only">
                        Cari artikel
                    </label>
                    <Search className="pointer-events-none absolute left-2.5 top-2.5 h-4 w-4 text-muted-foreground" />
                    <input
                        id="admin-search"
                        type="search"
                        value={query}
                        onChange={(event) => setQuery(event.target.value)}
                        placeholder="Cari artikel..."
                        className="h-9 w-56 rounded-md border border-input bg-background pl-8 pr-3 text-sm outline-none focus-visible:ring-2 focus-visible:ring-ring"
                    />
                </form>

                <Button asChild size="sm" className="hidden sm:inline-flex">
                    <Link href={adminRoutes.articleCreate}>
                        <PenLine className="h-4 w-4" />
                        Tulis Artikel
                    </Link>
                </Button>

                <span className="hidden text-xs font-medium text-muted-foreground lg:inline">
                    {auth.user?.name}
                </span>
            </div>
        </header>
    );
}
