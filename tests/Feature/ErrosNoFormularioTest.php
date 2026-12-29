<?php

namespace Tests\Feature;

use App\Models\Community;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Inertia\Testing\AssertableInertia as Assert;
use Tests\TestCase;

class ErrosNoFormularioTest extends TestCase
{
    use RefreshDatabase;

    public function test_erro_de_validacao_chega_a_tela_do_formulario(): void
    {
        $comunidade = Community::create(['community' => 'A', 'active' => true]);
        $morador = User::create([
            'first_name' => 'Ana', 'surname' => 'T', 'email' => 'ana@example.com',
            'mobile_number' => '1', 'password' => 'senha-forte-123',
        ]);
        $morador->communities()->attach($comunidade->id, ['role' => 'morador']);

        $this->actingAs($morador)
            ->from('/publication/create')
            ->post('/publication/create-post', ['title' => ''])
            ->assertRedirect('/publication/create');

        $this->get('/publication/create')->assertInertia(
            fn (Assert $page) => $page
                ->where('errors.title', 'Informe o título da publicação.')
                ->where('viewer.first_name', 'Ana')
        );
    }
}
