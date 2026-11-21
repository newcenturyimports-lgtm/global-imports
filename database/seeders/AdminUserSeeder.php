<?php

namespace Database\Seeders;

use App\Models\User;
use Illuminate\Database\Seeder;
use Illuminate\Support\Str;

class AdminUserSeeder extends Seeder
{
    public function run(): void
    {
        $email = env('ADMIN_EMAIL', 'admin@newcenturyimports.com');

        if (User::where('email', $email)->exists()) {
            $this->command?->info("Admin user {$email} already exists — leaving it alone.");

            return;
        }

        $password = env('ADMIN_PASSWORD') ?: Str::password(16);

        User::create([
            'name' => 'Admin',
            'email' => $email,
            'password' => $password,
        ]);

        $this->command?->warn("Admin user created — email: {$email}  password: {$password}");
        $this->command?->warn('Save that password now, it will not be shown again.');
    }
}
