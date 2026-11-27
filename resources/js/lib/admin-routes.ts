/**
 * Helper path untuk area admin /redaksi.
 * Sengaja memakai string literal agar tidak bergantung pada build wayfinder.
 */
export const adminRoutes = {
    dashboard: '/redaksi',

    articles: '/redaksi/artikel',
    articleCreate: '/redaksi/artikel/create',
    articleEdit: (id: number | string) => `/redaksi/artikel/${id}/edit`,
    articleAutosave: (id: number | string) => `/redaksi/artikel/${id}/autosave`,
    articleDestroy: (id: number | string) => `/redaksi/artikel/${id}`,
    articleBulk: '/redaksi/artikel/bulk',

    headline: '/redaksi/headline',
    headlineToggle: '/redaksi/headline/toggle',
    headlineOrder: '/redaksi/headline/order',

    categories: '/redaksi/kategori',
    categoryCreate: '/redaksi/kategori/create',
    categoryEdit: (id: number | string) => `/redaksi/kategori/${id}/edit`,
    categoryDestroy: (id: number | string) => `/redaksi/kategori/${id}`,

    tags: '/redaksi/tag',
    tagCreate: '/redaksi/tag/create',
    tagEdit: (id: number | string) => `/redaksi/tag/${id}/edit`,
    tagDestroy: (id: number | string) => `/redaksi/tag/${id}`,

    pages: '/redaksi/halaman',
    pageCreate: '/redaksi/halaman/create',
    pageEdit: (id: number | string) => `/redaksi/halaman/${id}/edit`,
    pageDestroy: (id: number | string) => `/redaksi/halaman/${id}`,

    media: '/redaksi/media',
    mediaUpdate: (id: number | string) => `/redaksi/media/${id}`,
    mediaDestroy: (id: number | string) => `/redaksi/media/${id}`,

    ads: '/redaksi/iklan',
    adCreate: '/redaksi/iklan/create',
    adEdit: (id: number | string) => `/redaksi/iklan/${id}/edit`,
    adDestroy: (id: number | string) => `/redaksi/iklan/${id}`,

    users: '/redaksi/pengguna',
    userCreate: '/redaksi/pengguna/create',
    userEdit: (id: number | string) => `/redaksi/pengguna/${id}/edit`,
    userDestroy: (id: number | string) => `/redaksi/pengguna/${id}`,

    settings: '/redaksi/pengaturan',

    redirects: '/redaksi/redirect',
    redirectCreate: '/redaksi/redirect/create',
    redirectEdit: (id: number | string) => `/redaksi/redirect/${id}/edit`,
    redirectDestroy: (id: number | string) => `/redaksi/redirect/${id}`,

    logs: '/redaksi/log',

    profile: '/redaksi/settings/profile',
    security: '/redaksi/settings/security',
    appearance: '/redaksi/settings/appearance',
} as const;
