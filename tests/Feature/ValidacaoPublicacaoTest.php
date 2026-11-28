<?php

namespace Tests\Feature;

use App\Models\Community;
use App\Models\Publication;
use App\Models\PublicationMedia;
use App\Models\User;
use App\Services\PublicationService;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Storage;
use Tests\TestCase;

class ValidacaoPublicacaoTest extends TestCase
{
    use RefreshDatabase;

    private User $morador;
    private Community $comunidade;
    private int $incidenteId;
    private int $urgenciaId;

    protected function setUp(): void
    {
        parent::setUp();

        Storage::fake('media');

        $this->comunidade = Community::create(['community' => 'A', 'active' => true]);
        $this->morador = User::create([
            'first_name' => 'Ana', 'surname' => 'T', 'cpf' => 'c1', 'email' => 'ana@example.com',
            'mobile_number' => '1', 'password' => 'senha-forte-123',
        ]);
        $this->morador->communities()->attach($this->comunidade->id, ['role' => 'morador']);

        $this->urgenciaId = DB::table('urgency')->insertGetId(['urgency' => 'x', 'color' => '#000', 'description' => 'x']);
        $this->incidenteId = DB::table('incident_type')->insertGetId(['incident' => 'x', 'description' => 'x', 'urgency_id' => $this->urgenciaId]);
    }

    private function dados(array $extra = []): array
    {
        return array_merge([
            'title' => 'Lâmpada queimada',
            'message' => 'A lâmpada do corredor queimou.',
            'incident_id' => $this->incidenteId,
            'urgency_id' => $this->urgenciaId,
            'anonymous' => '',
            'incident_date' => '2026-01-10',
            'incident_time' => '10:30',
            'public_place' => 'Rua A',
            'number' => '10',
            'complement' => 'portão',
        ], $extra);
    }

    public function test_titulo_vazio_retorna_erro_de_validacao(): void
    {
        $this->actingAs($this->morador)
            ->post('/publication/create-post', $this->dados(['title' => '']))
            ->assertSessionHasErrors('title');

        $this->assertSame(0, Publication::count());
    }

    public function test_campos_obrigatorios_e_referencias_invalidas_sao_rejeitados(): void
    {
        $this->actingAs($this->morador)
            ->post('/publication/create-post', [])
            ->assertSessionHasErrors(['title', 'message', 'incident_id', 'urgency_id', 'incident_date', 'incident_time']);

        $this->actingAs($this->morador)
            ->post('/publication/create-post', $this->dados(['incident_id' => 99999, 'incident_date' => '2999-01-01']))
            ->assertSessionHasErrors(['incident_id', 'incident_date']);
    }

    public function test_svg_e_rejeitado(): void
    {
        $svg = UploadedFile::fake()->createWithContent('x.svg', '<svg xmlns="http://www.w3.org/2000/svg"><script>alert(1)</script></svg>');

        $this->actingAs($this->morador)
            ->post('/publication/create-post', $this->dados(['image' => $svg]))
            ->assertSessionHasErrors('image');

        $this->assertSame(0, Publication::count());
        $this->assertSame([], Storage::disk('media')->allFiles());
    }

    public function test_html_disfarcado_de_png_e_rejeitado(): void
    {
        // Arquivo real (não o fake do Laravel) para o validador inspecionar o conteúdo.
        $caminho = tempnam(sys_get_temp_dir(), 'falso');
        file_put_contents($caminho, '<html><script>alert(1)</script></html>');
        $falso = new UploadedFile($caminho, 'x.png', 'image/png', null, true);

        $this->actingAs($this->morador)
            ->post('/publication/create-post', $this->dados(['image' => $falso]))
            ->assertSessionHasErrors('image');
    }

    public function test_arquivo_de_10mb_e_rejeitado(): void
    {
        $grande = UploadedFile::fake()->image('grande.png')->size(10240);

        $this->actingAs($this->morador)
            ->post('/publication/create-post', $this->dados(['image' => $grande]))
            ->assertSessionHasErrors('image');

        $this->assertSame(0, Publication::count());
    }

    public function test_publicacao_valida_com_imagem_e_salva_com_nome_gerado(): void
    {
        $foto = UploadedFile::fake()->image('minha foto <script>.png', 200, 200);

        $this->actingAs($this->morador)
            ->post('/publication/create-post', $this->dados(['image' => $foto, 'anonymous' => true]))
            ->assertSessionHasNoErrors()
            ->assertRedirect(route('redirectHome'));

        $publicacao = Publication::firstOrFail();
        $this->assertTrue((bool) $publicacao->anonymous);

        $path = PublicationMedia::where('publication_id', $publicacao->id)->value('path');
        Storage::disk('media')->assertExists($path);
        $this->assertStringNotContainsString('script', $path);
        $this->assertMatchesRegularExpression('/\.(png|jpg|jpeg|webp)$/', $path);
    }

    public function test_editar_publicacao_sem_imagem_e_enviar_uma_funciona(): void
    {
        $this->actingAs($this->morador)
            ->post('/publication/create-post', $this->dados())
            ->assertSessionHasNoErrors();

        $publicacao = Publication::firstOrFail();
        $this->assertSame(0, PublicationMedia::where('publication_id', $publicacao->id)->count());

        $edicao = [
            'title' => 'Novo título', 'message' => 'Nova mensagem', 'anonymous' => false,
            'incident_date' => '2026-01-11', 'incident_time' => '11:00:00',
            'public_place' => 'Rua B', 'number' => '20', 'complement' => '',
            'image' => UploadedFile::fake()->image('nova.jpg'),
        ];

        $this->actingAs($this->morador)
            ->post("/update-publication-post/{$publicacao->id}", $edicao)
            ->assertSessionHasNoErrors()
            ->assertRedirect(route('redirectHome'));

        $this->assertSame('Novo título', $publicacao->fresh()->title);
        $media = PublicationMedia::where('publication_id', $publicacao->id)->first();
        $this->assertNotNull($media);
        Storage::disk('media')->assertExists($media->path);

        // Sem imagem na edição, a mídia existente é mantida.
        $this->actingAs($this->morador)
            ->post("/update-publication-post/{$publicacao->id}", array_diff_key($edicao, ['image' => 1]))
            ->assertSessionHasNoErrors();
        $this->assertSame($media->path, PublicationMedia::where('publication_id', $publicacao->id)->value('path'));
    }

    public function test_edicao_valida_os_campos(): void
    {
        $this->actingAs($this->morador)->post('/publication/create-post', $this->dados());
        $publicacao = Publication::firstOrFail();

        $this->actingAs($this->morador)
            ->post("/update-publication-post/{$publicacao->id}", ['title' => ''])
            ->assertSessionHasErrors(['title', 'message']);
    }

    public function test_erro_interno_nao_vaza_a_mensagem_da_excecao(): void
    {
        $this->mock(PublicationService::class, function ($mock) {
            $mock->shouldReceive('createPublication')->andThrow(new \Exception('SEGREDO-INTERNO-SQL'));
        });

        $resposta = $this->actingAs($this->morador)
            ->from('/publication/create')
            ->post('/publication/create-post', $this->dados());

        $resposta->assertRedirect('/publication/create');
        $this->assertStringNotContainsString('SEGREDO-INTERNO-SQL', (string) session('error'));
        $this->assertNotEmpty(session('error'));
    }

    public function test_midia_vai_para_o_disco_media_e_a_url_vem_do_storage(): void
    {
        $this->actingAs($this->morador)
            ->post('/publication/create-post', $this->dados(['image' => UploadedFile::fake()->image('a.png')]))
            ->assertSessionHasNoErrors();

        $path = PublicationMedia::value('path');
        Storage::disk('media')->assertExists($path);

        $this->actingAs($this->morador)->get('/')->assertInertia(function ($page) use ($path) {
            $media = $page->toArray()['props']['publications'][0]['media'][0];
            $this->assertSame(Storage::disk('media')->url($path), $media['url']);
        });
    }
}
