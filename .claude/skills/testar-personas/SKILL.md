---
name: testar-personas
description: Põe pessoas simuladas para usar o app de verdade (site no navegador ou app Android), cada uma com aparelho, letra, pressa e objetivo próprios, e devolve achados com print, passos e gravidade, mais testes Playwright que repetem o caminho sem IA. Use antes de publicar ou mostrar um projeto, depois de fluxo novo, e quando pedirem "testa como usuário", "bota as personas pra usar", "acha bug no app", "reproduz esse bug" ou "o que melhorar no app". Não use para conferir critério de pronto (qa) nem auditar tela e WCAG (ux).
argument-hint: <url | pacote Android> [personas] [explorar | reproduzir | melhorar]
---

# Testar com personas

`qa` confere o que foi pedido. `ux` mede a tela. Aqui alguém **usa** o app e tropeça no que ninguém pensou em testar.

Você coordena: escolhe as personas, dispara os testadores, junta os achados. Não testa sozinho.

`$K` abaixo é a pasta desta skill (`.claude/skills/testar-personas` ou `~/.claude/skills/testar-personas`). Rode tudo da raiz do projeto.

## 1. Alvo

- **Site**: app no ar em `localhost`, com dados de exemplo. Endereço público só se o dono do projeto confirmar que pode ser testado (`--autorizado`), e nunca com venda real: os testadores preenchem formulários.
- **Android**: app instalado em 1 aparelho ou emulador, `adb devices` mostrando ele. Veja `references/android.md`.
- **Login**: conta de teste em variável de ambiente (`TESTE_EMAIL`, `TESTE_SENHA`), definida antes de abrir o Claude Code. Nunca peça senha no chat. Se há modo demonstração, use-o.
- Playwright faltando: `npm i -D @playwright/test && npx playwright install chromium` (peça o ok antes, baixa ~150 MB).

## 2. Personas

`node $K/scripts/navegador.mjs personas` lista todas. **Escolha 3**, com aparelhos diferentes: uma do público do app (campo `bom_para`), uma que force o limite (`zeca`, `marta` ou `lucia`) e uma apressada. Mais que 4 repete achado e gasta token.

Persona própria do projeto: `testes-persona/personas.json`, no mesmo formato de `references/personas.json`. Ela soma às do kit; id igual substitui só os campos escritos.

## 3. Missão

| Missão | Quando |
|---|---|
| `explorar` (padrão) | cada persona persegue o próprio objetivo |
| `roteiro` | você descreve um fluxo e todas passam por ele |
| `reproduzir` | há um relato de bug: sim, não ou inconclusivo |
| `melhorar` | sem bug em vista: onde hesitou e o que mudar primeiro |

## 4. Disparar

Um agente `testador` por persona, **todos na mesma mensagem**, cada um com este pacote e nada além:

```
Alvo: <url ou pacote Android>
Motorista: node $K/scripts/navegador.mjs   (ou celular.mjs; caminho completo)
Persona: <id>
Missão: <explorar | roteiro | reproduzir | melhorar>
Foco: <palavras do usuário, ou "caminho principal">
Contas de teste: <nomes das variáveis, ou "nenhuma">
Fora do escopo: <o que não tocar>
```

No Android há um aparelho só: rode as personas **em sequência**. No site, dados criados por uma aparecem para as outras; se isso atrapalhar, avise no Foco.

## 5. Juntar

1. `node $K/scripts/juntar.mjs` gera `testes-persona/RELATORIO.md`.
2. **Confira cada achado 3 ou 4 abrindo o print.** Agente erra: sem print que sustente, rebaixe ou descarte e diga que descartou. Achado que nasce do próprio teste (dado de exemplo, limite do motorista) sai.
3. Una os repetidos que o script marcou.
4. Rode os testes salvos: `BASE_URL=<url> npx playwright test testes-persona/testes`.

Entregue em até 15 linhas: placar das personas, 3 piores achados com print, testes gerados, o que não foi coberto. Correção vai para `frontend` ou `backend` pelo `/orquestrar`, só se pedirem.

## 6. Depois de corrigir

Defeito gravado aparece no teste como `defeito conhecido` e não derruba a suíte. Quando a correção entra, vira `defeito corrigido`: troque por checagem normal (`await expect(...)`) para o bug não voltar.

Commite `testes-persona/testes/`, `personas.json` e `arquivos/`. A pasta `rodadas/` já nasce ignorada pelo git.

## Limites

- Não substitui teste de pagamento, login e integridade de dados. Não roda como trava de deploy: duas rodadas nunca fazem o mesmo caminho.
- iPhone sem WebKit instalado roda no motor do Chrome: vale para tamanho de tela, não para bug de Safari.
- Android não gera teste automático, só achados.
