import { Head, Link, useForm } from '@inertiajs/react';
import { ArrowLeft } from 'lucide-react';
import { type FormEvent, type ReactNode } from 'react';
import { Button } from '@/components/ui/button';
import { Card, CardContent, CardDescription, CardHeader, CardTitle } from '@/components/ui/card';
import { Input } from '@/components/ui/input';
import { Label } from '@/components/ui/label';
import {
    Select,
    SelectContent,
    SelectItem,
    SelectTrigger,
    SelectValue,
} from '@/components/ui/select';
import { adminRoutes } from '@/lib/admin-routes';

type Redirect = {
    id: number;
    from_path: string;
    to_path: string | null;
    code: number;
};

type Props = {
    redirect: Redirect | null;
};

type FormState = {
    from_path: string;
    to_path: string;
    code: string;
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

export default function AdminRedirectForm({ redirect }: Props) {
    const form = useForm<FormState>({
        from_path: redirect?.from_path ?? '',
        to_path: redirect?.to_path ?? '',
        code: redirect != null ? String(redirect.code) : '301',
    });

    const submit = (event: FormEvent<HTMLFormElement>) => {
        event.preventDefault();

        form.transform(() => ({
            ...form.data,
            code: Number(form.data.code),
            to_path: form.data.to_path.trim() === '' ? null : form.data.to_path.trim(),
        }));

        const options = { preserveScroll: true };

        if (redirect) {
            form.put(`${adminRoutes.redirects}/${redirect.id}`, options);
        } else {
            form.post(adminRoutes.redirects, options);
        }
    };

    return (
        <>
            <Head title={redirect ? 'Sunting redirect' : 'Tambah redirect'} />

            <div className="space-y-4 p-4 pb-24 lg:pb-4">
                <AdminPageHeader
                    title={redirect ? 'Sunting redirect' : 'Tambah redirect'}
                    description={
                        redirect
                            ? 'Perbarui path asal, tujuan, dan kode pengalihan.'
                            : 'Buat pengalihan baru untuk alamat lama situs.'
                    }
                    action={
                        <Button asChild variant="outline" size="sm" className="w-full sm:w-auto">
                            <Link href={adminRoutes.redirects}>
                                <ArrowLeft />
                                Kembali ke daftar
                            </Link>
                        </Button>
                    }
                />

                <form onSubmit={submit} className="space-y-4">
                    <Card>
                        <CardHeader className="p-4 pb-0">
                            <CardTitle className="text-base">Detail redirect</CardTitle>
                            <CardDescription>
                                Gunakan path yang diawali tanda garis miring, misalnya /artikel-lama.
                            </CardDescription>
                        </CardHeader>
                        <CardContent className="space-y-4 p-4 pt-2">
                            <div className="grid grid-cols-1 gap-4 sm:grid-cols-2">
                                <AdminFormField
                                    label="Path asal"
                                    htmlFor="from-path"
                                    required
                                    hint="Alamat lama yang akan dialihkan."
                                    error={form.errors.from_path}
                                >
                                    <Input
                                        id="from-path"
                                        value={form.data.from_path}
                                        maxLength={255}
                                        placeholder="/artikel-lama"
                                        onChange={(event) =>
                                            form.setData('from_path', event.target.value)
                                        }
                                    />
                                </AdminFormField>

                                <AdminFormField
                                    label="Kode redirect"
                                    htmlFor="redirect-code"
                                    required
                                    error={form.errors.code}
                                >
                                    <Select
                                        value={form.data.code}
                                        onValueChange={(value) => {
                                            form.setData('code', value);
                                            if (value === '410') {
                                                form.setData('to_path', '');
                                            }
                                        }}
                                    >
                                        <SelectTrigger id="redirect-code" className="w-full">
                                            <SelectValue placeholder="Pilih kode" />
                                        </SelectTrigger>
                                        <SelectContent>
                                            <SelectItem value="301">301 · Permanen</SelectItem>
                                            <SelectItem value="410">410 · Nonaktif</SelectItem>
                                        </SelectContent>
                                    </Select>
                                </AdminFormField>
                            </div>

                            <AdminFormField
                                label="Path tujuan"
                                htmlFor="to-path"
                                hint="Wajib untuk kode 301. Redirect 410 tidak memiliki path tujuan, jadi kosongkan kolom ini."
                                error={form.errors.to_path}
                            >
                                <Input
                                    id="to-path"
                                    value={form.data.to_path}
                                    maxLength={255}
                                    placeholder="/artikel-baru"
                                    disabled={form.data.code === '410'}
                                    onChange={(event) =>
                                        form.setData('to_path', event.target.value)
                                    }
                                />
                            </AdminFormField>
                        </CardContent>
                    </Card>

                    <div className="flex flex-col gap-2 sm:flex-row sm:justify-end">
                        <Button asChild type="button" variant="outline">
                            <Link href={adminRoutes.redirects}>Batal</Link>
                        </Button>
                        <Button type="submit" disabled={form.processing}>
                            {redirect ? 'Simpan perubahan' : 'Simpan redirect'}
                        </Button>
                    </div>
                </form>
            </div>
        </>
    );
}

AdminRedirectForm.layout = (props: Props) => ({
    breadcrumbs: [
        { title: 'Ringkasan', href: adminRoutes.dashboard },
        { title: 'Redirect', href: adminRoutes.redirects },
        {
            title: props.redirect ? 'Sunting redirect' : 'Tambah redirect',
            href: props.redirect
                ? adminRoutes.redirectEdit(props.redirect.id)
                : adminRoutes.redirectCreate,
        },
    ],
});
