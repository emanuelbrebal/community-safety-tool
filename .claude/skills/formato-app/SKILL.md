---
name: formato-app
description: Põe um sistema web em formato de app móvel o tempo todo — coluna estreita, barra de abas, folhas que sobem, uma tarefa por tela — e decide, tela por tela, onde a web larga faz mais sentido. Use quando pedirem "deixa com cara de app", "formato mobile", "igual app no computador também", "barra embaixo", "bottom sheet", ao criar sistema novo de uso pessoal, ou ao repaginar um que nasceu para desktop. Não use para app nativo (Expo) nem para landing page.
argument-hint: <projeto ou tela>
---

# Formato app

O app ocupa uma coluna de 460 px em qualquer tela. No computador, a coluna fica centrada e o resto é fundo calmo. **Sem moldura de celular desenhada.**

## 1. App ou web? Decida por tela, não por projeto

| A tela é... | Formato |
|---|---|
| uso pessoal, uma tarefa por vez, lista de cartões, formulário | **app** em toda largura |
| comparar linhas, moderar ou editar em lote, tabela com 5+ colunas, gráfico lado a lado | **web** a partir de 1024 px; app abaixo disso |
| página pública que vende ou explica, catálogo em que a foto precisa ser grande | **web** responsiva |
| login e cadastro | o formato de quem vem depois |

Na dúvida: *a pessoa faria isso em pé, com uma mão?* Sim → app. Precisa de duas colunas para decidir? → web.

O mesmo sistema pode ter os dois: morador em app, síndico em web larga. Mostre a tabela de telas com a decisão antes de mexer.

## 2. Estrutura

```
┌ barra do topo: marca, ou seta + nome de onde volta ┐  fixa
│ título grande, conteúdo em uma coluna              │  rola a página
└ abas (3 a 5) com a ação principal no centro        ┘  fixa
```

- **Abas**: 3 a 5 destinos do mesmo nível, ícone **com** texto, a conta por último. Sair mora dentro da conta. Mesmas abas em toda tela.
- **Ação principal** no centro da barra. Se já está ali, tire o botão repetido do topo.
- **Tarefa focada** (publicar, checkout, editar): as abas somem. Fica X ou seta no topo, progresso, e **um** botão largo embaixo.
- **Tela de dentro**: seta com o nome da tela de cima.
- Quem rola é a página, não uma caixa interna: a barra do navegador recolhe, puxar para atualizar funciona e a roda do mouse vale fora da coluna.

## 3. Trocas

| Desktop | App |
|---|---|
| menu suspenso | folha com linhas de 56 px |
| modal central | folha que sobe, fecha arrastando, ação principal em cima e cancelar embaixo |
| grade de cartões | uma coluna; grupo secundário vira trilho com o próximo cartão cortado |
| filtros em várias linhas | uma linha que rola e sangra na borda |
| grade de atalhos | lista com seta |
| formulário longo | passos, com o título em forma de pergunta |
| prévia ao lado | prévia no último passo |

## 4. O voltar é sagrado

Cada passo e cada folha com conteúdo digitado precisa responder ao voltar do celular **sem perder nada**. Passo de formulário entra no histórico; voltar retorna um passo. Com Inertia, trate o `popstate` antes dele: o navegador chama os ouvintes na ordem de registro, e `capture` não ajuda. Veja `references/implementacao.md`.

## 5. Base técnica

- `viewport-fit=cover, interactive-widget=resizes-content` e `env(safe-area-inset-*)` nas barras.
- `min-h-dvh`, nunca `100vh`. Campo com 16 px ou mais, senão o iPhone dá zoom. Nunca bloqueie o zoom.
- **Contêiner, não janela**: numa coluna de 460 px dentro de 1366, `sm:` e `vw` mentem. Use `@container`, `@lg:` e `cqi`.
- Alvo de 44 px ou mais; `touch-action: manipulation`; retorno no `:active`; hover só com `(hover: hover)`.
- Largura em um token só (`--app-width`), usado pela coluna, pelas folhas e pelas barras.

Movimento é da skill **motion**: entrar anda para o lado, publicar sobe, aba para aba não tem direção.

## 6. Conferir

1. 320, 390, 768 e 1366 px. Nada vaza para o lado.
2. Letra em 150% a 320 px: título inteiro, botão legível, barra sem cobrir o que se digita.
3. Voltar em cada passo e com a folha aberta.
4. Teclado: abrir folha, Escape, foco volta ao botão.
5. **Celular de verdade** para teclado, área segura e toque. O emulador do navegador não mostra. Diga o que ficou sem conferir.

## Nunca

Moldura de iPhone na tela · abas só com ícone · menu hambúrguer quando cabem 3 a 5 destinos · folha em cima de folha · barra translúcida com texto passando por trás · duas ações primárias no rodapé · painel de comparação espremido em 460 px.
