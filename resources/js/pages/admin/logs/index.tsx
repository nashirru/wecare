import { Head, router } from '@inertiajs/react';
import { Search, ScrollText, X } from 'lucide-react';
import { useState, type FormEvent, type ReactNode } from 'react';
import { Badge } from '@/components/ui/badge';
import { Button } from '@/components/ui/button';
import { Card, CardContent } from '@/components/ui/card';
import { Input } from '@/components/ui/input';
import { Label } from '@/components/ui/label';
import { Pagination, type PaginationMeta } from '@/components/ui/pagination';
import {
    Select,
    SelectContent,
    SelectItem,
    SelectTrigger,
    SelectValue,
} from '@/components/ui/select';
import {
    Table,
    TableBody,
    TableCell,
    TableHead,
    TableHeader,
    TableRow,
} from '@/components/ui/table';
import { adminRoutes } from '@/lib/admin-routes';

type LogUser = {
    id: number;
    name: string;
    email: string;
};

type LogRow = {
    id: number;
    user: LogUser | null;
    action: string;
    subject: string;
    ip: string | null;
    created_at: string | null;
};

type Filters = {
    q: string;
    action: string;
    user_id: number | string | null;
    date_from: string;
    date_to: string;
};

type FilterState = {
    q: string;
    action: string;
    user_id: string;
    date_from: string;
    date_to: string;
};

type Props = {
    logs: { data: LogRow[]; meta: PaginationMeta };
    filters: Filters;
    users: LogUser[];
    actions: string[];
};

const emptyFilters: FilterState = {
    q: '',
    action: '',
    user_id: '',
    date_from: '',
    date_to: '',
};

const dateFormatter = new Intl.DateTimeFormat('id-ID', {
    dateStyle: 'medium',
    timeStyle: 'short',
});

function formatDateTime(value: string | null): string {
    if (!value) {
        return '—';
    }

    const date = new Date(value);

    return Number.isNaN(date.getTime()) ? '—' : dateFormatter.format(date);
}

function AdminPageHeader({
    title,
    description,
}: {
    title: string;
    description?: string;
}) {
    return (
        <div className="min-w-0">
            <h1 className="text-xl font-bold tracking-tight">{title}</h1>
            {description && <p className="mt-1 text-sm text-muted-foreground">{description}</p>}
        </div>
    );
}

function AdminFormField({
    label,
    htmlFor,
    children,
}: {
    label: string;
    htmlFor?: string;
    children: ReactNode;
}) {
    return (
        <div className="min-w-0 space-y-1.5">
            <Label htmlFor={htmlFor}>{label}</Label>
            {children}
        </div>
    );
}

export default function AdminLogsIndex({ logs, filters, users, actions }: Props) {
    const [filterState, setFilterState] = useState<FilterState>({
        q: filters.q ?? '',
        action: filters.action ?? '',
        user_id: filters.user_id != null ? String(filters.user_id) : '',
        date_from: filters.date_from ?? '',
        date_to: filters.date_to ?? '',
    });

    const rows = logs.data;
    const hasActiveFilters = Boolean(
        filters.q || filters.action || filters.user_id || filters.date_from || filters.date_to,
    );

    const applyFilters = (event: FormEvent<HTMLFormElement>) => {
        event.preventDefault();

        router.get(adminRoutes.logs, filterState, { preserveState: true, preserveScroll: true });
    };

    const resetFilters = () => {
        setFilterState(emptyFilters);

        router.get(adminRoutes.logs, emptyFilters, { preserveState: true, preserveScroll: true });
    };

    const goToPage = (page: number) => {
        router.get(
            adminRoutes.logs,
            { ...filterState, page },
            { preserveState: true, preserveScroll: true },
        );
    };

    return (
        <>
            <Head title="Log aktivitas" />

            <div className="space-y-4 p-4 pb-24 lg:pb-4">
                <AdminPageHeader
                    title="Log aktivitas"
                    description="Telusuri riwayat tindakan pengguna di area redaksi."
                />

                <Card>
                    <CardContent className="space-y-4 p-4">
                        <form onSubmit={applyFilters} className="space-y-3">
                            <div className="grid grid-cols-1 gap-3 sm:grid-cols-2 lg:grid-cols-5">
                                <AdminFormField label="Pencarian" htmlFor="filter-q">
                                    <Input
                                        id="filter-q"
                                        type="search"
                                        value={filterState.q}
                                        maxLength={100}
                                        placeholder="Subjek, aksi, atau IP"
                                        onChange={(event) =>
                                            setFilterState((previous) => ({
                                                ...previous,
                                                q: event.target.value,
                                            }))
                                        }
                                    />
                                </AdminFormField>

                                <AdminFormField label="Aksi" htmlFor="filter-action">
                                    <Select
                                        value={filterState.action || 'all'}
                                        onValueChange={(value) =>
                                            setFilterState((previous) => ({
                                                ...previous,
                                                action: value === 'all' ? '' : value,
                                            }))
                                        }
                                    >
                                        <SelectTrigger id="filter-action" className="w-full">
                                            <SelectValue placeholder="Semua aksi" />
                                        </SelectTrigger>
                                        <SelectContent>
                                            <SelectItem value="all">Semua aksi</SelectItem>
                                            {actions.map((action) => (
                                                <SelectItem key={action} value={action}>
                                                    {action}
                                                </SelectItem>
                                            ))}
                                        </SelectContent>
                                    </Select>
                                </AdminFormField>

                                <AdminFormField label="Pengguna" htmlFor="filter-user">
                                    <Select
                                        value={filterState.user_id || 'all'}
                                        onValueChange={(value) =>
                                            setFilterState((previous) => ({
                                                ...previous,
                                                user_id: value === 'all' ? '' : value,
                                            }))
                                        }
                                    >
                                        <SelectTrigger id="filter-user" className="w-full">
                                            <SelectValue placeholder="Semua pengguna" />
                                        </SelectTrigger>
                                        <SelectContent>
                                            <SelectItem value="all">Semua pengguna</SelectItem>
                                            {users.map((user) => (
                                                <SelectItem key={user.id} value={String(user.id)}>
                                                    {user.name}
                                                </SelectItem>
                                            ))}
                                        </SelectContent>
                                    </Select>
                                </AdminFormField>

                                <AdminFormField label="Dari tanggal" htmlFor="filter-date-from">
                                    <Input
                                        id="filter-date-from"
                                        type="date"
                                        value={filterState.date_from}
                                        onChange={(event) =>
                                            setFilterState((previous) => ({
                                                ...previous,
                                                date_from: event.target.value,
                                            }))
                                        }
                                    />
                                </AdminFormField>

                                <AdminFormField label="Sampai tanggal" htmlFor="filter-date-to">
                                    <Input
                                        id="filter-date-to"
                                        type="date"
                                        min={filterState.date_from || undefined}
                                        value={filterState.date_to}
                                        onChange={(event) =>
                                            setFilterState((previous) => ({
                                                ...previous,
                                                date_to: event.target.value,
                                            }))
                                        }
                                    />
                                </AdminFormField>
                            </div>

                            <div className="flex flex-wrap gap-2">
                                <Button type="submit" size="sm">
                                    <Search />
                                    Terapkan filter
                                </Button>
                                <Button
                                    type="button"
                                    variant="ghost"
                                    size="sm"
                                    onClick={resetFilters}
                                >
                                    <X />
                                    Atur ulang
                                </Button>
                            </div>
                        </form>
                    </CardContent>
                </Card>

                <Card className="overflow-hidden">
                    {rows.length > 0 ? (
                        <>
                            <div className="divide-y divide-border sm:hidden">
                                {rows.map((row) => (
                                    <div key={row.id} className="space-y-2 p-4">
                                        <div className="flex items-start justify-between gap-3">
                                            <p className="text-xs text-muted-foreground">
                                                {formatDateTime(row.created_at)}
                                            </p>
                                            <Badge variant="secondary">{row.action}</Badge>
                                        </div>
                                        <p className="break-words text-sm font-medium">{row.subject}</p>
                                        <div className="flex flex-wrap items-center gap-x-3 gap-y-1 text-xs text-muted-foreground">
                                            <span>{row.user?.name ?? 'Sistem'}</span>
                                            <span className="font-mono">{row.ip ?? '—'}</span>
                                        </div>
                                    </div>
                                ))}
                            </div>

                            <div className="hidden sm:block">
                                <Table className="min-w-[800px]">
                                    <TableHeader>
                                        <TableRow>
                                            <TableHead>Waktu</TableHead>
                                            <TableHead>Pengguna</TableHead>
                                            <TableHead>Aksi</TableHead>
                                            <TableHead>Subjek</TableHead>
                                            <TableHead>IP</TableHead>
                                        </TableRow>
                                    </TableHeader>
                                    <TableBody>
                                        {rows.map((row) => (
                                            <TableRow key={row.id}>
                                                <TableCell className="whitespace-nowrap text-xs text-muted-foreground">
                                                    {formatDateTime(row.created_at)}
                                                </TableCell>
                                                <TableCell>
                                                    <div className="flex min-w-0 flex-col gap-0.5">
                                                        <span className="truncate text-sm">
                                                            {row.user?.name ?? 'Sistem'}
                                                        </span>
                                                        <span className="max-w-40 truncate text-xs text-muted-foreground">
                                                            {row.user?.email ?? '—'}
                                                        </span>
                                                    </div>
                                                </TableCell>
                                                <TableCell>
                                                    <Badge variant="secondary">{row.action}</Badge>
                                                </TableCell>
                                                <TableCell className="max-w-72 truncate text-sm">
                                                    {row.subject}
                                                </TableCell>
                                                <TableCell className="whitespace-nowrap font-mono text-xs text-muted-foreground">
                                                    {row.ip ?? '—'}
                                                </TableCell>
                                            </TableRow>
                                        ))}
                                    </TableBody>
                                </Table>
                            </div>
                        </>
                    ) : (
                        <div className="flex flex-col items-center gap-3 px-4 py-12 text-center">
                            <span className="flex size-10 items-center justify-center rounded-full bg-muted text-muted-foreground">
                                <ScrollText className="size-5" />
                            </span>
                            <div>
                                <p className="font-medium">
                                    {hasActiveFilters
                                        ? 'Tidak ada log yang cocok'
                                        : 'Belum ada log aktivitas'}
                                </p>
                                <p className="mt-1 text-sm text-muted-foreground">
                                    {hasActiveFilters
                                        ? 'Ubah atau atur ulang filter untuk melihat log lain.'
                                        : 'Tindakan di area redaksi akan dicatat di sini.'}
                                </p>
                            </div>
                            {hasActiveFilters && (
                                <Button type="button" variant="outline" size="sm" onClick={resetFilters}>
                                    Atur ulang filter
                                </Button>
                            )}
                        </div>
                    )}
                </Card>

                <Pagination meta={logs.meta} onPageChange={goToPage} />
            </div>
        </>
    );
}

AdminLogsIndex.layout = {
    breadcrumbs: [
        { title: 'Ringkasan', href: adminRoutes.dashboard },
        { title: 'Log aktivitas', href: adminRoutes.logs },
    ],
};
