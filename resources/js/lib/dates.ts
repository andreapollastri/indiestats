/**
 * The server sends ISO-8601 UTC. Everything on screen is formatted in the viewer's zone:
 * their own (a named zone, or the browser's) or the organisation's.
 */
export const BROWSER_ZONE = 'browser';

export function browserZone(): string {
    try {
        return Intl.DateTimeFormat().resolvedOptions().timeZone || 'UTC';
    } catch {
        return 'UTC';
    }
}

export function resolveZone(userZone: string | null | undefined, organisationZone: string): string {
    if (userZone === BROWSER_ZONE) {
        return browserZone();
    }

    return userZone || organisationZone || 'UTC';
}

function formatter(locale: string, zone: string, options: Intl.DateTimeFormatOptions): Intl.DateTimeFormat {
    try {
        return new Intl.DateTimeFormat(locale, { ...options, timeZone: zone });
    } catch {
        return new Intl.DateTimeFormat(locale, { ...options, timeZone: 'UTC' });
    }
}

export function formatDateTime(iso: string | null | undefined, locale: string, zone: string): string {
    if (!iso) {
        return '—';
    }

    return formatter(locale, zone, { dateStyle: 'medium', timeStyle: 'short' }).format(new Date(iso));
}

export function formatDate(iso: string | null | undefined, locale: string, zone: string): string {
    if (!iso) {
        return '—';
    }

    // A bare date (2026-03-29) is a calendar day, not an instant: do not shift it.
    const bare = /^\d{4}-\d{2}-\d{2}$/.test(iso);

    return formatter(locale, bare ? 'UTC' : zone, { dateStyle: 'medium' }).format(new Date(bare ? `${iso}T00:00:00Z` : iso));
}

export function formatUtc(iso: string): string {
    return `${new Date(iso).toISOString().slice(0, 16).replace('T', ' ')} UTC`;
}

export function formatRelative(iso: string | null | undefined, locale: string): string {
    if (!iso) {
        return '—';
    }

    const seconds = Math.round((new Date(iso).getTime() - Date.now()) / 1000);
    const steps: Array<[Intl.RelativeTimeFormatUnit, number]> = [
        ['year', 31536000],
        ['month', 2592000],
        ['day', 86400],
        ['hour', 3600],
        ['minute', 60],
    ];
    const relative = new Intl.RelativeTimeFormat(locale, { numeric: 'auto' });

    for (const [unit, size] of steps) {
        if (Math.abs(seconds) >= size) {
            return relative.format(Math.round(seconds / size), unit);
        }
    }

    return relative.format(Math.round(seconds / 60), 'minute');
}

/** The short name of a zone at a given moment, e.g. "CEST" or "GMT+2". */
export function zoneLabel(zone: string, locale: string, at: Date = new Date()): string {
    const part = formatter(locale, zone, { timeZoneName: 'short' })
        .formatToParts(at)
        .find((p) => p.type === 'timeZoneName');

    return part?.value ?? zone;
}

/** Offset of a zone from UTC, in minutes, at a given moment. */
export function zoneOffsetMinutes(zone: string, at: Date): number {
    const parts = formatter('en-US', zone, {
        year: 'numeric', month: '2-digit', day: '2-digit', hour: '2-digit', minute: '2-digit', second: '2-digit', hourCycle: 'h23',
    }).formatToParts(at);
    const get = (type: string) => Number(parts.find((p) => p.type === type)?.value ?? 0);
    const asUtc = Date.UTC(get('year'), get('month') - 1, get('day'), get('hour'), get('minute'), get('second'));

    return Math.round((asUtc - at.getTime()) / 60000);
}

/** The value of a `datetime-local` input ("2027-06-15T09:00") read as wall-clock time in a zone → ISO UTC. */
export function wallClockToIso(local: string, zone: string): string | null {
    const match = /^(\d{4})-(\d{2})-(\d{2})T(\d{2}):(\d{2})/.exec(local);
    if (!match) {
        return null;
    }

    const [, y, mo, d, h, mi] = match.map(Number) as unknown as number[];
    const guess = Date.UTC(y, mo - 1, d, h, mi);
    // Two passes settle the offset across a daylight-saving change.
    let instant = guess - zoneOffsetMinutes(zone, new Date(guess)) * 60000;
    instant = guess - zoneOffsetMinutes(zone, new Date(instant)) * 60000;

    return new Date(instant).toISOString();
}

/** ISO UTC → the value of a `datetime-local` input showing wall-clock time in a zone. */
export function isoToWallClock(iso: string | null | undefined, zone: string): string {
    if (!iso) {
        return '';
    }

    const at = new Date(iso);
    const shifted = new Date(at.getTime() + zoneOffsetMinutes(zone, at) * 60000);

    return shifted.toISOString().slice(0, 16);
}
