<?php

namespace Tests\Feature;

use App\Models\Community;
use App\Models\Incident;
use App\Models\Publication;
use App\Models\Urgency;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\DB;
use Tests\TestCase;

class DenunciaTest extends TestCase
{
    use RefreshDatabase;

    private Community $comunidade;
    private User $autora;
    private Publication $aviso;
    private int $seq = 0;

    protected function setUp(): void
    {
        parent::setUp();

        $this->comunidade = Community::create(['community' => 'Residencial A', 'active' => true]);
        $this->autora = $this->conta('morador');
        $urgencia = Urgency::findOrFail(DB::table('urgency')->insertGetId(['urgency' => 'Alta', 'color' => '#f00', 'description' => 'a']));
        $incidente = Incident::create(['incident' => 'Furto', 'description' => 'f', 'urgency_id' => $urgencia->id]);
        $this->aviso = Publication::create([
            'title' => 'Aviso publicado', 'user_id' => $this->autora->id, 'message' => 'm',
            'incident_id' => $incidente->id, 'urgency_id' => $urgencia->id,
            'incident_date' => '2026-12-01', 'incident_time' => '10:00:00',
            'anonymous' => false, 'active' => true, 'solved' => false, 'community_id' => $this->comunidade->id,
            'status' => Publication::APPROVED, 'approved_at' => now(), 'voting_started_at' => now(),
        ]);
    }

    private function conta(string $papel, array $extra = []): User
    {
        $n = ++$this->seq;
        $user = User::create([
            'first_name' => "Pessoa{$n}", 'surname' => 'Teste', 'email' => "pessoa{$n}@example.com",
            'password' => 'senha-forte-123', 'profile_picture' => 'img/foto.png',
        ]);
        $user->forceFill($extra + ['last_seen_at' => now()])->save();
        $user->communities()->attach($this->comunidade->id, ['role' => $papel]);

        return $user;
    }

    /** @return list<User> */
    private function moradores(int $quantos): array
    {
        return array_map(fn () => $this->conta('morador'), range(1, $quantos));
    }

    private function denunciar(User $quem)
    {
        return $this->actingAs($quem)->post(route('reportPublication', $this->aviso));
    }

    private function situacao(): string
    {
        return $this->aviso->refresh()->status;
    }

    private function quadro(User $quem): array
    {
        return $this->actingAs($quem)->get('/feed')->viewData('page')['props'];
    }

    public function test_metade_mais_um_dos_ativos_remove(): void
    {
        $moradores = $this->moradores(8);

        foreach (array_slice($moradores, 0, 4) as $m) {
            $this->denunciar($m)->assertRedirect();
        }
        $this->assertSame(Publication::APPROVED, $this->situacao());

        $this->denunciar($moradores[4]);
        $this->assertSame(Publication::REMOVED, $this->situacao());
        $this->assertCount(0, $this->quadro($moradores[7])['publications']);
        $this->assertCount(0, $this->quadro($moradores[7])['unpublished']);
        $this->assertSame('removido', $this->quadro($this->autora)['unpublished'][0]['status']);
    }

    public function test_piso_de_tres_com_poucos_ativos(): void
    {
        [$a, $b, $c] = $this->moradores(3);

        $this->denunciar($a);
        $this->denunciar($b);
        $this->assertSame(Publication::APPROVED, $this->situacao());

        $this->denunciar($c);
        $this->assertSame(Publication::REMOVED, $this->situacao());
    }

    public function test_sumidos_nao_entram_na_conta(): void
    {
        $ativos = $this->moradores(4);
        foreach (range(1, 6) as $i) {
            $this->conta('morador', ['last_seen_at' => now()->subDays(31)]);
        }

        foreach (array_slice($ativos, 0, 3) as $m) {
            $this->denunciar($m);
        }

        $this->assertSame(Publication::REMOVED, $this->situacao());
    }

    public function test_denuncia_repetida_conta_uma_vez_e_autor_e_admin_nao_denunciam(): void
    {
        [$a] = $this->moradores(3);

        $this->denunciar($a);
        $this->denunciar($a);
        $this->denunciar($this->autora)->assertForbidden();
        $this->denunciar($this->conta('admin'))->assertForbidden();

        $this->assertSame(1, $this->aviso->reports()->count());
    }

    public function test_so_o_admin_ve_o_placar(): void
    {
        [$a, $b] = $this->moradores(3);
        $this->denunciar($a);

        $this->assertNull($this->quadro($b)['publications'][0]['reports']);
        $this->assertFalse($this->quadro($b)['publications'][0]['has_reported']);
        $this->assertTrue($this->quadro($a)['publications'][0]['has_reported']);
        $this->assertSame(1, $this->quadro($this->conta('admin'))['publications'][0]['reports']);
    }

    public function test_admin_restaura_e_as_denuncias_zeram(): void
    {
        foreach ($this->moradores(3) as $m) {
            $this->denunciar($m);
        }
        $this->assertSame(Publication::REMOVED, $this->situacao());

        $this->actingAs($this->conta('admin'))->post(route('approvePublication', $this->aviso))->assertRedirect();

        $this->assertSame(Publication::APPROVED, $this->situacao());
        $this->assertSame(0, $this->aviso->reports()->count());
    }
}
