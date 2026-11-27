<?php

namespace App\Console\Commands;

use App\Services\WordPressImportService;
use Illuminate\Console\Command;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\File;
use Throwable;

class ImportWordPressCommand extends Command
{
    protected $signature = 'wp:import
        {--dry-run : Hitung dan laporkan tanpa menyimpan perubahan}
        {--report= : Path file CSV laporan karantina (default storage/app/import/wp-quarantine-<tanggal>.csv)}
        {--pages= : Daftar slug halaman yang disetujui, dipisah koma}
        {--force : Lewati konfirmasi saat menjalankan impor sungguhan}';

    protected $description = 'Mengimpor artikel, kategori, tag, penulis, dan halaman dari dump WordPress lama';

    public function handle(WordPressImportService $importer): int
    {
        $dryRun = (bool) $this->option('dry-run');

        if (! $this->connectionReady()) {
            $this->error('Koneksi database WordPress tidak tersedia. Periksa WP_DB_* di .env.');

            return self::FAILURE;
        }

        if (! $dryRun && ! $this->option('force') && ! $this->confirm('Impor akan menulis ke database. Lanjutkan?')) {
            $this->warn('Impor dibatalkan.');

            return self::SUCCESS;
        }

        $pages = $this->option('pages');
        $approvedPages = is_string($pages) && trim($pages) !== ''
            ? array_values(array_filter(array_map('trim', explode(',', $pages))))
            : [];

        try {
            $result = $importer->import($dryRun, $approvedPages);
        } catch (Throwable $exception) {
            report($exception);

            $this->error('Impor gagal: '.$exception->getMessage());

            return self::FAILURE;
        }

        $this->renderSummary($result);
        $this->writeReport($result);

        if ($dryRun) {
            $this->newLine();
            $this->info('Mode uji coba: tidak ada perubahan yang disimpan.');
        }

        return self::SUCCESS;
    }

    private function connectionReady(): bool
    {
        try {
            DB::connection('wordpress')->getPdo();

            return true;
        } catch (Throwable) {
            return false;
        }
    }

    /**
     * @param  array<string, mixed>  $result
     */
    private function renderSummary(array $result): void
    {
        $this->table(['Bagian', 'Jumlah'], [
            ['Kategori dibuat', $result['categories']],
            ['Tag dibuat', $result['tags']],
            ['Penulis dibuat', $result['authors']],
            ['Artikel diimpor', $result['posts_imported']],
            ['Artikel dilewati (sudah ada)', $result['posts_skipped']],
            ['Halaman diimpor', $result['pages']],
            ['Media ditautkan', $result['media']],
            ['Redirect dibuat', $result['redirects']],
            ['Artikel dikarantina', is_array($result['quarantined']) ? count($result['quarantined']) : 0],
        ]);
    }

    /**
     * @param  array<string, mixed>  $result
     */
    private function writeReport(array $result): void
    {
        $quarantined = is_array($result['quarantined']) ? $result['quarantined'] : [];

        if ($quarantined === []) {
            return;
        }

        $path = $this->option('report');

        if (! is_string($path) || trim($path) === '') {
            $path = storage_path('app/import/wp-quarantine-'.now()->format('Ymd-His').'.csv');
        }

        File::ensureDirectoryExists(dirname($path));

        $handle = fopen($path, 'wb');

        if ($handle === false) {
            $this->warn('Tidak dapat menulis laporan karantina ke '.$path);

            return;
        }

        fputcsv($handle, ['tipe', 'wp_id', 'judul', 'slug', 'alasan']);

        foreach ($quarantined as $row) {
            /** @var array{type?: string, wp_id?: int, title?: string, slug?: string, reasons?: list<string>} $row */
            fputcsv($handle, [
                $row['type'] ?? '',
                $row['wp_id'] ?? '',
                $row['title'] ?? '',
                $row['slug'] ?? '',
                implode(' | ', $row['reasons'] ?? []),
            ]);
        }

        fclose($handle);

        $this->newLine();
        $this->warn('Laporan karantina: '.$path);
    }
}
