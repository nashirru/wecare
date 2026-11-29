import { Head, Link, useForm } from '@inertiajs/react';
import { ArrowLeft, ExternalLink, ImagePlus, Search, UploadCloud, X } from 'lucide-react';
import { useEffect, useMemo, useRef, useState, type FormEvent, type ReactNode } from 'react';
import { ArticleEditor } from '@/components/admin/article-editor';
import { Button } from '@/components/ui/button';
import { Card, CardContent, CardDescription, CardHeader, CardTitle } from '@/components/ui/card';
import { Checkbox } from '@/components/ui/checkbox';
import { Input } from '@/components/ui/input';
import { Label } from '@/components/ui/label';
import {
    Select,
    SelectContent,
    SelectItem,
    SelectTrigger,
    SelectValue,
} from '@/components/ui/select';
import { Textarea } from '@/components/ui/textarea';
import InputError from '@/components/input-error';
import { useFlashToast } from '@/hooks/use-flash-toast';
import { adminRoutes } from '@/lib/admin-routes';

type Option = {
    id: number;
    name: string;
    slug: string;
};

type PostEditor = {
    id: number;
    title: string;
    slug: string;
    excerpt: string | null;
    body: string;
    category_id: number;
    tags: number[];
    featured_media_id: number | null;
    image_caption: string | null;
    status: string;
    published_at: string | null;
    is_headline: boolean;
    headline_order: number | null;
    seo_title: string | null;
    seo_description: string | null;
    views: number;
    updated_at: string | null;
    view_url: string | null;
};

type MediaOption = {
    id: number;
    url: string;
    alt: string | null;
};

type StatusOption = {
    value: string;
    label: string;
};

type Props = {
    post: PostEditor | null;
    categories: Option[];
    tags: Option[];
    media: MediaOption[];
    statusOptions: StatusOption[];
    can: {
        createMedia: boolean;
        update: boolean;
        publish: boolean;
        schedule: boolean;
        headline: boolean;
    };
    csrf_token: string;
};

type FormState = {
    title: string;
    slug: string;
    excerpt: string;
    body: string;
    category_id: string;
    tags: number[];
    featured_media_id: string;
    image_caption: string;
    status: string;
    published_at: string;
    is_headline: boolean;
    headline_order: string;
    seo_title: string;
    seo_description: string;
};

type SaveState = 'idle' | 'saving' | 'saved' | 'error';

const timeFormatter = new Intl.DateTimeFormat('id-ID', {
    hour: '2-digit',
    minute: '2-digit',
});

function formatTime(value: string | null): string {
    if (!value) {
        return '';
    }

    const date = new Date(value);

    return Number.isNaN(date.getTime()) ? '' : timeFormatter.format(date);
}

function toMediaId(value: string): number | null {
    return value === '' || value === 'none' ? null : Number(value);
}

function toIsoString(value: string): string | null {
    if (!value) {
        return null;
    }

    const date = new Date(value);

    return Number.isNaN(date.getTime()) ? null : date.toISOString();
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
    required = false,
    children,
}: {
    label: string;
    htmlFor?: string;
    hint?: string;
    error?: string;
    required?: boolean;
    children: ReactNode;
}) {
    return (
        <div className="min-w-0 space-y-1.5">
            <Label htmlFor={htmlFor}>
                {label}
                {required && <span className="ml-0.5 text-destructive">*</span>}
            </Label>
            {children}
            {hint && <p className="text-xs text-muted-foreground">{hint}</p>}
            {error && <p className="text-xs text-destructive">{error}</p>}
        </div>
    );
}

export default function AdminArticleEditor({
    post,
    categories,
    tags,
    media,
    statusOptions,
    can,
    csrf_token,
}: Props) {
    useFlashToast();

    const readOnly = post !== null && !can.update;

    const form = useForm<FormState>({
        title: post?.title ?? '',
        slug: post?.slug ?? '',
        excerpt: post?.excerpt ?? '',
        body: post?.body ?? '',
        category_id: post ? String(post.category_id) : (categories[0] ? String(categories[0].id) : ''),
        tags: post?.tags ?? [],
        featured_media_id: post?.featured_media_id != null ? String(post.featured_media_id) : 'none',
        image_caption: post?.image_caption ?? '',
        status: post?.status ?? 'draft',
        published_at: post?.published_at ?? '',
        is_headline: post?.is_headline ?? false,
        headline_order: post?.headline_order != null ? String(post.headline_order) : '',
        seo_title: post?.seo_title ?? '',
        seo_description: post?.seo_description ?? '',
    });

    const autosaveBody = JSON.stringify({
        title: form.data.title,
        body: form.data.body,
        excerpt: form.data.excerpt,
        category_id: form.data.category_id === '' ? null : Number(form.data.category_id),
        tags: form.data.tags,
        featured_media_id: toMediaId(form.data.featured_media_id),
        image_caption: form.data.image_caption,
        seo_title: form.data.seo_title,
        seo_description: form.data.seo_description,
    });

    const initialAutosaveBody = useRef(autosaveBody);
    const lastSavedBody = useRef('');
    const trackedPostId = useRef<number | null>(post?.id ?? null);
    const [saveState, setSaveState] = useState<SaveState>('idle');
    const [savedAt, setSavedAt] = useState<string | null>(null);

    useEffect(() => {
        const currentPostId = post?.id ?? null;

        if (trackedPostId.current !== currentPostId) {
            trackedPostId.current = currentPostId;
            initialAutosaveBody.current = autosaveBody;
            lastSavedBody.current = autosaveBody;
            setSaveState('idle');
            return;
        }

        if (!post || !can.update) {
            return;
        }

        if (autosaveBody === initialAutosaveBody.current || autosaveBody === lastSavedBody.current) {
            return;
        }

        setSaveState('saving');

        const timer = window.setTimeout(() => {
            const saveDraft = async (): Promise<void> => {
                try {
                    const response = await fetch(adminRoutes.articleAutosave(post.id), {
                        method: 'PATCH',
                        headers: {
                            'Content-Type': 'application/json',
                            'X-CSRF-TOKEN': csrf_token,
                            Accept: 'application/json',
                        },
                        body: autosaveBody,
                    });

                    if (!response.ok) {
                        throw new Error('Autosave gagal');
                    }

                    const result: unknown = await response.json();
                    let stamp = new Date();

                    if (typeof result === 'object' && result !== null && 'saved_at' in result) {
                        const value: unknown = (result as { saved_at?: unknown }).saved_at;

                        if (typeof value === 'string') {
                            const parsed = new Date(value);

                            if (!Number.isNaN(parsed.getTime())) {
                                stamp = parsed;
                            }
                        }
                    }

                    lastSavedBody.current = autosaveBody;
                    setSavedAt(stamp.toISOString());
                    setSaveState('saved');
                } catch {
                    setSaveState('error');
                }
            };

            void saveDraft();
        }, 1500);

        return () => window.clearTimeout(timer);
    }, [autosaveBody, post, can.update, csrf_token]);

    const submit = (event: FormEvent<HTMLFormElement>) => {
        event.preventDefault();

        if (readOnly) {
            return;
        }

        form.transform(() => ({
            ...form.data,
            category_id: form.data.category_id === '' ? 0 : Number(form.data.category_id),
            featured_media_id: toMediaId(form.data.featured_media_id),
            headline_order:
                form.data.is_headline && form.data.headline_order !== ''
                    ? Number(form.data.headline_order)
                    : null,
            is_headline: can.headline ? form.data.is_headline : false,
            published_at: toIsoString(form.data.published_at),
        }));

        const options = { preserveScroll: true };

        if (post) {
            form.put(`/redaksi/artikel/${post.id}`, options);
        } else {
            form.post(adminRoutes.articles, options);
        }
    };

    const toggleTag = (id: number, checked: boolean) => {
        form.setData(
            'tags',
            checked
                ? [...new Set([...form.data.tags, id])]
                : form.data.tags.filter((value) => value !== id),
        );
    };

    // Tag bisa berjumlah ratusan, jadi hanya tampilkan tag terpilih dan hasil
    // pencarian, bukan seluruh daftar sebagai grid checkbox.
    const [tagQuery, setTagQuery] = useState('');
    const [tagPickerOpen, setTagPickerOpen] = useState(false);
    const tagsFull = form.data.tags.length >= 10;
    const selectedTags = useMemo(
        () =>
            form.data.tags
                .map((id) => tags.find((tag) => tag.id === id))
                .filter((tag): tag is Option => tag !== undefined),
        [form.data.tags, tags],
    );
    const tagResults = useMemo(() => {
        const query = tagQuery.trim().toLowerCase();
        const available = tags.filter((tag) => !form.data.tags.includes(tag.id));

        if (query === '') {
            return available.slice(0, 8);
        }

        return available
            .filter((tag) => tag.name.toLowerCase().includes(query))
            .slice(0, 8);
    }, [tagQuery, tags, form.data.tags]);

    // Media hasil unggahan baru ditambahkan ke daftar pilihan tanpa reload,
    // lalu langsung dipilih sebagai gambar utama.
    const [uploadedMedia, setUploadedMedia] = useState<MediaOption[]>([]);
    const [uploadingImage, setUploadingImage] = useState(false);
    const [uploadError, setUploadError] = useState<string | null>(null);
    const fileInput = useRef<HTMLInputElement>(null);

    const mediaOptions = useMemo(() => [...uploadedMedia, ...media], [uploadedMedia, media]);
    const selectedMedia = mediaOptions.find(
        (item) => String(item.id) === form.data.featured_media_id,
    );

    const uploadImage = async (file: File) => {
        if (readOnly) {
            return;
        }

        if (!file.type.startsWith('image/')) {
            setUploadError('Berkas harus berupa gambar JPG, PNG, atau WebP.');
            return;
        }

        if (file.size > 5 * 1024 * 1024) {
            setUploadError('Ukuran gambar maksimal 5 MB.');
            return;
        }

        setUploadError(null);
        setUploadingImage(true);

        const body = new FormData();
        body.append('file', file);
        body.append('alt', form.data.title.trim() !== '' ? form.data.title : file.name);

        try {
            const response = await fetch(adminRoutes.media, {
                method: 'POST',
                headers: {
                    'X-CSRF-TOKEN': csrf_token,
                    Accept: 'application/json',
                },
                body,
            });

            if (!response.ok) {
                throw new Error(
                    response.status === 422
                        ? 'Gambar ditolak. Pastikan format JPG/PNG/WebP dan maksimal 5 MB.'
                        : 'Gambar gagal diunggah.',
                );
            }

            const result: unknown = await response.json();

            if (typeof result !== 'object' || result === null) {
                throw new Error('Respons unggah tidak valid.');
            }

            const uploaded = result as { id?: unknown; url?: unknown; alt?: unknown };

            if (typeof uploaded.id !== 'number' || typeof uploaded.url !== 'string') {
                throw new Error('Respons unggah tidak valid.');
            }

            setUploadedMedia((previous) => [
                {
                    id: uploaded.id as number,
                    url: uploaded.url as string,
                    alt: typeof uploaded.alt === 'string' ? uploaded.alt : null,
                },
                ...previous,
            ]);
            form.setData('featured_media_id', String(uploaded.id));
        } catch (error) {
            setUploadError(error instanceof Error ? error.message : 'Gambar gagal diunggah.');
        } finally {
            setUploadingImage(false);
        }
    };

    return (
        <>
            <Head title={post ? 'Sunting artikel' : 'Buat artikel'} />

            <div className="space-y-4 p-4 pb-24 lg:pb-4">
                <AdminPageHeader
                    title={post ? 'Sunting artikel' : 'Buat artikel'}
                    description={
                        post
                            ? 'Perbarui konten, status, dan pengaturan artikel.'
                            : 'Tulis artikel baru untuk redaksi Wecare Jatim.'
                    }
                    action={
                        <div className="flex flex-wrap gap-2">
                            <Button asChild variant="outline" size="sm">
                                <Link href={adminRoutes.articles}>
                                    <ArrowLeft />
                                    Kembali ke daftar
                                </Link>
                            </Button>
                            {post?.view_url && (
                                <Button asChild variant="ghost" size="sm">
                                    <a href={post.view_url} target="_blank" rel="noopener noreferrer">
                                        <ExternalLink />
                                        Lihat artikel
                                    </a>
                                </Button>
                            )}
                        </div>
                    }
                />

                {readOnly && (
                    <div
                        role="alert"
                        className="rounded-md border border-amber-300 bg-amber-50 px-4 py-3 text-sm text-amber-900 dark:border-amber-800 dark:bg-amber-950/40 dark:text-amber-200"
                    >
                        Mode hanya baca. Anda tidak memiliki izin untuk menyunting artikel ini.
                    </div>
                )}

                <form onSubmit={submit} className="space-y-4">
                    <Card>
                        <CardHeader className="p-4 pb-0">
                            <CardTitle className="text-base">Detail artikel</CardTitle>
                            <CardDescription>Judul, ringkasan, dan kategori artikel.</CardDescription>
                        </CardHeader>
                        <CardContent className="space-y-4 p-4">
                            <AdminFormField
                                label="Judul"
                                htmlFor="article-title"
                                required
                                error={form.errors.title}
                            >
                                <Input
                                    id="article-title"
                                    value={form.data.title}
                                    maxLength={255}
                                    disabled={readOnly}
                                    placeholder="Judul artikel"
                                    onChange={(event) => form.setData('title', event.target.value)}
                                />
                            </AdminFormField>

                            <div className="grid grid-cols-1 gap-4 sm:grid-cols-2">
                                <AdminFormField
                                    label="Slug"
                                    htmlFor="article-slug"
                                    hint="Kosongkan untuk dibuat otomatis dari judul."
                                    error={form.errors.slug}
                                >
                                    <Input
                                        id="article-slug"
                                        value={form.data.slug}
                                        maxLength={255}
                                        disabled={readOnly}
                                        placeholder="judul-artikel"
                                        onChange={(event) => form.setData('slug', event.target.value)}
                                    />
                                </AdminFormField>

                                <AdminFormField
                                    label="Kategori"
                                    htmlFor="article-category"
                                    required
                                    error={form.errors.category_id}
                                >
                                    <Select
                                        value={form.data.category_id}
                                        disabled={readOnly}
                                        onValueChange={(value) => form.setData('category_id', value)}
                                    >
                                        <SelectTrigger id="article-category" className="w-full">
                                            <SelectValue placeholder="Pilih kategori" />
                                        </SelectTrigger>
                                        <SelectContent>
                                            {categories.map((category) => (
                                                <SelectItem key={category.id} value={String(category.id)}>
                                                    {category.name}
                                                </SelectItem>
                                            ))}
                                        </SelectContent>
                                    </Select>
                                </AdminFormField>
                            </div>

                            <AdminFormField
                                label="Ringkasan"
                                htmlFor="article-excerpt"
                                hint="Maksimal 500 karakter. Kosongkan untuk diambil dari isi artikel."
                                error={form.errors.excerpt}
                            >
                                <Textarea
                                    id="article-excerpt"
                                    rows={3}
                                    value={form.data.excerpt}
                                    maxLength={500}
                                    disabled={readOnly}
                                    placeholder="Ringkasan singkat artikel"
                                    onChange={(event) => form.setData('excerpt', event.target.value)}
                                />
                            </AdminFormField>

                            <AdminFormField
                                label="Tag"
                                hint="Pilih maksimal 10 tag. Ketik untuk mencari tag."
                                error={form.errors.tags}
                            >
                                <div className="space-y-3">
                                    {selectedTags.length > 0 && (
                                        <div className="flex flex-wrap gap-2">
                                            {selectedTags.map((tag) => (
                                                <span
                                                    key={tag.id}
                                                    className="inline-flex items-center gap-1 rounded-full border bg-secondary px-2.5 py-1 text-xs font-medium text-secondary-foreground"
                                                >
                                                    {tag.name}
                                                    <button
                                                        type="button"
                                                        className="rounded-full p-0.5 hover:bg-background/60 disabled:opacity-50"
                                                        disabled={readOnly}
                                                        aria-label={`Hapus tag ${tag.name}`}
                                                        onClick={() => toggleTag(tag.id, false)}
                                                    >
                                                        <X className="size-3" />
                                                    </button>
                                                </span>
                                            ))}
                                        </div>
                                    )}

                                    {!readOnly && (
                                        <div className="relative">
                                            <div className="relative">
                                                <Search className="pointer-events-none absolute top-1/2 left-3 size-4 -translate-y-1/2 text-muted-foreground" />
                                                <Input
                                                    id="article-tag-search"
                                                    type="search"
                                                    className="pl-9"
                                                    value={tagQuery}
                                                    placeholder={
                                                        tagsFull ? 'Batas 10 tag tercapai' : 'Cari tag…'
                                                    }
                                                    disabled={tagsFull || tags.length === 0}
                                                    autoComplete="off"
                                                    onFocus={() => setTagPickerOpen(true)}
                                                    onBlur={() =>
                                                        window.setTimeout(
                                                            () => setTagPickerOpen(false),
                                                            150,
                                                        )
                                                    }
                                                    onChange={(event) => {
                                                        setTagQuery(event.target.value);
                                                        setTagPickerOpen(true);
                                                    }}
                                                />
                                            </div>

                                            {tagPickerOpen && !tagsFull && tagResults.length > 0 && (
                                                <ul
                                                    className="absolute z-20 mt-1 max-h-56 w-full overflow-auto rounded-md border bg-popover p-1 shadow-md"
                                                    role="listbox"
                                                >
                                                    {tagResults.map((tag) => (
                                                        <li key={tag.id}>
                                                            <button
                                                                type="button"
                                                                className="flex w-full items-center justify-between rounded-sm px-2 py-1.5 text-left text-sm hover:bg-accent hover:text-accent-foreground"
                                                                // onMouseDown agar klik terjadi sebelum blur menutup daftar.
                                                                onMouseDown={(event) => {
                                                                    event.preventDefault();
                                                                    toggleTag(tag.id, true);
                                                                    setTagQuery('');
                                                                    setTagPickerOpen(false);
                                                                }}
                                                            >
                                                                {tag.name}
                                                            </button>
                                                        </li>
                                                    ))}
                                                </ul>
                                            )}

                                            {tagPickerOpen &&
                                                !tagsFull &&
                                                tagQuery.trim() !== '' &&
                                                tagResults.length === 0 && (
                                                    <p className="absolute z-20 mt-1 w-full rounded-md border bg-popover px-3 py-2 text-sm text-muted-foreground shadow-md">
                                                        Tag “{tagQuery.trim()}” tidak ditemukan.
                                                    </p>
                                                )}
                                        </div>
                                    )}

                                    {tags.length === 0 && (
                                        <p className="text-sm text-muted-foreground">Belum ada tag.</p>
                                    )}
                                </div>
                            </AdminFormField>
                        </CardContent>
                    </Card>

                    <Card>
                        <CardHeader className="p-4 pb-0">
                            <CardTitle className="text-base">Isi artikel</CardTitle>
                            <CardDescription>Tulis konten lengkap artikel.</CardDescription>
                        </CardHeader>
                        <CardContent className="space-y-2 p-4">
                            <Label>Isi artikel</Label>
                            <ArticleEditor
                                value={form.data.body}
                                disabled={readOnly}
                                onChange={(html) => form.setData('body', html)}
                            />
                            <InputError message={form.errors.body} />
                        </CardContent>
                    </Card>

                    <Card>
                        <CardHeader className="p-4 pb-0">
                            <CardTitle className="text-base">Gambar utama</CardTitle>
                            <CardDescription>Pilih dari pustaka media atau unggah gambar baru.</CardDescription>
                        </CardHeader>
                        <CardContent className="space-y-4 p-4">
                            <AdminFormField
                                label="Gambar"
                                htmlFor="article-media"
                                error={form.errors.featured_media_id}
                            >
                                <Select
                                    value={form.data.featured_media_id}
                                    disabled={readOnly}
                                    onValueChange={(value) => form.setData('featured_media_id', value)}
                                >
                                    <SelectTrigger id="article-media" className="w-full">
                                        <SelectValue placeholder="Tanpa gambar" />
                                    </SelectTrigger>
                                    <SelectContent>
                                        <SelectItem value="none">Tanpa gambar</SelectItem>
                                        {mediaOptions.map((item) => (
                                            <SelectItem key={item.id} value={String(item.id)}>
                                                {item.alt || `Media #${item.id}`}
                                            </SelectItem>
                                        ))}
                                    </SelectContent>
                                </Select>
                            </AdminFormField>

                            {selectedMedia && (
                                <img
                                    src={selectedMedia.url}
                                    alt={selectedMedia.alt ?? 'Gambar utama artikel'}
                                    className="h-40 w-full rounded-md border object-cover"
                                />
                            )}

                            {!readOnly && can.createMedia && (
                                <div className="rounded-md border border-dashed p-3">
                                    <div className="flex flex-col gap-2 sm:flex-row sm:items-center sm:justify-between">
                                        <div className="min-w-0">
                                            <p className="text-sm font-medium">Unggah gambar baru</p>
                                            <p className="text-xs text-muted-foreground">
                                                JPG, PNG, atau WebP maksimal 5 MB. Gambar langsung
                                                tersimpan di pustaka media.
                                            </p>
                                        </div>
                                        <Button
                                            type="button"
                                            variant="outline"
                                            size="sm"
                                            className="shrink-0"
                                            disabled={uploadingImage}
                                            onClick={() => fileInput.current?.click()}
                                        >
                                            {uploadingImage ? (
                                                <UploadCloud className="animate-pulse" />
                                            ) : (
                                                <ImagePlus />
                                            )}
                                            {uploadingImage ? 'Mengunggah…' : 'Pilih gambar'}
                                        </Button>
                                        <input
                                            ref={fileInput}
                                            type="file"
                                            accept="image/jpeg,image/png,image/webp"
                                            className="hidden"
                                            onChange={(event) => {
                                                const file = event.target.files?.[0];

                                                if (file) {
                                                    void uploadImage(file);
                                                }

                                                event.target.value = '';
                                            }}
                                        />
                                    </div>
                                    {uploadError && (
                                        <p className="mt-2 text-xs text-destructive">
                                            {uploadError}
                                        </p>
                                    )}
                                </div>
                            )}

                            <AdminFormField
                                label="Keterangan gambar"
                                htmlFor="article-image-caption"
                                error={form.errors.image_caption}
                            >
                                <Input
                                    id="article-image-caption"
                                    value={form.data.image_caption}
                                    maxLength={255}
                                    disabled={readOnly}
                                    placeholder="Keterangan gambar"
                                    onChange={(event) =>
                                        form.setData('image_caption', event.target.value)
                                    }
                                />
                            </AdminFormField>
                        </CardContent>
                    </Card>

                    <Card>
                        <CardHeader className="p-4 pb-0">
                            <CardTitle className="text-base">Publikasi</CardTitle>
                            <CardDescription>Atur status dan waktu terbit artikel.</CardDescription>
                        </CardHeader>
                        <CardContent className="space-y-4 p-4">
                            <div className="grid grid-cols-1 gap-4 sm:grid-cols-2">
                                <AdminFormField
                                    label="Status"
                                    htmlFor="article-status"
                                    error={form.errors.status}
                                >
                                    <Select
                                        value={form.data.status}
                                        disabled={readOnly}
                                        onValueChange={(value) => form.setData('status', value)}
                                    >
                                        <SelectTrigger id="article-status" className="w-full">
                                            <SelectValue placeholder="Pilih status" />
                                        </SelectTrigger>
                                        <SelectContent>
                                            {statusOptions.map((option) => {
                                                const blocked =
                                                    (option.value === 'published' &&
                                                        !can.publish &&
                                                        form.data.status !== 'published') ||
                                                    (option.value === 'scheduled' &&
                                                        !can.schedule &&
                                                        form.data.status !== 'scheduled');

                                                return (
                                                    <SelectItem
                                                        key={option.value}
                                                        value={option.value}
                                                        disabled={blocked}
                                                    >
                                                        {option.label}
                                                    </SelectItem>
                                                );
                                            })}
                                        </SelectContent>
                                    </Select>
                                </AdminFormField>

                                <AdminFormField
                                    label="Waktu terbit"
                                    htmlFor="article-published-at"
                                    hint="Wajib diisi untuk artikel terjadwal."
                                    error={form.errors.published_at}
                                >
                                    <Input
                                        id="article-published-at"
                                        type="datetime-local"
                                        value={form.data.published_at}
                                        disabled={readOnly}
                                        onChange={(event) =>
                                            form.setData('published_at', event.target.value)
                                        }
                                    />
                                </AdminFormField>
                            </div>
                        </CardContent>
                    </Card>

                    {can.headline && (
                        <Card>
                            <CardHeader className="p-4 pb-0">
                                <CardTitle className="text-base">Headline</CardTitle>
                                <CardDescription>
                                    Tampilkan artikel di halaman depan dan tentukan urutannya.
                                </CardDescription>
                            </CardHeader>
                            <CardContent className="space-y-4 p-4">
                                <div className="flex items-center gap-2">
                                    <Checkbox
                                        id="article-is-headline"
                                        checked={form.data.is_headline}
                                        disabled={readOnly}
                                        onCheckedChange={(value) =>
                                            form.setData('is_headline', value === true)
                                        }
                                    />
                                    <Label htmlFor="article-is-headline" className="text-sm font-normal">
                                        Jadikan headline
                                    </Label>
                                </div>

                                <AdminFormField
                                    label="Urutan headline"
                                    htmlFor="article-headline-order"
                                    hint="Angka 1 sampai 5."
                                    error={form.errors.headline_order}
                                >
                                    <Input
                                        id="article-headline-order"
                                        type="number"
                                        min={1}
                                        max={5}
                                        value={form.data.headline_order}
                                        disabled={readOnly || !form.data.is_headline}
                                        className="max-w-32"
                                        onChange={(event) =>
                                            form.setData('headline_order', event.target.value)
                                        }
                                    />
                                </AdminFormField>
                            </CardContent>
                        </Card>
                    )}

                    <Card>
                        <CardHeader className="p-4 pb-0">
                            <CardTitle className="text-base">Pengaturan SEO</CardTitle>
                            <CardDescription>Judul dan deskripsi untuk mesin pencari.</CardDescription>
                        </CardHeader>
                        <CardContent className="space-y-4 p-4">
                            <AdminFormField
                                label="Judul SEO"
                                htmlFor="article-seo-title"
                                error={form.errors.seo_title}
                            >
                                <Input
                                    id="article-seo-title"
                                    value={form.data.seo_title}
                                    maxLength={255}
                                    disabled={readOnly}
                                    placeholder="Judul untuk hasil pencarian"
                                    onChange={(event) =>
                                        form.setData('seo_title', event.target.value)
                                    }
                                />
                            </AdminFormField>

                            <AdminFormField
                                label="Deskripsi SEO"
                                htmlFor="article-seo-description"
                                error={form.errors.seo_description}
                            >
                                <Textarea
                                    id="article-seo-description"
                                    rows={3}
                                    value={form.data.seo_description}
                                    maxLength={320}
                                    disabled={readOnly}
                                    placeholder="Deskripsi singkat untuk hasil pencarian"
                                    onChange={(event) =>
                                        form.setData('seo_description', event.target.value)
                                    }
                                />
                            </AdminFormField>
                        </CardContent>
                    </Card>

                    <div className="flex flex-col gap-3 sm:flex-row sm:items-center sm:justify-between">
                        <div className="min-h-5 text-xs text-muted-foreground" aria-live="polite">
                            {post && can.update && saveState !== 'idle' && (
                                <span
                                    className={
                                        saveState === 'error'
                                            ? 'text-destructive'
                                            : 'text-muted-foreground'
                                    }
                                >
                                    {saveState === 'saving'
                                        ? 'Menyimpan…'
                                        : saveState === 'error'
                                          ? 'Gagal menyimpan draf'
                                          : `Tersimpan otomatis pukul ${formatTime(savedAt)}`}
                                </span>
                            )}
                        </div>

                        <div className="flex flex-wrap gap-2">
                            <Button asChild type="button" variant="outline">
                                <Link href={adminRoutes.articles}>Batal</Link>
                            </Button>
                            {!readOnly && (
                                <Button type="submit" disabled={form.processing}>
                                    {post ? 'Simpan perubahan' : 'Simpan artikel'}
                                </Button>
                            )}
                        </div>
                    </div>
                </form>
            </div>
        </>
    );
}

AdminArticleEditor.layout = (props: Props) => ({
    breadcrumbs: [
        { title: 'Artikel', href: adminRoutes.articles },
        {
            title: props.post ? 'Sunting artikel' : 'Buat artikel',
            href: props.post ? adminRoutes.articleEdit(props.post.id) : adminRoutes.articleCreate,
        },
    ],
});
