<?php

namespace Tests\Feature;

use Tests\TestCase;

class ExampleTest extends TestCase
{
    public function test_halaman_login_dapat_dibuka(): void
    {
        $response = $this->get('/login');

        $response->assertStatus(200)
            ->assertSee('Smart Koperasi System')
            ->assertSee('Ingat saya')
            ->assertSee('Hubungi admin')
            ->assertSee('login-card', false)
            ->assertSee('css/custom.css', false);
    }
}
