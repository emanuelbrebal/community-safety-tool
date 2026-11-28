<?php

namespace App\Console\Commands;

use App\Models\Admin;
use App\Models\Community;
use Illuminate\Console\Command;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Validator;

class MakeAdmin extends Command
{
    protected $signature = 'app:make-admin
        {email : E-mail do administrador}
        {community : ID ou nome de uma comunidade existente}
        {--first-name= : Nome}
        {--surname= : Sobrenome}
        {--cpf= : CPF (campo obrigatório no schema atual)}
        {--mobile= : Celular (campo obrigatório no schema atual)}
        {--password= : Senha (se omitida, será perguntada)}';

    protected $description = 'Cria um administrador para uma comunidade existente';

    public function handle(): int
    {
        $community = $this->findCommunity((string) $this->argument('community'));

        if (! $community) {
            $this->error('Comunidade não encontrada.');

            return self::FAILURE;
        }

        $data = [
            'email' => $this->argument('email'),
            'first_name' => $this->option('first-name') ?? $this->ask('Nome'),
            'surname' => $this->option('surname') ?? $this->ask('Sobrenome'),
            'cpf' => $this->option('cpf') ?? $this->ask('CPF'),
            'mobile_number' => $this->option('mobile') ?? $this->ask('Celular'),
            'password' => $this->option('password') ?? $this->secret('Senha'),
        ];

        $validator = Validator::make($data, [
            'email' => ['required', 'email', 'unique:admin,email'],
            'first_name' => ['required', 'string', 'max:255'],
            'surname' => ['required', 'string', 'max:255'],
            'cpf' => ['required', 'string', 'max:255', 'unique:admin,cpf'],
            'mobile_number' => ['required', 'string', 'max:255'],
            'password' => ['required', 'string', 'min:8'],
        ]);

        if ($validator->fails()) {
            foreach ($validator->errors()->all() as $message) {
                $this->error($message);
            }

            return self::FAILURE;
        }

        Admin::create([
            ...$data,
            'password' => Hash::make($data['password']),
            'community_id' => $community->id,
            'profile_picture' => 'img/admin-placeholder.png',
        ]);

        $this->info("Administrador {$data['email']} criado na comunidade \"{$community->community}\".");

        return self::SUCCESS;
    }

    private function findCommunity(string $value): ?Community
    {
        if (ctype_digit($value)) {
            return Community::find((int) $value);
        }

        return Community::where('community', $value)->first();
    }
}
