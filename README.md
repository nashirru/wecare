# Wecare Jatim

Portal berita **Inspirasi Jawa Timur** (`wecarejatim.com`). Aplikasi Laravel 13 dengan dua area:

| Area | Alamat | Teknologi |
|---|---|---|
| Publik | `/` | Blade + Alpine.js + Tailwind 4 (render di server untuk SEO) |
| Redaksi | `/redaksi` | Inertia + React 19 + shadcn/ui |

Artikel ditulis dengan editor Tiptap, diterbitkan langsung atau terjadwal, dan seluruh isi disanitasi di server. Situs lama (WordPress) pernah disusupi konten judi online, jadi keamanan menjadi syarat utama aplikasi ini.

## Kebutuhan server

- PHP 8.3+ dengan ekstensi `gd` (WebP), `pdo_mysql`, `mbstring`, `intl`, `dom`
- MySQL 8 / MariaDB 10.6+
- Node.js 22+ hanya untuk build aset (tidak diperlukan saat runtime)
- Composer 2

## Instalasi lokal

```bash
composer setup          # install dependensi, salin .env, key:generate, migrate, npm install, build
```

Atur koneksi database di `.env`, lalu:

```bash
php artisan migrate --seed
php artisan wecare:create-admin --name="Nama Admin" --email=admin@wecarejatim.com
php artisan storage:link
```

Buat admin pertama **hanya** lewat perintah di atas — registrasi publik memang dimatikan.

Menjalankan saat pengembangan:

```bash
composer dev            # php artisan serve + queue:listen + vite dev sekaligus
```

## Perintah sehari-hari

```bash
composer test           # pint --test + phpstan + pest
composer lint           # perbaiki gaya PHP (Pint)
composer types:check    # phpstan level 7
npm run types:check     # tsc --noEmit
npm run build           # build aset produksi

php artisan test --filter="nama test"        # satu test
vendor/bin/pest tests/Feature/Import          # satu file test
```

## Scheduler (wajib)

Dua pekerjaan bergantung pada scheduler yang benar-benar berjalan:

- `articles:publish-scheduled` — menerbitkan artikel terjadwal, tiap menit.
- `views:flush` — menulis penghitung pembaca dari cache ke database, tiap 5 menit.

Daftarkan satu entri cron ke user web server:

```cron
* * * * * cd /var/www/wecarejatim && php artisan schedule:run >> /dev/null 2>&1
```

Cek dengan `php artisan schedule:list`.

## Queue

Antrean memakai driver `database`. Jalankan worker dengan supervisor agar tetap hidup setelah reboot:

```ini
[program:wecare-queue]
process_name=%(program_name)s_%(process_num)02d
command=php /var/www/wecarejatim/artisan queue:work --sleep=3 --tries=3 --max-time=3600
autostart=true
autorestart=true
user=www-data
numprocs=2
redirect_stderr=true
stdout_logfile=/var/www/wecarejatim/storage/logs/worker.log
stopwaitsecs=3600
```

Setelah deploy, restart worker: `php artisan queue:restart`.

## Deploy produksi

```bash
git pull --ff-only
composer install --no-dev --optimize-autoloader
php artisan migrate --force
npm ci && npm run build
php artisan storage:link            # sekali saja
php artisan optimize                # config + route + view cache
php artisan queue:restart
```

Checklist `.env` produksi:

```dotenv
APP_ENV=production
APP_DEBUG=false
APP_URL=https://wecarejatim.com
LOG_LEVEL=warning

DB_CONNECTION=mariadb
DB_DATABASE=wecare_jatim
DB_USERNAME=wecare_app        # user dengan hak minimum, bukan root
DB_PASSWORD=...

SESSION_SECURE_COOKIE=true
SESSION_DRIVER=database
CACHE_STORE=database
QUEUE_CONNECTION=database
```

Catatan keamanan:

- Document root Apache/Nginx **harus** `public/`, bukan root proyek. `public/.htaccess` sudah memaksa HTTPS, menolak dotfile, dan menambahkan header dasar.
- `storage/app/public/.htaccess` mematikan eksekusi PHP di folder unggahan.
- Admin dan redaktur wajib mengaktifkan 2FA sebelum bisa membuka `/redaksi`; user tanpa 2FA diarahkan ke halaman keamanan profil.
- Jalankan `composer audit` dan `npm audit` sebelum rilis; keduanya harus bersih.

Contoh blok Nginx:

```nginx
server {
    listen 443 ssl http2;
    server_name wecarejatim.com;
    root /var/www/wecarejatim/public;

    index index.php;
    charset utf-8;

    location / {
        try_files $uri $uri/ /index.php?$query_string;
    }

    location ~ \.php$ {
        fastcgi_pass unix:/run/php/php8.3-fpm.sock;
        fastcgi_param SCRIPT_FILENAME $realpath_root$fastcgi_script_name;
        include fastcgi_params;
    }

    location ~ /\.(?!well-known).* { deny all; }
}
```

## Backup dan restore

Backup harian database ke lokasi di luar server (wajib, dan uji restore secara berkala):

```bash
#!/usr/bin/env bash
set -euo pipefail
STAMP=$(date +%Y%m%d-%H%M)
DEST=/var/backups/wecare
mkdir -p "$DEST"

mysqldump --single-transaction --quick --routines wecare_jatim \
  | gzip > "$DEST/wecare-$STAMP.sql.gz"

tar -czf "$DEST/wecare-uploads-$STAMP.tar.gz" -C /var/www/wecarejatim/storage/app/public uploads
find "$DEST" -type f -mtime +14 -delete
```

Restore:

```bash
gunzip -c /var/backups/wecare/wecare-20260101-0200.sql.gz | mysql wecare_jatim
tar -xzf /var/backups/wecare/wecare-uploads-20260101-0200.tar.gz -C /var/www/wecarejatim/storage/app/public
php artisan optimize:clear
```

## Migrasi dari WordPress

Isi `WP_DB_*` di `.env` dengan koneksi **baca-saja** ke dump WordPress lama, lalu:

```bash
php artisan wp:import --dry-run                          # hitung & lihat ringkasan
php artisan wp:import --dry-run --report=hasil.csv       # laporan karantina
php artisan wp:import --pages=tentang-kami,redaksi       # impor sungguhan
```

Yang perlu diketahui:

- Hanya post berstatus `publish` yang diimpor; draft dan trash dilewati.
- Perintah aman diulang — artikel dikenali lewat `legacy_wp_id`.
- Slug lama dipertahankan. Bila bentrok, artikel mendapat slug baru dan URL lama diberi **301**.
- Artikel berbau judi, bertag `script`, berelemen tersembunyi, memuat iframe asing, atau bertautan penyingkat **dikarantina**; URL lama diberi **410** dan barisnya masuk laporan CSV untuk diperiksa manusia. Kata seperti "slot" bisa muncul di berita sah, jadi laporan wajib dibaca sebelum dihapus permanen.
- Shortcode dibersihkan dan seluruh isi disanitasi ulang sebelum masuk database.
- Penulis impor dibuat tanpa password (tidak bisa login) dan harus diberi akses oleh admin.
- Tidak ada file PHP dari `wp-content` yang disalin.

## Panduan singkat redaksi

1. Masuk ke `/redaksi` dan aktifkan 2FA pada kunjungan pertama.
2. **Artikel → Tulis Artikel**: isi judul, isi, kategori, gambar utama, dan keterangan gambar.
3. Simpan sebagai **Draft**, ajukan **Review**, atau **Terbitkan** sesuai peran:
   - Penulis: hanya artikel sendiri, tidak bisa menerbitkan atau mengatur headline.
   - Redaktur: seluruh konten, headline, dan iklan.
   - Admin: semua, termasuk pengguna, pengaturan, redirect, dan log.
4. **Headline** mengatur maksimal 5 slide hero dan urutannya.
5. Gambar wajib diberi keterangan (alt) dan maksimal 5 MB (JPG/PNG/WebP, otomatis dikonversi ke WebP dengan beberapa ukuran).
6. Artikel yang terdeteksi memuat kata kunci judi akan **ditahan sebagai draft** dan dicatat di log aktivitas.

## Struktur penting

```
app/Http/Controllers/Public   # controller Blade publik
app/Http/Controllers/Admin    # controller Inertia /redaksi
app/Policies                  # hak akses per peran (server-side)
app/Services                  # sanitasi, upload, slug, SEO, cache, impor
resources/views/public        # Blade portal
resources/js/pages/admin      # halaman React admin
routes/web.php, routes/admin.php
```

Detail arsitektur ada di `CLAUDE.md`; aturan desain di `design.md`; rencana kerja per fase di `prompt.md`.
