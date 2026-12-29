<?php

namespace Tests\Feature;

use App\Modules\Auth\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;
use Tests\TestCase;

class SmokeTest extends TestCase
{
    use RefreshDatabase;

    public function test_home_page_renders_with_layout(): void
    {
        $this->get('/')
            ->assertOk()
            ->assertSee('<main', false)
            ->assertSee('Звірка накладних із замовленнями');
    }

    public function test_health_endpoint_responds(): void
    {
        $this->get('/up')->assertOk();
    }

    public function test_users_are_stored_in_postgresql_with_ulid(): void
    {
        $this->assertSame('pgsql', DB::getDriverName());
        $this->assertSame('app_test', DB::getDatabaseName());

        $user = User::factory()->create();

        $this->assertTrue(Str::isUlid($user->id));
    }
}
