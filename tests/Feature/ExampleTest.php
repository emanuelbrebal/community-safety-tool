<?php

namespace Tests\Feature;

use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class ExampleTest extends TestCase
{
    use RefreshDatabase;

    public function test_feed_exige_login(): void
    {
        $this->get('/feed')->assertRedirect(route('redirectLoginUser'));
    }

    public function test_tela_de_login_responde(): void
    {
        $this->get('/login')->assertOk();
    }
}
