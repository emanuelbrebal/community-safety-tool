<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;

/**
 * O seeder só preenche tabela vazia; quem já está no ar recebe os tipos por aqui.
 */
return new class extends Migration
{
    private const TIPOS = [
        ['incident' => 'Manutenção', 'description' => 'Algo quebrado, vazando ou com defeito na área comum.', 'urgency_id' => 2],
        ['incident' => 'Outro', 'description' => 'O que não cabe nos outros tipos, como um comunicado.', 'urgency_id' => 1],
    ];

    public function up(): void
    {
        // Instalação nova: o seeder já traz os dois.
        if (! DB::table('incident_type')->exists()) {
            return;
        }

        $urgencias = DB::table('urgency')->pluck('id');

        foreach (self::TIPOS as $tipo) {
            if ($urgencias->contains($tipo['urgency_id']) && ! DB::table('incident_type')->where('incident', $tipo['incident'])->exists()) {
                DB::table('incident_type')->insert($tipo);
            }
        }
    }

    public function down(): void
    {
        // Só tira o que nenhum aviso usa.
        DB::table('incident_type')
            ->whereIn('incident', array_column(self::TIPOS, 'incident'))
            ->whereNotIn('id', DB::table('publications')->select('incident_id'))
            ->delete();
    }
};
