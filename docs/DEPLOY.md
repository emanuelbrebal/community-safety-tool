# Deploy da demonstração (Render + Neon, planos grátis)

## 1. Banco no Neon
1. Crie a conta em neon.tech e um projeto (região próxima da do Render).
2. Em **Connect**, copie a *connection string* (termina com `?sslmode=require`). Ela é um segredo: cole só no Render.

## 2. Serviço no Render
O `render.yaml` na raiz já declara o serviço e as variáveis. Para usá-lo: **New → Blueprint** → este repositório, e preencha `APP_KEY`, `APP_URL` e `DB_URL` quando o Render pedir (veja a tabela abaixo).

Se o serviço já existe, o `name` no `render.yaml` precisa ser igual ao dele, e a tela deve oferecer assumir o serviço existente em vez de criar outro.

Sem Blueprint, crie o serviço à mão:

1. Crie a conta em render.com e conecte o GitHub.
2. **New → Web Service** → repositório `community-safety-tool`, branch `main`.
3. Language: **Docker**. Instance type: **Free**.
4. Em **Health Check Path**, use `/up`.
5. Em **Environment**, preencha:

| Variável | Valor |
|---|---|
| `APP_NAME` | `Avisa Aí` |
| `APP_ENV` | `production` |
| `APP_DEBUG` | `false` |
| `APP_DEMO` | `true` |
| `APP_KEY` | rode `php artisan key:generate --show` no seu computador e cole o resultado |
| `APP_URL` | a URL que o Render mostrar (`https://….onrender.com`) |
| `APP_LOCALE` | `pt_BR` |
| `LOG_CHANNEL` | `stderr` |
| `DB_CONNECTION` | `pgsql` |
| `DB_URL` | a connection string do Neon |
| `SESSION_DRIVER` | `database` |
| `SESSION_SECURE_COOKIE` | `true` |
| `CACHE_STORE` | `database` |
| `QUEUE_CONNECTION` | `sync` |

6. **Deploy**. No boot, o contêiner roda as migrações, os dados de referência e o `demo:reset`.

## 3. Conferir (janela anônima)
- [ ] "Entrar como morador" e "Entrar como síndico" entram com um clique.
- [ ] Como morador, publique um aviso anônimo; saia, entre de novo e confira que o autor não aparece.
- [ ] A página abre em HTTPS, sem aviso de conteúdo misto.

## O que esperar do plano grátis
- O serviço dorme após 15 min sem acesso; o primeiro acesso depois disso demora.
- A cada subida do serviço as publicações da comunidade demo voltam ao estado inicial. É esse o reset no plano grátis: o `demo:reset` diário do scheduler precisa de cron, que este deploy não configura.
- O login continua valendo depois de o serviço dormir, porque a sessão fica no banco. Ela expira após 120 min sem uso.
- Use um banco novo, só para a demonstração.
