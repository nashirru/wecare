<?php

namespace Database\Seeders;

use App\Models\Page;
use Illuminate\Database\Seeder;

class PageSeeder extends Seeder
{
    public function run(): void
    {
        $pages = [
            [
                'title' => 'Redaksi',
                'slug' => 'susunan-redaksi',
                'body' => '<h2>Susunan Redaksi Wecare Jatim</h2><p>Wecare Jatim hadir sebagai portal berita independen dengan semangat <em>Inspirasi Jawa Timur</em>. Redaksi kami berkomitmen menyajikan informasi yang akurat, berimbang, dan terverifikasi sesuai Kode Etik Jurnalistik.</p><p><strong>Alamat Redaksi:</strong> Kompleks Grand Smith, RT.01/RW.02, Blandungan, Mertajasah, Kec. Bangkalan, Kabupaten Bangkalan, Jawa Timur 69119.</p><p><strong>Kontak Redaksi:</strong> wecare.jatim@gmail.com | WhatsApp: 0877-7041-7721.</p>',
            ],
            [
                'title' => 'Tentang Kami',
                'slug' => 'tentang-kami',
                'body' => '<h2>Tentang Wecare Jatim</h2><p>Wecare Jatim adalah media siber regional yang fokus mengangkat berita pembangunan daerah, pemerintahan, pariwisata, pendidikan, budaya, serta dinamika masyarakat Jawa Timur dan Madura.</p><p>Kami percaya jurnalisme lokal yang sehat mampu menjadi jembatan informasi antara warga, pelaku UMKM, dan pemangku kepentingan di daerah.</p>',
            ],
            [
                'title' => 'Pedoman Media Siber',
                'slug' => 'pedoman-media-siber',
                'body' => '<h2>Pedoman Pemberitaan Media Siber</h2><p>Seluruh kegiatan jurnalistik Wecare Jatim berpedoman pada Undang-Undang Nomor 40 Tahun 1999 tentang Pers, Kode Etik Jurnalistik, serta Pedoman Pemberitaan Media Siber yang ditetapkan oleh Dewan Pers.</p><p>Setiap berita yang memerlukan klarifikasi atau hak jawab dapat disampaikan melalui email resmi redaksi dengan menyertakan identitas dan tautan berita terkait.</p>',
            ],
            [
                'title' => 'Kebijakan Privasi',
                'slug' => 'kebijakan-privasi',
                'body' => '<h2>Kebijakan Privasi</h2><p>Wecare Jatim menghormati privasi pengunjung. Kami hanya menyimpan data teknis minimum yang diperlukan untuk keandalan layanan, keamanan sistem, serta statistik pembacaan agregat tanpa melacak identitas pribadi pengunjung.</p>',
            ],
            [
                'title' => 'Disclaimer',
                'slug' => 'disclaimer',
                'body' => '<h2>Disclaimer</h2><p>Seluruh materi berita, artikel opini, foto, dan informasi di Wecare Jatim disajikan untuk tujuan informasi publik. Pendapat yang disampaikan dalam rubrik Opini sepenuhnya merupakan tanggung jawab penulis dan tidak selalu mencerminkan sikap redaksi.</p>',
            ],
        ];

        foreach ($pages as $page) {
            Page::query()->updateOrCreate(
                ['slug' => $page['slug']],
                [
                    'title' => $page['title'],
                    'body' => $page['body'],
                    'is_published' => true,
                ],
            );
        }
    }
}
