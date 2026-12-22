<?php

namespace Database\Seeders;

use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\DB;

/**
 * Dados de referência, necessários em qualquer ambiente.
 * Só preenche tabela vazia, então pode rodar a cada boot.
 */
class ReferenceSeeder extends Seeder
{
    private const TABELAS = [
        'section_title' => SectionTitleSeeder::class,
        'housing_profiles_questions' => HousingProfileQuestionsSeeder::class,
        'urgency' => UrgencySeeder::class,
        'incident_type' => IncidentSeeder::class,
    ];

    public function run(): void
    {
        foreach (self::TABELAS as $tabela => $seeder) {
            if (! DB::table($tabela)->exists()) {
                $this->call($seeder);
            }
        }
    }
}
