<?php

namespace Tests\Feature;

use App\Models\Community;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Schema;
use Tests\TestCase;

class RegistroConviteTest extends TestCase
{
    use RefreshDatabase;

    private Community $comunidade;

    protected function setUp(): void
    {
        parent::setUp();

        $this->comunidade = Community::create(['community' => 'Residencial A', 'active' => true, 'invite_code' => 'CONVITE1']);
    }

    private function dados(array $extra = []): array
    {
        return array_merge([
            'first_name' => 'Maria',
            'surname' => 'Souza',
            'email' => 'maria@example.com',
            'password' => 'senha-forte-123',
            'terms' => true,
            'invite_code' => 'CONVITE1',
        ], $extra);
    }

    public function test_tela_de_cadastro_responde(): void
    {
        $this->get('/user/register')->assertOk()->assertInertia(fn ($p) => $p->component('Registers/Register'));
    }

    public function test_convite_valido_cria_morador_vinculado_a_comunidade(): void
    {
        $this->post('/register-user', $this->dados())
            ->assertSessionHasNoErrors()
            ->assertRedirect(route('redirectLoginUser'));

        $user = User::where('email', 'maria@example.com')->firstOrFail();
        $this->assertTrue($user->isMemberOf($this->comunidade));
        $this->assertFalse($user->isAdminOf($this->comunidade));
        $this->assertSame('morador', $user->communities()->first()->pivot->role);
        $this->assertNotNull($user->terms_accepted_at);
        $this->assertTrue(Hash::check('senha-forte-123', $user->password));
    }

    public function test_codigo_de_convite_ignora_caixa_e_espacos(): void
    {
        $this->post('/register-user', $this->dados(['invite_code' => '  convite1 ']))
            ->assertSessionHasNoErrors();

        $this->assertSame(1, User::count());
    }

    public function test_convite_invalido_falha_com_mensagem_clara(): void
    {
        $resposta = $this->post('/register-user', $this->dados(['invite_code' => 'NAOEXISTE']));

        $resposta->assertSessionHasErrors('invite_code');
        $this->assertStringContainsString('Código de convite inválido', session('errors')->first('invite_code'));
        $this->assertSame(0, User::count());
    }

    public function test_convite_de_comunidade_inativa_e_rejeitado(): void
    {
        $this->comunidade->update(['active' => false]);

        $this->post('/register-user', $this->dados())->assertSessionHasErrors('invite_code');
        $this->assertSame(0, User::count());
    }

    public function test_exige_aceite_dos_termos_e_campos_basicos(): void
    {
        $this->post('/register-user', $this->dados(['terms' => false]))->assertSessionHasErrors('terms');
        $this->post('/register-user', $this->dados(['password' => 'curta']))->assertSessionHasErrors('password');
        $this->post('/register-user', $this->dados(['email' => 'invalido']))->assertSessionHasErrors('email');
        $this->post('/register-user', [])->assertSessionHasErrors(['first_name', 'surname', 'email', 'password', 'terms', 'invite_code']);
        $this->assertSame(0, User::count());
    }

    public function test_email_duplicado_e_rejeitado(): void
    {
        $this->post('/register-user', $this->dados())->assertSessionHasNoErrors();
        $this->post('/register-user', $this->dados())->assertSessionHasErrors('email');
        $this->assertSame(1, User::count());
    }

    public function test_cadastro_nao_coleta_dados_alem_do_necessario(): void
    {
        $this->post('/register-user', $this->dados(['cpf' => '123.456.789-00', 'born_date' => '1990-01-01', 'gender_id' => 1]));

        $this->assertFalse(Schema::hasColumn('users', 'cpf'));
        $this->assertFalse(Schema::hasColumn('users', 'born_date'));
        $this->assertFalse(Schema::hasColumn('users', 'gender_id'));
        $this->assertFalse(Schema::hasTable('genders'));
        $this->assertArrayNotHasKey('cpf', User::firstOrFail()->getAttributes());
    }

    public function test_apos_cadastrar_o_morador_entra_com_e_mail_e_senha(): void
    {
        $this->post('/register-user', $this->dados());

        $this->post('/login-post', ['email' => 'maria@example.com', 'password' => 'senha-forte-123'])
            ->assertRedirect(route('redirectHome'));
        $this->assertAuthenticated();
    }
}
