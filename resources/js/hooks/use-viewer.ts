import { usePage } from '@inertiajs/react';
import { useMemo } from 'react';
import { formatDate, formatDateTime, formatRelative, zoneLabel } from '@/lib/dates';

/**
 * Who is looking: their role, language and time zone (Settings → Preferences).
 */
export function useViewer() {
    const { auth, locale } = usePage().props;

    return useMemo(() => {
        const zone = auth.user?.timezone || 'UTC';

        return {
            user: auth.user,
            isAdmin: auth.user?.is_admin ?? false,
            locale,
            zone,
            zoneName: zoneLabel(zone, locale),
            dateTime: (iso: string | null | undefined) => formatDateTime(iso, locale, zone),
            date: (iso: string | null | undefined) => formatDate(iso, locale, zone),
            relative: (iso: string | null | undefined) => formatRelative(iso, locale),
            number: (value: number) => new Intl.NumberFormat(locale).format(value),
        };
    }, [auth, locale]);
}
