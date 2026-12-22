import catalogue from '../data/disasters.json';

const ESCAPES = { '&': '&amp;', '<': '&lt;', '>': '&gt;', '"': '&quot;', "'": '&#39;' };

/** Report and chat text is written by users: always escape it before using it as HTML. */
export function escapeHtml(value) {
    return String(value ?? '').replace(/[&<>"']/g, (char) => ESCAPES[char]);
}

export function disasterType(type) {
    return catalogue.types[String(type ?? '').toLowerCase()]
        ?? { ...catalogue.other, label: type || catalogue.other.label };
}

/** Key and wording for a severity, falling back to medium. */
export function severity(name) {
    const key = catalogue.severities[name] ? name : 'medium';
    return { key, ...catalogue.severities[key] };
}

/** 3 = critical ... 0 = low */
export function severityRank(name) {
    return ['low', 'medium', 'high', 'critical'].indexOf(severity(name).key);
}

export function icon(type) {
    return `<svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.9" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true">${disasterType(type).icon}</svg>`;
}

/** "3 hours ago" from a report's own date and time. */
export function timeAgo(report) {
    const then = new Date(`${report.date}T${report.time || '00:00'}`);
    if (Number.isNaN(then.getTime())) return report.date ?? '';

    const minutes = Math.round((then - Date.now()) / 60000);
    if (minutes > -1) return 'just now';

    const format = new Intl.RelativeTimeFormat('en', { numeric: 'auto' });
    for (const [unit, size] of [['year', 525600], ['month', 43800], ['week', 10080], ['day', 1440], ['hour', 60]]) {
        if (-minutes >= size) return format.format(Math.trunc(minutes / size), unit);
    }
    return format.format(minutes, 'minute');
}

export async function requestJson(url, options = {}) {
    const response = await fetch(url, {
        ...options,
        headers: {
            Accept: 'application/json',
            'Content-Type': 'application/json',
            'X-CSRF-TOKEN': document.querySelector('meta[name="csrf-token"]')?.content ?? '',
        },
    });
    if (!response.ok) throw new Error(`Request failed (${response.status})`);
    return response.json();
}
