/**
 * Pure helpers for the Site Health backend module (testable with `node --test`).
 */

export function normalizeText(str) {
    return String(str || '')
        .normalize('NFKD')
        .replace(/[\u0300-\u036f]/g, '')
        .toLowerCase()
        .replace(/\s+/g, ' ')
        .trim();
}

export function formatLabel(template, values = {}) {
    return String(template || '').replace(/\{([a-zA-Z0-9_]+)\}/g, (match, key) => (
        Object.prototype.hasOwnProperty.call(values, key) ? String(values[key]) : match
    ));
}

export function matchesCardFilter(card, query, stateFilter) {
    if (stateFilter === 'attention' && !card.isProblem) {
        return false;
    }
    if (stateFilter === 'unknown' && card.state !== 'unknown') {
        return false;
    }
    if (stateFilter === 'fine' && card.isProblem) {
        return false;
    }
    const words = normalizeText(query).split(' ').filter(Boolean);
    if (words.length === 0) {
        return true;
    }
    const haystack = normalizeText(card.search);
    return words.every((word) => haystack.includes(word));
}

export function computeCurve(a, b, boardW) {
    const sameColumn = Math.abs(a.x - b.x) < 28 && Math.abs(a.w - b.w) < 40;
    const vertGap = b.y >= a.y ? b.y - (a.y + a.h) : a.y - (b.y + b.h);

    if (sameColumn && vertGap > 90 && boardW < 640) {
        const leftX = Math.max(5, Math.min(a.x, b.x) - 10);
        const from = { x: a.x, y: a.y + a.h * 0.5 };
        const to = { x: b.x, y: b.y + b.h * 0.5 };
        const d = `M ${from.x.toFixed(1)} ${from.y.toFixed(1)} C ${leftX.toFixed(1)} ${from.y.toFixed(1)}, ${leftX.toFixed(1)} ${to.y.toFixed(1)}, ${to.x.toFixed(1)} ${to.y.toFixed(1)}`;
        return { d, from, to };
    }

    if (b.y >= a.y + a.h + 8) {
        const from = { x: a.x + a.w / 2, y: a.y + a.h };
        const to = { x: b.x + b.w / 2, y: b.y };
        const gap = Math.abs(to.y - from.y);
        const reach = gap < 48 ? gap * 0.45 : Math.max(36, Math.min(120, gap * 0.5));
        const d = `M ${from.x.toFixed(1)} ${from.y.toFixed(1)} C ${from.x.toFixed(1)} ${(from.y + reach).toFixed(1)}, ${to.x.toFixed(1)} ${(to.y - reach).toFixed(1)}, ${to.x.toFixed(1)} ${to.y.toFixed(1)}`;
        return { d, from, to };
    }

    if (a.y >= b.y + b.h + 8) {
        const from = { x: a.x + a.w / 2, y: a.y };
        const to = { x: b.x + b.w / 2, y: b.y + b.h };
        const gap = Math.abs(to.y - from.y);
        const reach = gap < 48 ? gap * 0.45 : Math.max(36, Math.min(120, gap * 0.5));
        const d = `M ${from.x.toFixed(1)} ${from.y.toFixed(1)} C ${from.x.toFixed(1)} ${(from.y - reach).toFixed(1)}, ${to.x.toFixed(1)} ${(to.y + reach).toFixed(1)}, ${to.x.toFixed(1)} ${to.y.toFixed(1)}`;
        return { d, from, to };
    }

    let from;
    let to;
    if (b.x >= a.x + a.w) {
        from = { x: a.x + a.w, y: a.y + a.h / 2 };
        to = { x: b.x, y: b.y + b.h / 2 };
    } else {
        from = { x: a.x, y: a.y + a.h / 2 };
        to = { x: b.x + b.w, y: b.y + b.h / 2 };
    }
    const gap = Math.abs(to.x - from.x);

    // Same row with another card in between: arch smoothly above the row instead of crossing card text.
    if (Math.abs(a.y - b.y) < 36 && gap > 48) {
        const arcFrom = { x: a.x + a.w * 0.5, y: a.y };
        const arcTo = { x: b.x + b.w * 0.5, y: b.y };
        const lift = Math.min(34, Math.max(20, gap * 0.08));
        const arcY = Math.min(a.y, b.y) - lift;
        const d = `M ${arcFrom.x.toFixed(1)} ${arcFrom.y.toFixed(1)} C ${arcFrom.x.toFixed(1)} ${arcY.toFixed(1)}, ${arcTo.x.toFixed(1)} ${arcY.toFixed(1)}, ${arcTo.x.toFixed(1)} ${arcTo.y.toFixed(1)}`;
        return { d, from: arcFrom, to: arcTo };
    }

    const dir = Math.sign(to.x - from.x || 1);
    const reach = (gap < 48 ? gap * 0.45 : Math.max(36, gap * 0.5)) * dir;
    const d = `M ${from.x.toFixed(1)} ${from.y.toFixed(1)} C ${(from.x + reach).toFixed(1)} ${from.y.toFixed(1)}, ${(to.x - reach).toFixed(1)} ${to.y.toFixed(1)}, ${to.x.toFixed(1)} ${to.y.toFixed(1)}`;
    return { d, from, to };
}
