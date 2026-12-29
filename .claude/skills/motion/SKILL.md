---
name: motion
description: Decide se algo deve se mover e, se sim, escreve a animação certa (curva, duração, entrada, saída, interrupção, movimento reduzido) em CSS/Tailwind, Vue, React com Motion ou Expo com Reanimated, e confere quadro a quadro. Use ao criar ou ajustar animação, transição, toast, modal, menu, hover, toque, entrada de página ou gesto, e quando pedirem "anima isso", "deixa mais vivo", "tá travando", "tá com cara de IA" (movimento) ou "revisa as animações". Não use para vídeo nem para layout parado (front-end).
argument-hint: <criar | revisar | cortar | filmar> <tela, componente ou diff>
---

# Motion

Movimento bom responde a uma pergunta da pessoa: *deu certo? de onde veio isso? o que mudou?* O resto é enfeite que atrasa.

Erro nº 1 é animar o que não devia. Terminar com zero linha de código é resultado válido.

## 1. Deve se mover?

| Com que frequência a pessoa vê | Decisão |
|---|---|
| Mais de 100 vezes por dia, ou ação de teclado | nada |
| Dezenas por dia (hover, item de lista, aba, filtro) | cor ou opacidade, até 150 ms, ou nada |
| De vez em quando (modal, menu, toast, item que sai da lista) | animação padrão |
| Rara (primeira vez, sucesso, página de venda) | pode encantar, **um** momento por página |

Depois, dê o motivo em uma palavra: **resposta** (ouvi você), **origem** (veio dali), **estado** (mudou), **continuidade** (não teleportou), **explicação** ou **encanto** (só na linha "rara"). Sem motivo, não anime.

Número, tabela e gráfico em que a pessoa trabalha não se mexem por estilo.

## 2. Ingredientes

Use primeiro os tokens do projeto. Se não houver, crie estes, uma vez só, no arquivo de tokens:

```css
--ease-out: cubic-bezier(0.23, 1, 0.32, 1);      /* entra e sai */
--ease-in-out: cubic-bezier(0.77, 0, 0.175, 1);  /* move ou muda de forma na tela */
--ease-drawer: cubic-bezier(0.32, 0.72, 0, 1);   /* gaveta */
```

| O quê | Duração | Forma |
|---|---|---|
| Toque em botão | 100–160 ms | `scale(0.97)` no `:active` |
| Tooltip, menu, select | 125–250 ms | opacidade + `scale(0.96→1)`, saindo do gatilho |
| Modal | 200–250 ms | opacidade + `scale(0.96→1)`, do centro |
| Gaveta | 300–500 ms | `translate` + `--ease-drawer` |
| Toast | 200–250 ms se for resposta comum, até 400 ms se raro | da borda onde ele mora |
| Página de venda | até 600 ms | uma entrada, não uma por seção |

- **Só `transform` e `opacity`.** Exceções: `clip-path`, altura medida de sanfona, `blur` até 20 px.
- Saída pelo mesmo caminho da entrada e um pouco mais rápida.
- Grupo: 30–80 ms entre itens, total até 300 ms, e só na primeira carga. Contêiner que entra já traz o conteúdo pronto.
- Ferramenta mais barata que resolve: transição CSS → `@starting-style` → `@keyframes` → WAAPI → biblioteca. Não instale biblioteca por um fade.
- O que a pessoa pode disparar duas vezes seguidas (toast, menu, chave) usa **transição**, que muda de rumo no meio. `@keyframes` recomeça do zero.

Código pronto por stack: `references/receitas.md` (abra só a seção da stack). Pensou em instalar biblioteca? `references/pacotes.md` antes.

**Direção tem significado.** Entrar num item anda para o lado e voltar desfaz; tarefa que se abre por cima (publicar, editar) sobe e desce; passos em ordem andam para o lado; **aba para aba não desliza**. Barras do topo e de baixo ficam paradas.

## 3. Nunca

| Nunca | Troque por |
|---|---|
| `transition: all`, ou transição sem dizer a propriedade | propriedades nomeadas |
| `ease-in` em interface | `--ease-out` |
| `scale(0)` | `scale(0.96)` + opacidade |
| animar `width`, `height`, `top`, `margin` | `transform` |
| menu crescendo do centro | `transform-origin` no gatilho |
| hover com movimento sem filtro | `@media (hover: hover) and (pointer: fine)` |
| travar clique até a animação acabar | estado muda no clique; a animação só mostra |
| fechado com `opacity: 0` ainda clicável | `visibility: hidden` no fim, ou desmontar |

**Sinais de movimento de IA** (reprovam): fade-up em toda seção ao rolar · card que cresce no hover sem ser clicável · número contando do zero ao carregar · tudo com 300 ms `ease-in-out` · brilho, pulso ou gradiente em laço · atraso igual em todos os itens.

## 4. Movimento reduzido

Vai junto, nunca depois. Reduzido é **mais suave, não morto**: tire deslocamento e escala, mantenha a opacidade que explica a mudança. Teste com a opção ligada: `--reduzido` no script abaixo.

## 5. Conferir olhando

Curva e duração não se julgam pelo código. Congele a animação e olhe os quadros:

```
node $K/scripts/quadros.mjs <url> --clicar "Membros" --clicar "Banir"      # filma o último clique
node $K/scripts/auditar.mjs resources/                                     # caça os "Nunca" no código
node $K/scripts/filmar.mjs roteiro.mjs --out antes.mp4                     # vídeo de um caminho, com o toque visível
```

`$K` é a pasta desta skill. `quadros.mjs` lista propriedade, duração e curva **reais** e salva 5 quadros. `filmar.mjs` precisa de `ffmpeg` e serve para a pessoa conferir: grave o mesmo roteiro antes e depois. Nos quadros, procure: salto no primeiro quadro, origem errada, texto duplicado no meio, algo coberto. Depois dispare duas vezes rápido: precisa mudar de rumo sem pular.

Item que o Vue ou o React desmonta por tempo some dos quadros de saída: confira esse no navegador, em câmera lenta (DevTools, aba Animations).

Sensação final (peso, ritmo) é de quem usa: diga o que a pessoa deve testar no aparelho real.

## Modos

- **criar**: passos 1 a 5.
- **revisar**: não edita. Tabela `Onde | Hoje | Troque por | Por quê`, da mais vista para a menos vista, e veredito `LIBERADO` ou `AJUSTAR`.
- **filmar**: grava o caminho pedido e entrega o vídeo, sem mudar código.
- **cortar**: só remove ou reduz. Antes de apagar, veja se algo depende dela: estado inicial invisível, `transitionend`, foco, desmontagem.

## Saída

Código, depois até 5 linhas: o que se move e o motivo · o que você **recusou** animar e por quê · quadros conferidos · o que testar no aparelho.
