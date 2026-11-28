# ComunidadeAlerta

Quadro de avisos digital para condomínios e comunidades. Moradores registram ocorrências (vazamento, lâmpada queimada, barulho, segurança) em um lugar organizado e fácil de achar, em vez de perdê-las no histórico de um grupo de WhatsApp. A publicação pode ser anônima.

> **Status: em reformulação.** O projeto nasceu como trabalho acadêmico e está sendo refeito como projeto de portfólio. O plano está nas [Milestones](https://github.com/emanuelbrebal/community-safety-tool/milestones) do repositório. Este README descreve só o que existe no código hoje.

## O que já funciona

- Cadastro e login de moradores, ligados a uma comunidade.
- Painel de administrador por comunidade, com login separado.
- Publicação de ocorrência com título, mensagem, tipo de incidente, urgência, data e hora, endereço, imagem e opção de publicar de forma anônima.
- Edição, desativação e reativação de publicações.
- Marcação de publicação como resolvida ("contatar autoridades").
- Listagem de usuários e banimento/desbanimento pelo administrador.
- Edição de dados pessoais, endereço e perfil de moradia do usuário.

## O que ainda não existe

Comentários, curtidas, histórico de status, notificações e qualquer mapa de ocorrências **não** estão implementados. O que está previsto (e em que ordem) fica nas Milestones, não neste README.

## Stack

- PHP ^8.2 e Laravel ^12.0
- Inertia.js (`inertia-laravel` ^2.0) com Vue ^3.5
- Tailwind CSS ^4.1 e Bootstrap ^5.3
- Vite ^6.3
- Ziggy ^2.5 (rotas nomeadas no front)
- Banco: o padrão em `config/database.php` é SQLite; as migrations foram escritas com PostgreSQL em mente

## Como rodar hoje

Ainda não há `.env.example` nem ambiente em Docker no repositório (ambos estão previstos na Milestone da Fase 1).

```bash
composer install
npm install
# crie um .env a partir de um projeto Laravel padrão e rode:
php artisan key:generate
# configure o banco no .env (DB_CONNECTION, DB_DATABASE etc.)
php artisan migrate --seed
npm run dev        # em um terminal
php artisan serve  # em outro
```

## Contribuindo

Veja o [CONTRIBUTING.md](CONTRIBUTING.md) (disponível após o merge da issue F0-02) para o padrão de commits e branches.

## Licença

Não há arquivo de licença no repositório (o `composer.json` herda "MIT" do esqueleto do Laravel; a licença do projeto ainda precisa ser decidida).
