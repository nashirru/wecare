import { Head, Link, useForm } from '@inertiajs/react';
import { ArrowLeft } from 'lucide-react';
import { type FormEvent, type ReactNode } from 'react';
import { Button } from '@/components/ui/button';
import { Card, CardContent, CardDescription, CardHeader, CardTitle } from '@/components/ui/card';
import { Checkbox } from '@/components/ui/checkbox';
import { Input } from '@/components/ui/input';
import { Label } from '@/components/ui/label';
import { Textarea } from '@/components/ui/textarea';
import { useFlashToast } from '@/hooks/use-flash-toast';
import { adminRoutes } from '@/lib/admin-routes';

type Page = {
    id: number;
    title: string;
    slug: string;
    body: string;
    is_published: boolean;
};

type Props = {
    page: Page | null;
    can: {
        update: boolean;
    };
};

type FormState = {
    title: string;
    slug: string;
    body: string;
    is_published: boolean;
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

export default function AdminPageForm({ page, can }: Props) {
    useFlashToast();

    const readOnly = !can.update;

    const form = useForm<FormState>({
        title: page?.title ?? '',
        slug: page?.slug ?? '',
        body: page?.body ?? '',
        is_published: page?.is_published ?? false,
    });

    const submit = (event: FormEvent<HTMLFormElement>) => {
        event.preventDefault();

        if (readOnly) {
            return;
        }

        const options = { preserveScroll: true };

        if (page) {
            form.put(`/redaksi/halaman/${page.id}`, options);
        } else {
            form.post(adminRoutes.pages, options);
        }
    };

    return (
        <>
            <Head title={page ? 'Sunting halaman' : 'Buat halaman'} />

            <div className="space-y-4 p-4 pb-24 lg:pb-4">
                <AdminPageHeader
                    title={page ? 'Sunting halaman' : 'Buat halaman'}
                    description={
                        page
                            ? 'Perbarui judul, slug, dan isi halaman.'
                            : 'Tambahkan halaman statis baru untuk situs Wecare Jatim.'
                    }
                    action={
                        <Button asChild variant="outline" size="sm" className="w-full sm:w-auto">
                            <Link href={adminRoutes.pages}>
                                <ArrowLeft />
                                Kembali ke daftar
                            </Link>
                        </Button>
                    }
                />

                {readOnly && (
                    <div
                        role="alert"
                        className="rounded-md border border-amber-300 bg-amber-50 px-4 py-3 text-sm text-amber-900 dark:border-amber-800 dark:bg-amber-950/40 dark:text-amber-200"
                    >
                        Mode hanya baca. Anda tidak memiliki izin untuk menyunting halaman ini.
                    </div>
                )}

                <form onSubmit={submit} className="space-y-4">
                    <Card>
                        <CardHeader className="p-4 pb-0">
                            <CardTitle className="text-base">Detail halaman</CardTitle>
                            <CardDescription>
                                Slug kosong akan dibuat otomatis dari judul halaman.
                            </CardDescription>
                        </CardHeader>
                        <CardContent className="space-y-4 p-4 pt-2">
                            <div className="grid grid-cols-1 gap-4 sm:grid-cols-2">
                                <AdminFormField
                                    label="Judul halaman"
                                    htmlFor="title"
                                    required
                                    error={form.errors.title}
                                >
                                    <Input
                                        id="title"
                                        value={form.data.title}
                                        maxLength={255}
                                        disabled={readOnly}
                                        placeholder="Contoh: Tentang Kami"
                                        onChange={(event) =>
                                            form.setData('title', event.target.value)
                                        }
                                    />
                                </AdminFormField>

                                <AdminFormField
                                    label="Slug"
                                    htmlFor="slug"
                                    hint="Huruf kecil, angka, dan tanda hubung."
                                    error={form.errors.slug}
                                >
                                    <Input
                                        id="slug"
                                        value={form.data.slug}
                                        maxLength={255}
                                        disabled={readOnly}
                                        placeholder="tentang-kami"
                                        onChange={(event) =>
                                            form.setData('slug', event.target.value)
                                        }
                                    />
                                </AdminFormField>
                            </div>

                            <AdminFormField
                                label="Isi halaman"
                                htmlFor="body"
                                required
                                error={form.errors.body}
                            >
                                <Textarea
                                    id="body"
                                    value={form.data.body}
                                    rows={12}
                                    disabled={readOnly}
                                    placeholder="Tulis isi halaman di sini"
                                    onChange={(event) => form.setData('body', event.target.value)}
                                />
                            </AdminFormField>

                            <div className="space-y-1.5">
                                <Label htmlFor="is-published">Status penerbitan</Label>
                                <div className="flex h-9 items-center gap-2">
                                    <Checkbox
                                        id="is-published"
                                        checked={form.data.is_published}
                                        disabled={readOnly}
                                        onCheckedChange={(checked) =>
                                            form.setData('is_published', checked === true)
                                        }
                                    />
                                    <Label htmlFor="is-published" className="text-sm font-normal">
                                        Terbitkan halaman
                                    </Label>
                                </div>
                                <p className="text-xs text-muted-foreground">
                                    Halaman yang tidak diterbitkan tidak tampil publik.
                                </p>
                                {form.errors.is_published && (
                                    <p className="text-xs text-destructive">
                                        {form.errors.is_published}
                                    </p>
                                )}
                            </div>
                        </CardContent>
                    </Card>

                    <div className="flex flex-col gap-2 sm:flex-row sm:justify-end">
                        <Button asChild type="button" variant="outline">
                            <Link href={adminRoutes.pages}>Batal</Link>
                        </Button>
                        {!readOnly && (
                            <Button type="submit" disabled={form.processing}>
                                {page ? 'Simpan perubahan' : 'Simpan halaman'}
                            </Button>
                        )}
                    </div>
                </form>
            </div>
        </>
    );
}

AdminPageForm.layout = (props: Props) => ({
    breadcrumbs: [
        { title: 'Halaman', href: adminRoutes.pages },
        {
            title: props.page ? 'Sunting halaman' : 'Buat halaman',
            href: props.page ? adminRoutes.pageEdit(props.page.id) : adminRoutes.pageCreate,
        },
    ],
});
