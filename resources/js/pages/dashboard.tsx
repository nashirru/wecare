import { Head, Link } from '@inertiajs/react';
import {
    CalendarClock,
    Eye,
    FilePen,
    FileText,
    Star,
    TrendingUp,
} from 'lucide-react';
import type { ElementType } from 'react';
import { StatusBadge } from '@/components/status-badge';
import { Button } from '@/components/ui/button';
import { Card, CardContent, CardDescription, CardHeader, CardTitle } from '@/components/ui/card';
import { adminRoutes } from '@/lib/admin-routes';

type PostRow = {
    id: number;
    title: string;
    slug: string;
    status: string;
    views: number;
    published_at: string | null;
    updated_at: string | null;
    author: { id: number; name: string } | null;
    category: { id: number; name: string } | null;
    edit_url: string;
    view_url: string | null;
};

type Props = {
    stats: {
        byStatus: {
            draft: number;
            review: number;
            scheduled: number;
            published: number;
        };
        views_7_days: number;
        views_30_days: number;
    };
    viewSeries: { date: string; views: number }[];
    reviewQueue: PostRow[];
    scheduledPosts: PostRow[];
    popularPosts: PostRow[];
};

const formatNumber = (value: number) => new Intl.NumberFormat('id-ID').format(value);

function StatCard({
    title,
    value,
    description,
    icon: Icon,
    accent,
}: {
    title: string;
    value: string | number;
    description?: string;
    icon: ElementType;
    accent?: string;
}) {
    return (
        <Card>
            <CardContent className="flex items-start justify-between gap-3 p-4">
                <div className="min-w-0">
                    <p className="text-xs font-medium uppercase tracking-wide text-muted-foreground">
                        {title}
                    </p>
                    <p className="mt-1 truncate text-2xl font-bold tabular-nums">{value}</p>
                    {description && (
                        <p className="mt-1 text-xs text-muted-foreground">{description}</p>
                    )}
                </div>
                <span
                    className={`flex size-9 shrink-0 items-center justify-center rounded-lg ${
                        accent ?? 'bg-primary/10 text-primary'
                    }`}
                >
                    <Icon className="h-5 w-5" />
                </span>
            </CardContent>
        </Card>
    );
}

function PostList({ posts, emptyLabel }: { posts: PostRow[]; emptyLabel: string }) {
    if (posts.length === 0) {
        return <p className="px-4 py-6 text-center text-sm text-muted-foreground">{emptyLabel}</p>;
    }

    return (
        <ul className="divide-y divide-border">
            {posts.map((post) => (
                <li key={post.id} className="flex items-start justify-between gap-3 px-4 py-3">
                    <div className="min-w-0">
                        <a
                            href={post.view_url ?? post.edit_url}
                            target={post.view_url ? '_blank' : undefined}
                            rel={post.view_url ? 'noopener noreferrer' : undefined}
                            className="line-clamp-2 text-sm font-medium hover:underline"
                        >
                            {post.title}
                        </a>
                        <p className="mt-1 text-xs text-muted-foreground">
                            {post.category?.name ?? 'Tanpa kategori'}
                            {post.author ? ` · ${post.author.name}` : ''}
                        </p>
                    </div>
                    <div className="flex shrink-0 flex-col items-end gap-1">
                        <StatusBadge status={post.status} />
                        {post.status === 'published' && (
                            <span className="inline-flex items-center gap-1 text-xs tabular-nums text-muted-foreground">
                                <Eye className="h-3.5 w-3.5" />
                                {formatNumber(post.views)}
                            </span>
                        )}
                    </div>
                </li>
            ))}
        </ul>
    );
}

function ViewsChart({ series }: { series: { date: string; views: number }[] }) {
    const max = Math.max(1, ...series.map((point) => point.views));
    const total = series.reduce((sum, point) => sum + point.views, 0);

    return (
        <div>
            <div
                className="flex h-40 items-end gap-[3px]"
                role="img"
                aria-label={`Grafik kunjungan 30 hari terakhir, total ${total} kunjungan`}
            >
                {series.map((point) => (
                    <div
                        key={point.date}
                        className="flex-1 rounded-t-sm bg-primary/70 transition-all hover:bg-primary"
                        style={{ height: `${Math.max(3, (point.views / max) * 100)}%` }}
                        title={`${point.date}: ${formatNumber(point.views)} kunjungan`}
                    />
                ))}
            </div>
            <div className="mt-2 flex justify-between text-xs text-muted-foreground">
                <span>{series[0]?.date}</span>
                <span>{series[series.length - 1]?.date}</span>
            </div>
        </div>
    );
}

export default function Dashboard({
    stats,
    viewSeries,
    reviewQueue,
    scheduledPosts,
    popularPosts,
}: Props) {
    const statusCards = [
        {
            title: 'Artikel Terbit',
            value: formatNumber(stats.byStatus.published),
            icon: FileText,
            accent: 'bg-emerald-500/10 text-emerald-600 dark:text-emerald-400',
        },
        {
            title: 'Draft',
            value: formatNumber(stats.byStatus.draft),
            icon: FilePen,
            accent: 'bg-slate-500/10 text-slate-600 dark:text-slate-300',
        },
        {
            title: 'Antrean Review',
            value: formatNumber(stats.byStatus.review),
            icon: Star,
            accent: 'bg-amber-500/10 text-amber-600 dark:text-amber-400',
        },
        {
            title: 'Terjadwal',
            value: formatNumber(stats.byStatus.scheduled),
            icon: CalendarClock,
            accent: 'bg-sky-500/10 text-sky-600 dark:text-sky-400',
        },
    ];

    return (
        <>
            <Head title="Ringkasan" />

            <div className="flex flex-col gap-4 p-4 md:flex-row md:items-center md:justify-between">
                <div>
                    <h1 className="text-xl font-bold">Ringkasan Redaksi</h1>
                    <p className="text-sm text-muted-foreground">
                        Pantau aktivitas terbit dan kunjungan Wecare Jatim.
                    </p>
                </div>
                <Button asChild size="sm">
                    <Link href={adminRoutes.articleCreate}>Tulis Artikel</Link>
                </Button>
            </div>

            <div className="grid grid-cols-2 gap-3 p-4 pt-0 xl:grid-cols-4">
                {statusCards.map((card) => (
                    <StatCard key={card.title} {...card} />
                ))}
            </div>

            <div className="grid gap-4 px-4 pb-4 xl:grid-cols-3">
                <Card className="xl:col-span-2">
                    <CardHeader>
                        <CardTitle className="flex items-center gap-2 text-base">
                            <TrendingUp className="h-4 w-4" />
                            Kunjungan 30 Hari Terakhir
                        </CardTitle>
                        <CardDescription>
                            7 hari:{' '}
                            <span className="font-semibold tabular-nums text-foreground">
                                {formatNumber(stats.views_7_days)}
                            </span>{' '}
                            · 30 hari:{' '}
                            <span className="font-semibold tabular-nums text-foreground">
                                {formatNumber(stats.views_30_days)}
                            </span>
                        </CardDescription>
                    </CardHeader>
                    <CardContent>
                        <ViewsChart series={viewSeries} />
                    </CardContent>
                </Card>

                <Card>
                    <CardHeader>
                        <CardTitle className="text-base">Artikel Terpopuler</CardTitle>
                        <CardDescription>Berdasarkan jumlah kunjungan</CardDescription>
                    </CardHeader>
                    <PostList posts={popularPosts} emptyLabel="Belum ada artikel terbit." />
                </Card>
            </div>

            <div className="grid gap-4 px-4 pb-6 xl:grid-cols-2">
                <Card>
                    <CardHeader className="flex-row items-center justify-between space-y-0">
                        <div>
                            <CardTitle className="text-base">Antrean Review</CardTitle>
                            <CardDescription>Menunggu persetujuan redaktur</CardDescription>
                        </div>
                        <Button asChild variant="outline" size="sm">
                            <Link href={`${adminRoutes.articles}?status=review`}>Lihat semua</Link>
                        </Button>
                    </CardHeader>
                    <PostList posts={reviewQueue} emptyLabel="Tidak ada artikel dalam antrean review." />
                </Card>

                <Card>
                    <CardHeader className="flex-row items-center justify-between space-y-0">
                        <div>
                            <CardTitle className="text-base">Jadwal Terbit</CardTitle>
                            <CardDescription>Sudah dijadwalkan untuk terbit</CardDescription>
                        </div>
                        <Button asChild variant="outline" size="sm">
                            <Link href={`${adminRoutes.articles}?status=scheduled`}>
                                Lihat semua
                            </Link>
                        </Button>
                    </CardHeader>
                    <PostList posts={scheduledPosts} emptyLabel="Belum ada artikel terjadwal." />
                </Card>
            </div>
        </>
    );
}

Dashboard.layout = {
    breadcrumbs: [
        {
            title: 'Ringkasan',
            href: '/redaksi',
        },
    ],
};
