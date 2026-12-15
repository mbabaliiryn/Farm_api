<?php

namespace Tests\Feature;

// use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class ExampleTest extends TestCase
{
    public function test_the_homepage_redirects_to_the_superadmin_login(): void
    {
        $response = $this->get('/');

        $response->assertRedirect('/superadmin/login');
    }

    public function test_the_superadmin_login_page_loads(): void
    {
        $this->get('/superadmin/login')->assertOk();
    }
}
