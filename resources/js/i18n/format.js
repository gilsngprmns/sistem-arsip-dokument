export const localeTag = (locale) => (locale === 'en' ? 'en-US' : 'id-ID');

const asDate = (value) => {
    if (!value) return null;
    // Date-only values represent calendar dates, so parse them in UTC to avoid
    // shifting the stored day when formatting in a regional timezone.
    const normalized = typeof value === 'string' && /^\d{4}-\d{2}-\d{2}$/.test(value)
        ? `${value}T00:00:00Z`
        : value;
    const date = new Date(normalized);
    return Number.isNaN(date.getTime()) ? null : date;
};

export const formatDate = (value, locale, options = { dateStyle: 'medium' }) => {
    const date = asDate(value);
    return date ? new Intl.DateTimeFormat(localeTag(locale), { ...options, timeZone: options.timeZone ?? 'UTC' }).format(date) : '-';
};

export const formatDateTime = (value, locale, options = { dateStyle: 'medium', timeStyle: 'short' }) => {
    const date = asDate(value);
    return date ? new Intl.DateTimeFormat(localeTag(locale), { ...options, timeZone: options.timeZone ?? 'Asia/Jakarta' }).format(date) : '-';
};

export const formatNumber = (value, locale, options = {}) =>
    new Intl.NumberFormat(localeTag(locale), options).format(value);

export const formatRelativeTime = (value, locale, now = Date.now()) => {
    const date = asDate(value);
    if (!date) return '-';
    const delta = date.getTime() - now;
    const units = [
        ['year', 365 * 24 * 60 * 60 * 1000],
        ['month', 30 * 24 * 60 * 60 * 1000],
        ['week', 7 * 24 * 60 * 60 * 1000],
        ['day', 24 * 60 * 60 * 1000],
        ['hour', 60 * 60 * 1000],
        ['minute', 60 * 1000],
        ['second', 1000],
    ];
    const [unit, milliseconds] = units.find(([, length]) => Math.abs(delta) >= length) ?? units.at(-1);
    const amount = Math.round(delta / milliseconds);
    return new Intl.RelativeTimeFormat(localeTag(locale), { numeric: 'auto' }).format(amount, unit);
};
