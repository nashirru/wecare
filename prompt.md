Wecare Jatim: Rencana Kerja untuk Agent
1. Peran dan tujuan

Kamu adalah fullstack engineer senior. Bangun ulang portal berita Wecare Jatim (tagline "Inspirasi Jawa Timur", domain wecarejatim.com) dari WordPress ke Laravel. Website lama berulang kali disusupi konten judi online, jadi keamanan adalah syarat utama.

Acuan:

reference/preview.html: tampilan publik yang sudah disetujui owner. Ini sumber kebenaran visual.
desain.md: aturan desain.
Revisi owner: hero harus bisa digeser. Tidak ada revisi lain. Jangan mengubah desain di luar itu.

Jika reference/preview.html tidak ada, berhenti dan minta file tersebut.

2. Aturan kerja
Kerjakan per fase, berurutan. Di akhir fase jalankan test, laporkan hasilnya, lalu tunggu persetujuan.
Cek dokumentasi resmi dan versi stabil terbaru sebelum memasang package.
Jangan menambah package atau fitur di luar dokumen ini tanpa bertanya.
Jangan menyalin kode, plugin, atau tema dari WordPress lama.
Dilarang menaruh kredensial di repo. Gunakan .env.
Seluruh teks UI berbahasa Indonesia. Zona waktu Asia/Jakarta, locale id.
Commit kecil dengan pesan yang jelas.
3. Stack
Laravel versi stabil terbaru, dimulai dari React starter kit resmi (Inertia, React, TypeScript, Tailwind v4, shadcn/ui, autentikasi Fortify)
Publik: Blade + Tailwind + Alpine.js (render di server demi SEO), entry Vite terpisah dari admin
Admin: Inertia + React + shadcn/ui di prefix /redaksi
MySQL/MariaDB
Hero slider: Embla Carousel
Editor artikel: Tiptap
Sanitasi HTML di server: HTML Purifier atau Symfony HTML Sanitizer
Test: Pest
4. Data
Tabel	Kolom utama
users	name, slug, email, password, role (admin/redaktur/penulis), avatar, is_active
categories	parent_id, name, slug, description, order, show_in_menu
tags	name, slug
posts	author_id, category_id, title, slug (unik), excerpt, body, featured_media_id, image_caption, status (draft/review/scheduled/published), is_headline, headline_order, published_at, seo_title, seo_description, views, legacy_wp_id, soft delete
post_tag	post_id, tag_id
media	path, alt, mime, size, width, height, uploaded_by
pages	title, slug, body, is_published
ads	slot, media_id, url, is_active, starts_at, ends_at
settings	key, value
redirects	from_path, to_path (nullable), code (301/410)
activity_logs	user_id, action, subject, ip, created_at

Beri index pada slug, status + published_at, category_id, dan is_headline.

Kategori awal: Berita (Internasional, Nasional), Pemerintahan, Politik, Hukum & Kriminal, Kesehatan, Kriminal, Madura (Bangkalan, Pamekasan, Sampang, Sumenep), Pariwisata, Pendidikan, Peristiwa, Kuliner, Olahraga, Opini, Teknologi, Otomotif. Menu "Lainnya" memuat Kuliner, Olahraga, Opini.

5. Hak akses
Aksi	Admin	Redaktur	Penulis
Tulis dan edit artikel sendiri (draft/review)	ya	ya	ya
Edit artikel orang lain, terbitkan, jadwalkan, atur headline	ya	ya	tidak
Hapus artikel	ya	ya	hanya draft sendiri
Kategori, tag, halaman, iklan	ya	ya	tidak
User, pengaturan, redirect, log	ya	tidak	tidak

Terapkan dengan Policy di server, bukan hanya menyembunyikan tombol.

6. Halaman publik
/: ticker Terkini, header, navbar, hero slider, Berita Terbaru + Muat Lebih Banyak, Terpopuler, section Madura/Pemerintahan/Pariwisata, footer
/{slug}/: detail artikel (breadcrumb, penulis, tanggal, gambar + caption, isi, tag, share, berita terkait)
/{kategori}/, /{kategori}/{subkategori}/, /tag/{slug}/, /penulis/{slug}/
/cari?q=
Halaman statis: Redaksi, Tentang Kami, Pedoman Media Siber, Kebijakan Privasi, Disclaimer
/sitemap.xml, sitemap berita, /feed, robots.txt, halaman 404 dan 410

Hanya artikel published dengan published_at <= now() yang boleh tampil. Cegah slug artikel, kategori, dan halaman saling bentrok.

Hero slider
Isi: artikel is_headline, urut headline_order, maksimal 5. Jika kosong, pakai 5 artikel terbaru.
Bisa digeser dengan jari (mobile) dan drag mouse (desktop), ada tombol panah, dot, dan navigasi keyboard.
Autoplay 5 detik, berhenti saat hover, fokus, atau disentuh. Nonaktif jika prefers-reduced-motion.
Geser tidak boleh memicu klik artikel. Scroll vertikal halaman tetap lancar.
Gambar slide pertama dimuat prioritas, sisanya lazy. Tidak boleh ada layout shift.
7. Dashboard admin (/redaksi)
Ringkasan: jumlah artikel per status, views 7 dan 30 hari, artikel terpopuler, antrean review, jadwal terbit
Artikel: daftar dengan cari, filter, pagination server, aksi massal; editor Tiptap dengan autosave draft, gambar utama, kategori, tag, SEO, preview, jadwal
Headline: pilih dan urutkan slide hero (drag, plus tombol naik/turun)
Kategori, Tag, Halaman, Media, Iklan
User (admin), Pengaturan (logo, kontak, sosial media, meta default, ID analytics), Redirect, Log aktivitas
Profil: ganti password dan 2FA

Views dihitung tanpa menulis ke database di setiap request (tampung di cache, flush terjadwal), abaikan bot.

8. Keamanan (wajib)
Registrasi publik dimatikan. User dibuat oleh admin. Admin pertama lewat artisan command.
2FA wajib untuk admin dan redaktur. Rate limit login. Password minimal 12 karakter.
Semua input lewat Form Request. Semua aksi lewat Policy. Tidak ada raw query dengan input user.
Isi artikel disanitasi di server dengan allowlist. Buang script, event handler, style tersembunyi. iframe hanya dari YouTube.
Link eksternal diberi rel="noopener nofollow".
Upload hanya jpg, png, webp, maksimal 5 MB. Validasi MIME, encode ulang gambar, nama file acak. Folder upload tidak boleh mengeksekusi PHP.
Security headers + CSP. HTTPS dipaksa. Cookie secure, httpOnly, sameSite.
Catat login, terbit, ubah, hapus, dan perubahan user di activity log.
Deteksi kata kunci judi (daftar bisa diedit admin) saat simpan: tahan terbit dan beri peringatan ke admin.
Produksi: APP_DEBUG=false, document root ke public/, user database dengan hak minimum.
Backup harian database dan upload ke lokasi di luar server, uji restore.
composer audit dan npm audit bersih sebelum deploy.
9. SEO dan performa
Meta title/description, canonical, Open Graph, Twitter card, schema NewsArticle dan BreadcrumbList
Cache homepage dan daftar kategori, dibersihkan saat ada perubahan artikel
Gambar WebP beberapa ukuran, lazy load, eager loading untuk mencegah N+1
Target Lighthouse mobile: Performance 85+, SEO 95+, Accessibility 90+
10. Migrasi dari WordPress
Artisan command wp:import dari dump database yang dimuat ke database terpisah, punya --dry-run, aman dijalankan ulang (pakai legacy_wp_id).
Impor hanya post terbit, kategori, tag, halaman yang disetujui, penulis (tanpa password), dan gambar yang lolos validasi.
Karantina post yang mengandung kata kunci judi (contoh: slot, gacor, 1xbet, 1win, casino, togel), link asing mencurigakan, script, atau elemen tersembunyi. Hasilkan laporan CSV untuk dicek manusia. Kata seperti "slot" bisa muncul di berita sah.
Bersihkan shortcode dan sanitasi seluruh isi.
Pertahankan slug dan URL lama. URL yang berubah diberi 301. URL spam diberi 410.
Jangan menyalin file PHP apa pun dari wp-content.
11. Fase
[ ] 0. Audit: baca acuan, tulis ringkasan rencana dan hal yang perlu ditanyakan
[ ] 1. Fondasi: instal, konfigurasi, migration, model, factory, seeder, role, policy
[ ] 2. Publik: konversi preview.html ke Blade, hero slider, semua halaman
[ ] 3. Admin: seluruh modul bagian 7
[ ] 4. SEO, cache, performa
[ ] 5. Keamanan: seluruh checklist bagian 8
[ ] 6. Migrasi: dry run, review laporan, impor
[ ] 7. QA dan deploy: test, cek di lebar 360/768/1280, dokumentasi deploy, backup, panduan redaksi
12. Definisi selesai
Test lulus untuk: hak akses tiap role, artikel draft/terjadwal tidak bocor, sanitasi HTML, validasi upload, redirect 301/410, penjadwalan terbit
Tampilan publik sesuai preview.html dan hero bisa digeser di HP asli
Admin nyaman dipakai di layar 360px
Tidak ada error di console dan log
README berisi cara instal, cron, queue, deploy, backup, dan restore