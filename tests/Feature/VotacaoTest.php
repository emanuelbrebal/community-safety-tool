<?php

namespace Tests\Feature;

use App\Models\Community;
use App\Models\Incident;
use App\Models\Publication;
use App\Models\PublicationAddress;
use App\Models\Urgency;
use App\Models\User;
use App\Services\VotingService;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\DB;
use Tests\TestCase;

class VotacaoTest extends TestCase
{
    use RefreshDatabase;

    private Community $comunidade;
    private User $autora;
    private Urgency $urgencia;
    private Incident $incidente;
    private int $seq = 0;

    protected function setUp(): void
    {
        parent::setUp();

        $this->comunidade = Community::create(['community' => 'Residencial A', 'active' => true]);
        $this->autora = $this->conta('morador');
        $this->urgencia = Urgency::findOrFail(DB::table('urgency')->insertGetId(['urgency' => 'Alta', 'color' => '#f00', 'description' => 'a']));
        $this->incidente = Incident::create(['incident' => 'Furto', 'description' => 'f', 'urgency_id' => $this->urgencia->id]);
    }

    private function conta(string $papel, ?Community $comunidade = null, array $extra = []): User
    {
        $n = ++$this->seq;
        $user = User::create([
            'first_name' => "Pessoa{$n}",
            'surname' => 'Teste',
            'email' => "pessoa{$n}@example.com",
            'password' => 'senha-forte-123',
            'profile_picture' => 'img/foto.png',
        ]);
        $user->forceFill($extra + ['last_seen_at' => now()])->save();
        $user->communities()->attach(($comunidade ?? $this->comunidade)->id, ['role' => $papel]);

        return $user;
    }

    /** @return list<User> */
    private function moradores(int $quantos): array
    {
        return array_map(fn () => $this->conta('morador'), range(1, $quantos));
    }

    private function aviso(array $extra = []): Publication
    {
        $aviso = Publication::create($extra + [
            'title' => 'Portão aberto',
            'user_id' => $this->autora->id,
            'message' => 'mensagem',
            'incident_id' => $this->incidente->id,
            'urgency_id' => $this->urgencia->id,
            'incident_date' => '2026-12-01',
            'incident_time' => '10:00:00',
            'anonymous' => false,
            'active' => true,
            'solved' => false,
            'community_id' => $this->comunidade->id,
            'voting_started_at' => now(),
        ]);
        PublicationAddress::create(['publication_id' => $aviso->id, 'public_place' => 'Garagem', 'number' => '1', 'complement' => '-']);

        return $aviso->refresh();
    }

    private function votar(User $quem, Publication $aviso)
    {
        return $this->actingAs($quem)->post(route('votePublication', $aviso));
    }

    private function quadro(User $quem): array
    {
        return $this->actingAs($quem)->get('/feed')->viewData('page')['props'];
    }

    public function test_aviso_de_morador_nasce_em_votacao_e_fora_do_quadro(): void
    {
        [$vizinho] = $this->moradores(1);

        $this->actingAs($this->autora)->post(route('createPublication'), [
            'title' => 'Novo aviso', 'message' => 'texto', 'incident_id' => $this->incidente->id,
            'urgency_id' => $this->urgencia->id, 'incident_date' => '2026-12-01', 'incident_time' => '10:00',
            'anonymous' => false, 'public_place' => 'Rua A', 'number' => '1', 'complement' => 'x',
        ])->assertRedirect();

        $this->assertSame(Publication::VOTING, Publication::firstOrFail()->status);
        $props = $this->quadro($vizinho);
        $this->assertCount(0, $props['publications']);
        $this->assertCount(1, $props['unpublished']);
    }

    public function test_admin_aprova_direto(): void
    {
        $admin = $this->conta('admin');
        $aviso = $this->aviso();

        $this->actingAs($admin)->post(route('approvePublication', $aviso))->assertRedirect();

        $this->assertSame(Publication::APPROVED, $aviso->refresh()->status);
    }

    public function test_quatro_de_sete_publica_e_tres_nao(): void
    {
        $moradores = $this->moradores(7);
        $aviso = $this->aviso();

        foreach (array_slice($moradores, 0, 3) as $m) {
            $this->votar($m, $aviso)->assertRedirect();
        }
        $this->assertSame(Publication::VOTING, $aviso->refresh()->status);

        $this->votar($moradores[3], $aviso);
        $this->assertSame(Publication::APPROVED, $aviso->refresh()->status);
        $this->assertNotNull($aviso->approved_at);
    }

    public function test_metade_exata_nao_basta(): void
    {
        $moradores = $this->moradores(8);
        $aviso = $this->aviso();

        foreach (array_slice($moradores, 0, 4) as $m) {
            $this->votar($m, $aviso);
        }
        $this->assertSame(Publication::VOTING, $aviso->refresh()->status);

        $this->votar($moradores[4], $aviso);
        $this->assertSame(Publication::APPROVED, $aviso->refresh()->status);
    }

    public function test_voto_repetido_conta_uma_vez(): void
    {
        $moradores = $this->moradores(3);
        $aviso = $this->aviso();

        $this->votar($moradores[0], $aviso);
        $this->votar($moradores[0], $aviso);

        $this->assertSame(1, $aviso->approvals()->count());
        $this->assertSame(Publication::VOTING, $aviso->refresh()->status);
    }

    public function test_autor_admin_banido_e_outra_comunidade_nao_votam(): void
    {
        $aviso = $this->aviso();
        $outra = Community::create(['community' => 'Residencial B', 'active' => true]);

        foreach ([
            $this->autora,
            $this->conta('admin'),
            $this->conta('morador', null, ['active' => false]),
            $this->conta('morador', $outra),
        ] as $quem) {
            $this->votar($quem, $aviso)->assertForbidden();
        }

        $this->assertSame(0, $aviso->approvals()->count());
    }

    public function test_banidos_e_sumidos_nao_entram_na_conta(): void
    {
        [$a, $b] = $this->moradores(2);
        $this->conta('morador', null, ['active' => false]);
        $this->conta('morador', null, ['last_seen_at' => now()->subDays(31)]);
        $aviso = $this->aviso();

        $this->assertSame(['approvals' => 0, 'needed' => 2, 'eligible' => 2], app(VotingService::class)->tally($aviso));
    }

    public function test_acesso_registra_o_ultimo_acesso(): void
    {
        $sumido = $this->conta('morador', null, ['last_seen_at' => now()->subDays(40)]);

        $this->actingAs($sumido)->get('/feed')->assertOk();

        $this->assertTrue($sumido->refresh()->last_seen_at->gt(now()->subMinute()));
    }

    public function test_admin_rejeita_e_morador_nao(): void
    {
        [$vizinho] = $this->moradores(1);
        $aviso = $this->aviso();

        $this->actingAs($vizinho)->post(route('rejectPublication', $aviso))->assertForbidden();
        $this->actingAs($vizinho)->post(route('approvePublication', $aviso))->assertForbidden();
        $this->actingAs($this->conta('admin'))->post(route('rejectPublication', $aviso));

        $this->assertSame(Publication::REJECTED, $aviso->refresh()->status);
        $this->assertCount(0, $this->quadro($vizinho)['unpublished']);
        $this->assertSame('rejeitado', $this->quadro($this->autora)['unpublished'][0]['status']);
    }

    public function test_aviso_expira_em_sete_dias(): void
    {
        [$vizinho] = $this->moradores(1);
        $aviso = $this->aviso(['voting_started_at' => now()->subDays(8)]);

        $this->votar($vizinho, $aviso)->assertForbidden();
        $this->assertCount(0, $this->quadro($vizinho)['unpublished']);
        $this->assertSame('expirado', $this->quadro($this->autora)['unpublished'][0]['status']);
    }

    public function test_edicao_do_autor_volta_para_votacao_e_zera_votos(): void
    {
        [$vizinho] = $this->moradores(3);
        $aviso = $this->aviso(['status' => Publication::APPROVED, 'approved_at' => now()]);
        $aviso->approvals()->create(['user_id' => $vizinho->id]);

        $this->actingAs($this->autora)->post(route('updatePublication', $aviso), [
            'title' => 'Outro texto', 'message' => 'mudou', 'incident_id' => $this->incidente->id,
            'urgency_id' => $this->urgencia->id, 'incident_date' => '2026-12-01', 'incident_time' => '10:00',
            'anonymous' => false, 'public_place' => 'Rua A', 'number' => '1', 'complement' => 'x',
        ])->assertRedirect();

        $this->assertSame(Publication::VOTING, $aviso->refresh()->status);
        $this->assertSame(0, $aviso->approvals()->count());
    }

    public function test_aviso_anonimo_nao_revela_o_autor_na_votacao(): void
    {
        [$vizinho] = $this->moradores(1);
        $this->aviso(['anonymous' => true]);

        $resposta = $this->actingAs($vizinho)->get('/feed');
        $aviso = $resposta->viewData('page')['props']['unpublished'][0];

        $this->assertNull($aviso['author']);
        $this->assertArrayNotHasKey('user_id', $aviso);
        $this->assertStringNotContainsString($this->autora->email, $resposta->getContent());
        $this->assertStringNotContainsString($this->autora->first_name.'"', $resposta->getContent());
    }

    public function test_autoridades_so_em_aviso_aprovado(): void
    {
        $aviso = $this->aviso();

        $this->actingAs($this->conta('admin'))->post(route('contactAuthorities', $aviso))->assertForbidden();
    }
}
