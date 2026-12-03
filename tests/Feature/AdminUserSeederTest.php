<?php

namespace Tests\Feature;

use App\Models\User;
use Database\Seeders\AdminUserSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Env;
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

    /** @var array<string, string|null> */
    private array $originalEnv = [];

    protected function setUp(): void
    {
        parent::setUp();

        // These keys are defined in .env.production, which CI copies to .env,
        // so the ambient values have to be saved and overridden rather than
        // assumed absent. putenv() is not enough: env() reads $_SERVER first.
        foreach (['ADMIN_EMAIL', 'ADMIN_PASSWORD'] as $key) {
            $this->originalEnv[$key] = Env::getRepository()->get($key);
        }
    }

    protected function tearDown(): void
    {
        foreach ($this->originalEnv as $key => $value) {
            $value === null
                ? Env::getRepository()->clear($key)
                : Env::getRepository()->set($key, $value);
        }

        parent::tearDown();
    }

    private function seedWith(string $email, ?string $password): void
    {
        Env::getRepository()->set('ADMIN_EMAIL', $email);

        $password === null
            ? Env::getRepository()->clear('ADMIN_PASSWORD')
            : Env::getRepository()->set('ADMIN_PASSWORD', $password);

        $this->seed(AdminUserSeeder::class);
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

    public function test_a_blank_password_still_produces_a_usable_admin(): void
    {
        $this->seedWith('admin@example.test', null);

        // Falls back to a generated password, so the account must exist and
        // must not be left with an empty or unhashed secret.
        $user = User::where('email', 'admin@example.test')->firstOrFail();

        $this->assertNotEmpty($user->password);
        $this->assertFalse(Hash::check('', $user->password));
    }

    public function test_the_login_form_accepts_the_seeded_credentials(): void
    {
        $this->seedWith('admin@example.test', 'correct-horse-battery');

        $this->post(route('admin.login.submit'), [
            'email' => 'admin@example.test',
            'password' => 'correct-horse-battery',
        ])->assertRedirect();

        $this->assertAuthenticated();
    }
}
