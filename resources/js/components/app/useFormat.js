import { inject, onMounted, onUnmounted, provide, ref, watchEffect } from 'vue';

const KEY = Symbol('formato');

// Formato app: coluna estreita, barra de abas e folhas que sobem. Vale para o morador em qualquer tela.
// O painel do síndico só vira web larga a partir de 1024 px, onde comparar e moderar em lote compensa.
export function provideFormat(wide) {
    const query = window.matchMedia('(min-width: 1024px)');
    const large = ref(query.matches);
    const update = () => (large.value = query.matches);
    onMounted(() => query.addEventListener('change', update));
    onUnmounted(() => query.removeEventListener('change', update));

    const app = ref(true);
    watchEffect(() => (app.value = !(wide.value && large.value)));
    provide(KEY, app);
    return app;
}

export const useFormat = () => inject(KEY, ref(false));
