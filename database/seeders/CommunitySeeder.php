<?php

namespace Database\Seeders;

use Illuminate\Database\Console\Seeds\WithoutModelEvents;
use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\DB;

class CommunitySeeder extends Seeder
{
    /**
     * Run the database seeds.
     */
    public function run(): void
    {
        $communities = [
            [
                'community' => "Vale do Reginaldo",
                'active' => true,
                'invite_code' => 'VALE2026'
            ],
            [
                'community' => "Grota do Cigano",
                'active' => true,
                'invite_code' => 'GROTA2026'
            ],
            [
                'community' => "Grota da Alegria B",
                'active' => true,
                'invite_code' => 'ALEGRIA2026'
            ],
            [
                'community' => "Vila Brejal",
                'active' => true,
                'invite_code' => 'BREJAL2026'
            ],
            [
                'community' => "Área Vulnerabilizada do Vergel",
                'active' => true,
                'invite_code' => 'VERGEL2026'
            ],
            [
                'community' => "Conjunto Paraíso do Horto",
                'active' => true,
                'invite_code' => 'HORTO2026'
            ],
            [
                'community' => "Grota do Moreira",
                'active' => true,
                'invite_code' => 'CODIGO7'
            ],
            [
                'community' => "Chã de Bebedouro A",
                'active' => true,
                'invite_code' => 'CODIGO8'
            ],
            [
                'community' => "Alto São Rafael",
                'active' => true,
                'invite_code' => 'CODIGO9'
            ],
            [
                'community' => "Grota do Rafael",
                'active' => true,
                'invite_code' => 'CODIGO10'
            ]
        ];

        DB::table('communities')->insert($communities);
    }
}
