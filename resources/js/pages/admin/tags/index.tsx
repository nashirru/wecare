import { Head, Link, router } from '@inertiajs/react';
import { Pencil, Plus, Tag as TagIcon, Trash2 } from 'lucide-react';
import { useState, type ReactNode } from 'react';
import { AlertDialog as AdminConfirmDialog } from '@/components/ui/alert-dialog';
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

type TagRow = {
    id: number;
    name: string;
    slug: string;
    post_count: number;
};

type Props = {
    tags: TagRow[];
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
                <TagIcon className="size-5" />
            </span>
            <div>
                <p className="font-medium">Belum ada tag</p>
                <p className="mt-1 text-sm text-muted-foreground">
                    Buat tag pertama untuk menandai artikel.
                </p>
            </div>
            {action}
        </div>
    );
}

function TagActions({
    row,
    open,
    onOpenChange,
}: {
    row: TagRow;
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
                title="Sunting tag"
            >
                <Link href={adminRoutes.tagEdit(row.id)}>
                    <Pencil />
                    <span className="sr-only">Sunting tag</span>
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
                        title="Hapus tag"
                        onClick={() => onOpenChange(true)}
                    >
                        <Trash2 />
                        <span className="sr-only">Hapus tag</span>
                    </Button>
                }
                title="Hapus tag?"
                description={`Tag “${row.name}” akan dihapus dari seluruh artikel.`}
                confirmLabel="Hapus tag"
                onConfirm={() => {
                    router.delete(adminRoutes.tagDestroy(row.id), { preserveScroll: true });
                }}
            />
        </div>
    );
}

export default function AdminTagsIndex({ tags, can }: Props) {
    useFlashToast();

    const [deleteId, setDeleteId] = useState<number | null>(null);

    return (
        <>
            <Head title="Tag" />

            <div className="space-y-4 p-4 pb-24 lg:pb-4">
                <AdminPageHeader
                    title="Tag"
                    description="Kelola label untuk mengelompokkan artikel."
                    action={
                        can.create ? (
                            <Button asChild size="sm" className="w-full sm:w-auto">
                                <Link href={adminRoutes.tagCreate}>
                                    <Plus />
                                    Buat tag
                                </Link>
                            </Button>
                        ) : null
                    }
                />

                <Card className="overflow-hidden">
                    {tags.length > 0 ? (
                        <>
                            <div className="divide-y divide-border sm:hidden">
                                {tags.map((row) => (
                                    <div key={row.id} className="flex items-start justify-between gap-3 p-4">
                                        <div className="min-w-0 flex-1">
                                            <p className="truncate text-sm font-medium">{row.name}</p>
                                            <p className="mt-1 truncate text-xs text-muted-foreground">
                                                /{row.slug} · {row.post_count} artikel
                                            </p>
                                        </div>
                                        <TagActions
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
                                <Table className="min-w-[600px]">
                                    <TableHeader>
                                        <TableRow>
                                            <TableHead>Nama</TableHead>
                                            <TableHead>Slug</TableHead>
                                            <TableHead>Artikel</TableHead>
                                            <TableHead className="text-right">Aksi</TableHead>
                                        </TableRow>
                                    </TableHeader>
                                    <TableBody>
                                        {tags.map((row) => (
                                            <TableRow key={row.id}>
                                                <TableCell>
                                                    <Link
                                                        href={adminRoutes.tagEdit(row.id)}
                                                        className="max-w-48 truncate text-sm font-medium hover:underline"
                                                    >
                                                        {row.name}
                                                    </Link>
                                                </TableCell>
                                                <TableCell className="max-w-64 truncate text-xs text-muted-foreground">
                                                    /{row.slug}
                                                </TableCell>
                                                <TableCell className="text-sm tabular-nums text-muted-foreground">
                                                    {row.post_count}
                                                </TableCell>
                                                <TableCell>
                                                    <div className="flex items-center justify-end">
                                                        <TagActions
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
                                        <Link href={adminRoutes.tagCreate}>
                                            <Plus />
                                            Buat tag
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

AdminTagsIndex.layout = {
    breadcrumbs: [{ title: 'Tag', href: adminRoutes.tags }],
};
