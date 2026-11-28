<?php

namespace Tests\Feature;

use App\Models\Address;
use App\Models\Admin;
use App\Models\Community;
use App\Models\Gender;
use App\Models\Incident;
use App\Models\Publication;
use App\Models\PublicationAddress;
use App\Models\Urgency;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\DB;
use Inertia\Testing\AssertableInertia as Assert;
use Tests\TestCase;

class AnonimatoPropsTest extends TestCase
{
    use RefreshDatabase;

    private Community $comunidade;
    private Community $outraComunidade;
    private User $autora;
    private User $vizinho;
    private Publication $anonima;
    private Publication $aberta;

    protected function setUp(): void
    {
        parent::setUp();

        $this->comunidade = Community::create(['community' => 'Residencial A', 'active' => true]);
        $this->outraComunidade = Community::create(['community' => 'Residencial B', 'active' => true]);

        $this->autora = $this->criarMorador('Clara', 'clara.secreta@example.com', '99988877766', '82911112222');
        $this->vizinho = $this->criarMorador('Bruno', 'bruno@example.com', '11122233344', '82933334444');

        $urgenciaId = DB::table('urgency')->insertGetId(['urgency' => 'Média', 'color' => '#ff0', 'description' => 'm']);
        $urgencia = Urgency::findOrFail($urgenciaId);
        $incidente = Incident::create(['incident' => 'Barulho', 'description' => 'b', 'urgency_id' => $urgencia->id]);

        $this->anonima = $this->criarPublicacao($this->autora, $incidente, $urgencia, true, 'Denúncia anônima');
        $this->aberta = $this->criarPublicacao($this->autora, $incidente, $urgencia, false, 'Aviso aberto');
    }

    private function criarMorador(string $nome, string $email, string $cpf, string $celular): User
    {
        $genero = Gender::firstOrCreate(['gender' => 'Outro']);

        $user = User::create([
            'first_name' => $nome,
            'surname' => 'Teste',
            'cpf' => $cpf,
            'gender_id' => $genero->id,
            'email' => $email,
            'mobile_number' => $celular,
            'born_date' => '1990-05-17',
            'password' => 'senha-forte-123',
            'profile_picture' => 'img/foto.png',
        ]);

        $user->communities()->attach($this->comunidade->id, ['role' => 'morador']);

        Address::create([
            'community_id' => $this->comunidade->id,
            'zip_code' => '57000000',
            'state' => 'AL',
            'municipality' => 'Maceió',
            'district' => 'Centro',
            'user_id' => $user->id,
        ]);

        return $user;
    }

    private function criarPublicacao(User $autor, Incident $incidente, Urgency $urgencia, bool $anonima, string $titulo): Publication
    {
        $publicacao = Publication::create([
            'title' => $titulo,
            'user_id' => $autor->id,
            'message' => 'mensagem',
            'incident_id' => $incidente->id,
            'urgency_id' => $urgencia->id,
            'incident_date' => '2026-01-10',
            'incident_time' => '10:00:00',
            'anonymous' => $anonima,
            'active' => true,
            'solved' => false,
            'community_id' => $this->comunidade->id,
        ]);

        PublicationAddress::create([
            'publication_id' => $publicacao->id,
            'public_place' => 'Rua das Flores',
            'number' => '10',
            'complement' => 'perto do portão',
        ]);

        return $publicacao;
    }

    private function criarAdmin(Community $comunidade): Admin
    {
        $user = User::create([
            'cpf' => '55566677788',
            'first_name' => 'Sindica',
            'surname' => 'Teste',
            'email' => 'sindica@example.com',
            'mobile_number' => '82900000000',
            'password' => 'senha-forte-123',
            'profile_picture' => 'img/admin.png',
        ]);
        $user->communities()->attach($comunidade->id, ['role' => 'admin']);

        return Admin::findOrFail($user->id);
    }

    private function publicacaoNaHome(array $publicacoes, int $id): array
    {
        return collect($publicacoes)->firstWhere('id', $id);
    }

    public function test_morador_nao_recebe_dados_do_autor_de_publicacao_anonima(): void
    {
        $response = $this->actingAs($this->vizinho, 'users')->get('/');

        $response->assertOk();

        $response->assertInertia(function (Assert $page) {
            $publicacao = $this->publicacaoNaHome($page->toArray()['props']['publications'], $this->anonima->id);

            $this->assertNotNull($publicacao);
            $this->assertNull($publicacao['author']);
            $this->assertFalse($publicacao['is_mine']);
            $this->assertFalse($publicacao['can_manage']);
            $this->assertArrayNotHasKey('user', $publicacao);
            $this->assertArrayNotHasKey('user_id', $publicacao);
        });

        // Nada do autor anônimo pode aparecer em lugar nenhum da página.
        $conteudo = $response->getContent();
        $this->assertStringNotContainsString('clara.secreta@example.com', $conteudo);
        $this->assertStringNotContainsString('99988877766', $conteudo);
        $this->assertStringNotContainsString('82911112222', $conteudo);
        $this->assertStringNotContainsString('1990-05-17', $conteudo);
    }

    public function test_publicacao_aberta_mostra_so_dados_minimos_do_autor(): void
    {
        $this->actingAs($this->vizinho, 'users')->get('/')
            ->assertInertia(function (Assert $page) {
                $publicacao = $this->publicacaoNaHome($page->toArray()['props']['publications'], $this->aberta->id);

                $this->assertSame('Clara', $publicacao['author']['first_name']);
                $this->assertEqualsCanonicalizing(
                    ['id', 'first_name', 'surname', 'profile_picture'],
                    array_keys($publicacao['author'])
                );
            });
    }

    public function test_o_proprio_autor_recebe_is_mine(): void
    {
        $this->actingAs($this->autora, 'users')->get('/')
            ->assertInertia(function (Assert $page) {
                $publicacao = $this->publicacaoNaHome($page->toArray()['props']['publications'], $this->anonima->id);

                $this->assertTrue($publicacao['is_mine']);
                $this->assertTrue($publicacao['can_manage']);
                $this->assertNull($publicacao['author']);
            });
    }

    public function test_admin_da_comunidade_ve_o_autor_da_publicacao_anonima(): void
    {
        $admin = $this->criarAdmin($this->comunidade);

        $response = $this->actingAs($admin, 'admin')->get('/');

        $response->assertOk()->assertInertia(function (Assert $page) {
            $publicacao = $this->publicacaoNaHome($page->toArray()['props']['publications'], $this->anonima->id);

            $this->assertSame($this->autora->id, $publicacao['author']['id']);
            $this->assertSame('Clara', $publicacao['author']['first_name']);
            $this->assertTrue($publicacao['can_manage']);
            $this->assertArrayNotHasKey('cpf', $publicacao['author']);
            $this->assertArrayNotHasKey('email', $publicacao['author']);
        });

        $this->assertStringNotContainsString('99988877766', $response->getContent());
        $this->assertStringNotContainsString('clara.secreta@example.com', $response->getContent());
    }

    public function test_admin_de_outra_comunidade_nao_ve_a_publicacao(): void
    {
        $admin = $this->criarAdmin($this->outraComunidade);

        $this->actingAs($admin, 'admin')->get('/')
            ->assertOk()
            ->assertInertia(fn (Assert $page) => $page->has('publications', 0));
    }

    public function test_nenhuma_prop_inertia_contem_chaves_sensiveis(): void
    {
        $admin = $this->criarAdmin($this->comunidade);

        foreach ([[$this->vizinho, 'users'], [$this->autora, 'users'], [$admin, 'admin']] as [$ator, $guard]) {
            $response = $this->actingAs($ator, $guard)->get('/');

            $response->assertInertia(function (Assert $page) {
                $this->assertNoSensitiveKeys($page->toArray()['props']);
            });
        }
    }

    private function assertNoSensitiveKeys(array $dados, string $caminho = 'props'): void
    {
        foreach ($dados as $chave => $valor) {
            $this->assertNotContains(
                $chave,
                ['cpf', 'email', 'mobile_number', 'born_date', 'password'],
                "Chave sensível '{$chave}' encontrada em {$caminho}"
            );

            if (is_array($valor)) {
                $this->assertNoSensitiveKeys($valor, "{$caminho}.{$chave}");
            }
        }
    }

    public function test_campos_sensiveis_do_usuario_ficam_ocultos_na_serializacao(): void
    {
        $array = $this->autora->fresh()->toArray();

        foreach (['cpf', 'email', 'mobile_number', 'born_date', 'password'] as $campo) {
            $this->assertArrayNotHasKey($campo, $array);
        }
    }
}
