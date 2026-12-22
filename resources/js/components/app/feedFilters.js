import { isUrgent } from './urgency';

// Filtros calculados no navegador a partir da prop `publications` que a tela já recebe.
export const FILTERS = {
    all: { label: 'Todos', test: () => true },
    open: { label: 'Abertos', test: (p) => !p.solved },
    urgent: { label: 'Alta e crítica', test: (p) => !p.solved && isUrgent(p.urgency) },
    solved: { label: 'Resolvidos', test: (p) => p.solved },
};

export function countBy(list, key) {
    return list.filter(FILTERS[key].test).length;
}
