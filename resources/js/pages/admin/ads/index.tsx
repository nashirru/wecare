import { Head, Link, router } from '@inertiajs/react';
import { ImageOff, Pencil, Plus, Trash2 } from 'lucide-react';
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
import { useFlashToast } from '@/hooks/use-flash-toast';
import { adminRoutes } from '@/lib/admin-routes';

type MediaOption = {
    id: number;
    url: string;
    alt: string;
};

type AdRow = {
    id: number;
    slot: string;
    media: MediaOption | null;
    url: string | null;
    is_active: boolean;
    starts_at: string | null;
    ends_at: string | null;
};

type Props = {
    ads: AdRow[];
    media: MediaOption[];
    slots?: string[];
    can?: {
        create?: boolean;
        update?: boolean;
        delete?: boolean;
    };
};

const defaultSlots = ['header', 'sidebar_top', 'sidebar_bottom', 'footer'];

const slotLabels: Record<string, string> = {
    header: 'Header',
    sidebar_top: 'Sidebar atas',
    sidebar_bottom: 'Sidebar bawah',
    footer: 'Footer',
};

const dateFormatter = new Intl.DateTimeFormat('id-ID', {
    dateStyle: 'medium',
    timeStyle: 'short',
});

function slotLabel(slot: string): string {
    if (slotLabels[slot]) {
        return slotLabels[slot];
    }

    return slot.replace(/_/g, ' ').replace(/\b\w/g, (letter) => letter.toUpperCase());
}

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

function MediaThumbnail({ item }: { item: MediaOption | null }) {
    if (!item) {
        return (
            <span className="inline-flex size-10 items-center justify-center rounded-md border bg-muted text-muted-foreground">
                <ImageOff className="size-4" />
            </span>
        );
    }

    return (
        <a
            href={item.url}
            target="_blank"
            rel="noopener noreferrer"
            title={`Buka gambar: ${item.alt}`}
            className="block shrink-0"
        >
            <img
                src={item.url}
                alt={item.alt}
                loading="lazy"
                className="size-10 rounded-md border bg-muted object-cover"
            />
        </a>
    );
}

function AdActions({
    row,
    open,
    onOpenChange,
}: {
    row: AdRow;
    open: boolean;
    onOpenChange: (open: boolean) => void;
}) {
    return (
        <div className="flex items-center gap-1">
            <Button asChild variant="ghost" size="icon" className="size-8" title="Sunting iklan">
                <Link href={adminRoutes.adEdit(row.id)}>
                    <Pencil />
                    <span className="sr-only">Sunting iklan</span>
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
                        title="Hapus iklan"
                        onClick={() => onOpenChange(true)}
                    >
                        <Trash2 />
                        <span className="sr-only">Hapus iklan</span>
                    </Button>
                }
                title="Hapus iklan?"
                description={`Iklan pada slot ${slotLabel(row.slot)} akan dihapus. Tindakan ini tidak dapat dibatalkan.`}
                confirmLabel="Hapus iklan"
                onConfirm={() => {
                    router.delete(adminRoutes.adDestroy(row.id), { preserveScroll: true });
                }}
            />
        </div>
    );
}

export default function AdminAdsIndex({ ads, media, slots, can }: Props) {
    useFlashToast();

    const [deleteId, setDeleteId] = useState<number | null>(null);
    const canCreate = can?.create ?? true;
    const availableSlots = slots && slots.length > 0 ? slots : defaultSlots;

    return (
        <>
            <Head title="Iklan" />

            <div className="space-y-4 p-4 pb-24 lg:pb-4">
                <AdminPageHeader
                    title="Iklan"
                    description="Atur banner iklan pada header, sidebar, dan footer situs."
                    action={
                        canCreate ? (
                            <Button asChild size="sm" className="w-full sm:w-auto">
                                <Link href={adminRoutes.adCreate}>
                                    <Plus />
                                    Tambah iklan
                                </Link>
                            </Button>
                        ) : null
                    }
                />

                <Card>
                    {ads.length === 0 ? (
                        <div className="flex flex-col items-center gap-3 px-4 py-12 text-center">
                            <span className="flex size-10 items-center justify-center rounded-full bg-muted text-muted-foreground">
                                <ImageOff className="size-5" />
                            </span>
                            <div>
                                <p className="font-medium">Belum ada iklan</p>
                                <p className="mt-1 text-sm text-muted-foreground">
                                    Tambahkan iklan pertama untuk ditampilkan di situs.
                                </p>
                            </div>
                            {canCreate && (
                                <Button asChild size="sm">
                                    <Link href={adminRoutes.adCreate}>
                                        <Plus />
                                        Tambah iklan
                                    </Link>
                                </Button>
                            )}
                        </div>
                    ) : (
                        <>
                            <div className="divide-y divide-border sm:hidden">
                                {ads.map((row) => (
                                    <div key={row.id} className="space-y-3 p-4">
                                        <div className="flex items-start justify-between gap-3">
                                            <div className="flex min-w-0 items-center gap-3">
                                                <MediaThumbnail item={row.media} />
                                                <div className="min-w-0">
                                                    <p className="text-sm font-medium">
                                                        {slotLabel(row.slot)}
                                                    </p>
                                                    <p className="mt-0.5 text-xs text-muted-foreground">
                                                        {row.media?.alt ?? 'Tanpa gambar'}
                                                    </p>
                                                </div>
                                            </div>
                                            <Badge variant={row.is_active ? 'default' : 'secondary'}>
                                                {row.is_active ? 'Aktif' : 'Nonaktif'}
                                            </Badge>
                                        </div>
                                        <div className="space-y-1 text-xs text-muted-foreground">
                                            <p className="truncate">
                                                Tautan:{' '}
                                                {row.url ? (
                                                    <a
                                                        href={row.url}
                                                        target="_blank"
                                                        rel="noopener noreferrer"
                                                        className="text-foreground hover:underline"
                                                    >
                                                        {row.url}
                                                    </a>
                                                ) : (
                                                    '—'
                                                )}
                                            </p>
                                            <p>Mulai: {formatDate(row.starts_at)}</p>
                                            <p>Berakhir: {formatDate(row.ends_at)}</p>
                                        </div>
                                        <AdActions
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
                                <Table className="min-w-[840px]">
                                    <TableHeader>
                                        <TableRow>
                                            <TableHead>Slot</TableHead>
                                            <TableHead>Gambar</TableHead>
                                            <TableHead>Tautan</TableHead>
                                            <TableHead>Status</TableHead>
                                            <TableHead>Mulai</TableHead>
                                            <TableHead>Berakhir</TableHead>
                                            <TableHead className="text-right">Aksi</TableHead>
                                        </TableRow>
                                    </TableHeader>
                                    <TableBody>
                                        {ads.map((row) => (
                                            <TableRow key={row.id}>
                                                <TableCell className="text-sm font-medium">
                                                    {slotLabel(row.slot)}
                                                </TableCell>
                                                <TableCell>
                                                    <div className="flex min-w-0 items-center gap-2">
                                                        <MediaThumbnail item={row.media} />
                                                        <span className="max-w-40 truncate text-xs text-muted-foreground">
                                                            {row.media?.alt ?? 'Tanpa gambar'}
                                                        </span>
                                                    </div>
                                                </TableCell>
                                                <TableCell className="max-w-56 truncate text-xs">
                                                    {row.url ? (
                                                        <a
                                                            href={row.url}
                                                            target="_blank"
                                                            rel="noopener noreferrer"
                                                            className="hover:underline"
                                                        >
                                                            {row.url}
                                                        </a>
                                                    ) : (
                                                        <span className="text-muted-foreground">—</span>
                                                    )}
                                                </TableCell>
                                                <TableCell>
                                                    <Badge
                                                        variant={row.is_active ? 'default' : 'secondary'}
                                                    >
                                                        {row.is_active ? 'Aktif' : 'Nonaktif'}
                                                    </Badge>
                                                </TableCell>
                                                <TableCell className="text-xs text-muted-foreground">
                                                    {formatDate(row.starts_at)}
                                                </TableCell>
                                                <TableCell className="text-xs text-muted-foreground">
                                                    {formatDate(row.ends_at)}
                                                </TableCell>
                                                <TableCell>
                                                    <div className="flex items-center justify-end">
                                                        <AdActions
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
                    )}
                </Card>

                {availableSlots.length > 0 && (
                    <p className="text-xs text-muted-foreground">
                        Slot tersedia: {availableSlots.map(slotLabel).join(', ')}.
                    </p>
                )}

                <p className="text-xs text-muted-foreground">
                    Tersedia {media.length} gambar di pustaka media untuk dipilih sebagai banner.
                </p>
            </div>
        </>
    );
}

AdminAdsIndex.layout = {
    breadcrumbs: [{ title: 'Iklan', href: adminRoutes.ads }],
};
