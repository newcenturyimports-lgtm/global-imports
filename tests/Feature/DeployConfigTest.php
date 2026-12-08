<?php

namespace Tests\Feature;

use Tests\TestCase;

class DeployConfigTest extends TestCase
{
    public function test_no_env_file_at_the_root_can_shadow_the_server_env(): void
    {
        // With APP_ENV set in the server environment, Laravel loads
        // .env.{APP_ENV} instead of .env. A committed .env.production once made
        // the live site ignore every setting edited in the server's .env.
        $this->assertSame([], glob(base_path('.env.{production,staging,prod,live}'), GLOB_BRACE) ?: []);
    }
}
