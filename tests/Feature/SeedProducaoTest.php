<?php

namespace Tests\Feature;

use App\Models\Community;
use App\Models\User;
use Database\Seeders\DatabaseSeeder;
use Database\Seeders\DemoSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;
use Tests\TestCase;

class SeedProducaoTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();

        // Os seeders de catálogo usam ids fixos; reinicia as sequências do banco de teste.
        foreach (['section_title', 'urgency'] as $tabela) {
            DB::statement("ALTER SEQUENCE {$tabela}_id_seq RESTART WITH 1");
        }
    }

    private function semearEmProducao(bool $demo): void
    {
        config(['app.demo' => $demo]);
        $this->app->detectEnvironment(fn () => 'production');
        $this->artisan('db:seed', ['--class' => DatabaseSeeder::class, '--force' => true])->assertSuccessful();
    }

    public function test_producao_sem_demo_cria_so_dados_de_referencia(): void
    {
        $this->semearEmProducao(false);

        $this->assertSame(0, User::count());
        $this->assertSame(0, Community::count());
        $this->assertGreaterThan(0, DB::table('incident_type')->count());
    }

    public function test_demo_em_producao_nao_tem_senha_fraca_nem_convite_previsivel(): void
    {
        $this->semearEmProducao(true);

        User::all()->each(fn (User $u) => $this->assertFalse(Hash::check('123', $u->password)));
        $this->assertSame(['Residencial Exemplo'], Community::pluck('community')->all());
        $this->assertNotSame(DemoSeeder::INVITE_CODE, Community::value('invite_code'));
    }

    public function test_pode_rodar_a_cada_boot(): void
    {
        $this->semearEmProducao(true);
        $antes = [User::count(), DB::table('incident_type')->count(), DB::table('publications')->count()];

        $this->semearEmProducao(true);

        $this->assertSame($antes, [User::count(), DB::table('incident_type')->count(), DB::table('publications')->count()]);
    }
}
