import { Head, Link, router } from '@inertiajs/react';
import { FolderTree, Pencil, Plus, Trash2 } from 'lucide-react';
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

type CategoryRow = {
    id: number;
    name: string;
    slug: string;
    parent_id: number | null;
    order: number;
    show_in_menu: boolean;
    menu_group: string | null;
    post_count: number;
};

type Props = {
    categories: CategoryRow[];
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
                <FolderTree className="size-5" />
            </span>
            <div>
                <p className="font-medium">Belum ada kategori</p>
                <p className="mt-1 text-sm text-muted-foreground">
                    Buat kategori pertama untuk mengelompokkan artikel.
                </p>
            </div>
            {action}
        </div>
    );
}

function CategoryActions({
    row,
    open,
    onOpenChange,
}: {
    row: CategoryRow;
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
                title="Sunting kategori"
            >
                <Link href={adminRoutes.categoryEdit(row.id)}>
                    <Pencil />
                    <span className="sr-only">Sunting kategori</span>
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
                        title="Hapus kategori"
                        onClick={() => onOpenChange(true)}
                    >
                        <Trash2 />
                        <span className="sr-only">Hapus kategori</span>
                    </Button>
                }
                title="Hapus kategori?"
                description={`Kategori “${row.name}” akan dihapus. Kategori yang masih memiliki artikel atau subkategori tidak dapat dihapus.`}
                confirmLabel="Hapus kategori"
                onConfirm={() => {
                    router.delete(adminRoutes.categoryDestroy(row.id), { preserveScroll: true });
                }}
            />
        </div>
    );
}

export default function AdminCategoriesIndex({ categories, can }: Props) {
    useFlashToast();

    const [deleteId, setDeleteId] = useState<number | null>(null);
    const parentNames = new Map<number, string>(
        categories.map((category): [number, string] => [category.id, category.name]),
    );

    const parentLabel = (parentId: number | null): string =>
        parentId === null ? '—' : parentNames.get(parentId) ?? `#${parentId}`;

    return (
        <>
            <Head title="Kategori" />

            <div className="space-y-4 p-4 pb-24 lg:pb-4">
                <AdminPageHeader
                    title="Kategori"
                    description="Kelola kategori dan subkategori artikel Wecare Jatim."
                    action={
                        can.create ? (
                            <Button asChild size="sm" className="w-full sm:w-auto">
                                <Link href={adminRoutes.categoryCreate}>
                                    <Plus />
                                    Buat kategori
                                </Link>
                            </Button>
                        ) : null
                    }
                />

                <Card className="overflow-hidden">
                    {categories.length > 0 ? (
                        <>
                            <div className="divide-y divide-border sm:hidden">
                                {categories.map((row) => (
                                    <div key={row.id} className="flex items-start justify-between gap-3 p-4">
                                        <div className="min-w-0 flex-1">
                                            <p className="truncate text-sm font-medium">{row.name}</p>
                                            <p className="mt-1 truncate text-xs text-muted-foreground">
                                                /{row.slug}
                                            </p>
                                            <div className="mt-2 flex flex-wrap items-center gap-2 text-xs text-muted-foreground">
                                                <span>Induk: {parentLabel(row.parent_id)}</span>
                                                <span>· Urutan {row.order}</span>
                                                <span>· {row.post_count} artikel</span>
                                            </div>
                                            <div className="mt-2 flex flex-wrap items-center gap-2">
                                                <Badge variant={row.show_in_menu ? 'secondary' : 'outline'}>
                                                    {row.show_in_menu ? 'Tampil di menu' : 'Tidak di menu'}
                                                </Badge>
                                                {row.menu_group && (
                                                    <span className="text-xs text-muted-foreground">
                                                        {row.menu_group}
                                                    </span>
                                                )}
                                            </div>
                                        </div>
                                        <CategoryActions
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
                                <Table className="min-w-[720px]">
                                    <TableHeader>
                                        <TableRow>
                                            <TableHead>Nama</TableHead>
                                            <TableHead>Slug</TableHead>
                                            <TableHead>Induk</TableHead>
                                            <TableHead>Urutan</TableHead>
                                            <TableHead>Menu</TableHead>
                                            <TableHead>Artikel</TableHead>
                                            <TableHead className="text-right">Aksi</TableHead>
                                        </TableRow>
                                    </TableHeader>
                                    <TableBody>
                                        {categories.map((row) => (
                                            <TableRow key={row.id}>
                                                <TableCell>
                                                    <div className="flex min-w-0 flex-col gap-1">
                                                        <Link
                                                            href={adminRoutes.categoryEdit(row.id)}
                                                            className="max-w-48 truncate text-sm font-medium hover:underline"
                                                        >
                                                            {row.name}
                                                        </Link>
                                                        {row.menu_group && (
                                                            <span className="text-xs text-muted-foreground">
                                                                Grup: {row.menu_group}
                                                            </span>
                                                        )}
                                                    </div>
                                                </TableCell>
                                                <TableCell className="max-w-48 truncate text-xs text-muted-foreground">
                                                    /{row.slug}
                                                </TableCell>
                                                <TableCell className="text-sm text-muted-foreground">
                                                    {parentLabel(row.parent_id)}
                                                </TableCell>
                                                <TableCell className="text-sm tabular-nums text-muted-foreground">
                                                    {row.order}
                                                </TableCell>
                                                <TableCell>
                                                    <Badge
                                                        variant={
                                                            row.show_in_menu ? 'secondary' : 'outline'
                                                        }
                                                    >
                                                        {row.show_in_menu ? 'Ya' : 'Tidak'}
                                                    </Badge>
                                                </TableCell>
                                                <TableCell className="text-sm tabular-nums text-muted-foreground">
                                                    {row.post_count}
                                                </TableCell>
                                                <TableCell>
                                                    <div className="flex items-center justify-end">
                                                        <CategoryActions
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
                                        <Link href={adminRoutes.categoryCreate}>
                                            <Plus />
                                            Buat kategori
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

AdminCategoriesIndex.layout = {
    breadcrumbs: [{ title: 'Kategori', href: adminRoutes.categories }],
};
