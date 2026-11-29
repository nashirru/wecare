<?php

namespace Database\Seeders;

use App\Models\User;
use Illuminate\Database\Console\Seeds\WithoutModelEvents;
use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\Hash;

class UserSeeder extends Seeder
{
    /**
     * Run the database seeds.
     */
    public function run(): void
    {
        $role = ['admin', 'redaktur', 'penulis'];

        foreach ($role as $val) {
            User::create([
                'name' => $val,
                'slug' => $val,
                'email' => $val . '@gmail.com',
                'password' => Hash::make(12345678),
                'role' => $val,
            ]);
        }
    }
}
