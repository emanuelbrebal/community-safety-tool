# ComunidadeAlerta

[![CI](https://github.com/emanuelbrebal/community-safety-tool/actions/workflows/ci.yml/badge.svg)](https://github.com/emanuelbrebal/community-safety-tool/actions/workflows/ci.yml)

Quadro de avisos digital para condomínios e comunidades. Moradores registram ocorrências (vazamento, lâmpada queimada, barulho, segurança) em um lugar organizado e fácil de achar, em vez de perdê-las no histórico de um grupo de WhatsApp. A publicação pode ser anônima.

> **Status: em reformulação.** O projeto nasceu como trabalho acadêmico e está sendo refeito como projeto de portfólio. O plano está nas [Milestones](https://github.com/emanuelbrebal/community-safety-tool/milestones) do repositório. Este README descreve só o que existe no código hoje.

## O que já funciona

- Cadastro por código de convite da comunidade (nome, e-mail, senha e aceite dos termos) e login por e-mail e senha.
- Painel de administrador por comunidade (administrador é um usuário com papel `admin` na comunidade), no mesmo login.
- Publicação de ocorrência com título, mensagem, tipo de incidente, urgência, data e hora, endereço, imagem e opção de publicar de forma anônima.
- Edição, desativação e reativação de publicações.
- Marcação de publicação como resolvida ("contatar autoridades").
- Listagem de usuários e banimento/desbanimento pelo administrador.
- Edição de dados pessoais do usuário.

## O que ainda não existe

Comentários, curtidas, histórico de status, notificações e qualquer mapa de ocorrências **não** estão implementados. O que está previsto (e em que ordem) fica nas Milestones, não neste README.

## Stack

- PHP ^8.2 e Laravel ^12.0
- Inertia.js (`inertia-laravel` ^2.0) com Vue ^3.5
- Tailwind CSS ^4.1 e Bootstrap ^5.3
- Vite ^6.3
- Ziggy ^2.5 (rotas nomeadas no front)
- Banco: o padrão em `config/database.php` é SQLite; as migrations foram escritas com PostgreSQL em mente

## Como rodar

Com Docker e [Laravel Sail](https://laravel.com/docs/sail) (PostgreSQL incluso):

```bash
cp .env.example .env
composer install && npm install
./vendor/bin/sail up -d
./vendor/bin/sail artisan key:generate && ./vendor/bin/sail artisan migrate:fresh --seed
```

Depois rode `./vendor/bin/sail npm run dev` e acesse `http://localhost`.

Sem Docker: aponte `DB_HOST=127.0.0.1` (e usuário/senha/banco) no `.env` para um PostgreSQL local, rode `php artisan key:generate`, `php artisan migrate:fresh --seed`, `npm run dev` e `php artisan serve`.

Observações:

- O `.env.example` usa `SESSION_DRIVER=file`, porque o projeto não tem migration da tabela `sessions`.
- `npm run build` em clone limpo depende de `php artisan storage:link` e de imagens que hoje não estão versionadas (ex.: `storage/app/public/img/Logo Comunidade Alerta Login.png`); sem elas o build falha.
- Os seeders criam contas de desenvolvimento com senha fraca (`admin1@email.com` e `user1@email.com`, senha `123`) e códigos de convite fixos (ex.: `VALE2026`); não use em produção.

## Modo demonstração

Com `APP_DEMO=true` no `.env`, `php artisan db:seed` também cria a comunidade fictícia "Residencial Exemplo" (código de convite `DEMO2026`) com contas de morador e síndico e 12 publicações. As rotas `POST /demo/morador` e `POST /demo/sindico` entram nessas contas sem senha; com `APP_DEMO=false` elas retornam 404. `php artisan demo:reset` recria os dados e roda uma vez por dia no scheduler quando o modo demo está ligado. As contas demo não trocam senha nem e-mail.

## Contribuindo

Veja o [CONTRIBUTING.md](CONTRIBUTING.md) (disponível após o merge da issue F0-02) para o padrão de commits e branches.

## Licença

Não há arquivo de licença no repositório (o `composer.json` herda "MIT" do esqueleto do Laravel; a licença do projeto ainda precisa ser decidida).
