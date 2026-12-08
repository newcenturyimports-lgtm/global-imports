<?php

namespace Database\Seeders;

use App\Models\User;
use Illuminate\Database\Seeder;
use Illuminate\Support\Str;

class AdminUserSeeder extends Seeder
{
    public function run(): void
    {
        $username = env('ADMIN_USERNAME') ?: 'ncimanager';
        $email = env('ADMIN_EMAIL', 'admin@newcenturyimports.com');
        $password = env('ADMIN_PASSWORD');

        // The admin logs in by username now. An admin created before that only
        // has an email, so fall back to it and give that account the username.
        $user = User::where('username', $username)->first()
            ?? User::where('email', $email)->first();

        // An explicit ADMIN_PASSWORD is treated as the source of truth, so the
        // credentials can be reset from the server's .env. There is no shell on
        // the host, so a deploy is the only way to run anything — without this,
        // an admin created with a random password could never be recovered.
        if ($user) {
            $user->update(array_filter(['username' => $username, 'password' => $password ?: null]));

            $this->command?->info($password
                ? "Admin user {$username} — password reset from ADMIN_PASSWORD."
                : "Admin user {$username} already exists — password left alone.");

            if ($password && strlen($password) < 14) {
                $this->command?->warn('ADMIN_PASSWORD is shorter than 14 characters — use a longer one.');
            }

            return;
        }

        $password = $password ?: Str::password(20);

        User::create([
            'name' => 'Admin',
            'username' => $username,
            'email' => $email,
            'password' => $password,
        ]);

        $this->command?->warn("Admin user created — username: {$username}  password: {$password}");
        $this->command?->warn('Save that password now, it will not be shown again.');
    }
}
