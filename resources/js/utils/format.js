// Formats ISO dates; returns the raw value if it isn't parseable (backend may pre-format).
export const fmtDate = (d, opts = { month: 'short', day: 'numeric', year: 'numeric' }) => {
    if (!d) return '—';
    const t = new Date(d);
    return isNaN(t) ? String(d) : t.toLocaleDateString('en-US', opts);
};
export const authorsText = (a) => (Array.isArray(a) ? a.map((x) => x.name ?? x).join(', ') : a ?? '');

// Readable local date and time for timestamps (ISO strings from the server).
export const fmtDateTime = (d) => fmtDate(d, { month: 'short', day: 'numeric', year: 'numeric', hour: 'numeric', minute: '2-digit' });
