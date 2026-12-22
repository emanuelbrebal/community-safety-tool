<?php

namespace Tests\Feature;

use Illuminate\Foundation\Testing\RefreshDatabase;
use Inertia\Testing\AssertableInertia as Assert;
use Tests\TestCase;

class MensagensFlashTest extends TestCase
{
    use RefreshDatabase;

    public function test_erro_de_login_chega_ao_front_como_flash(): void
    {
        $this->from('/login')
            ->post('/login-post', ['email' => 'ninguem@exemplo.com', 'password' => 'senha-errada'])
            ->assertRedirect('/login');

        $this->get('/login')->assertInertia(
            fn (Assert $page) => $page
                ->component('Login/Login')
                ->where('flash.error', fn ($msg) => is_string($msg) && $msg !== '')
                ->where('flash.success', null)
        );
    }

    public function test_sem_mensagem_o_flash_vem_vazio(): void
    {
        $this->get('/login')->assertInertia(
            fn (Assert $page) => $page->where('flash.success', null)->where('flash.error', null)
        );
    }
}
