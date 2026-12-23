<?php

namespace Tests\Feature;

use App\Models\Community;
use App\Models\Publication;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\DB;
use Tests\TestCase;

/**
 * Matriz de permissões por papel e por comunidade (Policies + community_user).
 */
class PermissoesTest extends TestCase
{
    use RefreshDatabase;

    private Community $a;
    private Community $b;
    private User $moradorA1;
    private User $moradorA2;
    private User $adminA;
    private User $adminB;
    private Publication $publicacaoA1;

    protected function setUp(): void
    {
        parent::setUp();

        $this->a = Community::create(['community' => 'A', 'active' => true]);
        $this->b = Community::create(['community' => 'B', 'active' => true]);

        $this->moradorA1 = $this->usuario('m1', $this->a, 'morador');
        $this->moradorA2 = $this->usuario('m2', $this->a, 'morador');
        $this->adminA = $this->usuario('adma', $this->a, 'admin');
        $this->adminB = $this->usuario('admb', $this->b, 'admin');

        $urgenciaId = DB::table('urgency')->insertGetId(['urgency' => 'x', 'color' => '#000', 'description' => 'x']);
        $incidenteId = DB::table('incident_type')->insertGetId(['incident' => 'x', 'description' => 'x', 'urgency_id' => $urgenciaId]);

        $this->publicacaoA1 = Publication::create([
            'title' => 't', 'user_id' => $this->moradorA1->id, 'message' => 'm',
            'incident_id' => $incidenteId, 'urgency_id' => $urgenciaId,
            'incident_date' => '2026-01-01', 'incident_time' => '10:00:00',
            'anonymous' => false, 'active' => true, 'solved' => false, 'community_id' => $this->a->id,
            'status' => Publication::APPROVED,
            'approved_at' => now(),
        ]);
    }

    private function usuario(string $nome, Community $comunidade, string $papel): User
    {
        $user = User::create([
            'first_name' => $nome, 'surname' => 'T', 'email' => "{$nome}@example.com",
            'mobile_number' => '1', 'password' => 'senha-forte-123',
        ]);
        $user->communities()->attach($comunidade->id, ['role' => $papel]);

        return $user;
    }

    public function test_visitante_e_mandado_para_o_login(): void
    {
        $this->post("/deactivate-publication/{$this->publicacaoA1->id}")->assertRedirect(route('redirectLoginUser'));
        $this->get('/list-users')->assertRedirect(route('redirectLoginUser'));
    }

    public function test_morador_edita_e_desativa_so_o_que_e_dele(): void
    {
        $this->actingAs($this->moradorA1)
            ->post("/deactivate-publication/{$this->publicacaoA1->id}")->assertRedirect();
        $this->assertFalse((bool) $this->publicacaoA1->fresh()->active);

        $this->actingAs($this->moradorA1)->post("/reactivate-publication/{$this->publicacaoA1->id}")->assertRedirect();
        $this->assertTrue((bool) $this->publicacaoA1->fresh()->active);

        $this->actingAs($this->moradorA2)
            ->post("/deactivate-publication/{$this->publicacaoA1->id}")->assertForbidden();
        $this->actingAs($this->moradorA2)
            ->get("/update-publication/{$this->publicacaoA1->id}")->assertForbidden();
        $this->actingAs($this->moradorA2)
            ->post("/update-publication-post/{$this->publicacaoA1->id}")->assertForbidden();
        $this->assertTrue((bool) $this->publicacaoA1->fresh()->active);
    }

    public function test_admin_age_na_propria_comunidade_e_recebe_403_em_outra(): void
    {
        $this->actingAs($this->adminA)
            ->post("/contact-authorities/{$this->publicacaoA1->id}")->assertRedirect();
        $this->assertTrue((bool) $this->publicacaoA1->fresh()->solved);

        $this->actingAs($this->adminA)
            ->post("/deactivate-publication/{$this->publicacaoA1->id}")->assertRedirect();
        $this->assertFalse((bool) $this->publicacaoA1->fresh()->active);

        $this->actingAs($this->adminB)
            ->post("/reactivate-publication/{$this->publicacaoA1->id}")->assertForbidden();
        $this->actingAs($this->adminB)
            ->post("/contact-authorities/{$this->publicacaoA1->id}")->assertForbidden();
    }

    public function test_morador_nao_muda_status_da_propria_publicacao(): void
    {
        $this->actingAs($this->moradorA1)
            ->post("/contact-authorities/{$this->publicacaoA1->id}")->assertForbidden();
    }

    public function test_banimento_e_restrito_a_admin_da_comunidade_e_ninguem_bane_a_si_mesmo(): void
    {
        $this->actingAs($this->moradorA1)->post("/ban-user/{$this->moradorA2->id}")->assertForbidden();
        $this->actingAs($this->adminB)->post("/ban-user/{$this->moradorA2->id}")->assertForbidden();

        $this->actingAs($this->adminA)->post("/ban-user/{$this->adminA->id}")->assertForbidden();
        $this->actingAs($this->moradorA1)->post("/ban-user/{$this->moradorA1->id}")->assertForbidden();
        $this->assertTrue((bool) $this->adminA->fresh()->active);

        $this->actingAs($this->adminA)->post("/ban-user/{$this->moradorA2->id}")->assertRedirect();
        $this->assertFalse((bool) $this->moradorA2->fresh()->active);

        $this->actingAs($this->adminA)->post("/unban-user/{$this->moradorA2->id}")->assertRedirect();
        $this->assertTrue((bool) $this->moradorA2->fresh()->active);
    }

    public function test_edicao_de_usuario_so_o_proprio_ou_admin_da_comunidade(): void
    {
        $this->actingAs($this->moradorA1)->get("/update-user/{$this->moradorA1->id}")->assertOk();
        $this->actingAs($this->moradorA1)->get("/update-user/{$this->moradorA2->id}")->assertForbidden();
        $this->actingAs($this->adminA)->get("/update-user/{$this->moradorA2->id}")->assertOk();
        $this->actingAs($this->adminB)->get("/update-user/{$this->moradorA2->id}")->assertForbidden();
    }

    public function test_morador_que_salva_o_proprio_perfil_volta_ao_perfil_e_sindico_a_lista(): void
    {
        $dados = ['first_name' => 'Novo', 'surname' => 'Nome', 'email' => $this->moradorA1->email];

        $this->actingAs($this->moradorA1)
            ->post("/update-user-post/{$this->moradorA1->id}", $dados)
            ->assertRedirect(route('redirectUpdateUser', $this->moradorA1));
        $this->actingAs($this->moradorA1)->get(route('redirectUpdateUser', $this->moradorA1))->assertOk();

        $this->actingAs($this->moradorA1)
            ->post("/update-user-housing-profile-post/{$this->moradorA1->id}", ['housing_questions' => []])
            ->assertRedirect(route('redirectUpdateUser', $this->moradorA1));

        $this->actingAs($this->adminA)
            ->post("/update-user-post/{$this->moradorA2->id}", ['first_name' => 'X', 'surname' => 'Y', 'email' => $this->moradorA2->email])
            ->assertRedirect(route('redirectListUsers'));
    }

    public function test_admin_nao_desativa_outro_admin_de_outra_comunidade(): void
    {
        $this->actingAs($this->adminA)->post("/deactivate-admin/{$this->adminB->id}")->assertForbidden();
        $this->actingAs($this->adminA)->post("/update-admin-post/{$this->adminB->id}")->assertForbidden();
    }

    public function test_listagem_de_usuarios_so_para_admin_e_so_da_propria_comunidade(): void
    {
        $this->actingAs($this->moradorA1)->get('/list-users')->assertForbidden();

        $this->actingAs($this->adminB)->get('/list-users')->assertOk()
            ->assertInertia(function ($page) {
                $props = $page->toArray()['props'];
                $this->assertCount(0, $props['users']);
                $this->assertCount(1, $props['admins']);
                $this->assertSame($this->adminB->id, $props['admins'][0]['id']);
            });

        $this->actingAs($this->adminA)->get('/list-users')->assertOk()
            ->assertInertia(fn ($page) => $this->assertCount(2, $page->toArray()['props']['users']));
    }

    public function test_usuario_banido_nao_age_e_perde_a_sessao_na_home(): void
    {
        $this->moradorA1->update(['active' => false]);

        $this->actingAs($this->moradorA1)->post("/deactivate-publication/{$this->publicacaoA1->id}")->assertForbidden();
        $this->actingAs($this->moradorA1)->get('/feed')->assertRedirect(route('redirectLoginUser'));
        $this->assertGuest();
    }

    public function test_home_escolhe_a_tela_pelo_papel(): void
    {
        $this->actingAs($this->moradorA1)->get('/feed')->assertInertia(fn ($p) => $p->component('Home'));
        $this->actingAs($this->adminA)->get('/feed')->assertInertia(fn ($p) => $p->component('AdminHome'));
    }

    public function test_nao_ha_resquicios_dos_guards_e_rotas_antigas(): void
    {
        $this->assertSame(['web'], array_keys(config('auth.guards')));
        $this->get('/admin/login')->assertNotFound();
        $this->post('/admin/login-post')->assertStatus(404);
    }
}
