<?php

namespace Database\Seeders;

use App\Models\Community;
use App\Models\Publication;
use App\Models\PublicationAddress;
use App\Models\User;
use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;

/**
 * Comunidade fictícia para demonstração. Idempotente: pode rodar de novo
 * (demo:reset) e recria só as publicações da comunidade demo.
 */
class DemoSeeder extends Seeder
{
    public const COMMUNITY = 'Residencial Exemplo';
    public const INVITE_CODE = 'DEMO2026';
    public const EMAIL_MORADOR = 'morador.demo@avisaai.demo';
    public const EMAIL_SINDICO = 'sindico.demo@avisaai.demo';

    public function run(): void
    {
        if (! DB::table('incident_type')->exists()) {
            $this->call([UrgencySeeder::class, IncidentSeeder::class]);
        }

        // Fora do desenvolvimento o convite é aleatório: ninguém se cadastra na comunidade demo.
        $convite = app()->environment('local', 'testing') ? self::INVITE_CODE : Str::random(16);

        $community = Community::updateOrCreate(
            ['community' => self::COMMUNITY],
            ['active' => true, 'invite_code' => $convite]
        );

        $morador = $this->conta(self::EMAIL_MORADOR, 'Marina', 'Moradora', $community, 'morador');
        $sindico = $this->conta(self::EMAIL_SINDICO, 'Sérgio', 'Síndico', $community, 'admin');
        $vizinhos = [
            $this->conta('carla.demo@avisaai.demo', 'Carla', 'Andrade', $community, 'morador'),
            $this->conta('paulo.demo@avisaai.demo', 'Paulo', 'Nogueira', $community, 'morador'),
            $this->conta('lia.demo@avisaai.demo', 'Lia', 'Ferreira', $community, 'morador'),
        ];

        $this->limparPublicacoes($community);

        $autores = [$morador, ...$vizinhos, $sindico];

        foreach ($this->publicacoes() as $i => $p) {
            $incidente = DB::table('incident_type')->where('incident', $p['incidente'])->first();
            $quando = now()->subDays($p['dias'])->subMinutes($i * 7);
            $ocorrido = $quando->copy()->setTimezone(config('app.local_timezone'));

            $publicacao = Publication::create([
                'title' => $p['titulo'],
                'user_id' => $autores[$p['autor'] % count($autores)]->id,
                'message' => $p['mensagem'],
                'incident_id' => $incidente->id,
                'urgency_id' => $p['urgencia'] ?? $incidente->urgency_id,
                'incident_date' => $ocorrido->toDateString(),
                'incident_time' => $ocorrido->format('H:i:s'),
                'anonymous' => $p['anonima'],
                'active' => true,
                'solved' => $p['resolvida'] ?? false,
                'community_id' => $community->id,
                // Dois avisos ficam em votação; no primeiro falta um voto.
                'status' => isset($p['votos']) ? Publication::VOTING : Publication::APPROVED,
                'voting_started_at' => $quando,
                'approved_at' => isset($p['votos']) ? null : $quando,
            ]);

            foreach (array_slice($vizinhos, 1, $p['votos'] ?? 0) as $vizinho) {
                $publicacao->approvals()->create(['user_id' => $vizinho->id]);
            }

            $publicacao->forceFill(['created_at' => $quando, 'updated_at' => $quando])->save();

            PublicationAddress::create([
                'publication_id' => $publicacao->id,
                'public_place' => $p['local'],
                'number' => $p['numero'] ?? 'S/N',
                'complement' => $p['ref'] ?? 'Área comum',
            ]);
        }
    }

    private function conta(string $email, string $nome, string $sobrenome, Community $community, string $papel): User
    {
        $user = User::firstOrNew(['email' => $email]);
        $user->fill([
            'first_name' => $nome,
            'surname' => $sobrenome,
            'profile_picture' => 'img/profile-picture-placeholder.png',
            'active' => true,
        ]);
        // Senha aleatória: as contas demo só entram pelo botão /demo.
        if (! $user->exists) {
            $user->password = Str::random(40);
        }
        $user->terms_accepted_at ??= now();
        $user->is_demo = true;
        $user->forceFill(['last_seen_at' => now()]);
        $user->save();

        $user->communities()->syncWithoutDetaching([$community->id => ['role' => $papel]]);
        $user->communities()->updateExistingPivot($community->id, ['role' => $papel]);

        return $user;
    }

    private function limparPublicacoes(Community $community): void
    {
        $ids = Publication::where('community_id', $community->id)->pluck('id');

        DB::table('comments')->whereIn('publication_id', $ids)->delete();
        DB::table('publication_media')->whereIn('publication_id', $ids)->delete();
        DB::table('publication_address')->whereIn('publication_id', $ids)->delete();
        Publication::whereIn('id', $ids)->delete();
    }

    /**
     * @return array<int, array<string, mixed>>
     */
    private function publicacoes(): array
    {
        return [
            ['titulo' => 'Portão da garagem não está fechando', 'mensagem' => 'O portão da garagem para no meio e fica aberto. Aconteceu duas vezes hoje.', 'incidente' => 'Atividade suspeita', 'urgencia' => 2, 'autor' => 1, 'anonima' => false, 'dias' => 0, 'local' => 'Entrada da garagem', 'votos' => 2],
            ['titulo' => 'Infiltração na parede da escada', 'mensagem' => 'A parede da escada do bloco B está úmida e a tinta começou a soltar.', 'incidente' => 'Alagamento', 'urgencia' => 1, 'autor' => 3, 'anonima' => true, 'dias' => 0, 'local' => 'Escada do bloco B', 'votos' => 0],
            ['titulo' => 'Vazamento na garagem do bloco B', 'mensagem' => 'Há água escorrendo do teto da garagem, perto da vaga 14. Já formou uma poça grande e o chão está escorregadio. Parece vir do apartamento de cima.', 'incidente' => 'Alagamento', 'urgencia' => 3, 'autor' => 1, 'anonima' => false, 'dias' => 1, 'local' => 'Garagem térrea, bloco B', 'ref' => 'perto da vaga 14'],
            ['titulo' => 'Lâmpada queimada no corredor do 3º andar', 'mensagem' => 'A lâmpada do corredor do terceiro andar do bloco A queimou há uma semana. À noite fica bem escuro perto da escada.', 'incidente' => 'Falta de iluminação pública', 'autor' => 0, 'anonima' => false, 'dias' => 2, 'local' => 'Corredor do 3º andar, bloco A'],
            ['titulo' => 'Barulho de festa depois da meia-noite', 'mensagem' => 'Som alto vindo do salão de festas até as 2h da manhã de sábado. Crianças e idosos do prédio não conseguiram dormir.', 'incidente' => 'Perturbação do sossego', 'autor' => 2, 'anonima' => true, 'dias' => 3, 'local' => 'Salão de festas'],
            ['titulo' => 'Assembleia ordinária na quinta-feira', 'mensagem' => 'Lembrete: assembleia ordinária na quinta, às 19h30, no salão de festas. Pauta: prestação de contas, reforma da portaria e eleição de subsíndico.', 'incidente' => 'Perturbação do sossego', 'urgencia' => 1, 'autor' => 4, 'anonima' => false, 'dias' => 4, 'local' => 'Salão de festas', 'ref' => 'quinta, 19h30'],
            ['titulo' => 'Bicicleta furtada do bicicletário', 'mensagem' => 'Minha bicicleta azul foi levada do bicicletário entre ontem à noite e hoje cedo. O cadeado foi cortado. Alguém viu algo?', 'incidente' => 'Furto', 'autor' => 3, 'anonima' => false, 'dias' => 5, 'local' => 'Bicicletário', 'ref' => 'ao lado da portaria'],
            ['titulo' => 'Pessoa estranha tentando entrar pelo portão lateral', 'mensagem' => 'Vi alguém desconhecido forçando o portão lateral por volta das 22h. Saiu quando acendi a luz da varanda. Prefiro não me identificar.', 'incidente' => 'Atividade suspeita', 'autor' => 1, 'anonima' => true, 'dias' => 6, 'local' => 'Portão lateral', 'numero' => 'S/N'],
            ['titulo' => 'Pichação na parede do playground', 'mensagem' => 'Apareceram pichações na parede externa do playground durante a madrugada. Vale registrar e pedir pintura.', 'incidente' => 'Vandalismo', 'autor' => 2, 'anonima' => false, 'dias' => 8, 'local' => 'Playground', 'resolvida' => true],
            ['titulo' => 'Cachorro solto na área comum', 'mensagem' => 'Um cachorro de porte grande está circulando solto perto da piscina, sem guia. Há crianças brincando por ali no fim da tarde.', 'incidente' => 'Presença de animais perigosos', 'autor' => 3, 'anonima' => true, 'dias' => 10, 'local' => 'Área da piscina'],
            ['titulo' => 'Cheiro de fumaça vindo do 5º andar', 'mensagem' => 'Senti cheiro forte de queimado perto do elevador do bloco B. Acabou sendo comida esquecida no fogo, mas vale lembrar que o extintor do andar está vencido.', 'incidente' => 'Incêndio', 'urgencia' => 2, 'autor' => 0, 'anonima' => false, 'dias' => 12, 'local' => 'Elevador, bloco B', 'resolvida' => true],
            ['titulo' => 'Entregador sem identificação circulando nos blocos', 'mensagem' => 'Um rapaz sem crachá bateu em várias portas dizendo ser de entrega, mas sem pacote. A portaria não tinha autorizado a entrada.', 'incidente' => 'Atividade suspeita', 'autor' => 2, 'anonima' => false, 'dias' => 15, 'local' => 'Blocos A e B'],
            ['titulo' => 'Carro estacionado na vaga de visitantes há dias', 'mensagem' => 'Um carro cinza sem placa legível está parado na vaga de visitantes há mais de uma semana. Pode ser abandonado.', 'incidente' => 'Atividade suspeita', 'urgencia' => 1, 'autor' => 1, 'anonima' => false, 'dias' => 19, 'local' => 'Vagas de visitantes'],
            ['titulo' => 'Reforma barulhenta fora do horário permitido', 'mensagem' => 'Obra no apartamento 204 começou às 7h num domingo. O regimento só permite obras em dias úteis, das 8h às 17h.', 'incidente' => 'Perturbação do sossego', 'autor' => 3, 'anonima' => true, 'dias' => 22, 'local' => 'Bloco B, 2º andar', 'resolvida' => true],
        ];
    }
}
