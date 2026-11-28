<?php

namespace App\Console\Commands;

use Database\Seeders\DemoSeeder;
use Illuminate\Console\Command;

class DemoReset extends Command
{
    protected $signature = 'demo:reset';

    protected $description = 'Recria os dados da comunidade de demonstração (só com APP_DEMO=true)';

    public function handle(): int
    {
        if (! config('app.demo')) {
            $this->error('APP_DEMO está desligado; nada foi alterado.');

            return self::FAILURE;
        }

        $this->call('db:seed', ['--class' => DemoSeeder::class, '--force' => true]);
        $this->info('Dados de demonstração recriados.');

        return self::SUCCESS;
    }
}
