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
        $password = env('ADMIN_PASSWORD');

        $user = User::where('email', $email)->first();

        // An explicit ADMIN_PASSWORD is treated as the source of truth, so the
        // credentials can be reset from the server's .env. There is no shell on
        // the host, so a deploy is the only way to run anything — without this,
        // an admin created with a random password could never be recovered.
        if ($user) {
            if ($password) {
                $user->update(['password' => $password]);
                $this->command?->info("Admin user {$email} — password reset from ADMIN_PASSWORD.");
            } else {
                $this->command?->info("Admin user {$email} already exists — leaving it alone.");
            }

            return;
        }

        $password = $password ?: Str::password(16);

        User::create([
            'name' => 'Admin',
            'email' => $email,
            'password' => $password,
        ]);

        $this->command?->warn("Admin user created — email: {$email}  password: {$password}");
        $this->command?->warn('Save that password now, it will not be shown again.');
    }
}
