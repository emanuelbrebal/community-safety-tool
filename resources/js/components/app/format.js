const rtf = new Intl.RelativeTimeFormat('pt-BR', { numeric: 'auto' });

export function timeAgo(value) {
    if (!value) return '';
    const diff = (new Date(value).getTime() - Date.now()) / 1000;
    const steps = [
        ['year', 31536000],
        ['month', 2592000],
        ['day', 86400],
        ['hour', 3600],
        ['minute', 60],
    ];
    for (const [unit, secs] of steps) {
        if (Math.abs(diff) >= secs) return rtf.format(Math.round(diff / secs), unit);
    }
    return 'agora';
}

export function incidentWhen(date, time) {
    if (!date) return '';
    const [y, m, d] = String(date).slice(0, 10).split('-');
    const hhmm = time ? String(time).slice(0, 5) : '';
    return `${d}/${m}/${y}${hhmm ? ` · ${hhmm}` : ''}`;
}

export function placeLabel(address) {
    if (!address) return '';
    const street = [address.public_place, address.number].filter(Boolean).join(', ');
    return [street, address.complement].filter(Boolean).join(' · ');
}
