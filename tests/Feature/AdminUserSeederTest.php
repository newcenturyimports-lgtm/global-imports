<?php

namespace Tests\Feature;

use App\Models\User;
use Database\Seeders\AdminUserSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Hash;
use Tests\TestCase;

/**
 * The seeder is the only way to set admin credentials on production — the
 * host has no shell, so a deploy running db:seed is the sole entry point.
 * If this stops working there is no way back into /admin.
 */
class AdminUserSeederTest extends TestCase
{
    use RefreshDatabase;

    private function seedWith(?string $email, ?string $password): void
    {
        putenv($email === null ? 'ADMIN_EMAIL' : "ADMIN_EMAIL={$email}");
        putenv($password === null ? 'ADMIN_PASSWORD' : "ADMIN_PASSWORD={$password}");

        $this->seed(AdminUserSeeder::class);
    }

    protected function tearDown(): void
    {
        putenv('ADMIN_EMAIL');
        putenv('ADMIN_PASSWORD');

        parent::tearDown();
    }

    public function test_it_creates_the_admin_with_the_configured_password(): void
    {
        $this->seedWith('admin@example.test', 'correct-horse-battery');

        $user = User::where('email', 'admin@example.test')->firstOrFail();

        $this->assertTrue(Hash::check('correct-horse-battery', $user->password));
    }

    public function test_an_explicit_password_resets_an_existing_admin(): void
    {
        $this->seedWith('admin@example.test', 'the-old-one');
        $this->seedWith('admin@example.test', 'the-new-one');

        // Recovering a locked-out admin depends on this: the first deploy may
        // have generated a random password that was never captured.
        $user = User::where('email', 'admin@example.test')->firstOrFail();

        $this->assertTrue(Hash::check('the-new-one', $user->password));
        $this->assertSame(1, User::where('email', 'admin@example.test')->count());
    }

    public function test_without_a_password_an_existing_admin_is_left_alone(): void
    {
        $this->seedWith('admin@example.test', 'keep-me');
        $this->seedWith('admin@example.test', null);

        $user = User::where('email', 'admin@example.test')->firstOrFail();

        $this->assertTrue(Hash::check('keep-me', $user->password));
    }

    public function test_the_login_form_accepts_the_seeded_credentials(): void
    {
        $this->seedWith('admin@example.test', 'correct-horse-battery');

        $this->post('/admin/login', [
            'email' => 'admin@example.test',
            'password' => 'correct-horse-battery',
        ])->assertRedirect();

        $this->assertAuthenticated();
    }
}
