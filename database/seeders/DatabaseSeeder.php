<?php

namespace Database\Seeders;

use Illuminate\Database\Seeder;

class DatabaseSeeder extends Seeder
{
    public function run(): void
    {
        $this->call([
            CategorySeeder::class,
            PageSeeder::class,
            SettingSeeder::class,
            UserSeeder::class
        ]);
    }
}
