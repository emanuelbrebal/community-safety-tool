<?php

namespace Database\Seeders;

use App\Models\User;
use Illuminate\Database\Seeder;

class DatabaseSeeder extends Seeder
{
    /**
     * Seed the application's database.
     */
    public function run(): void
    {
        $this->call(ReferenceSeeder::class);

        // Contas e convites previsíveis: só em desenvolvimento e testes.
        if (app()->environment('local', 'testing')) {
            $this->call([
                CommunitySeeder::class,
                AdminSeeder::class,
                UserSeeder::class,
            ]);
        }

        if (config('app.demo')) {
            $this->call(DemoSeeder::class);
        }
    }
}
