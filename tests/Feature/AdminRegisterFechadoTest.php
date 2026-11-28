<?php

namespace Tests\Feature;

use App\Models\User;
use App\Models\Community;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class AdminRegisterFechadoTest extends TestCase
{
    use RefreshDatabase;

    public function test_post_publico_de_cadastro_de_admin_nao_existe(): void
    {
        $response = $this->post('/admin/register-post', [
            'first_name' => 'Invasor',
            'surname' => 'X',
            'cpf' => '000',
            'email' => 'invasor@example.com',
            'mobile_number' => '1',
            'password' => 'senha-forte-123',
            'community_id' => 1,
        ]);

        $this->assertContains($response->getStatusCode(), [404, 405]);
        $this->assertDatabaseMissing('users', ['email' => 'invasor@example.com']);
    }

    public function test_pagina_publica_de_cadastro_de_admin_nao_existe(): void
    {
        $this->get('/admin/register')->assertNotFound();
    }

    public function test_comando_cria_admin_na_comunidade_certa(): void
    {
        $alvo = Community::create(['community' => 'Residencial Alvo', 'active' => true]);
        Community::create(['community' => 'Outro Residencial', 'active' => true]);

        $this->artisan('app:make-admin', [
            'email' => 'sindico@example.com',
            'community' => (string) $alvo->id,
            '--first-name' => 'Maria',
            '--surname' => 'Silva',
            '--cpf' => '11122233344',
            '--mobile' => '82999990000',
            '--password' => 'senha-forte-123',
        ])->assertSuccessful();

        $admin = User::where('email', 'sindico@example.com')->firstOrFail();
        $this->assertTrue($admin->isAdminOf($alvo));
        $this->assertSame(1, $admin->communities()->count());
        $this->assertNotSame('senha-forte-123', $admin->password);
    }

    public function test_comando_falha_com_comunidade_inexistente(): void
    {
        $this->artisan('app:make-admin', [
            'email' => 'x@example.com',
            'community' => '9999',
            '--first-name' => 'A',
            '--surname' => 'B',
            '--cpf' => '1',
            '--mobile' => '1',
            '--password' => 'senha-forte-123',
        ])->assertFailed();

        $this->assertDatabaseMissing('users', ['email' => 'x@example.com']);
    }
}
