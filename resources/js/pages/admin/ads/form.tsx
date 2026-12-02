import { Head, Link, useForm } from '@inertiajs/react';
import { ArrowLeft, ImagePlus, UploadCloud, X } from 'lucide-react';
import { useRef, useState, type FormEvent, type ReactNode } from 'react';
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
import { useFlashToast } from '@/hooks/use-flash-toast';
import { adminRoutes } from '@/lib/admin-routes';
import { validateImageFile } from '@/lib/image-upload';

type MediaOption = {
    id: number;
    url: string;
    alt: string;
};

type Ad = {
    id: number;
    slot: string;
    media_id: number | null;
    media: MediaOption | null;
    url: string | null;
    is_active: boolean;
    starts_at: string | null;
    ends_at: string | null;
};

type Props = {
    ad: Ad | null;
    media: MediaOption[];
    slots: string[];
};

type FormState = {
    slot: string;
    media_id: string;
    banner: File | null;
    url: string;
    is_active: boolean;
    starts_at: string;
    ends_at: string;
};

const defaultSlots = ['header', 'sidebar_top', 'sidebar_bottom', 'footer'];

const slotLabels: Record<string, string> = {
    header: 'Header',
    sidebar_top: 'Sidebar atas',
    sidebar_bottom: 'Sidebar bawah',
    footer: 'Footer',
};

function slotLabel(slot: string): string {
    if (slotLabels[slot]) {
        return slotLabels[slot];
    }

    return slot.replace(/_/g, ' ').replace(/\b\w/g, (letter) => letter.toUpperCase());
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
    className = '',
    children,
}: {
    label: string;
    htmlFor?: string;
    hint?: string;
    error?: string;
    required?: boolean;
    className?: string;
    children: ReactNode;
}) {
    return (
        <div className={`min-w-0 space-y-1.5 ${className}`}>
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

export default function AdminAdForm({ ad, media, slots }: Props) {
    useFlashToast();

    const availableSlots = slots.length > 0 ? slots : defaultSlots;
    const form = useForm<FormState>({
        slot: ad?.slot ?? availableSlots[0] ?? 'header',
        media_id: ad?.media_id != null ? String(ad.media_id) : '',
        banner: null,
        url: ad?.url ?? '',
        is_active: ad?.is_active ?? false,
        starts_at: ad?.starts_at ?? '',
        ends_at: ad?.ends_at ?? '',
    });

    const fileInput = useRef<HTMLInputElement>(null);
    const [bannerPreview, setBannerPreview] = useState<string | null>(null);
    const [bannerError, setBannerError] = useState<string | null>(null);

    const selectBanner = (file?: File) => {
        if (!file) {
            return;
        }

        const problem = validateImageFile(file);

        if (problem) {
            setBannerError(problem);
            return;
        }

        setBannerError(null);
        setBannerPreview(URL.createObjectURL(file));
        form.setData('banner', file);
        // Unggahan baru menggantikan pilihan dari pustaka media.
        form.setData('media_id', '');
    };

    const clearBanner = () => {
        setBannerPreview(null);
        setBannerError(null);
        form.setData('banner', null);
    };

    const selectedMedia = media.find((item) => String(item.id) === form.data.media_id);
    const currentBannerUrl = bannerPreview ?? selectedMedia?.url ?? null;

    const submit = (event: FormEvent<HTMLFormElement>) => {
        event.preventDefault();

        form.transform((data) => ({
            ...data,
            media_id: data.media_id === '' ? null : Number(data.media_id),
            starts_at: data.starts_at === '' ? null : data.starts_at,
            ends_at: data.ends_at === '' ? null : data.ends_at,
        }));

        const options = { preserveScroll: true };

        if (ad) {
            form.put(`${adminRoutes.ads}/${ad.id}`, options);
        } else {
            form.post(adminRoutes.ads, options);
        }
    };

    return (
        <>
            <Head title={ad ? 'Sunting iklan' : 'Tambah iklan'} />

            <div className="space-y-4 p-4 pb-24 lg:pb-4">
                <AdminPageHeader
                    title={ad ? 'Sunting iklan' : 'Tambah iklan'}
                    description={
                        ad
                            ? 'Perbarui slot, gambar, tautan, dan jadwal tayang iklan.'
                            : 'Pasang banner iklan baru pada situs Wecare Jatim.'
                    }
                    action={
                        <Button asChild variant="outline" size="sm" className="w-full sm:w-auto">
                            <Link href={adminRoutes.ads}>
                                <ArrowLeft />
                                Kembali ke daftar
                            </Link>
                        </Button>
                    }
                />

                <form onSubmit={submit} className="space-y-4">
                    <Card>
                        <CardHeader className="p-4 pb-0">
                            <CardTitle className="text-base">Detail iklan</CardTitle>
                            <CardDescription>
                                Pilih slot tayang dan gambar banner dari pustaka media.
                            </CardDescription>
                        </CardHeader>
                        <CardContent className="space-y-4 p-4 pt-2">
                            <div className="grid grid-cols-1 gap-4 sm:grid-cols-2">
                                <AdminFormField
                                    label="Slot iklan"
                                    htmlFor="ad-slot"
                                    required
                                    error={form.errors.slot}
                                >
                                    <Select
                                        value={form.data.slot}
                                        onValueChange={(value) => form.setData('slot', value)}
                                    >
                                        <SelectTrigger id="ad-slot" className="w-full">
                                            {/* Label ditulis sendiri: SelectValue milik Radix
                                                kosong saat nilai awal di-set sebelum item ter-mount. */}
                                            <span className="truncate">
                                                {form.data.slot
                                                    ? slotLabel(form.data.slot)
                                                    : 'Pilih slot'}
                                            </span>
                                        </SelectTrigger>
                                        <SelectContent>
                                            {availableSlots.map((slot) => (
                                                <SelectItem key={slot} value={slot}>
                                                    {slotLabel(slot)}
                                                </SelectItem>
                                            ))}
                                        </SelectContent>
                                    </Select>
                                </AdminFormField>

                                <AdminFormField
                                    label="Gambar banner"
                                    htmlFor="ad-media"
                                    hint="Unggah langsung atau pilih dari pustaka media."
                                    error={bannerError ?? form.errors.banner ?? form.errors.media_id}
                                    className="sm:col-span-2"
                                >
                                    <div className="space-y-3">
                                        <div className="flex flex-wrap items-center gap-2">
                                            <Button
                                                type="button"
                                                variant="outline"
                                                size="sm"
                                                onClick={() => fileInput.current?.click()}
                                            >
                                                <ImagePlus />
                                                Unggah gambar
                                            </Button>
                                            <input
                                                ref={fileInput}
                                                type="file"
                                                accept="image/jpeg,image/png,image/webp"
                                                className="hidden"
                                                onChange={(event) => {
                                                    selectBanner(event.target.files?.[0]);
                                                    event.target.value = '';
                                                }}
                                            />
                                            {form.data.banner && (
                                                <Button
                                                    type="button"
                                                    variant="ghost"
                                                    size="sm"
                                                    onClick={clearBanner}
                                                >
                                                    <X />
                                                    Batalkan unggahan
                                                </Button>
                                            )}
                                        </div>

                                        <div className="space-y-1.5">
                                            <Label
                                                htmlFor="ad-media"
                                                className="text-xs text-muted-foreground"
                                            >
                                                Atau pilih dari pustaka media
                                            </Label>
                                            <Select
                                                value={form.data.media_id || 'none'}
                                                onValueChange={(value) =>
                                                    form.setData(
                                                        'media_id',
                                                        value === 'none' ? '' : value,
                                                    )
                                                }
                                            >
                                                <SelectTrigger id="ad-media" className="w-full">
                                                    <SelectValue placeholder="Tanpa gambar" />
                                                </SelectTrigger>
                                                <SelectContent>
                                                    <SelectItem value="none">Tanpa gambar</SelectItem>
                                                    {media.map((item) => (
                                                        <SelectItem key={item.id} value={String(item.id)}>
                                                            {item.alt || `Gambar #${item.id}`}
                                                        </SelectItem>
                                                    ))}
                                                </SelectContent>
                                            </Select>
                                        </div>

                                        {currentBannerUrl && (
                                            <div className="overflow-hidden rounded-md border bg-muted">
                                                <img
                                                    src={currentBannerUrl}
                                                    alt="Pratinjau banner iklan"
                                                    className="mx-auto max-h-40 w-auto object-contain"
                                                />
                                            </div>
                                        )}

                                        {form.data.banner && (
                                            <p className="flex items-center gap-1.5 text-xs text-muted-foreground">
                                                <UploadCloud className="size-3.5" />
                                                Unggahan baru akan dipakai saat disimpan.
                                            </p>
                                        )}
                                    </div>
                                </AdminFormField>

                                <AdminFormField
                                    label="URL tujuan"
                                    htmlFor="ad-url"
                                    hint="Gunakan alamat lengkap, misalnya https://contoh.com/promo."
                                    error={form.errors.url}
                                    className="sm:col-span-2"
                                >
                                    <Input
                                        id="ad-url"
                                        type="url"
                                        inputMode="url"
                                        value={form.data.url}
                                        maxLength={255}
                                        placeholder="https://contoh.com/promo"
                                        onChange={(event) =>
                                            form.setData('url', event.target.value)
                                        }
                                    />
                                </AdminFormField>
                            </div>

                            <div className="grid grid-cols-1 gap-4 sm:grid-cols-2">
                                <AdminFormField
                                    label="Mulai tayang"
                                    htmlFor="ad-starts-at"
                                    hint="Kosongkan untuk langsung aktif."
                                    error={form.errors.starts_at}
                                >
                                    <Input
                                        id="ad-starts-at"
                                        type="datetime-local"
                                        value={form.data.starts_at}
                                        onChange={(event) =>
                                            form.setData('starts_at', event.target.value)
                                        }
                                    />
                                </AdminFormField>

                                <AdminFormField
                                    label="Berakhir tayang"
                                    htmlFor="ad-ends-at"
                                    hint="Opsional. Harus setelah tanggal mulai."
                                    error={form.errors.ends_at}
                                >
                                    <Input
                                        id="ad-ends-at"
                                        type="datetime-local"
                                        value={form.data.ends_at}
                                        onChange={(event) =>
                                            form.setData('ends_at', event.target.value)
                                        }
                                    />
                                </AdminFormField>
                            </div>

                            <div className="space-y-1.5">
                                <Label htmlFor="ad-is-active">Status tayang</Label>
                                <div className="flex h-9 items-center gap-2">
                                    <Checkbox
                                        id="ad-is-active"
                                        checked={form.data.is_active}
                                        onCheckedChange={(checked) =>
                                            form.setData('is_active', checked === true)
                                        }
                                    />
                                    <Label htmlFor="ad-is-active" className="text-sm font-normal">
                                        Tampilkan iklan ini di situs
                                    </Label>
                                </div>
                                {form.errors.is_active && (
                                    <p className="text-xs text-destructive">
                                        {form.errors.is_active}
                                    </p>
                                )}
                            </div>
                        </CardContent>
                    </Card>

                    <div className="flex flex-col gap-2 sm:flex-row sm:justify-end">
                        <Button asChild type="button" variant="outline">
                            <Link href={adminRoutes.ads}>Batal</Link>
                        </Button>
                        <Button type="submit" disabled={form.processing}>
                            {ad ? 'Simpan perubahan' : 'Simpan iklan'}
                        </Button>
                    </div>
                </form>
            </div>
        </>
    );
}

AdminAdForm.layout = (props: Props) => ({
    breadcrumbs: [
        { title: 'Iklan', href: adminRoutes.ads },
        {
            title: props.ad ? 'Sunting iklan' : 'Tambah iklan',
            href: props.ad ? adminRoutes.adEdit(props.ad.id) : adminRoutes.adCreate,
        },
    ],
});
