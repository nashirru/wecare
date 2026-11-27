import { Head, Link, router } from '@inertiajs/react';
import { FileText, Pencil, Plus, Trash2 } from 'lucide-react';
import { useState, type ReactNode } from 'react';
import { AlertDialog as AdminConfirmDialog } from '@/components/ui/alert-dialog';
import { Badge } from '@/components/ui/badge';
import { Button } from '@/components/ui/button';
import { Card, CardContent } from '@/components/ui/card';
import {
    Table,
    TableBody,
    TableCell,
    TableHead,
    TableHeader,
    TableRow,
} from '@/components/ui/table';
import { useFlashToast } from '@/hooks/use-flash-toast';
import { adminRoutes } from '@/lib/admin-routes';

type PageRow = {
    id: number;
    title: string;
    slug: string;
    is_published: boolean;
    updated_at: string | null;
};

type Props = {
    pages: PageRow[];
    can: {
        create: boolean;
    };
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

function AdminEmptyState({ action }: { action?: ReactNode }) {
    return (
        <div className="flex flex-col items-center gap-3 px-4 py-12 text-center">
            <span className="flex size-10 items-center justify-center rounded-full bg-muted text-muted-foreground">
                <FileText className="size-5" />
            </span>
            <div>
                <p className="font-medium">Belum ada halaman</p>
                <p className="mt-1 text-sm text-muted-foreground">
                    Buat halaman pertama untuk informasi statis situs.
                </p>
            </div>
            {action}
        </div>
    );
}

function PageActions({
    row,
    open,
    onOpenChange,
}: {
    row: PageRow;
    open: boolean;
    onOpenChange: (open: boolean) => void;
}) {
    return (
        <div className="flex items-center gap-1">
            <Button
                asChild
                variant="ghost"
                size="icon"
                className="size-8"
                title="Sunting halaman"
            >
                <Link href={adminRoutes.pageEdit(row.id)}>
                    <Pencil />
                    <span className="sr-only">Sunting halaman</span>
                </Link>
            </Button>
            <AdminConfirmDialog
                open={open}
                onOpenChange={onOpenChange}
                trigger={
                    <Button
                        type="button"
                        variant="ghost"
                        size="icon"
                        className="size-8 text-destructive"
                        title="Hapus halaman"
                        onClick={() => onOpenChange(true)}
                    >
                        <Trash2 />
                        <span className="sr-only">Hapus halaman</span>
                    </Button>
                }
                title="Hapus halaman?"
                description={`Halaman “${row.title}” akan dihapus permanen.`}
                confirmLabel="Hapus halaman"
                onConfirm={() => {
                    router.delete(adminRoutes.pageDestroy(row.id), { preserveScroll: true });
                }}
            />
        </div>
    );
}

export default function AdminPagesIndex({ pages, can }: Props) {
    useFlashToast();

    const [deleteId, setDeleteId] = useState<number | null>(null);

    return (
        <>
            <Head title="Halaman" />

            <div className="space-y-4 p-4 pb-24 lg:pb-4">
                <AdminPageHeader
                    title="Halaman"
                    description="Kelola halaman statis seperti Tentang Kami dan Kontak."
                    action={
                        can.create ? (
                            <Button asChild size="sm" className="w-full sm:w-auto">
                                <Link href={adminRoutes.pageCreate}>
                                    <Plus />
                                    Buat halaman
                                </Link>
                            </Button>
                        ) : null
                    }
                />

                <Card className="overflow-hidden">
                    {pages.length > 0 ? (
                        <>
                            <div className="divide-y divide-border sm:hidden">
                                {pages.map((row) => (
                                    <div key={row.id} className="flex items-start justify-between gap-3 p-4">
                                        <div className="min-w-0 flex-1">
                                            <p className="truncate text-sm font-medium">{row.title}</p>
                                            <p className="mt-1 truncate text-xs text-muted-foreground">
                                                /{row.slug}
                                            </p>
                                            <div className="mt-2 flex flex-wrap items-center gap-2">
                                                <Badge variant={row.is_published ? 'default' : 'secondary'}>
                                                    {row.is_published ? 'Terbit' : 'Draft'}
                                                </Badge>
                                                <span className="text-xs text-muted-foreground">
                                                    Diperbarui {formatDate(row.updated_at)}
                                                </span>
                                            </div>
                                        </div>
                                        <PageActions
                                            row={row}
                                            open={deleteId === row.id}
                                            onOpenChange={(open) =>
                                                setDeleteId(open ? row.id : null)
                                            }
                                        />
                                    </div>
                                ))}
                            </div>

                            <div className="hidden sm:block">
                                <Table className="min-w-[680px]">
                                    <TableHeader>
                                        <TableRow>
                                            <TableHead>Judul</TableHead>
                                            <TableHead>Slug</TableHead>
                                            <TableHead>Status</TableHead>
                                            <TableHead>Diperbarui</TableHead>
                                            <TableHead className="text-right">Aksi</TableHead>
                                        </TableRow>
                                    </TableHeader>
                                    <TableBody>
                                        {pages.map((row) => (
                                            <TableRow key={row.id}>
                                                <TableCell>
                                                    <Link
                                                        href={adminRoutes.pageEdit(row.id)}
                                                        className="max-w-56 truncate text-sm font-medium hover:underline"
                                                    >
                                                        {row.title}
                                                    </Link>
                                                </TableCell>
                                                <TableCell className="max-w-56 truncate text-xs text-muted-foreground">
                                                    /{row.slug}
                                                </TableCell>
                                                <TableCell>
                                                    <Badge
                                                        variant={
                                                            row.is_published ? 'default' : 'secondary'
                                                        }
                                                    >
                                                        {row.is_published ? 'Terbit' : 'Draft'}
                                                    </Badge>
                                                </TableCell>
                                                <TableCell className="whitespace-nowrap text-xs text-muted-foreground">
                                                    {formatDate(row.updated_at)}
                                                </TableCell>
                                                <TableCell>
                                                    <div className="flex items-center justify-end">
                                                        <PageActions
                                                            row={row}
                                                            open={deleteId === row.id}
                                                            onOpenChange={(open) =>
                                                                setDeleteId(open ? row.id : null)
                                                            }
                                                        />
                                                    </div>
                                                </TableCell>
                                            </TableRow>
                                        ))}
                                    </TableBody>
                                </Table>
                            </div>
                        </>
                    ) : (
                        <AdminEmptyState
                            action={
                                can.create ? (
                                    <Button asChild size="sm">
                                        <Link href={adminRoutes.pageCreate}>
                                            <Plus />
                                            Buat halaman
                                        </Link>
                                    </Button>
                                ) : null
                            }
                        />
                    )}
                </Card>
            </div>
        </>
    );
}

AdminPagesIndex.layout = {
    breadcrumbs: [{ title: 'Halaman', href: adminRoutes.pages }],
};
