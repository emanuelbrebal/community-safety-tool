<?php

namespace Tests\Feature;

use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class LandingTest extends TestCase
{
    use RefreshDatabase;

    public function test_visitante_ve_a_landing_publica(): void
    {
        $this->get('/')
            ->assertOk()
            ->assertSee('lang="pt-BR"', false)
            ->assertSee('O aviso do condomínio que não some no grupo.')
            ->assertSee('Pular para o conteúdo')
            ->assertSee('id="conteudo"', false);
    }

    public function test_com_demo_ligado_os_botoes_de_visitante_fazem_post_na_demo(): void
    {
        config(['app.demo' => true]);

        $this->get('/')
            ->assertSee('Entrar como morador')
            ->assertSee('Entrar como síndico')
            ->assertSee(route('demoLogin', 'morador'), false)
            ->assertSee(route('demoLogin', 'sindico'), false)
            ->assertSee('Conta de demonstração, dados fictícios.');
    }

    public function test_com_demo_desligado_a_landing_leva_ao_login(): void
    {
        config(['app.demo' => false]);

        $this->get('/')
            ->assertDontSee('Entrar como síndico')
            ->assertSee(route('redirectLoginUser'), false);
    }

    public function test_landing_nao_promete_o_que_nao_existe(): void
    {
        $conteudo = $this->get('/')->getContent();

        foreach (['comentários', 'histórico de status', 'Pest', 'mapa de calor'] as $termo) {
            $this->assertStringNotContainsString($termo, $conteudo);
        }
    }

    public function test_usuario_logado_vai_para_o_feed(): void
    {
        $user = User::create(['first_name' => 'A', 'surname' => 'B', 'email' => 'a@example.com', 'password' => 'senha-forte-123']);

        $this->actingAs($user)->get('/')->assertRedirect(route('redirectHome'));
        $this->assertSame('/feed', route('redirectHome', [], false));
    }

    public function test_landing_tem_meta_de_seo_og_twitter_e_imagens_com_alt(): void
    {
        $html = $this->get('/')->getContent();

        foreach (['<title>', 'name="description"', 'property="og:title"', 'property="og:image"', 'og:image:width" content="1200"',
                  'og:image:height" content="630"', 'name="twitter:card" content="summary_large_image"', 'rel="canonical"', 'rel="icon"'] as $trecho) {
            $this->assertStringContainsString($trecho, $html);
        }

        preg_match_all('/<img\b[^>]*>/i', $html, $imgs);
        $this->assertNotEmpty($imgs[0]);
        foreach ($imgs[0] as $img) {
            $this->assertMatchesRegularExpression('/\balt="[^"]+"/', $img);
        }

        $this->assertFileExists(public_path('og.png'));
        $this->assertSame([1200, 630], array_slice(getimagesize(public_path('og.png')), 0, 2));
    }
}
