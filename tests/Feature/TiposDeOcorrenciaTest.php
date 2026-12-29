<?php

namespace Tests\Feature;

use App\Models\Community;
use App\Models\Incident;
use App\Models\User;
use Database\Seeders\ReferenceSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\DB;
use Inertia\Testing\AssertableInertia as Assert;
use Tests\TestCase;

class TiposDeOcorrenciaTest extends TestCase
{
    use RefreshDatabase;

    private const NOVOS = ['Manutenção', 'Outro'];

    protected function setUp(): void
    {
        parent::setUp();

        foreach (['section_title', 'urgency'] as $tabela) {
            DB::statement("ALTER SEQUENCE {$tabela}_id_seq RESTART WITH 1");
        }
        $this->seed(ReferenceSeeder::class);
    }

    public function test_formulario_oferece_manutencao_e_deixa_outro_por_ultimo(): void
    {
        $comunidade = Community::create(['community' => 'A', 'active' => true]);
        $morador = User::create([
            'first_name' => 'Ana', 'surname' => 'T', 'email' => 'ana@example.com',
            'mobile_number' => '1', 'password' => 'senha-forte-123',
        ]);
        $morador->communities()->attach($comunidade->id, ['role' => 'morador']);

        $this->actingAs($morador)->get('/publication/create')->assertInertia(
            fn (Assert $page) => $page->where('incidents', function ($tipos) {
                $nomes = collect($tipos)->pluck('incident');

                return $nomes->contains('Manutenção') && $nomes->last() === 'Outro';
            })
        );
    }

    public function test_banco_que_ja_esta_no_ar_recebe_os_tipos_uma_vez_so(): void
    {
        Incident::whereIn('incident', self::NOVOS)->delete();
        $migration = require database_path('migrations/2026_12_29_000001_add_maintenance_and_other_incident_types.php');

        $migration->up();
        $migration->up();

        $this->assertSame(2, Incident::whereIn('incident', self::NOVOS)->count());
    }
}
