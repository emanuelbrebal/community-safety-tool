<?php

namespace Tests\Feature;

use App\Models\Community;
use App\Models\Publication;
use App\Models\User;
use Database\Seeders\DemoSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;
use Tests\TestCase;

class ModoDemoTest extends TestCase
{
    use RefreshDatabase;

    private function semearCatalogo(): void
    {
        // Os seeders de catálogo usam ids fixos; reinicia as sequências do banco de teste.
        DB::statement('TRUNCATE urgency, incident_type RESTART IDENTITY CASCADE');
        $this->seed([\Database\Seeders\UrgencySeeder::class, \Database\Seeders\IncidentSeeder::class]);
    }

    private function ligarDemo(): void
    {
        config(['app.demo' => true]);
        $this->semearCatalogo();
        $this->seed(DemoSeeder::class);
    }

    public function test_demo_desligado_retorna_404(): void
    {
        config(['app.demo' => false]);
        $this->semearCatalogo();
        $this->seed(DemoSeeder::class);

        $this->post('/demo/morador')->assertNotFound();
        $this->post('/demo/sindico')->assertNotFound();
        $this->assertGuest();
    }

    public function test_demo_morador_loga_como_morador(): void
    {
        $this->ligarDemo();

        $this->post('/demo/morador')->assertRedirect(route('redirectHome'));

        $user = User::where('email', DemoSeeder::EMAIL_MORADOR)->firstOrFail();
        $this->assertAuthenticatedAs($user);
        $this->assertFalse($user->isAdminOf(Community::where('community', DemoSeeder::COMMUNITY)->first()));
        $this->get('/feed')->assertInertia(fn ($p) => $p->component('Home'));
    }

    public function test_login_demo_grava_a_sessao_no_banco(): void
    {
        config(['session.driver' => 'database']);
        $this->ligarDemo();

        $this->post('/demo/morador')->assertRedirect(route('redirectHome'));

        $user = User::where('email', DemoSeeder::EMAIL_MORADOR)->firstOrFail();
        $this->assertDatabaseHas('sessions', ['user_id' => $user->id]);
    }

    public function test_demo_sindico_loga_como_admin_e_ve_o_autor_das_anonimas(): void
    {
        $this->ligarDemo();

        $this->post('/demo/sindico')->assertRedirect(route('redirectHome'));

        $this->get('/feed')->assertInertia(function ($page) {
            $this->assertSame('AdminHome', $page->toArray()['component']);
            $anonimas = collect($page->toArray()['props']['publications'])->where('anonymous', true);
            $this->assertGreaterThan(0, $anonimas->count());
            $this->assertTrue($anonimas->every(fn ($p) => $p['author'] !== null));
        });
    }

    public function test_morador_demo_nao_ve_o_autor_das_publicacoes_anonimas(): void
    {
        $this->ligarDemo();
        $this->post('/demo/morador');

        $this->get('/feed')->assertInertia(function ($page) {
            $anonimas = collect($page->toArray()['props']['publications'])->where('anonymous', true);
            $this->assertGreaterThan(0, $anonimas->count());
            $this->assertTrue($anonimas->every(fn ($p) => $p['author'] === null));
        });
    }

    public function test_perfil_desconhecido_retorna_404(): void
    {
        $this->ligarDemo();

        $this->post('/demo/outro')->assertNotFound();
    }

    public function test_seed_cria_comunidade_contas_e_cerca_de_12_publicacoes(): void
    {
        $this->ligarDemo();

        $comunidade = Community::where('community', 'Residencial Exemplo')->firstOrFail();
        $this->assertSame(12, Publication::where('community_id', $comunidade->id)->where('status', Publication::APPROVED)->count());
        $this->assertSame(2, Publication::where('community_id', $comunidade->id)->where('status', Publication::VOTING)->count());
        $this->assertGreaterThanOrEqual(3, Publication::where('community_id', $comunidade->id)->where('anonymous', true)->count());
        $this->assertTrue(User::where('email', DemoSeeder::EMAIL_SINDICO)->first()->isAdminOf($comunidade));
        $this->assertTrue(User::where('email', DemoSeeder::EMAIL_MORADOR)->first()->is_demo);
    }

    public function test_contas_demo_nao_entram_pelo_formulario_de_login(): void
    {
        $this->ligarDemo();

        $this->post('/login-post', ['email' => DemoSeeder::EMAIL_MORADOR, 'password' => 'senha-forte-123']);
        $this->assertGuest();
    }

    public function test_conta_demo_nao_troca_senha_nem_email(): void
    {
        $this->ligarDemo();
        $this->post('/demo/morador');
        $user = User::where('email', DemoSeeder::EMAIL_MORADOR)->firstOrFail();
        $senhaAntes = $user->password;

        $this->post("/update-user-post/{$user->id}", [
            'first_name' => 'Marina', 'surname' => 'Nova', 'email' => 'hacker@example.com', 'password' => 'nova-senha-123',
        ])->assertRedirect();

        $user->refresh();
        $this->assertSame(DemoSeeder::EMAIL_MORADOR, $user->email);
        $this->assertSame($senhaAntes, $user->password);
        $this->assertFalse(Hash::check('nova-senha-123', $user->password));
        $this->assertSame('Nova', $user->surname);
    }

    public function test_demo_reset_recria_as_publicacoes_e_exige_demo_ligado(): void
    {
        config(['app.demo' => false]);
        $this->artisan('demo:reset')->assertFailed();

        $this->ligarDemo();
        $comunidade = Community::where('community', 'Residencial Exemplo')->firstOrFail();
        Publication::where('community_id', $comunidade->id)->limit(5)->get()->each(function ($p) {
            DB::table('publication_address')->where('publication_id', $p->id)->delete();
            $p->delete();
        });
        $this->assertSame(9, Publication::where('community_id', $comunidade->id)->count());

        $this->artisan('demo:reset')->assertSuccessful();

        $this->assertSame(14, Publication::where('community_id', $comunidade->id)->count());
        $this->assertSame(1, Community::where('community', 'Residencial Exemplo')->count());
        $this->assertSame(5, User::where('is_demo', true)->count());
    }

    public function test_demo_reset_esta_agendado_diariamente(): void
    {
        $eventos = collect(app(\Illuminate\Console\Scheduling\Schedule::class)->events())
            ->filter(fn ($e) => str_contains($e->command, 'demo:reset'));

        $this->assertCount(1, $eventos);
        $this->assertSame('0 0 * * *', $eventos->first()->expression);
    }
}
