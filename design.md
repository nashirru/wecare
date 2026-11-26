Wecare Jatim: Panduan Desain
1. Prinsip
Publik: portal berita yang tegas, mudah dipindai, cepat dibuka di HP.
Admin: bersih, modern, tenang. Fokus ke pekerjaan redaksi.
Mobile-first, mulai dari lebar 360px.
2. Sumber kebenaran

reference/preview.html sudah disetujui owner. Ambil warna, font, ukuran, jarak, radius, dan bayangan dari file itu, lalu jadikan token CSS. Jangan mengarang palet baru. Satu-satunya revisi: hero bisa digeser. Jika dokumen ini berbeda dengan preview untuk tampilan publik, ikuti preview.

3. Token

Definisikan sebagai CSS variable, dipakai publik dan admin, untuk mode terang dan gelap:

--background, --foreground, --card, --card-foreground, --primary, --primary-foreground, --muted, --muted-foreground, --accent, --border, --ring, --destructive, --radius

--primary = warna utama pada preview/logo.
Kontras teks minimal 4.5:1.
Skala jarak kelipatan 4px.
4. Publik
Container maksimal sekitar 1200px, gutter 16px di mobile.
Desktop: konten + sidebar sticky (sekitar 2:1). Mobile: satu kolom.
Judul artikel dipotong 2 sampai 3 baris di card. Isi artikel 16-18px, line-height 1.7, lebar baca maksimal 72 karakter.
Rasio gambar tetap (16:9 hero dan detail, 4:3 atau 1:1 thumbnail) agar tidak ada layout shift. Sediakan placeholder jika gambar kosong.
Navbar sticky, mobile memakai drawer dengan accordion.
Hero slider
Tinggi: rasio 4:3 di mobile, 16:9 atau mengikuti preview di desktop.
Gradient gelap di bawah gambar agar judul terbaca. Tampilkan kategori, judul, waktu.
Mobile: geser dengan jari, slide berikutnya sedikit mengintip jika cocok dengan preview.
Desktop: drag mouse, kursor grab, tombol panah.
Dot indikator dengan area sentuh minimal 44px. Transisi halus.
Headline pendamping di preview tetap dipertahankan bila ada.
5. Admin (shadcn/ui)
Gaya
Basis netral, --primary hanya untuk aksi utama dan item aktif.
Card dengan border tipis, bayangan minim, radius konsisten.
Satu font sans, angka tabular untuk statistik.
Ikon lucide. Mode terang, gelap, dan sistem.
Layout
Desktop: sidebar yang bisa diciutkan + topbar (breadcrumb, cari, tombol "Tulis Artikel", menu profil).
Mobile: sidebar menjadi Sheet, ditambah bottom bar: Ringkasan, Artikel, Tulis, Media, Menu.
Grup menu: Konten (Artikel, Headline, Kategori, Tag, Halaman, Media), Monetisasi (Iklan), Sistem (User, Pengaturan, Redirect, Log). Menu mengikuti role.
Komponen

Sidebar, Card, Table, Badge, Button, Input, Select, Combobox, Tabs, Sheet, Drawer, Dialog, AlertDialog, DropdownMenu, Calendar, Popover, Skeleton, Sonner (toast), Pagination, Tooltip.

Halaman
Ringkasan: 4 kartu statistik (2 kolom di mobile), grafik views, antrean review, artikel terpopuler.
Daftar artikel: tabel di desktop, daftar card di mobile (tanpa scroll horizontal). Filter di Sheet pada mobile.
Editor: desktop 2 kolom (isi + panel terbit/kategori/gambar/SEO). Mobile satu kolom, panel di Drawer, tombol Simpan dan Terbitkan menempel di bawah. Toolbar editor bisa digeser. Tampilkan status autosave.
Headline: daftar urut dengan gagang drag dan tombol naik/turun.
Media: grid, upload drag and drop atau dari kamera/galeri, wajib isi alt.
Status badge

Draft (abu), Review (kuning), Terjadwal (biru), Terbit (hijau). Selalu disertai teks.

6. Interaksi dan aksesibilitas
Setiap tampilan data punya keadaan loading (skeleton), kosong (dengan tombol aksi), dan error.
Aksi hapus selalu pakai AlertDialog.
Pesan validasi dekat field, bahasa Indonesia yang jelas.
Target sentuh minimal 44px, input 16px di mobile.
Fokus keyboard terlihat, semua gambar punya alt, hormati prefers-reduced-motion.
7. Hindari
Gradient dan efek glass berlebihan di admin
Terlalu banyak warna aksen
Animasi yang memperlambat kerja
Tabel yang memaksa scroll horizontal di HP