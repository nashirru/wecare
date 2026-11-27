import {
    BadgeDollarSign,
    FileText,
    FolderTree,
    Images,
    LayoutGrid,
    Newspaper,
    PenLine,
    ScrollText,
    Settings,
    Star,
    Tag as TagIcon,
    Users,
    Waypoints,
} from 'lucide-react';
import type { LucideIcon } from 'lucide-react';
import { adminRoutes } from '@/lib/admin-routes';

export type NavGroup = {
    label: string;
    items: {
        title: string;
        href: string;
        icon: LucideIcon;
        showTulis?: boolean;
    }[];
};

export type AdminRole = 'admin' | 'redaktur' | 'penulis';

export function adminNavSections(role?: string): NavGroup[] {
    const isEditorial = role === 'admin' || role === 'redaktur';
    const isAdmin = role === 'admin';

    const konten: NavGroup['items'] = [
        {
            title: 'Artikel',
            href: adminRoutes.articles,
            icon: Newspaper,
        },
        {
            title: 'Media',
            href: adminRoutes.media,
            icon: Images,
        },
    ];

    if (isEditorial) {
        konten.splice(2, 0, {
            title: 'Headline',
            href: adminRoutes.headline,
            icon: Star,
        });
        konten.push(
            { title: 'Kategori', href: adminRoutes.categories, icon: FolderTree },
            { title: 'Tag', href: adminRoutes.tags, icon: TagIcon },
            { title: 'Halaman', href: adminRoutes.pages, icon: FileText },
        );
    }

    const sections: NavGroup[] = [
        {
            label: 'Utama',
            items: [
                { title: 'Ringkasan', href: adminRoutes.dashboard, icon: LayoutGrid },
            ],
        },
        { label: 'Konten', items: konten },
    ];

    if (isEditorial) {
        sections.push({
            label: 'Monetisasi',
            items: [
                { title: 'Iklan', href: adminRoutes.ads, icon: BadgeDollarSign },
            ],
        });
    }

    if (isAdmin) {
        sections.push({
            label: 'Sistem',
            items: [
                { title: 'Pengguna', href: adminRoutes.users, icon: Users },
                { title: 'Pengaturan', href: adminRoutes.settings, icon: Settings },
                { title: 'Redirect', href: adminRoutes.redirects, icon: Waypoints },
                { title: 'Log Aktivitas', href: adminRoutes.logs, icon: ScrollText },
            ],
        });
    }

    return sections;
}

export function mobileBottomItems() {
    return [
        { title: 'Ringkasan', href: adminRoutes.dashboard, icon: LayoutGrid },
        { title: 'Artikel', href: adminRoutes.articles, icon: Newspaper },
        { title: 'Tulis', href: adminRoutes.articleCreate, icon: PenLine },
        { title: 'Media', href: adminRoutes.media, icon: Images },
    ];
}
