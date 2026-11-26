<?php

namespace App\Console\Commands;

use App\Enums\UserRole;
use App\Models\ActivityLog;
use App\Models\User;
use Illuminate\Console\Command;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Validator;
use Illuminate\Support\Str;
use Illuminate\Validation\Rules\Password;

class CreateAdminCommand extends Command
{
    protected $signature = 'wecare:create-admin
        {--name= : Nama lengkap admin}
        {--email= : Alamat email admin}
        {--password= : Password admin (minimal 12 karakter)}';

    protected $description = 'Membuat akun admin Wecare Jatim secara aman lewat CLI';

    public function handle(): int
    {
        $name = $this->option('name') ?: $this->ask('Nama lengkap admin');
        $email = $this->option('email') ?: $this->ask('Email admin');
        $password = $this->option('password') ?: $this->secret('Password admin (minimal 12 karakter)');

        $validator = Validator::make([
            'name' => $name,
            'email' => $email,
            'password' => $password,
        ], [
            'name' => ['required', 'string', 'max:255'],
            'email' => ['required', 'string', 'email', 'max:255', 'unique:users,email'],
            'password' => ['required', 'string', Password::min(12)],
        ]);

        if ($validator->fails()) {
            foreach ($validator->errors()->all() as $error) {
                $this->error($error);
            }

            return self::FAILURE;
        }

        $baseSlug = Str::slug((string) $name) ?: 'admin';
        $slug = $baseSlug;
        $counter = 2;
        while (User::query()->where('slug', $slug)->exists()) {
            $slug = "{$baseSlug}-{$counter}";
            $counter++;
        }

        $admin = User::query()->create([
            'name' => $name,
            'slug' => $slug,
            'email' => Str::lower((string) $email),
            'email_verified_at' => now(),
            'password' => Hash::make((string) $password),
            'role' => UserRole::Admin,
            'is_active' => true,
        ]);

        ActivityLog::record($admin->id, 'user.create_admin_cli', "User #{$admin->id} ({$admin->email})");

        $this->info("Akun admin berhasil dibuat: {$admin->email} (role: admin).");
        $this->warn('Aktifkan 2FA saat pertama kali masuk ke /redaksi.');

        return self::SUCCESS;
    }
}
