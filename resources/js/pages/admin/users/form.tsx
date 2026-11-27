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
import { adminRoutes } from '@/lib/admin-routes';

type RoleOption = {
    value: string;
    label: string;
};

type User = {
    id: number;
    name: string;
    slug: string;
    email: string;
    role: string;
    avatar: string | null;
    is_active: boolean;
};

type Props = {
    user: User | null;
    roles: RoleOption[];
};

type FormState = {
    name: string;
    email: string;
    role: string;
    password: string;
    password_confirmation: string;
    is_active: boolean;
    avatar: string;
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

export default function AdminUserForm({ user, roles }: Props) {
    const form = useForm<FormState>({
        name: user?.name ?? '',
        email: user?.email ?? '',
        role: user?.role ?? roles[0]?.value ?? 'penulis',
        password: '',
        password_confirmation: '',
        is_active: user?.is_active ?? true,
        avatar: user?.avatar ?? '',
    });

    const generalError = (form.errors as Record<string, string | undefined>).user;

    const submit = (event: FormEvent<HTMLFormElement>) => {
        event.preventDefault();

        form.transform(() => ({
            ...form.data,
            avatar: form.data.avatar.trim() === '' ? null : form.data.avatar.trim(),
            password: form.data.password === '' ? null : form.data.password,
            password_confirmation:
                form.data.password_confirmation === '' ? null : form.data.password_confirmation,
        }));

        const options = { preserveScroll: true };

        if (user) {
            form.put(`${adminRoutes.users}/${user.id}`, options);
        } else {
            form.post(adminRoutes.users, options);
        }
    };

    return (
        <>
            <Head title={user ? 'Sunting pengguna' : 'Tambah pengguna'} />

            <div className="space-y-4 p-4 pb-24 lg:pb-4">
                <AdminPageHeader
                    title={user ? 'Sunting pengguna' : 'Tambah pengguna'}
                    description={
                        user
                            ? 'Perbarui identitas, peran, dan status akun pengguna.'
                            : 'Buat akun baru untuk redaksi Wecare Jatim.'
                    }
                    action={
                        <Button asChild variant="outline" size="sm" className="w-full sm:w-auto">
                            <Link href={adminRoutes.users}>
                                <ArrowLeft />
                                Kembali ke daftar
                            </Link>
                        </Button>
                    }
                />

                <form onSubmit={submit} className="space-y-4">
                    <Card>
                        <CardHeader className="p-4 pb-0">
                            <CardTitle className="text-base">Identitas pengguna</CardTitle>
                            <CardDescription>
                                Nama dan email akan ditampilkan pada artikel yang ditulis pengguna.
                            </CardDescription>
                        </CardHeader>
                        <CardContent className="space-y-4 p-4 pt-2">
                            <div className="grid grid-cols-1 gap-4 sm:grid-cols-2">
                                <AdminFormField
                                    label="Nama lengkap"
                                    htmlFor="user-name"
                                    required
                                    error={form.errors.name}
                                >
                                    <Input
                                        id="user-name"
                                        value={form.data.name}
                                        maxLength={100}
                                        autoComplete="name"
                                        placeholder="Nama pengguna"
                                        onChange={(event) => form.setData('name', event.target.value)}
                                    />
                                </AdminFormField>

                                <AdminFormField
                                    label="Email"
                                    htmlFor="user-email"
                                    required
                                    error={form.errors.email}
                                >
                                    <Input
                                        id="user-email"
                                        type="email"
                                        inputMode="email"
                                        value={form.data.email}
                                        maxLength={255}
                                        autoComplete="email"
                                        placeholder="nama@wecarejatim.id"
                                        onChange={(event) => form.setData('email', event.target.value)}
                                    />
                                </AdminFormField>

                                <AdminFormField
                                    label="Peran"
                                    htmlFor="user-role"
                                    required
                                    error={form.errors.role}
                                >
                                    <Select
                                        value={form.data.role}
                                        onValueChange={(value) => form.setData('role', value)}
                                    >
                                        <SelectTrigger id="user-role" className="w-full">
                                            <SelectValue placeholder="Pilih peran" />
                                        </SelectTrigger>
                                        <SelectContent>
                                            {roles.map((role) => (
                                                <SelectItem key={role.value} value={role.value}>
                                                    {role.label}
                                                </SelectItem>
                                            ))}
                                        </SelectContent>
                                    </Select>
                                </AdminFormField>

                                <AdminFormField
                                    label="Avatar"
                                    htmlFor="user-avatar"
                                    hint="Opsional. Isi URL atau path gambar profil."
                                    error={form.errors.avatar}
                                >
                                    <Input
                                        id="user-avatar"
                                        value={form.data.avatar}
                                        maxLength={255}
                                        placeholder="/storage/avatar.jpg"
                                        onChange={(event) =>
                                            form.setData('avatar', event.target.value)
                                        }
                                    />
                                </AdminFormField>
                            </div>

                            <div className="space-y-1.5">
                                <Label htmlFor="user-is-active">Status akun</Label>
                                <div className="flex h-9 items-center gap-2">
                                    <Checkbox
                                        id="user-is-active"
                                        checked={form.data.is_active}
                                        onCheckedChange={(checked) =>
                                            form.setData('is_active', checked === true)
                                        }
                                    />
                                    <Label htmlFor="user-is-active" className="text-sm font-normal">
                                        Aktifkan akun ini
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

                    <Card>
                        <CardHeader className="p-4 pb-0">
                            <CardTitle className="text-base">Kata sandi</CardTitle>
                            <CardDescription>
                                {user
                                    ? 'Kosongkan jika tidak ingin mengubah kata sandi.'
                                    : 'Kata sandi wajib diisi dengan minimal 12 karakter.'}
                            </CardDescription>
                        </CardHeader>
                        <CardContent className="space-y-4 p-4 pt-2">
                            <div className="grid grid-cols-1 gap-4 sm:grid-cols-2">
                                <AdminFormField
                                    label="Kata sandi"
                                    htmlFor="user-password"
                                    required={!user}
                                    hint={user ? 'Opsional. Minimal 12 karakter.' : 'Minimal 12 karakter.'}
                                    error={form.errors.password}
                                >
                                    <Input
                                        id="user-password"
                                        type="password"
                                        value={form.data.password}
                                        autoComplete="new-password"
                                        placeholder={user ? 'Kosongkan untuk tetap menggunakan kata sandi lama' : 'Minimal 12 karakter'}
                                        onChange={(event) =>
                                            form.setData('password', event.target.value)
                                        }
                                    />
                                </AdminFormField>

                                <AdminFormField
                                    label="Konfirmasi kata sandi"
                                    htmlFor="user-password-confirmation"
                                    required={!user}
                                    hint={user ? 'Isi kembali kata sandi baru bila menggantinya.' : 'Ulangi kata sandi yang sama.'}
                                    error={form.errors.password_confirmation}
                                >
                                    <Input
                                        id="user-password-confirmation"
                                        type="password"
                                        value={form.data.password_confirmation}
                                        autoComplete="new-password"
                                        placeholder="Ulangi kata sandi"
                                        onChange={(event) =>
                                            form.setData('password_confirmation', event.target.value)
                                        }
                                    />
                                </AdminFormField>
                            </div>
                        </CardContent>
                    </Card>

                    {generalError && <p className="text-sm text-destructive">{generalError}</p>}

                    <div className="flex flex-col gap-2 sm:flex-row sm:justify-end">
                        <Button asChild type="button" variant="outline">
                            <Link href={adminRoutes.users}>Batal</Link>
                        </Button>
                        <Button type="submit" disabled={form.processing}>
                            {user ? 'Simpan perubahan' : 'Simpan pengguna'}
                        </Button>
                    </div>
                </form>
            </div>
        </>
    );
}

AdminUserForm.layout = (props: Props) => ({
    breadcrumbs: [
        { title: 'Ringkasan', href: adminRoutes.dashboard },
        { title: 'Pengguna', href: adminRoutes.users },
        {
            title: props.user ? 'Sunting pengguna' : 'Tambah pengguna',
            href: props.user ? adminRoutes.userEdit(props.user.id) : adminRoutes.userCreate,
        },
    ],
});
