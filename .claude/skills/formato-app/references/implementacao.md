# Implementação

Conferido no Avisa Aí (Laravel 12, Inertia 2, Vue 3, Reka UI 2.12) em dez/2026.

## Casca

```vue
<div :class="app ? 'mx-auto flex min-h-dvh max-w-(--app-width) flex-col sm:border-x-2' : '…'">
  <header class="app-bar sticky top-0 pt-[env(safe-area-inset-top)]">…</header>
  <main class="@container flex-1">…</main>
  <nav class="tab-bar sticky bottom-0 pb-[max(0.75rem,env(safe-area-inset-bottom))]">…</nav>
</div>
```

`sticky`, não `fixed`: a barra fica presa à coluna no computador e já reserva o próprio espaço no fim da página.

O formato vem de um lugar só (`provide`/contexto): `app = !(telaDePainel && largura >= 1024)`. Modal, menu e lista perguntam a ele.

`@container` prende `position: fixed` que esteja dentro. Folha e modal precisam sair por portal.

## Folha

| Stack | Use |
|---|---|
| Vue | `Drawer` do **Reka UI** (≥ 2.12, marcado como alpha: fixe a versão). `vaul-vue` não é mais mantido |
| React | `Drawer` do **Base UI**, ou o `vaul` se o projeto já usa |
| Expo | `presentation: 'formSheet'` do Expo Router |

- Entrada e saída em `@keyframes` na propriedade `translate`; o dedo mexe em `transform`. Assim um não apaga o outro.
- `[data-swiping] { transition-duration: 0ms }`, senão a folha corre atrás do dedo.
- Sobra de 48 px abaixo da borda, para não abrir fresta ao puxar para cima.
- Fundo ligado ao arraste: `opacity: calc(1 - var(--drawer-swipe-progress, 0))`.
- Ação que abre outra folha: feche a primeira, depois abra.

## Voltar com passos no Inertia

```js
// lib/backGuard.js: importado na PRIMEIRA linha de app.js, antes do Inertia
let guard = null;
window.addEventListener('popstate', (e) => { if (guard?.(e)) e.stopImmediatePropagation(); });
export const setBackGuard = (fn) => (guard = fn);
```

Ao avançar: `history.pushState({ ...history.state, step }, '')`. Ao voltar: o Inertia regrava o estado quando a página rola e pode apagar `step`; sem ele, considere um passo para trás. No passo 0, devolva `false` e deixe com o Inertia. Limpe o guarda ao desmontar.

## Navegação com direção

Inertia ≥ 2.2.13: `view-transition` no `<Link>`. Guarde a direção em `document.documentElement.dataset.nav` antes da visita, anime só `::view-transition-old/new(root)` e dê `view-transition-name` às barras para elas ficarem paradas. No computador, só opacidade: a coluna não tem borda para esconder o deslize.

React ≥ 19.3 e Next: `<ViewTransition>`, com a skill oficial `vercel-labs/agent-skills` → `vercel-react-view-transitions`.
