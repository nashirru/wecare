import { Head, Link, useForm } from '@inertiajs/react';
import { ArrowLeft } from 'lucide-react';
import { type FormEvent, type ReactNode } from 'react';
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
import { useFlashToast } from '@/hooks/use-flash-toast';
import { adminRoutes } from '@/lib/admin-routes';

type Category = {
    id: number;
    name: string;
    slug: string;
    parent_id: number | null;
    description: string | null;
    order: number;
    show_in_menu: boolean;
    menu_group: string | null;
};

type Parent = {
    id: number;
    name: string;
};

type Props = {
    category: Category | null;
    parents: Parent[];
    can: {
        update: boolean;
    };
};

type FormState = {
    name: string;
    slug: string;
    parent_id: string;
    description: string;
    order: string;
    show_in_menu: boolean;
    menu_group: string;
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

export default function AdminCategoryForm({ category, parents, can }: Props) {
    useFlashToast();

    const readOnly = !can.update;

    const form = useForm<FormState>({
        name: category?.name ?? '',
        slug: category?.slug ?? '',
        parent_id: category?.parent_id != null ? String(category.parent_id) : '',
        description: category?.description ?? '',
        order: category ? String(category.order) : '0',
        show_in_menu: category?.show_in_menu ?? false,
        menu_group: category?.menu_group ?? '',
    });

    const submit = (event: FormEvent<HTMLFormElement>) => {
        event.preventDefault();

        if (readOnly) {
            return;
        }

        form.transform(() => ({
            ...form.data,
            parent_id: form.data.parent_id === '' ? null : Number(form.data.parent_id),
            order: form.data.order === '' ? 0 : Number(form.data.order),
        }));

        const options = { preserveScroll: true };

        if (category) {
            form.put(`/redaksi/kategori/${category.id}`, options);
        } else {
            form.post(adminRoutes.categories, options);
        }
    };

    return (
        <>
            <Head title={category ? 'Sunting kategori' : 'Buat kategori'} />

            <div className="space-y-4 p-4 pb-24 lg:pb-4">
                <AdminPageHeader
                    title={category ? 'Sunting kategori' : 'Buat kategori'}
                    description={
                        category
                            ? 'Perbarui nama, slug, dan pengaturan menu kategori.'
                            : 'Tambahkan kategori baru untuk artikel Wecare Jatim.'
                    }
                    action={
                        <Button asChild variant="outline" size="sm" className="w-full sm:w-auto">
                            <Link href={adminRoutes.categories}>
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
                        Mode hanya baca. Anda tidak memiliki izin untuk menyunting kategori ini.
                    </div>
                )}

                <form onSubmit={submit} className="space-y-4">
                    <Card>
                        <CardHeader className="p-4 pb-0">
                            <CardTitle className="text-base">Detail kategori</CardTitle>
                            <CardDescription>
                                Slug kosong akan dibuat otomatis dari nama kategori.
                            </CardDescription>
                        </CardHeader>
                        <CardContent className="space-y-4 p-4 pt-2">
                            <div className="grid grid-cols-1 gap-4 sm:grid-cols-2">
                                <AdminFormField
                                    label="Nama kategori"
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

                                <AdminFormField
                                    label="Kategori induk"
                                    htmlFor="parent-id"
                                    hint="Pilih tanpa induk untuk membuat kategori utama."
                                    error={form.errors.parent_id}
                                >
                                    <Select
                                        value={form.data.parent_id || 'none'}
                                        disabled={readOnly}
                                        onValueChange={(value) =>
                                            form.setData('parent_id', value === 'none' ? '' : value)
                                        }
                                    >
                                        <SelectTrigger id="parent-id" className="w-full">
                                            <SelectValue placeholder="Tanpa induk" />
                                        </SelectTrigger>
                                        <SelectContent>
                                            <SelectItem value="none">Tanpa induk</SelectItem>
                                            {parents.map((parent) => (
                                                <SelectItem key={parent.id} value={String(parent.id)}>
                                                    {parent.name}
                                                </SelectItem>
                                            ))}
                                        </SelectContent>
                                    </Select>
                                </AdminFormField>

                                <AdminFormField
                                    label="Urutan"
                                    htmlFor="order"
                                    hint="Angka lebih kecil tampil lebih dulu."
                                    error={form.errors.order}
                                >
                                    <Input
                                        id="order"
                                        type="number"
                                        min={0}
                                        max={9999}
                                        value={form.data.order}
                                        disabled={readOnly}
                                        onChange={(event) =>
                                            form.setData('order', event.target.value)
                                        }
                                    />
                                </AdminFormField>
                            </div>

                            <AdminFormField
                                label="Deskripsi"
                                htmlFor="description"
                                error={form.errors.description}
                            >
                                <Textarea
                                    id="description"
                                    value={form.data.description}
                                    rows={4}
                                    maxLength={500}
                                    disabled={readOnly}
                                    placeholder="Ringkasan singkat kategori"
                                    onChange={(event) =>
                                        form.setData('description', event.target.value)
                                    }
                                />
                            </AdminFormField>

                            <div className="grid grid-cols-1 gap-4 sm:grid-cols-2">
                                <AdminFormField
                                    label="Grup menu"
                                    htmlFor="menu-group"
                                    error={form.errors.menu_group}
                                >
                                    <Input
                                        id="menu-group"
                                        value={form.data.menu_group}
                                        maxLength={50}
                                        disabled={readOnly}
                                        placeholder="Contoh: Kategori utama"
                                        onChange={(event) =>
                                            form.setData('menu_group', event.target.value)
                                        }
                                    />
                                </AdminFormField>

                                <div className="flex flex-col justify-end gap-1.5">
                                    <Label htmlFor="show-in-menu">Tampilkan di menu</Label>
                                    <div className="flex h-9 items-center gap-2">
                                        <Checkbox
                                            id="show-in-menu"
                                            checked={form.data.show_in_menu}
                                            disabled={readOnly}
                                            onCheckedChange={(checked) =>
                                                form.setData('show_in_menu', checked === true)
                                            }
                                        />
                                        <Label htmlFor="show-in-menu" className="text-sm font-normal">
                                            Sertakan kategori ini dalam menu
                                        </Label>
                                    </div>
                                    {form.errors.show_in_menu && (
                                        <p className="text-xs text-destructive">
                                            {form.errors.show_in_menu}
                                        </p>
                                    )}
                                </div>
                            </div>
                        </CardContent>
                    </Card>

                    <div className="flex flex-col gap-2 sm:flex-row sm:justify-end">
                        <Button asChild type="button" variant="outline">
                            <Link href={adminRoutes.categories}>Batal</Link>
                        </Button>
                        {!readOnly && (
                            <Button type="submit" disabled={form.processing}>
                                {category ? 'Simpan perubahan' : 'Simpan kategori'}
                            </Button>
                        )}
                    </div>
                </form>
            </div>
        </>
    );
}

AdminCategoryForm.layout = (props: Props) => ({
    breadcrumbs: [
        { title: 'Kategori', href: adminRoutes.categories },
        {
            title: props.category ? 'Sunting kategori' : 'Buat kategori',
            href: props.category
                ? adminRoutes.categoryEdit(props.category.id)
                : adminRoutes.categoryCreate,
        },
    ],
});
