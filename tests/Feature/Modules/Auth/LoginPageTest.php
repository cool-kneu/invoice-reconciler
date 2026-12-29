<?php

namespace Tests\Feature\Modules\Auth;

use Tests\TestCase;

class LoginPageTest extends TestCase
{
    public function test_login_page_renders(): void
    {
        $this->get('/login')
            ->assertOk()
            ->assertSee('<h1 class="text-2xl font-semibold">Вхід</h1>', false);
    }
}
