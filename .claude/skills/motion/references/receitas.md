# Receitas

Os valores vêm de SKILL.md. Copie a estrutura, use os tokens do projeto.

## CSS e Tailwind 4

Defina as curvas em `@theme`: `ease-out` passa a usar a curva forte em todo o projeto.

```css
/* Toque: vale para todo botão */
.btn { transition: scale 150ms var(--ease-out), background-color 150ms ease; }
.btn:active { scale: 0.97; }

/* Entrada sem JS */
.aviso {
  transition: opacity 220ms var(--ease-out), translate 220ms var(--ease-out);
  @starting-style { opacity: 0; translate: 0 -12px; }
}

@media (prefers-reduced-motion: reduce) {
  .aviso { transition: opacity 220ms; @starting-style { translate: none; } }
}
```

Tailwind: `transition-[scale,background-color] duration-150 ease-out active:scale-[0.97]`. O Tailwind 4 usa as propriedades `scale` e `translate`: citar `transform` na transição não as anima.

## Vue 3

`<Transition>` cuida da saída e muda de rumo no meio.

```vue
<Transition
  enter-active-class="transition-[opacity,translate] duration-220 ease-out"
  enter-from-class="opacity-0 -translate-y-3"
  leave-active-class="transition-[opacity,translate] duration-160 ease-out"
  leave-to-class="opacity-0 -translate-y-3"
>
  <div v-if="aberto">…</div>
</Transition>
```

Item que sai enquanto os vizinhos fecham o buraco:

```vue
<TransitionGroup name="lista" tag="div" class="relative grid gap-5">…</TransitionGroup>
```
```css
.lista-move { transition: transform 240ms var(--ease-in-out); }
.lista-leave-active { position: absolute; transition: opacity 160ms var(--ease-out); }
.lista-leave-to { opacity: 0; }
```
`position: absolute` na saída libera o espaço na hora. Fixe a largura do item em `@before-leave`, senão ele encolhe ou estica.

## Troca de tela (View Transitions)

```css
html[data-nav='forward'] { --nav-in: 36px 0; --nav-out: -36px 0; }   /* back inverte; up: --nav-in: 0 64px */
::view-transition-old(root) { animation: sai 140ms var(--ease-out) both; }
::view-transition-new(root) { animation: entra 260ms var(--ease-out) both; }
@keyframes entra { from { opacity: 0; translate: var(--nav-in, 0 0); } }
@keyframes sai   { to   { opacity: 0; translate: var(--nav-out, 0 0); } }
.barra-topo { view-transition-name: barra-topo; }                    /* fica parada */
@media (prefers-reduced-motion: reduce) { ::view-transition-old(*), ::view-transition-new(*) { animation: none !important; } }
```
Deslocamento curto com opacidade, só no celular (`width < 640px`). Inertia ≥ 2.2.13: `<Link view-transition>`.

## Passos em ordem

Os dois passos se cruzam: o que sai vira `absolute` com 140 ms, o que entra leva 240 ms. Barra de progresso com `scale` e `transform-origin: left`, nunca `width`. Mova o foco para o título novo.

## Folha arrastável

Está na skill **formato-app**, em `references/implementacao.md`.

## Reka UI e Radix (Vue e React)

A biblioteca espera a saída terminar só com `@keyframes`, não com transição. Use `data-state`:

```css
.modal[data-state='open']   { animation: surgir 220ms var(--ease-out); }
.modal[data-state='closed'] { animation: sumir 160ms var(--ease-out); }
.menu { transform-origin: var(--reka-dropdown-menu-content-transform-origin); } /* Radix: --radix-… */
@keyframes surgir { from { opacity: 0; scale: 0.96; } }
@keyframes sumir  { to   { opacity: 0; scale: 0.96; } }
```
Anime `scale`, não `transform`: o modal centralizado já usa deslocamento e pularia de lugar.

## React com Motion (`motion/react`)

```tsx
<MotionConfig reducedMotion="user" transition={{ duration: 0.22, ease: [0.23, 1, 0.32, 1] }}>
  <AnimatePresence mode="popLayout">
    {itens.map((i) => (
      <motion.li key={i.id} layout exit={{ opacity: 0, transition: { duration: 0.16 } }}>…</motion.li>
    ))}
  </AnimatePresence>
</MotionConfig>
```

- `initial={false}` no `AnimatePresence` evita animar o que já estava na tela na carga (e o salto depois do SSR do Inertia).
- Gesto e arraste: `type: 'spring', duration: 0.5, bounce: 0.2`. Balanço acima de 0,3 só em brinquedo.
- Antes da 14.2, `x`, `y` e `scale` rodam na thread principal: use `transform` por extenso em tela pesada.

## Expo com Reanimated 4

- Toque sem gesto: transição CSS do Reanimated (`transitionProperty`, `transitionDuration`). Gesto ou rolagem: `useSharedValue` + `Gesture` + `useAnimatedStyle`.
- Troca de tela: opções nativas do Expo Router. Aba nunca desliza (`animation: 'none'`).
- Folha que é tela: `presentation: 'formSheet'`.
- Nunca `setState` por quadro. `ReduceMotion.System` em toda animação.
- App de saúde: respiração guiada é a exceção de movimento longo e em laço, porque o movimento **é** o conteúdo. Ofereça pausa e versão parada.
- Julgue em build de release, no Android mais fraco que tiver.

## Página de venda com rolagem

Uma entrada no topo. Elemento preso à rolagem só quando a rolagem explica algo. Se precisar de linha do tempo ou `ScrollTrigger`, use GSAP com as skills oficiais em vez de improvisar:

```
/plugin marketplace add greensock/gsap-skills
```
