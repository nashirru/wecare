import { Head, Link, router } from '@inertiajs/react';
import { ArrowDown, ArrowUp, GripVertical, Newspaper, Plus, Star, Trash2 } from 'lucide-react';
import { useState, type ReactNode } from 'react';
import { Badge } from '@/components/ui/badge';
import { Button } from '@/components/ui/button';
import { Card, CardContent, CardDescription, CardHeader, CardTitle } from '@/components/ui/card';
import { useFlashToast } from '@/hooks/use-flash-toast';
import { adminRoutes } from '@/lib/admin-routes';

type HeadlinePost = {
    id: number;
    title: string;
    slug: string;
    is_headline: boolean;
    headline_order: number | null;
    published_at: string | null;
    category: { id: number; name: string; slug: string } | null;
};

type Props = {
    headlines: HeadlinePost[];
    candidates: HeadlinePost[];
    can: {
        manage: boolean;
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

function AdminEmptyState({
    title,
    description,
    icon: Icon,
}: {
    title: string;
    description: string;
    icon: typeof Newspaper;
}) {
    return (
        <div className="flex flex-col items-center gap-3 px-4 py-10 text-center">
            <span className="flex size-10 items-center justify-center rounded-full bg-muted text-muted-foreground">
                <Icon className="size-5" />
            </span>
            <div>
                <p className="font-medium">{title}</p>
                <p className="mt-1 text-sm text-muted-foreground">{description}</p>
            </div>
        </div>
    );
}

export default function AdminHeadlineIndex({ headlines, candidates, can }: Props) {
    useFlashToast();

    const [overrideOrder, setOverrideOrder] = useState<number[] | null>(null);
    const [draggedId, setDraggedId] = useState<number | null>(null);
    const [busy, setBusy] = useState(false);

    const serverOrder = headlines.map((post) => post.id);
    const ids = overrideOrder ?? serverOrder;
    const postById = new Map(headlines.map((post) => [post.id, post]));
    const orderedHeadlines = ids
        .map((id) => postById.get(id))
        .filter((post): post is HeadlinePost => post !== undefined);
    const headlineIds = new Set(serverOrder);
    const atLimit = headlines.length >= 5;
    const disabled = !can.manage || busy;

    const persistOrder = (next: number[]) => {
        setOverrideOrder(next);
        setBusy(true);

        router.patch(adminRoutes.headlineOrder, { ids: next }, {
            preserveScroll: true,
            onSuccess: () => setOverrideOrder(null),
            onError: () => setOverrideOrder(null),
            onFinish: () => setBusy(false),
        });
    };

    const move = (index: number, direction: -1 | 1) => {
        const target = index + direction;

        if (disabled || target < 0 || target >= ids.length) {
            return;
        }

        const next = [...ids];
        const current = next[index];
        const swapped = next[target];

        if (current === undefined || swapped === undefined) {
            return;
        }

        next[index] = swapped;
        next[target] = current;
        persistOrder(next);
    };

    const dropOn = (targetIndex: number) => {
        if (disabled || draggedId === null) {
            return;
        }

        const fromIndex = ids.indexOf(draggedId);

        if (fromIndex < 0 || fromIndex === targetIndex) {
            setDraggedId(null);
            return;
        }

        const next = [...ids];
        const [moved] = next.splice(fromIndex, 1);

        if (moved === undefined) {
            setDraggedId(null);
            return;
        }

        next.splice(targetIndex, 0, moved);
        setDraggedId(null);
        persistOrder(next);
    };

    const toggle = (postId: number) => {
        if (disabled) {
            return;
        }

        setBusy(true);
        router.post(
            adminRoutes.headlineToggle,
            { post_id: postId },
            {
                preserveScroll: true,
                onSuccess: () => setOverrideOrder(null),
                onError: () => setOverrideOrder(null),
                onFinish: () => setBusy(false),
            },
        );
    };

    return (
        <>
            <Head title="Headline" />

            <div className="space-y-4 p-4 pb-24 lg:pb-4">
                <AdminPageHeader
                    title="Headline"
                    description="Atur maksimal lima artikel terbit yang tampil di halaman depan."
                    action={
                        <Button asChild variant="outline" size="sm" className="w-full sm:w-auto">
                            <Link href={adminRoutes.articles}>
                                <ArrowUp />
                                Kelola artikel
                            </Link>
                        </Button>
                    }
                />

                {!can.manage && (
                    <div
                        role="alert"
                        className="rounded-md border border-amber-300 bg-amber-50 px-4 py-3 text-sm text-amber-900 dark:border-amber-800 dark:bg-amber-950/40 dark:text-amber-200"
                    >
                        Mode hanya baca. Anda tidak memiliki izin untuk mengelola headline.
                    </div>
                )}

                <Card>
                    <CardHeader className="p-4 pb-0">
                        <CardTitle className="flex items-center gap-2 text-base">
                            <Star className="size-4" />
                            Urutan headline
                        </CardTitle>
                        <CardDescription>
                            Tarik baris atau gunakan tombol panah untuk mengubah urutan tampil.
                        </CardDescription>
                    </CardHeader>
                    <CardContent className="p-4 pt-2">
                        {orderedHeadlines.length > 0 ? (
                            <ul className="divide-y divide-border">
                                {orderedHeadlines.map((post, index) => (
                                    <li
                                        key={post.id}
                                        draggable={!disabled}
                                        onDragStart={(event) => {
                                            setDraggedId(post.id);
                                            event.dataTransfer.effectAllowed = 'move';
                                        }}
                                        onDragOver={(event) => {
                                            if (!disabled) {
                                                event.preventDefault();
                                                event.dataTransfer.dropEffect = 'move';
                                            }
                                        }}
                                        onDrop={(event) => {
                                            event.preventDefault();
                                            dropOn(index);
                                        }}
                                        onDragEnd={() => setDraggedId(null)}
                                        className={`flex flex-col gap-3 py-3 sm:flex-row sm:items-center sm:justify-between ${
                                            disabled ? '' : 'cursor-grab active:cursor-grabbing'
                                        } ${draggedId === post.id ? 'opacity-50' : ''}`}
                                    >
                                        <div className="flex min-w-0 items-start gap-3">
                                            {!disabled && (
                                                <GripVertical
                                                    className="mt-1 size-4 shrink-0 text-muted-foreground"
                                                    aria-hidden="true"
                                                />
                                            )}
                                            <Badge variant="secondary" className="mt-0.5 tabular-nums">
                                                {index + 1}
                                            </Badge>
                                            <div className="min-w-0">
                                                <p className="line-clamp-2 text-sm font-medium">
                                                    {post.title}
                                                </p>
                                                <p className="mt-1 truncate text-xs text-muted-foreground">
                                                    {post.category?.name ?? 'Tanpa kategori'} ·{' '}
                                                    {formatDate(post.published_at)}
                                                </p>
                                            </div>
                                        </div>
                                        <div className="flex shrink-0 items-center gap-1 pl-9 sm:pl-0">
                                            <Button
                                                type="button"
                                                variant="ghost"
                                                size="icon"
                                                className="size-8"
                                                disabled={disabled || index === 0}
                                                title="Naikkan posisi"
                                                aria-label={`Naikkan posisi ${post.title}`}
                                                onClick={() => move(index, -1)}
                                            >
                                                <ArrowUp />
                                            </Button>
                                            <Button
                                                type="button"
                                                variant="ghost"
                                                size="icon"
                                                className="size-8"
                                                disabled={disabled || index === orderedHeadlines.length - 1}
                                                title="Turunkan posisi"
                                                aria-label={`Turunkan posisi ${post.title}`}
                                                onClick={() => move(index, 1)}
                                            >
                                                <ArrowDown />
                                            </Button>
                                            <Button
                                                type="button"
                                                variant="ghost"
                                                size="icon"
                                                className="size-8 text-destructive"
                                                disabled={disabled}
                                                title="Hapus dari headline"
                                                aria-label={`Hapus ${post.title} dari headline`}
                                                onClick={() => toggle(post.id)}
                                            >
                                                <Trash2 />
                                            </Button>
                                        </div>
                                    </li>
                                ))}
                            </ul>
                        ) : (
                            <AdminEmptyState
                                title="Belum ada headline"
                                description="Tambahkan artikel terbit dari daftar kandidat di bawah."
                                icon={Star}
                            />
                        )}
                    </CardContent>
                </Card>

                <Card>
                    <CardHeader className="p-4 pb-0">
                        <CardTitle className="text-base">Artikel yang tersedia</CardTitle>
                        <CardDescription>
                            {atLimit
                                ? 'Headline sudah penuh. Hapus salah satu sebelum menambah yang baru.'
                                : 'Artikel terbit yang belum atau bisa dijadikan headline.'}
                        </CardDescription>
                    </CardHeader>
                    <CardContent className="p-4 pt-2">
                        {candidates.length > 0 ? (
                            <ul className="divide-y divide-border">
                                {candidates.map((post) => {
                                    const alreadyAdded = headlineIds.has(post.id);

                                    return (
                                        <li
                                            key={post.id}
                                            className="flex flex-col gap-3 py-3 sm:flex-row sm:items-center sm:justify-between"
                                        >
                                            <div className="min-w-0">
                                                <p className="line-clamp-2 text-sm font-medium">
                                                    {post.title}
                                                </p>
                                                <p className="mt-1 truncate text-xs text-muted-foreground">
                                                    {post.category?.name ?? 'Tanpa kategori'} ·{' '}
                                                    {formatDate(post.published_at)}
                                                </p>
                                            </div>
                                            <div className="flex shrink-0 items-center gap-2 pl-9 sm:pl-0">
                                                {alreadyAdded && (
                                                    <Badge variant="secondary">Sudah di headline</Badge>
                                                )}
                                                <Button
                                                    type="button"
                                                    size="sm"
                                                    variant={alreadyAdded ? 'ghost' : 'outline'}
                                                    disabled={disabled || alreadyAdded || atLimit}
                                                    onClick={() => toggle(post.id)}
                                                >
                                                    <Plus />
                                                    {alreadyAdded ? 'Ditambahkan' : 'Tambah'}
                                                </Button>
                                            </div>
                                        </li>
                                    );
                                })}
                            </ul>
                        ) : (
                            <AdminEmptyState
                                title="Belum ada artikel yang tersedia"
                                description="Hanya artikel yang sudah terbit yang dapat dijadikan headline."
                                icon={Newspaper}
                            />
                        )}
                    </CardContent>
                </Card>
            </div>
        </>
    );
}

AdminHeadlineIndex.layout = {
    breadcrumbs: [
        { title: 'Artikel', href: adminRoutes.articles },
        { title: 'Headline', href: adminRoutes.headline },
    ],
};
