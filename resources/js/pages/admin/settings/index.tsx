import { Head, useForm } from '@inertiajs/react';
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
import { Textarea } from '@/components/ui/textarea';
import { adminRoutes } from '@/lib/admin-routes';

type MediaOption = {
    id: number;
    url: string;
    alt: string;
};

type SettingsMap = {
    site_name: string | null;
    site_tagline: string | null;
    site_description: string | null;
    logo_media_id: string | null;
    contact_email: string | null;
    contact_phone: string | null;
    contact_address: string | null;
    social_facebook: string | null;
    social_instagram: string | null;
    social_x: string | null;
    social_youtube: string | null;
    meta_title: string | null;
    meta_description: string | null;
    analytics_id: string | null;
    gambling_keywords: string | null;
};

type Props = {
    settings: SettingsMap;
    media: MediaOption[];
};

type FormState = {
    site_name: string;
    site_tagline: string;
    site_description: string;
    logo_media_id: string;
    contact_email: string;
    contact_phone: string;
    contact_address: string;
    social_facebook: string;
    social_instagram: string;
    social_x: string;
    social_youtube: string;
    meta_title: string;
    meta_description: string;
    analytics_id: string;
    gambling_keywords: string;
};

function AdminPageHeader({
    title,
    description,
}: {
    title: string;
    description?: string;
}) {
    return (
        <div className="min-w-0">
            <h1 className="text-xl font-bold tracking-tight">{title}</h1>
            {description && <p className="mt-1 text-sm text-muted-foreground">{description}</p>}
        </div>
    );
}

function AdminFormField({
    label,
    htmlFor,
    hint,
    error,
    children,
}: {
    label: string;
    htmlFor?: string;
    hint?: string;
    error?: string;
    children: ReactNode;
}) {
    return (
        <div className="min-w-0 space-y-1.5">
            <Label htmlFor={htmlFor}>{label}</Label>
            {children}
            {hint && <p className="text-xs text-muted-foreground">{hint}</p>}
            {error && <p className="text-xs text-destructive">{error}</p>}
        </div>
    );
}

export default function AdminSettingsIndex({ settings, media }: Props) {
    const form = useForm<FormState>({
        site_name: settings.site_name ?? '',
        site_tagline: settings.site_tagline ?? '',
        site_description: settings.site_description ?? '',
        logo_media_id: settings.logo_media_id != null ? String(settings.logo_media_id) : '',
        contact_email: settings.contact_email ?? '',
        contact_phone: settings.contact_phone ?? '',
        contact_address: settings.contact_address ?? '',
        social_facebook: settings.social_facebook ?? '',
        social_instagram: settings.social_instagram ?? '',
        social_x: settings.social_x ?? '',
        social_youtube: settings.social_youtube ?? '',
        meta_title: settings.meta_title ?? '',
        meta_description: settings.meta_description ?? '',
        analytics_id: settings.analytics_id ?? '',
        gambling_keywords: settings.gambling_keywords ?? '',
    });

    const submit = (event: FormEvent<HTMLFormElement>) => {
        event.preventDefault();

        form.transform(() => ({
            ...form.data,
            logo_media_id: form.data.logo_media_id === '' ? null : Number(form.data.logo_media_id),
        }));

        form.put(adminRoutes.settings, { preserveScroll: true });
    };

    return (
        <>
            <Head title="Pengaturan" />

            <div className="space-y-4 p-4 pb-24 lg:pb-4">
                <AdminPageHeader
                    title="Pengaturan situs"
                    description="Atur identitas, kontak, media sosial, dan preferensi keamanan situs."
                />

                <form onSubmit={submit} className="space-y-4">
                    <Card>
                        <CardHeader className="p-4 pb-0">
                            <CardTitle className="text-base">Identitas situs</CardTitle>
                            <CardDescription>
                                Informasi yang tampil pada header dan halaman tentang situs.
                            </CardDescription>
                        </CardHeader>
                        <CardContent className="space-y-4 p-4 pt-2">
                            <div className="grid grid-cols-1 gap-4 sm:grid-cols-2">
                                <AdminFormField
                                    label="Nama situs"
                                    htmlFor="site-name"
                                    error={form.errors.site_name}
                                >
                                    <Input
                                        id="site-name"
                                        value={form.data.site_name}
                                        maxLength={100}
                                        placeholder="Wecare Jatim"
                                        onChange={(event) =>
                                            form.setData('site_name', event.target.value)
                                        }
                                    />
                                </AdminFormField>

                                <AdminFormField
                                    label="Tagline"
                                    htmlFor="site-tagline"
                                    error={form.errors.site_tagline}
                                >
                                    <Input
                                        id="site-tagline"
                                        value={form.data.site_tagline}
                                        maxLength={150}
                                        placeholder="Portal kesehatan Jatim"
                                        onChange={(event) =>
                                            form.setData('site_tagline', event.target.value)
                                        }
                                    />
                                </AdminFormField>
                            </div>

                            <AdminFormField
                                label="Deskripsi situs"
                                htmlFor="site-description"
                                error={form.errors.site_description}
                            >
                                <Textarea
                                    id="site-description"
                                    value={form.data.site_description}
                                    maxLength={320}
                                    rows={3}
                                    placeholder="Deskripsi singkat Wecare Jatim"
                                    onChange={(event) =>
                                        form.setData('site_description', event.target.value)
                                    }
                                />
                            </AdminFormField>

                            <AdminFormField
                                label="Logo"
                                htmlFor="logo-media-id"
                                hint="Pilih gambar dari pustaka media."
                                error={form.errors.logo_media_id}
                            >
                                <Select
                                    value={form.data.logo_media_id || 'none'}
                                    onValueChange={(value) =>
                                        form.setData('logo_media_id', value === 'none' ? '' : value)
                                    }
                                >
                                    <SelectTrigger id="logo-media-id" className="w-full">
                                        <SelectValue placeholder="Tanpa logo" />
                                    </SelectTrigger>
                                    <SelectContent>
                                        <SelectItem value="none">Tanpa logo</SelectItem>
                                        {media.map((item) => (
                                            <SelectItem key={item.id} value={String(item.id)}>
                                                {item.alt || `Gambar #${item.id}`}
                                            </SelectItem>
                                        ))}
                                    </SelectContent>
                                </Select>
                            </AdminFormField>
                        </CardContent>
                    </Card>

                    <Card>
                        <CardHeader className="p-4 pb-0">
                            <CardTitle className="text-base">Kontak</CardTitle>
                            <CardDescription>
                                Cara pembaca menghubungi tim redaksi Wecare Jatim.
                            </CardDescription>
                        </CardHeader>
                        <CardContent className="space-y-4 p-4 pt-2">
                            <div className="grid grid-cols-1 gap-4 sm:grid-cols-2">
                                <AdminFormField
                                    label="Email kontak"
                                    htmlFor="contact-email"
                                    error={form.errors.contact_email}
                                >
                                    <Input
                                        id="contact-email"
                                        type="email"
                                        inputMode="email"
                                        value={form.data.contact_email}
                                        maxLength={150}
                                        placeholder="redaksi@wecarejatim.id"
                                        onChange={(event) =>
                                            form.setData('contact_email', event.target.value)
                                        }
                                    />
                                </AdminFormField>

                                <AdminFormField
                                    label="Nomor telepon"
                                    htmlFor="contact-phone"
                                    error={form.errors.contact_phone}
                                >
                                    <Input
                                        id="contact-phone"
                                        type="tel"
                                        inputMode="tel"
                                        value={form.data.contact_phone}
                                        maxLength={50}
                                        placeholder="031-0000-0000"
                                        onChange={(event) =>
                                            form.setData('contact_phone', event.target.value)
                                        }
                                    />
                                </AdminFormField>
                            </div>

                            <AdminFormField
                                label="Alamat"
                                htmlFor="contact-address"
                                error={form.errors.contact_address}
                            >
                                <Textarea
                                    id="contact-address"
                                    value={form.data.contact_address}
                                    maxLength={500}
                                    rows={3}
                                    placeholder="Alamat kantor redaksi"
                                    onChange={(event) =>
                                        form.setData('contact_address', event.target.value)
                                    }
                                />
                            </AdminFormField>
                        </CardContent>
                    </Card>

                    <Card>
                        <CardHeader className="p-4 pb-0">
                            <CardTitle className="text-base">Media sosial</CardTitle>
                            <CardDescription>
                                Tautan akun resmi yang ditampilkan di situs. Gunakan alamat lengkap.
                            </CardDescription>
                        </CardHeader>
                        <CardContent className="grid grid-cols-1 gap-4 p-4 pt-2 sm:grid-cols-2">
                            <AdminFormField
                                label="Facebook"
                                htmlFor="social-facebook"
                                error={form.errors.social_facebook}
                            >
                                <Input
                                    id="social-facebook"
                                    type="url"
                                    inputMode="url"
                                    value={form.data.social_facebook}
                                    maxLength={255}
                                    placeholder="https://facebook.com/..."
                                    onChange={(event) =>
                                        form.setData('social_facebook', event.target.value)
                                    }
                                />
                            </AdminFormField>

                            <AdminFormField
                                label="Instagram"
                                htmlFor="social-instagram"
                                error={form.errors.social_instagram}
                            >
                                <Input
                                    id="social-instagram"
                                    type="url"
                                    inputMode="url"
                                    value={form.data.social_instagram}
                                    maxLength={255}
                                    placeholder="https://instagram.com/..."
                                    onChange={(event) =>
                                        form.setData('social_instagram', event.target.value)
                                    }
                                />
                            </AdminFormField>

                            <AdminFormField
                                label="X"
                                htmlFor="social-x"
                                error={form.errors.social_x}
                            >
                                <Input
                                    id="social-x"
                                    type="url"
                                    inputMode="url"
                                    value={form.data.social_x}
                                    maxLength={255}
                                    placeholder="https://x.com/..."
                                    onChange={(event) => form.setData('social_x', event.target.value)}
                                />
                            </AdminFormField>

                            <AdminFormField
                                label="YouTube"
                                htmlFor="social-youtube"
                                error={form.errors.social_youtube}
                            >
                                <Input
                                    id="social-youtube"
                                    type="url"
                                    inputMode="url"
                                    value={form.data.social_youtube}
                                    maxLength={255}
                                    placeholder="https://youtube.com/..."
                                    onChange={(event) =>
                                        form.setData('social_youtube', event.target.value)
                                    }
                                />
                            </AdminFormField>
                        </CardContent>
                    </Card>

                    <Card>
                        <CardHeader className="p-4 pb-0">
                            <CardTitle className="text-base">SEO &amp; analitik</CardTitle>
                            <CardDescription>
                                Metadata halaman depan dan pengenal layanan analitik.
                            </CardDescription>
                        </CardHeader>
                        <CardContent className="space-y-4 p-4 pt-2">
                            <div className="grid grid-cols-1 gap-4 sm:grid-cols-2">
                                <AdminFormField
                                    label="Judul meta"
                                    htmlFor="meta-title"
                                    error={form.errors.meta_title}
                                >
                                    <Input
                                        id="meta-title"
                                        value={form.data.meta_title}
                                        maxLength={255}
                                        placeholder="Wecare Jatim - Portal Kesehatan"
                                        onChange={(event) =>
                                            form.setData('meta_title', event.target.value)
                                        }
                                    />
                                </AdminFormField>

                                <AdminFormField
                                    label="ID analitik"
                                    htmlFor="analytics-id"
                                    error={form.errors.analytics_id}
                                >
                                    <Input
                                        id="analytics-id"
                                        value={form.data.analytics_id}
                                        maxLength={100}
                                        placeholder="G-XXXXXXXXXX"
                                        onChange={(event) =>
                                            form.setData('analytics_id', event.target.value)
                                        }
                                    />
                                </AdminFormField>
                            </div>

                            <AdminFormField
                                label="Deskripsi meta"
                                htmlFor="meta-description"
                                error={form.errors.meta_description}
                            >
                                <Textarea
                                    id="meta-description"
                                    value={form.data.meta_description}
                                    maxLength={320}
                                    rows={3}
                                    placeholder="Ringkasan situs untuk mesin pencari"
                                    onChange={(event) =>
                                        form.setData('meta_description', event.target.value)
                                    }
                                />
                            </AdminFormField>
                        </CardContent>
                    </Card>

                    <Card>
                        <CardHeader className="p-4 pb-0">
                            <CardTitle className="text-base">Keamanan</CardTitle>
                            <CardDescription>
                                Daftar kata kunci yang diblokir pada konten dan komentar.
                            </CardDescription>
                        </CardHeader>
                        <CardContent className="p-4 pt-2">
                            <AdminFormField
                                label="Kata kunci perjudian"
                                htmlFor="gambling-keywords"
                                hint="Satu kata kunci per baris"
                                error={form.errors.gambling_keywords}
                            >
                                <Textarea
                                    id="gambling-keywords"
                                    value={form.data.gambling_keywords}
                                    maxLength={2000}
                                    rows={6}
                                    placeholder={'judi\ntogel\nslot'}
                                    onChange={(event) =>
                                        form.setData('gambling_keywords', event.target.value)
                                    }
                                />
                            </AdminFormField>
                        </CardContent>
                    </Card>

                    <div className="flex flex-col gap-2 sm:flex-row sm:justify-end">
                        <Button type="submit" disabled={form.processing}>
                            Simpan pengaturan
                        </Button>
                    </div>
                </form>
            </div>
        </>
    );
}

AdminSettingsIndex.layout = {
    breadcrumbs: [
        { title: 'Ringkasan', href: adminRoutes.dashboard },
        { title: 'Pengaturan', href: adminRoutes.settings },
    ],
};
