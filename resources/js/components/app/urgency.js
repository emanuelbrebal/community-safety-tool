import { CircleAlert, OctagonAlert, ShieldCheck, TriangleAlert } from 'lucide-vue-next';

// Os 4 níveis do banco (tabela urgency) e as 4 cores do colors.css original.
// Cor nunca vai sozinha: sempre rótulo + ícone.
const LEVELS = {
    1: { key: 'low', label: 'Baixa', icon: ShieldCheck, classes: 'bg-urg-low border-urg-low-edge' },
    2: { key: 'mid', label: 'Média', icon: CircleAlert, classes: 'bg-urg-mid border-urg-mid-edge' },
    3: { key: 'high', label: 'Alta', icon: TriangleAlert, classes: 'bg-urg-high border-urg-high-edge' },
    4: { key: 'crit', label: 'Crítica', icon: OctagonAlert, classes: 'bg-urg-crit border-urg-crit-edge uppercase tracking-wide' },
};

const BY_COLOR = { verde: 1, amarelo: 2, laranja: 3, vermelho: 4 };

export function urgencyLevel(urgency) {
    if (!urgency) return null;
    const id = LEVELS[urgency.id] ? urgency.id : BY_COLOR[String(urgency.color ?? '').toLowerCase()];
    return id ? { id, ...LEVELS[id], label: urgency.urgency ?? LEVELS[id].label } : null;
}

export function isUrgent(urgency) {
    return (urgencyLevel(urgency)?.id ?? 0) >= 3;
}
