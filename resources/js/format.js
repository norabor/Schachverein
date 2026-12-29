export function money(cents) {
    if (cents === null || cents === undefined || cents === '') return '';
    return (cents / 100).toLocaleString('de-DE', { style: 'currency', currency: 'EUR' });
}

export function date(value) {
    if (!value) return '';
    const [y, m, d] = String(value).slice(0, 10).split('-');
    return `${d}.${m}.${y}`;
}

export function dateTime(value) {
    if (!value) return '';
    return new Date(value).toLocaleString('de-DE', { dateStyle: 'short', timeStyle: 'short' });
}

/** Parses "12,50" or "12.50" into cents. */
export function toCents(value) {
    if (value === null || value === undefined || String(value).trim() === '') return null;
    const normalized = String(value).trim().replace(/\s|€/g, '').replace(/\.(?=\d{3}(\D|$))/g, '').replace(',', '.');
    const number = Number(normalized);
    return Number.isFinite(number) ? Math.round(number * 100) : NaN;
}

export function centsToInput(cents) {
    if (cents === null || cents === undefined) return '';
    return (cents / 100).toFixed(2).replace('.', ',');
}

export function iban(value) {
    return value ? value.replace(/\s+/g, '').replace(/(.{4})/g, '$1 ').trim() : '';
}

export function debounce(fn, wait = 250) {
    let timer;
    return (...args) => {
        clearTimeout(timer);
        timer = setTimeout(() => fn(...args), wait);
    };
}

export function endOfYear() {
    return `${new Date().getFullYear()}-12-31`;
}
