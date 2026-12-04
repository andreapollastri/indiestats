import { locale } from '@/lib/i18n';

export function formatNumber(value: number | null | undefined): string {
    if (value === null || value === undefined) {
        return '—';
    }

    // "always": Italian and Spanish would otherwise write 2701 next to 12.701.
    return new Intl.NumberFormat(locale(), { useGrouping: 'always' }).format(value);
}

/** 1,234 → "1.2K" for tight places (cards, chips, sparkline captions). */
export function formatCompact(value: number | null | undefined): string {
    if (value === null || value === undefined) {
        return '—';
    }

    return new Intl.NumberFormat(locale(), { notation: value >= 10000 ? 'compact' : 'standard', maximumFractionDigits: 1, useGrouping: 'always' }).format(value);
}

export function formatDecimal(value: number | null | undefined, digits = 2): string {
    if (value === null || value === undefined) {
        return '—';
    }

    return new Intl.NumberFormat(locale(), { maximumFractionDigits: digits, minimumFractionDigits: 0 }).format(value);
}

export function formatPercent(value: number | null | undefined, digits = 1): string {
    if (value === null || value === undefined) {
        return '—';
    }

    return new Intl.NumberFormat(locale(), { style: 'percent', maximumFractionDigits: digits }).format(value / 100);
}

/** Seconds as "1 min 23 s", "2 h 5 min" or "45 s": short and readable in every language. */
export function formatDuration(seconds: number | null | undefined): string {
    if (seconds === null || seconds === undefined) {
        return '—';
    }

    const total = Math.round(seconds);
    const unit = (value: number, name: 'hour' | 'minute' | 'second') =>
        new Intl.NumberFormat(locale(), { style: 'unit', unit: name, unitDisplay: 'narrow' }).format(value);

    if (total < 60) {
        return unit(total, 'second');
    }

    const hours = Math.floor(total / 3600);
    const minutes = Math.floor((total % 3600) / 60);
    const rest = total % 60;

    if (hours > 0) {
        return [unit(hours, 'hour'), minutes > 0 ? unit(minutes, 'minute') : null].filter(Boolean).join(' ');
    }

    return [unit(minutes, 'minute'), rest > 0 ? unit(rest, 'second') : null].filter(Boolean).join(' ');
}

/**
 * The change from one figure to another, in percent, or null when there is nothing to compare with.
 */
export function change(current: number | null | undefined, previous: number | null | undefined): number | null {
    if (current === null || current === undefined || previous === null || previous === undefined || previous === 0) {
        return null;
    }

    return ((current - previous) / previous) * 100;
}

/** A point of a series: `Y-m-d` or `Y-m-d H:00:00` in the viewer's zone, already. */
export function seriesLabel(date: string, granularity: 'hour' | 'day', long = false): string {
    if (granularity === 'hour') {
        return date.slice(11, 16);
    }

    const at = new Date(`${date.slice(0, 10)}T00:00:00Z`);

    return new Intl.DateTimeFormat(locale(), long ? { weekday: 'short', day: 'numeric', month: 'short', year: 'numeric', timeZone: 'UTC' } : { day: 'numeric', month: 'short', timeZone: 'UTC' }).format(at);
}

/** A calendar day (Y-m-d) as text. */
export function formatDay(date: string, options: Intl.DateTimeFormatOptions = { day: 'numeric', month: 'short', year: 'numeric' }): string {
    return new Intl.DateTimeFormat(locale(), { ...options, timeZone: 'UTC' }).format(new Date(`${date}T00:00:00Z`));
}

/** The flag of a country from its ISO code, drawn by the system's emoji font. */
export function flag(code: string | null | undefined): string {
    if (!code || !/^[A-Za-z]{2}$/.test(code)) {
        return '🌐';
    }

    return String.fromCodePoint(...code.toUpperCase().split('').map((char) => 127397 + char.charCodeAt(0)));
}
