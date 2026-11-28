<?php

namespace Tests\Feature;

use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class ExampleTest extends TestCase
{
    use RefreshDatabase;

    public function test_visitante_e_redirecionado_ao_login(): void
    {
        $response = $this->get('/');

        $response->assertRedirect();
    }

    public function test_tela_de_login_responde(): void
    {
        $response = $this->get('/login');

        $response->assertOk();
    }
}
