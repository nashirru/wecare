import { Link, usePage } from '@inertiajs/react';
import { Newspaper, PenLine, Images, LayoutGrid, Menu } from 'lucide-react';
import { Button } from '@/components/ui/button';
import { useSidebar } from '@/components/ui/sidebar';
import { useCurrentUrl } from '@/hooks/use-current-url';
import { adminRoutes } from '@/lib/admin-routes';

const items = [
    { title: 'Ringkasan', href: adminRoutes.dashboard, icon: LayoutGrid },
    { title: 'Artikel', href: adminRoutes.articles, icon: Newspaper },
    { title: 'Tulis', href: adminRoutes.articleCreate, icon: PenLine },
    { title: 'Media', href: adminRoutes.media, icon: Images },
];

export function AdminBottomBar() {
    const { auth } = usePage().props;
    const { isCurrentUrl } = useCurrentUrl();
    const { setOpenMobile } = useSidebar();

    if (!auth.user) {
        return null;
    }

    return (
        <nav
            aria-label="Navigasi cepat redaksi"
            className="fixed inset-x-0 bottom-0 z-40 border-t border-sidebar-border bg-background/95 backdrop-blur supports-[backdrop-filter]:bg-background/80 lg:hidden"
        >
            <ul className="mx-auto flex h-14 max-w-lg items-stretch justify-between px-1">
                {items.map((item) => (
                    <li key={item.title} className="flex-1">
                        <Link
                            href={item.href}
                            className={`flex h-full min-h-11 flex-col items-center justify-center gap-0.5 px-1 text-[11px] font-medium transition ${
                                isCurrentUrl(item.href)
                                    ? 'text-primary'
                                    : 'text-muted-foreground hover:text-foreground'
                            }`}
                        >
                            <item.icon className="h-5 w-5" />
                            <span>{item.title}</span>
                        </Link>
                    </li>
                ))}
                <li className="flex-1">
                    <Button
                        type="button"
                        variant="ghost"
                        onClick={() => setOpenMobile(true)}
                        className="flex h-full w-full flex-col items-center justify-center gap-0.5 rounded-none px-1 text-[11px] font-medium text-muted-foreground"
                    >
                        <Menu className="h-5 w-5" />
                        <span>Menu</span>
                    </Button>
                </li>
            </ul>
        </nav>
    );
}
