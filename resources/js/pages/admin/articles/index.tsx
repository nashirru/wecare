import { Head, Link, router } from '@inertiajs/react';
import { Eye, FileText, Pencil, Plus, Search, Trash2, X } from 'lucide-react';
import { useState, type FormEvent, type ReactNode } from 'react';
import { AlertDialog as AdminConfirmDialog } from '@/components/ui/alert-dialog';
import { Badge } from '@/components/ui/badge';
import { Button } from '@/components/ui/button';
import { Card, CardContent } from '@/components/ui/card';
import { Checkbox } from '@/components/ui/checkbox';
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
import { StatusBadge } from '@/components/status-badge';
import { useFlashToast } from '@/hooks/use-flash-toast';
import { adminRoutes } from '@/lib/admin-routes';

type Option = {
    id: number;
    name: string;
    slug: string;
};

type ArticleRow = {
    id: number;
    title: string;
    slug: string;
    excerpt: string | null;
    status: string;
    is_headline: boolean;
    views: number;
    published_at: string | null;
    updated_at: string | null;
    author: { id: number; name: string; slug: string } | null;
    category: { id: number; name: string; slug: string } | null;
};

type Filters = {
    q: string;
    status: string;
    category_id: number | string | null;
    date_from: string;
    date_to: string;
};

type FilterState = {
    q: string;
    status: string;
    category_id: string;
    date_from: string;
    date_to: string;
};

type Props = {
    articles: { data: ArticleRow[]; meta: PaginationMeta };
    filters: Filters;
    categories: Option[];
    can: {
        create: boolean;
        publish: boolean;
        headline: boolean;
        bulk: boolean;
    };
};

type BulkAction = 'draft' | 'publish' | 'delete';

const statusLabels: Record<string, string> = {
    draft: 'Draft',
    review: 'Review',
    scheduled: 'Terjadwal',
    published: 'Terbit',
};

const emptyFilters: FilterState = {
    q: '',
    status: '',
    category_id: '',
    date_from: '',
    date_to: '',
};

const dateFormatter = new Intl.DateTimeFormat('id-ID', {
    dateStyle: 'medium',
    timeStyle: 'short',
});

function formatDate(value: string | null): string {
    if (!value) {
        return '—';
    }

    const date = new Date(value);

    return Number.isNaN(date.getTime()) ? '—' : dateFormatter.format(date);
}

function isPublished(row: ArticleRow): boolean {
    if (row.status !== 'published' || !row.published_at) {
        return false;
    }

    const date = new Date(row.published_at);

    return !Number.isNaN(date.getTime()) && date.getTime() <= Date.now();
}

function AdminPageHeader({
    title,
    description,
    action,
}: {
    title: string;
    description?: string;
    action?: ReactNode;
}) {
    return (
        <div className="flex flex-col gap-3 sm:flex-row sm:items-center sm:justify-between">
            <div className="min-w-0">
                <h1 className="text-xl font-bold tracking-tight">{title}</h1>
                {description && (
                    <p className="mt-1 text-sm text-muted-foreground">{description}</p>
                )}
            </div>
            {action}
        </div>
    );
}

function AdminFormField({
    label,
    htmlFor,
    hint,
    error,
    children,
}: {
    label: string;
    htmlFor?: string;
    hint?: string;
    error?: string;
    children: ReactNode;
}) {
    return (
        <div className="min-w-0 space-y-1.5">
            <Label htmlFor={htmlFor}>{label}</Label>
            {children}
            {hint && <p className="text-xs text-muted-foreground">{hint}</p>}
            {error && <p className="text-xs text-destructive">{error}</p>}
        </div>
    );
}

function AdminEmptyState({
    title,
    description,
    action,
}: {
    title: string;
    description: string;
    action?: ReactNode;
}) {
    return (
        <div className="flex flex-col items-center gap-3 px-4 py-12 text-center">
            <span className="flex size-10 items-center justify-center rounded-full bg-muted text-muted-foreground">
                <FileText className="size-5" />
            </span>
            <div>
                <p className="font-medium">{title}</p>
                <p className="mt-1 text-sm text-muted-foreground">{description}</p>
            </div>
            {action}
        </div>
    );
}

export default function AdminArticlesIndex({
    articles,
    filters,
    categories,
    can,
}: Props) {
    useFlashToast();

    const [filterState, setFilterState] = useState<FilterState>({
        q: filters.q ?? '',
        status: filters.status ?? '',
        category_id: filters.category_id != null ? String(filters.category_id) : '',
        date_from: filters.date_from ?? '',
        date_to: filters.date_to ?? '',
    });
    const [selected, setSelected] = useState<number[]>([]);
    const [bulkAction, setBulkAction] = useState('');
    const [deleteId, setDeleteId] = useState<number | null>(null);
    const [bulkConfirmOpen, setBulkConfirmOpen] = useState(false);
    const [busy, setBusy] = useState(false);

    const rows = articles.data;
    const hasActiveFilters = Boolean(
        filters.q || filters.status || filters.category_id || filters.date_from || filters.date_to,
    );
    const allSelected = rows.length > 0 && rows.every((row) => selected.includes(row.id));
    const someSelected = rows.some((row) => selected.includes(row.id));

    const applyFilters = (event: FormEvent<HTMLFormElement>) => {
        event.preventDefault();

        router.get(adminRoutes.articles, filterState, { preserveState: true });
    };

    const resetFilters = () => {
        setFilterState(emptyFilters);

        router.get(adminRoutes.articles, emptyFilters, { preserveState: true });
    };

    const goToPage = (page: number) => {
        router.get(adminRoutes.articles, { ...filterState, page }, { preserveState: true });
    };

    const toggleRow = (id: number, checked: boolean) => {
        setSelected((previous) =>
            checked ? [...new Set([...previous, id])] : previous.filter((value) => value !== id),
        );
    };

    const toggleAll = (checked: boolean | 'indeterminate') => {
        setSelected(checked === true ? rows.map((row) => row.id) : []);
    };

    const sendBulk = (action: BulkAction) => {
        if (selected.length === 0) {
            return;
        }

        setBusy(true);
        router.post(
            adminRoutes.articleBulk,
            { action, ids: selected },
            {
                preserveScroll: true,
                onSuccess: () => {
                    setSelected([]);
                    setBulkAction('');
                },
                onFinish: () => setBusy(false),
            },
        );
    };

    const applyBulk = (event: FormEvent<HTMLFormElement>) => {
        event.preventDefault();

        if (selected.length === 0 || (bulkAction !== 'draft' && bulkAction !== 'publish' && bulkAction !== 'delete')) {
            return;
        }

        if (bulkAction === 'delete') {
            setBulkConfirmOpen(true);
            return;
        }

        sendBulk(bulkAction);
    };

    return (
        <>
            <Head title="Artikel" />

            <div className="space-y-4 p-4 pb-24 lg:pb-4">
                <AdminPageHeader
                    title="Artikel"
                    description="Kelola draft, antrean review, dan artikel yang sudah terbit."
                    action={
                        can.create ? (
                            <Button asChild size="sm" className="w-full sm:w-auto">
                                <Link href={adminRoutes.articleCreate}>
                                    <Plus />
                                    Tulis artikel
                                </Link>
                            </Button>
                        ) : null
                    }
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
                                        placeholder="Judul, slug, atau ringkasan"
                                        onChange={(event) =>
                                            setFilterState((previous) => ({
                                                ...previous,
                                                q: event.target.value,
                                            }))
                                        }
                                    />
                                </AdminFormField>

                                <AdminFormField label="Status" htmlFor="filter-status">
                                    <Select
                                        value={filterState.status || 'all'}
                                        onValueChange={(value) =>
                                            setFilterState((previous) => ({
                                                ...previous,
                                                status: value === 'all' ? '' : value,
                                            }))
                                        }
                                    >
                                        <SelectTrigger id="filter-status" className="w-full">
                                            <SelectValue placeholder="Semua status" />
                                        </SelectTrigger>
                                        <SelectContent>
                                            <SelectItem value="all">Semua status</SelectItem>
                                            {Object.entries(statusLabels).map(([value, label]) => (
                                                <SelectItem key={value} value={value}>
                                                    {label}
                                                </SelectItem>
                                            ))}
                                        </SelectContent>
                                    </Select>
                                </AdminFormField>

                                <AdminFormField label="Kategori" htmlFor="filter-category">
                                    <Select
                                        value={filterState.category_id || 'all'}
                                        onValueChange={(value) =>
                                            setFilterState((previous) => ({
                                                ...previous,
                                                category_id: value === 'all' ? '' : value,
                                            }))
                                        }
                                    >
                                        <SelectTrigger id="filter-category" className="w-full">
                                            <SelectValue placeholder="Semua kategori" />
                                        </SelectTrigger>
                                        <SelectContent>
                                            <SelectItem value="all">Semua kategori</SelectItem>
                                            {categories.map((category) => (
                                                <SelectItem key={category.id} value={String(category.id)}>
                                                    {category.name}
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
                                <Button type="button" variant="ghost" size="sm" onClick={resetFilters}>
                                    <X />
                                    Atur ulang
                                </Button>
                            </div>
                        </form>

                        <div className="flex flex-col gap-3 border-t pt-4 sm:flex-row sm:items-center sm:justify-between">
                            <div className="flex items-center gap-2">
                                <Checkbox
                                    id="select-all-articles"
                                    checked={
                                        allSelected ? true : someSelected ? 'indeterminate' : false
                                    }
                                    onCheckedChange={toggleAll}
                                    aria-label="Pilih semua artikel di halaman ini"
                                />
                                <Label htmlFor="select-all-articles" className="text-sm font-normal">
                                    {selected.length} artikel dipilih
                                </Label>
                            </div>

                            <form onSubmit={applyBulk} className="flex flex-wrap items-center gap-2">
                                <Select
                                    value={bulkAction}
                                    onValueChange={setBulkAction}
                                    disabled={selected.length === 0 || busy}
                                >
                                    <SelectTrigger id="bulk-action" className="w-full sm:w-48">
                                        <SelectValue placeholder="Aksi massal" />
                                    </SelectTrigger>
                                    <SelectContent>
                                        <SelectItem value="draft">Jadikan draft</SelectItem>
                                        {can.publish && can.bulk && (
                                            <SelectItem value="publish">Terbitkan</SelectItem>
                                        )}
                                        {can.bulk && <SelectItem value="delete">Hapus</SelectItem>}
                                    </SelectContent>
                                </Select>
                                <Button
                                    type="submit"
                                    size="sm"
                                    variant="outline"
                                    disabled={selected.length === 0 || !bulkAction || busy}
                                >
                                    Jalankan aksi
                                </Button>
                            </form>
                        </div>
                    </CardContent>
                </Card>

                <Card className="overflow-hidden">
                    {rows.length > 0 ? (
                        <div className="overflow-x-auto">
                            <Table className="min-w-[720px]">
                                <TableHeader>
                                    <TableRow>
                                        <TableHead className="w-10">
                                            <span className="sr-only">Pilih</span>
                                        </TableHead>
                                        <TableHead>Artikel</TableHead>
                                        <TableHead>Status</TableHead>
                                        <TableHead>Kategori</TableHead>
                                        <TableHead>Diperbarui</TableHead>
                                        <TableHead className="text-right">Aksi</TableHead>
                                    </TableRow>
                                </TableHeader>
                                <TableBody>
                                    {rows.map((row) => (
                                        <TableRow key={row.id}>
                                            <TableCell>
                                                <Checkbox
                                                    checked={selected.includes(row.id)}
                                                    onCheckedChange={(checked) =>
                                                        toggleRow(row.id, checked === true)
                                                    }
                                                    aria-label={`Pilih ${row.title}`}
                                                />
                                            </TableCell>
                                            <TableCell className="max-w-72">
                                                <div className="flex min-w-0 flex-col gap-1">
                                                    <Link
                                                        href={adminRoutes.articleEdit(row.id)}
                                                        className="line-clamp-2 text-sm font-medium hover:underline"
                                                    >
                                                        {row.title}
                                                    </Link>
                                                    <span className="truncate text-xs text-muted-foreground">
                                                        /{row.slug}
                                                        {row.author ? ` · ${row.author.name}` : ''}
                                                    </span>
                                                    {row.is_headline && (
                                                        <Badge variant="secondary" className="w-fit">
                                                            Headline
                                                        </Badge>
                                                    )}
                                                </div>
                                            </TableCell>
                                            <TableCell>
                                                <StatusBadge status={row.status} />
                                            </TableCell>
                                            <TableCell className="text-sm text-muted-foreground">
                                                {row.category?.name ?? '—'}
                                            </TableCell>
                                            <TableCell className="whitespace-nowrap text-xs text-muted-foreground">
                                                {formatDate(row.updated_at)}
                                            </TableCell>
                                            <TableCell>
                                                <div className="flex items-center justify-end gap-1">
                                                    <Button
                                                        asChild
                                                        variant="ghost"
                                                        size="icon"
                                                        className="size-8"
                                                        title="Sunting artikel"
                                                    >
                                                        <Link href={adminRoutes.articleEdit(row.id)}>
                                                            <Pencil />
                                                            <span className="sr-only">Sunting artikel</span>
                                                        </Link>
                                                    </Button>

                                                    {isPublished(row) ? (
                                                        <Button
                                                            asChild
                                                            variant="ghost"
                                                            size="icon"
                                                            className="size-8"
                                                            title="Lihat artikel"
                                                        >
                                                            <a
                                                                href={`/${row.slug}`}
                                                                target="_blank"
                                                                rel="noopener noreferrer"
                                                            >
                                                                <Eye />
                                                                <span className="sr-only">Lihat artikel</span>
                                                            </a>
                                                        </Button>
                                                    ) : (
                                                        <Button
                                                            type="button"
                                                            variant="ghost"
                                                            size="icon"
                                                            className="size-8"
                                                            disabled
                                                            title="Artikel belum terbit"
                                                        >
                                                            <Eye />
                                                            <span className="sr-only">Artikel belum terbit</span>
                                                        </Button>
                                                    )}

                                                    <AdminConfirmDialog
                                                        open={deleteId === row.id}
                                                        onOpenChange={(open) =>
                                                            setDeleteId(open ? row.id : null)
                                                        }
                                                        trigger={
                                                            <Button
                                                                type="button"
                                                                variant="ghost"
                                                                size="icon"
                                                                className="size-8 text-destructive"
                                                                title="Hapus artikel"
                                                                onClick={() => setDeleteId(row.id)}
                                                            >
                                                                <Trash2 />
                                                                <span className="sr-only">Hapus artikel</span>
                                                            </Button>
                                                        }
                                                        title="Hapus artikel?"
                                                        description={`Artikel “${row.title}” akan dipindahkan ke sampah.`}
                                                        confirmLabel="Hapus artikel"
                                                        onConfirm={() => {
                                                            setSelected((previous) =>
                                                                previous.filter((id) => id !== row.id),
                                                            );
                                                            router.delete(
                                                                adminRoutes.articleDestroy(row.id),
                                                                { preserveScroll: true },
                                                            );
                                                        }}
                                                    />
                                                </div>
                                            </TableCell>
                                        </TableRow>
                                    ))}
                                </TableBody>
                            </Table>
                        </div>
                    ) : (
                        <AdminEmptyState
                            title={hasActiveFilters ? 'Tidak ada artikel yang cocok' : 'Belum ada artikel'}
                            description={
                                hasActiveFilters
                                    ? 'Ubah atau atur ulang filter untuk melihat artikel lain.'
                                    : 'Mulai dengan menulis artikel pertama Anda.'
                            }
                            action={
                                hasActiveFilters ? (
                                    <Button type="button" variant="outline" size="sm" onClick={resetFilters}>
                                        Atur ulang filter
                                    </Button>
                                ) : can.create ? (
                                    <Button asChild size="sm">
                                        <Link href={adminRoutes.articleCreate}>
                                            <Plus />
                                            Buat artikel
                                        </Link>
                                    </Button>
                                ) : null
                            }
                        />
                    )}
                </Card>

                <Pagination meta={articles.meta} onPageChange={goToPage} />
            </div>

            <AdminConfirmDialog
                open={bulkConfirmOpen}
                onOpenChange={setBulkConfirmOpen}
                trigger={<span className="hidden" aria-hidden="true" />}
                title="Hapus artikel terpilih?"
                description={`${selected.length} artikel akan dipindahkan ke sampah.`}
                confirmLabel="Hapus artikel"
                onConfirm={() => sendBulk('delete')}
            />
        </>
    );
}

AdminArticlesIndex.layout = {
    breadcrumbs: [
        { title: 'Artikel', href: adminRoutes.articles },
    ],
};
