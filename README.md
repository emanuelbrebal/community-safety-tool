# Avisa Aí

[![CI](https://github.com/emanuelbrebal/community-safety-tool/actions/workflows/ci.yml/badge.svg)](https://github.com/emanuelbrebal/community-safety-tool/actions/workflows/ci.yml)

Quadro de avisos digital para condomínios e comunidades. Moradores registram ocorrências (vazamento, lâmpada queimada, barulho, segurança) em um lugar organizado e fácil de achar, em vez de perdê-las no histórico de um grupo de WhatsApp. A publicação pode ser anônima.

> **Status: em reformulação.** O projeto nasceu como trabalho acadêmico e está sendo refeito como projeto de portfólio. O plano está nas [Milestones](https://github.com/emanuelbrebal/community-safety-tool/milestones) do repositório. Este README descreve só o que existe no código hoje.

![Landing do Avisa Aí](docs/screenshots/01-landing-desktop.png)

## O que já funciona

- Cadastro por código de convite da comunidade (nome, e-mail, senha e aceite dos termos) e login por e-mail e senha.
- Painel de administrador por comunidade (administrador é um usuário com papel `admin` na comunidade), no mesmo login.
- Landing pública em `/` (Blade, fora do Inertia); o quadro de avisos fica em `/feed`.
- Anonimato garantido no servidor: o autor de uma publicação anônima não chega nas props do navegador do morador (só ao admin da comunidade).
- Permissões por comunidade com Policies (`PublicationPolicy`, `UserPolicy`).
- Publicação de ocorrência com título, mensagem, tipo de incidente, urgência, data e hora, endereço, imagem e opção de publicar de forma anônima.
- Edição, desativação e reativação de publicações.
- Marcação de publicação como resolvida ("contatar autoridades").
- Votação: o aviso de um morador só entra no quadro quando o administrador aprova ou quando 3 moradores aprovam (o autor não conta). O administrador pode rejeitar; sem aprovação, o aviso expira em 7 dias; editar volta para votação. Avisos do administrador entram direto.
- Denúncia: um aviso publicado sai do quadro quando metade + 1 dos moradores ativos (acesso nos últimos 30 dias; o autor não conta) o denuncia, com piso de 3. O administrador pode restaurar.
- Listagem de usuários e banimento/desbanimento pelo administrador.
- Edição de dados pessoais do usuário.

## O que ainda não existe

Comentários, curtidas, histórico de status, notificações e qualquer mapa de ocorrências **não** estão implementados. O que está previsto (e em que ordem) fica nas Milestones, não neste README.

## Stack

- PHP ^8.2 e Laravel ^12.0
- Inertia.js (`inertia-laravel` ^2.0) com Vue ^3.5
- Tailwind CSS ^4.1 e componentes sobre reka-ui
- Vite ^6.3
- Ziggy ^2.5 (rotas nomeadas no front)
- PostgreSQL (as migrations e os testes assumem Postgres; o padrão em `config/database.php` ainda é SQLite)
- Mídias em disco `media`: local em desenvolvimento, S3-compatível (R2) via `MEDIA_DISK=s3` (exige `league/flysystem-aws-s3-v3`, ainda não instalado)
- Testes: PHPUnit; CI no GitHub Actions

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

- Use `SESSION_DRIVER=file`: o projeto não tem migration da tabela `sessions`.
- As contas de desenvolvimento (`admin1@email.com` e `user1@email.com`, senha `123`) e o convite `VALE2026` só são criados em `local` e `testing`. Em produção o seed cria apenas os dados de referência e, com `APP_DEMO=true`, a demonstração.

## Testes

```bash
php artisan test
```

Os testes usam PostgreSQL, configurado em `.env.testing` (`comunidade_alerta_test` em `127.0.0.1:5432`, usuário `postgres`); sobrescreva com variáveis de ambiente (`DB_HOST`, `DB_PORT`, `DB_DATABASE`, `DB_USERNAME`, `DB_PASSWORD`) se o seu banco for outro. O CI roda o build do front e a suíte completa com um serviço Postgres.

## Modo demonstração

Com `APP_DEMO=true`, `php artisan db:seed` também cria a comunidade fictícia "Residencial Exemplo" (convite `DEMO2026` em desenvolvimento, aleatório em produção) com contas de morador e síndico e 12 publicações. As rotas `POST /demo/morador` e `POST /demo/sindico` entram nessas contas sem senha; com `APP_DEMO=false` elas retornam 404. `php artisan demo:reset` recria os dados e roda uma vez por dia no scheduler quando o modo demo está ligado. As contas demo não trocam senha nem e-mail nem podem ser banidas, e a demonstração não aceita cadastro nem envio de imagem.

## Deploy

O guia para publicar a demonstração (Render + Neon) está em [`docs/DEPLOY.md`](docs/DEPLOY.md).

## Telas

Capturas feitas localmente com `APP_DEMO=true`, dados fictícios da comunidade "Residencial Exemplo" (arquivos em [`docs/screenshots/`](docs/screenshots/)).

| Tela | Desktop (1366 px) | Mobile (390 px) |
| --- | --- | --- |
| Landing | [desktop](docs/screenshots/01-landing-desktop.png) | [mobile](docs/screenshots/01-landing-mobile.png) |
| Login | [desktop](docs/screenshots/02-login-desktop.png) | [mobile](docs/screenshots/02-login-mobile.png) |
| Cadastro por convite | [desktop](docs/screenshots/03-cadastro-convite-desktop.png) | [mobile](docs/screenshots/03-cadastro-convite-mobile.png) |
| Quadro de avisos (morador) | [desktop](docs/screenshots/04-quadro-morador-desktop.png) | [mobile](docs/screenshots/04-quadro-morador-mobile.png) |
| Nova publicação | [desktop](docs/screenshots/05-nova-publicacao-desktop.png) | [mobile](docs/screenshots/05-nova-publicacao-mobile.png) |
| Quadro de avisos (síndico) | [desktop](docs/screenshots/06-quadro-sindico-desktop.png) | [mobile](docs/screenshots/06-quadro-sindico-mobile.png) |
| Membros (admin) | [desktop](docs/screenshots/07-admin-membros-desktop.png) | [mobile](docs/screenshots/07-admin-membros-mobile.png) |

Limitações conhecidas visíveis nas capturas: o logo da tela de login é um placeholder (o arquivo original não está versionado), as telas de login e cadastro ainda não são responsivas no celular e a lista de membros mostra fotos de perfil quebradas para os usuários da demo.

## Diagramas

- [Diagrama do banco de dados](docs/diagramas/banco-de-dados.md)
- [Diagramas de atividades: entrada no sistema e publicação com moderação](docs/diagramas/fluxo-de-atividades.md)

## Contribuindo

Veja o [CONTRIBUTING.md](CONTRIBUTING.md) (disponível após o merge da issue F0-02) para o padrão de commits e branches.

## Licença

Não há arquivo de licença no repositório (o `composer.json` herda "MIT" do esqueleto do Laravel; a licença do projeto ainda precisa ser decidida).
