import { Head, Link, router } from '@inertiajs/react';
import { Pencil, Plus, Trash2, Users as UsersIcon } from 'lucide-react';
import { useState, type ReactNode } from 'react';
import { AlertDialog } from '@/components/ui/alert-dialog';
import { Badge } from '@/components/ui/badge';
import { Avatar, AvatarFallback, AvatarImage } from '@/components/ui/avatar';
import { Button } from '@/components/ui/button';
import { Card, CardContent } from '@/components/ui/card';
import { Pagination, type PaginationMeta } from '@/components/ui/pagination';
import {
    Table,
    TableBody,
    TableCell,
    TableHead,
    TableHeader,
    TableRow,
} from '@/components/ui/table';
import { adminRoutes } from '@/lib/admin-routes';

type RoleOption = {
    value: string;
    label: string;
};

type UserRow = {
    id: number;
    name: string;
    slug: string;
    email: string;
    avatar: string | null;
    role: string;
    is_active: boolean;
    posts_count: number;
};

type Props = {
    users: { data: UserRow[]; meta: PaginationMeta };
    roles: RoleOption[];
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
                <UsersIcon className="size-5" />
            </span>
            <div>
                <p className="font-medium">Belum ada pengguna</p>
                <p className="mt-1 text-sm text-muted-foreground">
                    Tambahkan pengguna pertama untuk mengelola redaksi Wecare Jatim.
                </p>
            </div>
            {action}
        </div>
    );
}

function UserAvatar({ user }: { user: Pick<UserRow, 'name' | 'avatar'> }) {
    const src = user.avatar
        ? user.avatar.startsWith('/') || user.avatar.startsWith('http')
            ? user.avatar
            : `/storage/${user.avatar}`
        : undefined;

    return (
        <Avatar>
            <AvatarImage src={src} alt={`Avatar ${user.name}`} />
            <AvatarFallback>{user.name.slice(0, 2).toUpperCase()}</AvatarFallback>
        </Avatar>
    );
}

function RoleBadge({ role, roles }: { role: string; roles: RoleOption[] }) {
    const label = roles.find((option) => option.value === role)?.label ?? role;
    const variant: 'default' | 'secondary' | 'outline' =
        role === 'admin' ? 'default' : role === 'redaktur' ? 'secondary' : 'outline';

    return <Badge variant={variant}>{label}</Badge>;
}

function UserActions({
    row,
    open,
    onOpenChange,
}: {
    row: UserRow;
    open: boolean;
    onOpenChange: (open: boolean) => void;
}) {
    return (
        <div className="flex items-center gap-1">
            <Button asChild variant="ghost" size="icon" className="size-8" title="Sunting pengguna">
                <Link href={adminRoutes.userEdit(row.id)}>
                    <Pencil />
                    <span className="sr-only">Sunting pengguna</span>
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
                        title="Hapus pengguna"
                        onClick={() => onOpenChange(true)}
                    >
                        <Trash2 />
                        <span className="sr-only">Hapus pengguna</span>
                    </Button>
                }
                title="Hapus pengguna?"
                description={`Pengguna “${row.name}” akan dihapus. Tindakan ini tidak dapat dibatalkan.`}
                confirmLabel="Hapus pengguna"
                onConfirm={() => {
                    router.delete(adminRoutes.userDestroy(row.id), { preserveScroll: true });
                }}
            />
        </div>
    );
}

export default function AdminUsersIndex({ users, roles }: Props) {
    const [deleteId, setDeleteId] = useState<number | null>(null);
    const rows = users.data;

    const goToPage = (page: number) => {
        router.get(adminRoutes.users, { page }, { preserveState: true, preserveScroll: true });
    };

    const createButton = (
        <Button asChild size="sm" className="w-full sm:w-auto">
            <Link href={adminRoutes.userCreate}>
                <Plus />
                Tambah pengguna
            </Link>
        </Button>
    );

    return (
        <>
            <Head title="Pengguna" />

            <div className="space-y-4 p-4 pb-24 lg:pb-4">
                <AdminPageHeader
                    title="Pengguna"
                    description="Kelola akun, peran, dan status pengguna Wecare Jatim."
                    action={createButton}
                />

                <Card className="overflow-hidden">
                    {rows.length > 0 ? (
                        <>
                            <div className="divide-y divide-border sm:hidden">
                                {rows.map((row) => (
                                    <div key={row.id} className="space-y-3 p-4">
                                        <div className="flex items-start justify-between gap-3">
                                            <div className="flex min-w-0 items-center gap-3">
                                                <UserAvatar user={row} />
                                                <div className="min-w-0">
                                                <p className="truncate text-sm font-medium">{row.name}</p>
                                                <p className="mt-0.5 truncate text-xs text-muted-foreground">
                                                    {row.email}
                                                </p>
                                                </div>
                                            </div>
                                            <Badge variant={row.is_active ? 'default' : 'secondary'}>
                                                {row.is_active ? 'Aktif' : 'Nonaktif'}
                                            </Badge>
                                        </div>
                                        <div className="flex flex-wrap items-center gap-2">
                                            <RoleBadge role={row.role} roles={roles} />
                                            <span className="text-xs text-muted-foreground">
                                                {row.posts_count} artikel
                                            </span>
                                        </div>
                                        <UserActions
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
                                            <TableHead>Pengguna</TableHead>
                                            <TableHead>Email</TableHead>
                                            <TableHead>Peran</TableHead>
                                            <TableHead>Status</TableHead>
                                            <TableHead>Artikel</TableHead>
                                            <TableHead className="text-right">Aksi</TableHead>
                                        </TableRow>
                                    </TableHeader>
                                    <TableBody>
                                        {rows.map((row) => (
                                            <TableRow key={row.id}>
                                                <TableCell>
                                                    <div className="flex min-w-0 items-center gap-3">
                                                        <UserAvatar user={row} />
                                                        <div className="flex min-w-0 flex-col gap-1">
                                                        <Link
                                                            href={adminRoutes.userEdit(row.id)}
                                                            className="max-w-48 truncate text-sm font-medium hover:underline"
                                                        >
                                                            {row.name}
                                                        </Link>
                                                        <span className="max-w-48 truncate text-xs text-muted-foreground">
                                                            /{row.slug}
                                                        </span>
                                                        </div>
                                                    </div>
                                                </TableCell>
                                                <TableCell className="max-w-56 truncate text-sm">
                                                    {row.email}
                                                </TableCell>
                                                <TableCell>
                                                    <RoleBadge role={row.role} roles={roles} />
                                                </TableCell>
                                                <TableCell>
                                                    <Badge
                                                        variant={row.is_active ? 'default' : 'secondary'}
                                                    >
                                                        {row.is_active ? 'Aktif' : 'Nonaktif'}
                                                    </Badge>
                                                </TableCell>
                                                <TableCell className="text-sm tabular-nums text-muted-foreground">
                                                    {row.posts_count}
                                                </TableCell>
                                                <TableCell>
                                                    <div className="flex items-center justify-end">
                                                        <UserActions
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

                <Pagination meta={users.meta} onPageChange={goToPage} />
            </div>
        </>
    );
}

AdminUsersIndex.layout = {
    breadcrumbs: [
        { title: 'Ringkasan', href: adminRoutes.dashboard },
        { title: 'Pengguna', href: adminRoutes.users },
    ],
};
