<?php

namespace Database\Seeders;

use App\Models\Category;
use Illuminate\Database\Seeder;
use Illuminate\Support\Str;

class CategorySeeder extends Seeder
{
    public function run(): void
    {
        $order = 1;

        $createCategory = function (
            string $name,
            ?int $parentId = null,
            bool $showInMenu = true,
            ?string $menuGroup = null,
        ) use (&$order): Category {
            return Category::query()->updateOrCreate(
                ['slug' => Str::slug($name)],
                [
                    'parent_id' => $parentId,
                    'name' => $name,
                    'order' => $order++,
                    'show_in_menu' => $showInMenu,
                    'menu_group' => $menuGroup,
                ],
            );
        };

        $berita = $createCategory('Berita');
        $createCategory('Internasional', $berita->id);
        $createCategory('Nasional', $berita->id);

        $createCategory('Pemerintahan');
        $createCategory('Politik');
        $createCategory('Hukum & Kriminal');
        $createCategory('Kesehatan');
        $createCategory('Kriminal');

        $madura = $createCategory('Madura');
        $createCategory('Bangkalan', $madura->id);
        $createCategory('Pamekasan', $madura->id);
        $createCategory('Sampang', $madura->id);
        $createCategory('Sumenep', $madura->id);

        $createCategory('Pariwisata');
        $createCategory('Pendidikan');
        $createCategory('Peristiwa');

        $createCategory('Kuliner', null, true, 'Lainnya');
        $createCategory('Olahraga', null, true, 'Lainnya');
        $createCategory('Opini', null, true, 'Lainnya');

        $createCategory('Teknologi', null, false);
        $createCategory('Otomotif', null, false);
    }
}
