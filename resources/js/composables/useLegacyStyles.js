import { onBeforeUnmount } from 'vue';
import legacyHref from '@css/legacy.css?url';

// Telas ainda no visual antigo carregam o Bootstrap só enquanto estão abertas.
// Ao sair delas o <link> é removido, então nada vaza para as telas novas.
// Contador: na troca entre duas telas antigas, a nova monta antes da velha desmontar.
let users = 0;

export function useLegacyStyles() {
    users += 1;
    if (!document.querySelector('link[data-legacy-styles]')) {
        const link = document.createElement('link');
        link.rel = 'stylesheet';
        link.href = legacyHref;
        link.dataset.legacyStyles = '';
        document.head.appendChild(link);
    }

    onBeforeUnmount(() => {
        users -= 1;
        if (users === 0) document.querySelector('link[data-legacy-styles]')?.remove();
    });
}
