import { Head, Link, router } from '@inertiajs/react';
import { Pencil, Plus, Trash2, Waypoints } from 'lucide-react';
import { useState, type ReactNode } from 'react';
import { AlertDialog } from '@/components/ui/alert-dialog';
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
import { adminRoutes } from '@/lib/admin-routes';

type RedirectRow = {
    id: number;
    from_path: string;
    to_path: string | null;
    code: number;
};

type Props = {
    redirects: RedirectRow[];
    can: {
        create: boolean;
    };
};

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
                <Waypoints className="size-5" />
            </span>
            <div>
                <p className="font-medium">Belum ada redirect</p>
                <p className="mt-1 text-sm text-muted-foreground">
                    Tambahkan redirect pertama untuk mengalihkan laman lama.
                </p>
            </div>
            {action}
        </div>
    );
}

function CodeBadge({ code }: { code: number }) {
    const isPermanent = code === 301;

    return (
        <Badge variant={isPermanent ? 'default' : 'secondary'}>
            {isPermanent ? '301 · Permanen' : '410 · Nonaktif'}
        </Badge>
    );
}

function RedirectActions({
    row,
    open,
    onOpenChange,
}: {
    row: RedirectRow;
    open: boolean;
    onOpenChange: (open: boolean) => void;
}) {
    return (
        <div className="flex items-center gap-1">
            <Button asChild variant="ghost" size="icon" className="size-8" title="Sunting redirect">
                <Link href={adminRoutes.redirectEdit(row.id)}>
                    <Pencil />
                    <span className="sr-only">Sunting redirect</span>
                </Link>
            </Button>
            <AlertDialog
                open={open}
                onOpenChange={onOpenChange}
                trigger={
                    <Button
                        type="button"
                        variant="ghost"
                        size="icon"
                        className="size-8 text-destructive"
                        title="Hapus redirect"
                        onClick={() => onOpenChange(true)}
                    >
                        <Trash2 />
                        <span className="sr-only">Hapus redirect</span>
                    </Button>
                }
                title="Hapus redirect?"
                description={`Redirect ${row.from_path} akan dihapus. Tindakan ini tidak dapat dibatalkan.`}
                confirmLabel="Hapus redirect"
                onConfirm={() => {
                    router.delete(adminRoutes.redirectDestroy(row.id), { preserveScroll: true });
                }}
            />
        </div>
    );
}

export default function AdminRedirectsIndex({ redirects, can }: Props) {
    const [deleteId, setDeleteId] = useState<number | null>(null);

    const createButton = can.create ? (
        <Button asChild size="sm" className="w-full sm:w-auto">
            <Link href={adminRoutes.redirectCreate}>
                <Plus />
                Tambah redirect
            </Link>
        </Button>
    ) : null;

    return (
        <>
            <Head title="Redirect" />

            <div className="space-y-4 p-4 pb-24 lg:pb-4">
                <AdminPageHeader
                    title="Redirect"
                    description="Kelola pengalihan alamat lama ke halaman baru atau tandai sebagai 410."
                    action={createButton}
                />

                <Card className="overflow-hidden">
                    {redirects.length > 0 ? (
                        <>
                            <div className="divide-y divide-border sm:hidden">
                                {redirects.map((row) => (
                                    <div key={row.id} className="space-y-3 p-4">
                                        <div className="min-w-0 space-y-1">
                                            <p className="truncate text-sm font-medium">
                                                {row.from_path}
                                            </p>
                                            <p className="truncate text-xs text-muted-foreground">
                                                {row.to_path ?? 'Tanpa tujuan'}
                                            </p>
                                        </div>
                                        <CodeBadge code={row.code} />
                                        <RedirectActions
                                            row={row}
                                            open={deleteId === row.id}
                                            onOpenChange={(open) => setDeleteId(open ? row.id : null)}
                                        />
                                    </div>
                                ))}
                            </div>

                            <div className="hidden sm:block">
                                <Table className="min-w-[720px]">
                                    <TableHeader>
                                        <TableRow>
                                            <TableHead>Dari path</TableHead>
                                            <TableHead>Ke path</TableHead>
                                            <TableHead>Kode</TableHead>
                                            <TableHead className="text-right">Aksi</TableHead>
                                        </TableRow>
                                    </TableHeader>
                                    <TableBody>
                                        {redirects.map((row) => (
                                            <TableRow key={row.id}>
                                                <TableCell className="max-w-64 truncate font-mono text-xs">
                                                    {row.from_path}
                                                </TableCell>
                                                <TableCell className="max-w-64 truncate font-mono text-xs text-muted-foreground">
                                                    {row.to_path ?? '—'}
                                                </TableCell>
                                                <TableCell>
                                                    <CodeBadge code={row.code} />
                                                </TableCell>
                                                <TableCell>
                                                    <div className="flex items-center justify-end">
                                                        <RedirectActions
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
                        <AdminEmptyState action={createButton} />
                    )}
                </Card>
            </div>
        </>
    );
}

AdminRedirectsIndex.layout = {
    breadcrumbs: [
        { title: 'Ringkasan', href: adminRoutes.dashboard },
        { title: 'Redirect', href: adminRoutes.redirects },
    ],
};
