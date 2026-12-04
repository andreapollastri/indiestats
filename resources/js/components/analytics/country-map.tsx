import { Globe2 } from 'lucide-react';
import { useEffect, useRef, useState } from 'react';
import { Card, CardContent, CardDescription, CardHeader, CardTitle } from '@/components/ui/card';
import { Skeleton } from '@/components/ui/skeleton';
import { periodQuery, toSearch, type Period } from '@/lib/analytics';
import { formatNumber } from '@/lib/format';
import { request } from '@/lib/http';
import { t } from '@/lib/i18n';

interface CountryData {
    countries: Record<string, { pageviews: number; visitors: number; label: string }>;
    max_pageviews: number;
}

interface VectorMap {
    destroy: () => void;
    updateSize?: () => void;
}

type Rgb = [number, number, number];

const PALETTE: Record<'light' | 'dark', { low: Rgb; high: Rgb; empty: string; stroke: string }> = {
    light: { low: [204, 251, 241], high: [15, 118, 110], empty: '#e6eaf0', stroke: '#ffffff' },
    dark: { low: [19, 78, 74], high: [94, 234, 212], empty: '#283041', stroke: '#1a2030' },
};

function mix(low: Rgb, high: Rgb, ratio: number): string {
    return `#${low.map((channel, index) => Math.round(channel + (high[index] - channel) * ratio).toString(16).padStart(2, '0')).join('')}`;
}

function escapeHtml(value: string): string {
    return value.replace(/[&<>"]/g, (char) => ({ '&': '&amp;', '<': '&lt;', '>': '&gt;', '"': '&quot;' })[char] ?? char);
}

/**
 * A world map shaded by visits. The map library and its geometry load only when the map is shown.
 * Clicking a country filters by it.
 */
export function CountryMap({ siteKey, period, filters, onFilter }: { siteKey: string; period: Period; filters: Record<string, string>; onFilter?: (code: string) => void }) {
    const container = useRef<HTMLDivElement>(null);
    const [data, setData] = useState<CountryData | null>(null);
    const [failed, setFailed] = useState(false);
    const [dark, setDark] = useState(() => document.documentElement.classList.contains('dark'));
    const query = toSearch(periodQuery(period, filters));

    useEffect(() => {
        const observer = new MutationObserver(() => setDark(document.documentElement.classList.contains('dark')));
        observer.observe(document.documentElement, { attributes: true, attributeFilter: ['class'] });

        return () => observer.disconnect();
    }, []);

    useEffect(() => {
        let stale = false;
        setFailed(false);
        request<CountryData>(`/sites/${siteKey}/stats/country-map?${query}`)
            .then((next) => !stale && setData(next))
            .catch(() => !stale && setFailed(true));

        return () => {
            stale = true;
        };
    }, [siteKey, query]);

    const empty = data !== null && Object.keys(data.countries).length === 0;

    useEffect(() => {
        if (!data || empty || !container.current) {
            return;
        }

        let map: VectorMap | null = null;
        let cancelled = false;
        const element = container.current;

        void (async () => {
            const { default: JsVectorMap } = await import('jsvectormap');
            (window as unknown as { jsVectorMap: unknown }).jsVectorMap ??= JsVectorMap;
            await import('jsvectormap/dist/maps/world.js');

            if (cancelled) {
                return;
            }

            const palette = PALETTE[dark ? 'dark' : 'light'];
            const counts = Object.values(data.countries).map((country) => country.pageviews);
            const min = Math.min(...counts);
            const max = Math.max(...counts);
            const values: Record<string, string> = {};
            const scale: Record<string, string> = {};
            for (const [code, country] of Object.entries(data.countries)) {
                // A square root keeps the smaller countries visible next to the biggest one.
                const ratio = max === min ? 1 : Math.sqrt((country.pageviews - min) / (max - min));
                const color = mix(palette.low, palette.high, ratio);
                values[code] = color;
                scale[color] = color;
            }

            element.innerHTML = '';
            const target = document.createElement('div');
            target.className = 'h-full w-full';
            element.appendChild(target);

            map = new (JsVectorMap as unknown as new (options: Record<string, unknown>) => VectorMap)({
                selector: target,
                map: 'world',
                draggable: true,
                zoomButtons: true,
                zoomOnScroll: false,
                bindTouchEvents: true,
                regionStyle: {
                    initial: { fill: palette.empty, fillOpacity: 1, stroke: palette.stroke, strokeWidth: 0.6 },
                    hover: { fillOpacity: 0.85, cursor: 'pointer' },
                },
                series: { regions: [{ attribute: 'fill', values, scale }] },
                onRegionTooltipShow(event: Event, tooltip: { text: (html: string, isHtml: boolean) => void }, code: string) {
                    const country = data.countries[code];
                    if (!country) {
                        return;
                    }
                    event.preventDefault();
                    tooltip.text(
                        `<strong>${escapeHtml(country.label || code)}</strong><br>${escapeHtml(t('Visitors'))}: ${escapeHtml(formatNumber(country.visitors))}<br>${escapeHtml(t('Pageviews'))}: ${escapeHtml(formatNumber(country.pageviews))}`,
                        true,
                    );
                },
                onRegionClick(_event: Event, code: string) {
                    if (data.countries[code] && onFilter) {
                        onFilter(code);
                    }
                },
            });
        })();

        return () => {
            cancelled = true;
            map?.destroy();
            // jsvectormap leaves its tooltip in the body.
            document.querySelectorAll('.jvm-tooltip').forEach((node) => node.remove());
        };
    }, [data, empty, dark, onFilter]);

    return (
        <Card className="gap-0 overflow-hidden py-0">
            <CardHeader className="border-b px-4 py-3.5 [.border-b]:pb-3.5">
                <CardTitle className="text-sm">{t('World map')}</CardTitle>
                <CardDescription className="text-xs">{t('Darker means more visits. Click a country to filter by it.')}</CardDescription>
            </CardHeader>
            <CardContent className="p-0">
                {data === null && !failed ? (
                    <Skeleton className="m-4 h-80" />
                ) : empty || failed ? (
                    <div className="flex h-80 flex-col items-center justify-center gap-2 text-sm text-muted-foreground">
                        <Globe2 className="size-6" />
                        {failed ? t('The map could not be loaded.') : t('No country is known for the visits of this period.')}
                    </div>
                ) : (
                    <div ref={container} className="h-80 w-full md:h-[26rem]" />
                )}
            </CardContent>
        </Card>
    );
}
