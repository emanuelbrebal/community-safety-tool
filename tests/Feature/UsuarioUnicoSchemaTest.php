<?php

namespace Tests\Feature;

use App\Models\Community;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Artisan;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Schema;
use Tests\TestCase;

class UsuarioUnicoSchemaTest extends TestCase
{
    use RefreshDatabase;

    private function novoUsuario(string $sufixo): User
    {
        return User::create([
            'first_name' => "Pessoa {$sufixo}",
            'surname' => 'Teste',
            'cpf' => "cpf-{$sufixo}",
            'email' => "pessoa{$sufixo}@example.com",
            'mobile_number' => '82900000000',
            'password' => 'senha-forte-123',
        ]);
    }

    public function test_is_admin_of_e_communities_refletem_o_papel_por_comunidade(): void
    {
        $a = Community::create(['community' => 'A', 'active' => true]);
        $b = Community::create(['community' => 'B', 'active' => true]);
        $c = Community::create(['community' => 'C', 'active' => true]);

        $user = $this->novoUsuario('1');
        $user->communities()->attach($a->id, ['role' => 'admin']);
        $user->communities()->attach($b->id, ['role' => 'morador']);

        $this->assertTrue($user->isAdminOf($a));
        $this->assertTrue($user->isAdminOf($a->id));
        $this->assertFalse($user->isAdminOf($b));
        $this->assertFalse($user->isAdminOf($c));
        $this->assertTrue($user->isMemberOf($b));
        $this->assertFalse($user->isMemberOf($c));
        $this->assertEqualsCanonicalizing([$a->id, $b->id], $user->communities()->pluck('communities.id')->all());
        $this->assertSame($a->id, $a->users()->wherePivot('role', 'admin')->first()->pivot->community_id);
    }

    public function test_um_usuario_nao_tem_o_mesmo_vinculo_duas_vezes(): void
    {
        $a = Community::create(['community' => 'A', 'active' => true]);
        $user = $this->novoUsuario('2');
        $user->communities()->attach($a->id, ['role' => 'morador']);

        $this->expectException(\Illuminate\Database\QueryException::class);
        $user->communities()->attach($a->id, ['role' => 'admin']);
    }

    public function test_tabelas_redundantes_foram_removidas_e_colunas_existem(): void
    {
        $this->assertFalse(Schema::hasTable('admin'));
        $this->assertFalse(Schema::hasTable('users_publications'));
        $this->assertFalse(Schema::hasTable('users_comments'));
        $this->assertTrue(Schema::hasTable('community_user'));
        $this->assertTrue(Schema::hasColumn('comments', 'user_id'));
        $this->assertContains(Schema::getColumnType('publications', 'user_id'), ['bigint', 'int8']);
    }

    public function test_publicacao_exige_usuario_existente(): void
    {
        $user = $this->novoUsuario('3');
        $comunidade = Community::create(['community' => 'A', 'active' => true]);
        $urgenciaId = DB::table('urgency')->insertGetId(['urgency' => 'x', 'color' => '#000', 'description' => 'x']);
        $incidenteId = DB::table('incident_type')->insertGetId(['incident' => 'x', 'description' => 'x', 'urgency_id' => $urgenciaId]);

        $dados = [
            'title' => 't', 'message' => 'm', 'incident_id' => $incidenteId, 'urgency_id' => $urgenciaId,
            'incident_date' => '2026-01-01', 'incident_time' => '10:00:00', 'anonymous' => false,
            'community_id' => $comunidade->id,
        ];

        DB::table('publications')->insert($dados + ['user_id' => $user->id]);
        $this->assertSame(1, DB::table('publications')->count());

        $this->expectException(\Illuminate\Database\QueryException::class);
        DB::table('publications')->insert($dados + ['user_id' => 999999]);
    }

    public function test_migration_converte_dados_antigos_e_o_down_restaura(): void
    {
        // Volta ao esquema antigo (admin, users_publications, users_comments, user_id string).
        Artisan::call('migrate:rollback', ['--step' => 1]);
        $this->assertTrue(Schema::hasTable('admin'));

        $now = now();
        DB::table('genders')->insert(['id' => 1, 'gender' => 'Outro']);
        DB::table('communities')->insert([
            ['id' => 1, 'community' => 'Alfa', 'active' => true],
            ['id' => 2, 'community' => 'Beta', 'active' => true],
        ]);

        $baseUser = fn ($id, $email, $cpf) => [
            'id' => $id, 'first_name' => "U{$id}", 'surname' => 'S', 'cpf' => $cpf, 'gender_id' => 1,
            'email' => $email, 'mobile_number' => '1', 'born_date' => '1990-01-01',
            'password' => Hash::make('x'), 'active' => true, 'created_at' => $now, 'updated_at' => $now,
        ];
        DB::table('users')->insert([
            $baseUser(1, 'morador@example.com', 'c1'),
            $baseUser(2, 'ambos@example.com', 'c2'),
        ]);
        DB::table('addresses')->insert([
            ['community_id' => 1, 'zip_code' => '1', 'state' => 'AL', 'municipality' => 'M', 'district' => 'D', 'user_id' => 1],
            ['community_id' => 1, 'zip_code' => '1', 'state' => 'AL', 'municipality' => 'M', 'district' => 'D', 'user_id' => 2],
        ]);

        $baseAdmin = fn ($email, $cpf, $comunidade) => [
            'cpf' => $cpf, 'first_name' => 'Adm', 'surname' => 'S', 'email' => $email, 'mobile_number' => '1',
            'password' => Hash::make('segredo'), 'community_id' => $comunidade, 'profile_picture' => 'img/a.png',
            'active' => true, 'created_at' => $now, 'updated_at' => $now,
        ];
        DB::table('admin')->insert([
            $baseAdmin('so-admin@example.com', 'a1', 2),
            $baseAdmin('ambos@example.com', 'a2', 1), // mesmo e-mail de um morador existente
        ]);

        $urgenciaId = DB::table('urgency')->insertGetId(['urgency' => 'x', 'color' => '#000', 'description' => 'x']);
        $incidenteId = DB::table('incident_type')->insertGetId(['incident' => 'x', 'description' => 'x', 'urgency_id' => $urgenciaId]);
        $publicacaoId = DB::table('publications')->insertGetId([
            'title' => 't', 'user_id' => '1', 'message' => 'm', 'incident_id' => $incidenteId, 'urgency_id' => $urgenciaId,
            'incident_date' => '2026-01-01', 'incident_time' => '10:00:00', 'anonymous' => false, 'community_id' => 1,
        ]);
        $comentarioId = DB::table('comments')->insertGetId(['message' => 'oi', 'publication_id' => $publicacaoId]);
        DB::table('users_comments')->insert(['user_id' => 2, 'comment_id' => $comentarioId]);

        Artisan::call('migrate');

        $this->assertFalse(Schema::hasTable('admin'));
        $this->assertSame(3, DB::table('users')->count(), 'admin com e-mail repetido reaproveita o usuário');

        $soAdmin = DB::table('users')->where('email', 'so-admin@example.com')->first();
        $this->assertNull($soAdmin->gender_id);
        $this->assertTrue(Hash::check('segredo', $soAdmin->password), 'o hash da senha é preservado');
        $this->assertDatabaseHas('community_user', ['user_id' => $soAdmin->id, 'community_id' => 2, 'role' => 'admin']);

        $this->assertDatabaseHas('community_user', ['user_id' => 1, 'community_id' => 1, 'role' => 'morador']);
        $this->assertDatabaseHas('community_user', ['user_id' => 2, 'community_id' => 1, 'role' => 'admin']);
        $this->assertDatabaseMissing('community_user', ['user_id' => 2, 'role' => 'morador']);

        $this->assertSame(1, (int) DB::table('publications')->value('user_id'));
        $this->assertSame(2, (int) DB::table('comments')->value('user_id'));

        // down(): o esquema antigo volta com os admins.
        Artisan::call('migrate:rollback', ['--step' => 1]);
        $this->assertTrue(Schema::hasTable('admin'));
        $this->assertSame(2, DB::table('admin')->count());
        $this->assertSame('1', (string) DB::table('publications')->value('user_id'));
        $this->assertSame(1, DB::table('users_publications')->count());
        $this->assertSame(1, DB::table('users_comments')->count());
        $this->assertDatabaseMissing('users', ['email' => 'so-admin@example.com']);

        Artisan::call('migrate');
        $this->assertFalse(Schema::hasTable('admin'));
    }

    public function test_login_de_admin_funciona_com_o_usuario_unico(): void
    {
        $a = Community::create(['community' => 'A', 'active' => true]);
        $b = Community::create(['community' => 'B', 'active' => true]);
        $user = $this->novoUsuario('9');
        $user->communities()->attach($a->id, ['role' => 'admin']);

        $this->post('/admin/login-post', [
            'guard' => 'admin', 'community_id' => $a->id, 'cpf' => 'cpf-9', 'password' => 'senha-forte-123',
        ])->assertRedirect(route('redirectHome'));
        $this->assertAuthenticatedAs(\App\Models\Admin::find($user->id), 'admin');

        \Illuminate\Support\Facades\Auth::guard('admin')->logout();

        $this->post('/admin/login-post', [
            'guard' => 'admin', 'community_id' => $b->id, 'cpf' => 'cpf-9', 'password' => 'senha-forte-123',
        ]);
        $this->assertGuest('admin');
    }
}
