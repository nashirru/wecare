import { Head, router, useForm } from '@inertiajs/react';
import {
    ImageIcon,
    Pencil,
    Plus,
    Search,
    Trash2,
    UploadCloud,
    X,
} from 'lucide-react';
import { useRef, useState, type FormEvent, type ReactNode } from 'react';
import { AlertDialog } from '@/components/ui/alert-dialog';
import { Button } from '@/components/ui/button';
import { Card, CardContent, CardDescription, CardHeader, CardTitle } from '@/components/ui/card';
import {
    Dialog,
    DialogContent,
    DialogDescription,
    DialogFooter,
    DialogHeader,
    DialogTitle,
} from '@/components/ui/dialog';
import { Input } from '@/components/ui/input';
import { Label } from '@/components/ui/label';
import { Pagination, type PaginationMeta } from '@/components/ui/pagination';
import { useFlashToast } from '@/hooks/use-flash-toast';
import { adminRoutes } from '@/lib/admin-routes';

type MediaRow = {
    id: number;
    path: string;
    alt: string;
    mime: string | null;
    size: number;
    width?: number | null;
    height?: number | null;
    url?: string;
};

type Props = {
    media: { data: MediaRow[]; meta: PaginationMeta };
    filters: { q: string };
    can: { create: boolean };
};

type UploadState = {
    file: File | null;
    alt: string;
};

function mediaUrl(row: MediaRow): string {
    const source = row.url ?? row.path;

    if (/^(https?:\/\/|\/)/.test(source)) {
        return source;
    }

    return `/storage/${source}`;
}

function formatSize(bytes: number): string {
    if (!Number.isFinite(bytes) || bytes <= 0) {
        return '0 B';
    }

    if (bytes < 1024) {
        return `${bytes} B`;
    }

    if (bytes < 1024 * 1024) {
        return `${(bytes / 1024).toFixed(0)} KB`;
    }

    return `${(bytes / (1024 * 1024)).toFixed(1)} MB`;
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

export default function AdminMediaIndex({ media, filters, can }: Props) {
    useFlashToast();

    const [query, setQuery] = useState(filters.q ?? '');
    const [editing, setEditing] = useState<MediaRow | null>(null);
    const [altDraft, setAltDraft] = useState('');
    const [deleteId, setDeleteId] = useState<number | null>(null);
    const fileInputRef = useRef<HTMLInputElement | null>(null);

    const upload = useForm<UploadState>({ file: null, alt: '' });
    const rows = media.data;

    const applySearch = (event: FormEvent<HTMLFormElement>) => {
        event.preventDefault();

        router.get(adminRoutes.media, { q: query }, { preserveState: true, preserveScroll: true });
    };

    const resetSearch = () => {
        setQuery('');
        router.get(adminRoutes.media, { q: '' }, { preserveState: true, preserveScroll: true });
    };

    const goToPage = (page: number) => {
        router.get(
            adminRoutes.media,
            { q: query, page },
            { preserveState: true, preserveScroll: true },
        );
    };

    const submitUpload = (event: FormEvent<HTMLFormElement>) => {
        event.preventDefault();

        upload.post(adminRoutes.media, {
            preserveScroll: true,
            onSuccess: () => {
                upload.reset();

                if (fileInputRef.current) {
                    fileInputRef.current.value = '';
                }
            },
        });
    };

    const openEdit = (row: MediaRow) => {
        setEditing(row);
        setAltDraft(row.alt);
    };

    const submitAlt = (event: FormEvent<HTMLFormElement>) => {
        event.preventDefault();

        if (!editing || altDraft.trim() === '') {
            return;
        }

        router.patch(adminRoutes.mediaUpdate(editing.id), { alt: altDraft.trim() }, {
            preserveScroll: true,
            onSuccess: () => setEditing(null),
        });
    };

    return (
        <>
            <Head title="Media" />

            <div className="space-y-4 p-4 pb-24 lg:pb-4">
                <AdminPageHeader
                    title="Media"
                    description="Kelola pustaka gambar yang digunakan artikel dan iklan."
                    action={
                        can.create ? (
                            <Button asChild size="sm" className="w-full sm:w-auto">
                                <a href="#unggah-media">
                                    <Plus />
                                    Unggah gambar
                                </a>
                            </Button>
                        ) : null
                    }
                />

                {can.create && (
                    <Card id="unggah-media">
                        <CardHeader className="p-4 pb-0">
                            <CardTitle className="flex items-center gap-2 text-base">
                                <UploadCloud className="size-4" />
                                Unggah gambar
                            </CardTitle>
                            <CardDescription>
                                Format JPG, PNG, atau WebP dengan ukuran maksimal 5 MB.
                            </CardDescription>
                        </CardHeader>
                        <CardContent className="p-4 pt-2">
                            <form onSubmit={submitUpload} className="space-y-3">
                                <div className="grid grid-cols-1 gap-3 sm:grid-cols-2">
                                    <div className="min-w-0 space-y-1.5">
                                        <Label htmlFor="media-file">Berkas gambar</Label>
                                        <Input
                                            id="media-file"
                                            ref={fileInputRef}
                                            type="file"
                                            accept="image/jpeg,image/png,image/webp"
                                            onChange={(event) =>
                                                upload.setData('file', event.target.files?.[0] ?? null)
                                            }
                                        />
                                        {upload.data.file && (
                                            <p className="truncate text-xs text-muted-foreground">
                                                Dipilih: {upload.data.file.name}
                                            </p>
                                        )}
                                        {upload.errors.file && (
                                            <p className="text-xs text-destructive">
                                                {upload.errors.file}
                                            </p>
                                        )}
                                    </div>

                                    <div className="min-w-0 space-y-1.5">
                                        <Label htmlFor="media-alt">
                                            Keterangan gambar <span className="text-destructive">*</span>
                                        </Label>
                                        <Input
                                            id="media-alt"
                                            value={upload.data.alt}
                                            maxLength={255}
                                            placeholder="Contoh: Kegiatan posyandu di Sidoarjo"
                                            onChange={(event) =>
                                                upload.setData('alt', event.target.value)
                                            }
                                        />
                                        {upload.errors.alt && (
                                            <p className="text-xs text-destructive">
                                                {upload.errors.alt}
                                            </p>
                                        )}
                                    </div>
                                </div>

                                <div className="flex justify-end">
                                    <Button
                                        type="submit"
                                        size="sm"
                                        disabled={upload.processing || !upload.data.file}
                                    >
                                        <UploadCloud />
                                        {upload.processing ? 'Mengunggah…' : 'Unggah'}
                                    </Button>
                                </div>
                            </form>
                        </CardContent>
                    </Card>
                )}

                <Card>
                    <CardContent className="p-4">
                        <form onSubmit={applySearch} className="space-y-3">
                            <div className="min-w-0 space-y-1.5">
                                <Label htmlFor="media-search">Cari gambar</Label>
                                <div className="flex gap-2">
                                    <div className="relative min-w-0 flex-1">
                                        <Search className="pointer-events-none absolute top-1/2 left-3 size-4 -translate-y-1/2 text-muted-foreground" />
                                        <Input
                                            id="media-search"
                                            type="search"
                                            className="pl-9"
                                            value={query}
                                            maxLength={100}
                                            placeholder="Keterangan atau nama berkas"
                                            onChange={(event) => setQuery(event.target.value)}
                                        />
                                    </div>
                                    <Button type="submit" size="sm" variant="secondary">
                                        Cari
                                    </Button>
                                    {query !== '' && (
                                        <Button
                                            type="button"
                                            size="icon"
                                            variant="ghost"
                                            title="Hapus pencarian"
                                            onClick={resetSearch}
                                        >
                                            <X />
                                            <span className="sr-only">Hapus pencarian</span>
                                        </Button>
                                    )}
                                </div>
                            </div>
                        </form>
                    </CardContent>
                </Card>

                {rows.length === 0 ? (
                    <Card>
                        <div className="flex flex-col items-center gap-3 px-4 py-12 text-center">
                            <span className="flex size-10 items-center justify-center rounded-full bg-muted text-muted-foreground">
                                <ImageIcon className="size-5" />
                            </span>
                            <div>
                                <p className="font-medium">Belum ada gambar</p>
                                <p className="mt-1 text-sm text-muted-foreground">
                                    Unggah gambar pertama untuk mengisi pustaka media.
                                </p>
                            </div>
                        </div>
                    </Card>
                ) : (
                    <div className="grid grid-cols-2 gap-3 md:grid-cols-4 xl:grid-cols-6">
                        {rows.map((row) => (
                            <div
                                key={row.id}
                                className="overflow-hidden rounded-lg border bg-card shadow-sm"
                            >
                                <img
                                    src={mediaUrl(row)}
                                    alt={row.alt}
                                    loading="lazy"
                                    className="aspect-square w-full bg-muted object-cover"
                                />
                                <div className="space-y-2 p-2">
                                    <p className="truncate text-xs font-medium" title={row.alt}>
                                        {row.alt || 'Tanpa keterangan'}
                                    </p>
                                    <p className="truncate text-[11px] text-muted-foreground">
                                        {row.mime ?? 'Gambar'} · {formatSize(row.size)}
                                    </p>
                                    <div className="flex items-center justify-between gap-1">
                                        <Button
                                            type="button"
                                            variant="ghost"
                                            size="sm"
                                            className="h-8 px-2"
                                            title="Sunting keterangan"
                                            onClick={() => openEdit(row)}
                                        >
                                            <Pencil />
                                            Ubah
                                        </Button>
                                        <AlertDialog
                                            open={deleteId === row.id}
                                            onOpenChange={(open) => setDeleteId(open ? row.id : null)}
                                            trigger={
                                                <Button
                                                    type="button"
                                                    variant="ghost"
                                                    size="icon"
                                                    className="size-8 text-destructive"
                                                    title="Hapus gambar"
                                                    onClick={() => setDeleteId(row.id)}
                                                >
                                                    <Trash2 />
                                                    <span className="sr-only">Hapus gambar</span>
                                                </Button>
                                            }
                                            title="Hapus gambar?"
                                            description={`Gambar “${row.alt || 'tanpa keterangan'}” akan dihapus permanen dari pustaka media.`}
                                            confirmLabel="Hapus gambar"
                                            onConfirm={() => {
                                                router.delete(adminRoutes.mediaDestroy(row.id), {
                                                    preserveScroll: true,
                                                });
                                            }}
                                        />
                                    </div>
                                </div>
                            </div>
                        ))}
                    </div>
                )}

                <Pagination meta={media.meta} onPageChange={goToPage} />
            </div>

            <Dialog
                open={editing !== null}
                onOpenChange={(open) => {
                    if (!open) {
                        setEditing(null);
                    }
                }}
            >
                <DialogContent className="sm:max-w-md" aria-describedby={undefined}>
                    <DialogHeader>
                        <DialogTitle>Sunting keterangan gambar</DialogTitle>
                        <DialogDescription>
                            Keterangan alternatif membantu pembaca dan mesin pencari memahami gambar.
                        </DialogDescription>
                    </DialogHeader>
                    <form onSubmit={submitAlt} className="space-y-3">
                        {editing && (
                            <img
                                src={mediaUrl(editing)}
                                alt={editing.alt}
                                className="max-h-40 w-full rounded-md border bg-muted object-contain"
                            />
                        )}
                        <div className="space-y-1.5">
                            <Label htmlFor="edit-alt">Keterangan gambar</Label>
                            <Input
                                id="edit-alt"
                                value={altDraft}
                                maxLength={255}
                                placeholder="Tulis keterangan gambar"
                                onChange={(event) => setAltDraft(event.target.value)}
                            />
                        </div>
                        <DialogFooter className="gap-2">
                            <Button
                                type="button"
                                variant="outline"
                                onClick={() => setEditing(null)}
                            >
                                Batal
                            </Button>
                            <Button type="submit" disabled={altDraft.trim() === ''}>
                                Simpan keterangan
                            </Button>
                        </DialogFooter>
                    </form>
                </DialogContent>
            </Dialog>
        </>
    );
}

AdminMediaIndex.layout = {
    breadcrumbs: [{ title: 'Media', href: adminRoutes.media }],
};
