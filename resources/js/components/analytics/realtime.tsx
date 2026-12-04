import { Activity, Radio } from 'lucide-react';
import { useEffect, useState } from 'react';
import { Bar, BarChart, CartesianGrid, XAxis, YAxis } from 'recharts';
import { Card, CardContent, CardDescription, CardHeader, CardTitle } from '@/components/ui/card';
import { ChartContainer, ChartTooltip, ChartTooltipContent, type ChartConfig } from '@/components/ui/chart';
import { Skeleton } from '@/components/ui/skeleton';
import { flag, formatNumber } from '@/lib/format';
import { request } from '@/lib/http';
import { t } from '@/lib/i18n';
import { cn } from '@/lib/utils';

export interface RealtimeHit {
    site_name?: string;
    path: string;
    country_code: string | null;
    seconds_ago: number;
    time_ago: string;
}

export interface RealtimeData {
    generated_at: string;
    active_visitors: number;
    pageviews_last_5m: number;
    series: Array<{ minute: string; label: string; pageviews: number; visitors: number }>;
    recent: RealtimeHit[];
    sites?: Array<{ id: number; active_visitors: number; pageviews_last_5m: number }>;
}

/** Asks for the real-time figures now and every `seconds`, while the tab is visible. */
export function useRealtime(url: string, seconds = 10, enabled = true) {
    const [data, setData] = useState<RealtimeData | null>(null);

    useEffect(() => {
        if (!enabled) {
            return;
        }
        let stale = false;
        const load = () => {
            if (document.visibilityState === 'hidden') {
                return;
            }
            request<RealtimeData>(url)
                .then((next) => !stale && setData(next))
                .catch(() => undefined);
        };
        load();
        const timer = setInterval(load, seconds * 1000);
        document.addEventListener('visibilitychange', load);

        return () => {
            stale = true;
            clearInterval(timer);
            document.removeEventListener('visibilitychange', load);
        };
    }, [url, seconds, enabled]);

    return data;
}

/** The green dot that says "live". */
export function LiveDot({ className }: { className?: string }) {
    return (
        <span className={cn('relative flex size-2', className)} aria-hidden>
            <span className="absolute inline-flex size-full animate-ping rounded-full bg-success opacity-60" />
            <span className="relative inline-flex size-2 rounded-full bg-success" />
        </span>
    );
}

/**
 * Who is on the site (or on every site) now: active visitors, the last five minutes, the last thirty
 * minute by minute, and the latest pageviews.
 */
export function RealtimePanel({ url, showSite = false, data: shared }: { url: string; showSite?: boolean; data?: RealtimeData | null }) {
    const own = useRealtime(url, 10, shared === undefined);
    const data = shared === undefined ? own : shared;
    const config = { pageviews: { label: t('Pageviews'), color: 'var(--chart-1)' } } satisfies ChartConfig;

    return (
        <div className="grid gap-4 lg:grid-cols-3">
            <Card className="lg:col-span-2">
                <CardHeader>
                    <CardTitle className="flex items-center gap-2 text-sm">
                        <LiveDot />
                        {t('Last 30 minutes')}
                    </CardTitle>
                    <CardDescription>{t('Pageviews minute by minute. Refreshed every 10 seconds.')}</CardDescription>
                </CardHeader>
                <CardContent className="grid gap-6">
                    <div className="grid grid-cols-2 gap-4">
                        <div>
                            <div className="text-xs font-medium text-muted-foreground">{t('Active visitors')}</div>
                            <div className="text-3xl font-semibold tracking-tight tabular">{data ? formatNumber(data.active_visitors) : <Skeleton className="h-9 w-16" />}</div>
                            <div className="text-xs text-muted-foreground">{t('in the last 5 minutes')}</div>
                        </div>
                        <div>
                            <div className="text-xs font-medium text-muted-foreground">{t('Pageviews')}</div>
                            <div className="text-3xl font-semibold tracking-tight tabular">{data ? formatNumber(data.pageviews_last_5m) : <Skeleton className="h-9 w-16" />}</div>
                            <div className="text-xs text-muted-foreground">{t('in the last 5 minutes')}</div>
                        </div>
                    </div>
                    {data ? (
                        <ChartContainer config={config} className="aspect-auto h-44 w-full">
                            <BarChart data={data.series} margin={{ top: 4, right: 0, left: 0, bottom: 0 }}>
                                <CartesianGrid vertical={false} strokeDasharray="3 3" />
                                <XAxis dataKey="label" tickLine={false} axisLine={false} tickMargin={8} minTickGap={24} />
                                <YAxis tickLine={false} axisLine={false} width={32} allowDecimals={false} />
                                <ChartTooltip cursor={false} content={<ChartTooltipContent hideIndicator />} />
                                <Bar dataKey="pageviews" fill="var(--color-pageviews)" radius={[3, 3, 0, 0]} isAnimationActive={false} />
                            </BarChart>
                        </ChartContainer>
                    ) : (
                        <Skeleton className="h-44 w-full" />
                    )}
                </CardContent>
            </Card>
            <Card className="gap-0">
                <CardHeader className="pb-4">
                    <CardTitle className="flex items-center gap-2 text-sm">
                        <Activity className="size-4 text-muted-foreground" />
                        {t('Latest pageviews')}
                    </CardTitle>
                </CardHeader>
                <CardContent className="px-0">
                    {data && data.recent.length === 0 && (
                        <div className="flex flex-col items-center gap-2 px-6 py-10 text-center text-sm text-muted-foreground">
                            <Radio className="size-5" />
                            {t('Nobody in the last 30 minutes.')}
                        </div>
                    )}
                    <ul className="divide-y">
                        {(data?.recent ?? []).slice(0, 12).map((hit, index) => (
                            <li key={`${hit.path}-${index}`} className="flex items-center gap-3 px-6 py-2 text-sm">
                                <span className="text-base leading-none" title={hit.country_code ?? undefined}>
                                    {flag(hit.country_code)}
                                </span>
                                <span className="min-w-0 flex-1">
                                    <span className="block truncate font-mono text-xs">{hit.path}</span>
                                    {showSite && hit.site_name && <span className="block truncate text-xs text-muted-foreground">{hit.site_name}</span>}
                                </span>
                                <span className="shrink-0 text-xs text-muted-foreground tabular">{hit.time_ago}</span>
                            </li>
                        ))}
                    </ul>
                </CardContent>
            </Card>
        </div>
    );
}
