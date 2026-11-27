<?php

namespace Database\Seeders;

use App\Models\Setting;
use Illuminate\Database\Seeder;

class SettingSeeder extends Seeder
{
    public function run(): void
    {
        $defaults = [
            'site_name' => 'Wecare Jatim',
            'site_tagline' => 'Inspirasi Jawa Timur',
            'site_description' => 'Portal berita independen Inspirasi Jawa Timur.',
            'logo_media_id' => null,
            'contact_address' => 'Kompleks Grand Smith, RT.01/RW.02, Blandungan, Mertajasah, Kec. Bangkalan, Kabupaten Bangkalan, Jawa Timur 69119',
            'contact_phone' => '0877-7041-7721',
            'contact_email' => 'wecare.jatim@gmail.com',
            'social_facebook' => 'https://facebook.com/wecarejatim',
            'social_instagram' => 'https://instagram.com/wecarejatim',
            'social_x' => 'https://x.com/wecarejatim',
            'social_youtube' => 'https://youtube.com/@wecarejatim',
            'meta_title' => 'Wecare Jatim — Inspirasi Jawa Timur',
            'meta_description' => 'Wecare Jatim — Portal berita independen Inspirasi Jawa Timur. Menyajikan berita terkini seputar Madura, Jawa Timur, pemerintahan, pariwisata, pendidikan, dan peristiwa.',
            'analytics_id' => '',
            'gambling_keywords' => implode("\n", [
                'slot gacor',
                'judi online',
                'judol',
                'togel',
                'sbobet',
                '1xbet',
                '1win',
                'pragmatic play',
                'maxwin',
                'scatter hitam',
                'rtp live',
                'casino online',
                'bandar togel',
                'situs slot',
                'daftar slot',
                'link alternatif slot',
                'deposit pulsa tanpa potongan',
            ]),
        ];

        foreach ($defaults as $key => $value) {
            Setting::query()->firstOrCreate(
                ['key' => $key],
                ['value' => $value],
            );
        }
    }
}
