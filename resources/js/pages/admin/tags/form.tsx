import { Head, Link, useForm } from '@inertiajs/react';
import { ArrowLeft } from 'lucide-react';
import { type FormEvent, type ReactNode } from 'react';
import { Button } from '@/components/ui/button';
import { Card, CardContent, CardDescription, CardHeader, CardTitle } from '@/components/ui/card';
import { Input } from '@/components/ui/input';
import { Label } from '@/components/ui/label';
import { useFlashToast } from '@/hooks/use-flash-toast';
import { adminRoutes } from '@/lib/admin-routes';

type Tag = {
    id: number;
    name: string;
    slug: string;
};

type Props = {
    tag: Tag | null;
    can: {
        update: boolean;
    };
};

type FormState = {
    name: string;
    slug: string;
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

export default function AdminTagForm({ tag, can }: Props) {
    useFlashToast();

    const readOnly = !can.update;

    const form = useForm<FormState>({
        name: tag?.name ?? '',
        slug: tag?.slug ?? '',
    });

    const submit = (event: FormEvent<HTMLFormElement>) => {
        event.preventDefault();

        if (readOnly) {
            return;
        }

        const options = { preserveScroll: true };

        if (tag) {
            form.put(`/redaksi/tag/${tag.id}`, options);
        } else {
            form.post(adminRoutes.tags, options);
        }
    };

    return (
        <>
            <Head title={tag ? 'Sunting tag' : 'Buat tag'} />

            <div className="space-y-4 p-4 pb-24 lg:pb-4">
                <AdminPageHeader
                    title={tag ? 'Sunting tag' : 'Buat tag'}
                    description={
                        tag
                            ? 'Perbarui nama dan slug tag artikel.'
                            : 'Tambahkan tag baru untuk artikel Wecare Jatim.'
                    }
                    action={
                        <Button asChild variant="outline" size="sm" className="w-full sm:w-auto">
                            <Link href={adminRoutes.tags}>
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
                        Mode hanya baca. Anda tidak memiliki izin untuk menyunting tag ini.
                    </div>
                )}

                <form onSubmit={submit} className="space-y-4">
                    <Card>
                        <CardHeader className="p-4 pb-0">
                            <CardTitle className="text-base">Detail tag</CardTitle>
                            <CardDescription>
                                Slug kosong akan dibuat otomatis dari nama tag.
                            </CardDescription>
                        </CardHeader>
                        <CardContent className="space-y-4 p-4 pt-2">
                            <AdminFormField
                                label="Nama tag"
                                htmlFor="name"
                                required
                                error={form.errors.name}
                            >
                                <Input
                                    id="name"
                                    value={form.data.name}
                                    maxLength={100}
                                    disabled={readOnly}
                                    placeholder="Contoh: Kesehatan"
                                    onChange={(event) =>
                                        form.setData('name', event.target.value)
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
                                    placeholder="kesehatan"
                                    onChange={(event) =>
                                        form.setData('slug', event.target.value)
                                    }
                                />
                            </AdminFormField>
                        </CardContent>
                    </Card>

                    <div className="flex flex-col gap-2 sm:flex-row sm:justify-end">
                        <Button asChild type="button" variant="outline">
                            <Link href={adminRoutes.tags}>Batal</Link>
                        </Button>
                        {!readOnly && (
                            <Button type="submit" disabled={form.processing}>
                                {tag ? 'Simpan perubahan' : 'Simpan tag'}
                            </Button>
                        )}
                    </div>
                </form>
            </div>
        </>
    );
}

AdminTagForm.layout = (props: Props) => ({
    breadcrumbs: [
        { title: 'Tag', href: adminRoutes.tags },
        {
            title: props.tag ? 'Sunting tag' : 'Buat tag',
            href: props.tag ? adminRoutes.tagEdit(props.tag.id) : adminRoutes.tagCreate,
        },
    ],
});
