// O navegador chama os ouvintes do "voltar" na ordem de registro. Este é importado antes do Inertia
// (em app.js) para que uma tela com passos trate o voltar primeiro. guard devolve true se já resolveu.
let guard = null;

window.addEventListener('popstate', (event) => {
    if (guard?.(event)) event.stopImmediatePropagation();
});

export const setBackGuard = (fn) => (guard = fn);
