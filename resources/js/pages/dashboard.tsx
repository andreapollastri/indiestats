import { Link, router } from '@inertiajs/react';
import { ArrowRight, Globe, Plus } from 'lucide-react';
import { useMemo } from 'react';
import { Delta } from '@/components/analytics/kpi';
import { RangePicker } from '@/components/analytics/range-picker';
import { LiveDot, RealtimePanel, useRealtime } from '@/components/analytics/realtime';
import { Sparkline } from '@/components/analytics/trend-chart';
import { SiteDot } from '@/components/app-sidebar';
import { Page } from '@/components/page';
import { Button } from '@/components/ui/button';
import { Card, CardContent, CardHeader } from '@/components/ui/card';
import { Empty, EmptyContent, EmptyDescription, EmptyHeader, EmptyMedia, EmptyTitle } from '@/components/ui/empty';
import { periodQuery, type Period } from '@/lib/analytics';
import { formatCompact, formatNumber } from '@/lib/format';
import { plural, t } from '@/lib/i18n';
import type { RangeKey, SeriesPoint, Totals } from '@/types';

interface DashboardSite {
    id: number;
    key: string;
    name: string;
    domains: string;
    granularity: 'hour' | 'day';
    totals: Totals;
    previous: Totals | null;
    series: SeriesPoint[];
}

interface Props {
    range: RangeKey;
    period: { from: string; to: string };
    sites: DashboardSite[];
    canManageSites: boolean;
}

export default function Dashboard({ range, period, sites, canManageSites }: Props) {
    const current: Period = range === 'custom' ? { range, from: period.from, to: period.to } : { range };
    const live = useRealtime('/dashboard/stats/realtime', 10);
    const liveBySite = useMemo(() => Object.fromEntries((live?.sites ?? []).map((site) => [site.id, site.active_visitors])), [live]);
    const totals = useMemo(
        () =>
            sites.reduce(
                (sum, site) => ({
                    visitors: sum.visitors + site.totals.visitors,
                    pageviews: sum.pageviews + site.totals.pageviews,
                    previousVisitors: sum.previousVisitors + (site.previous?.visitors ?? 0),
                    previousPageviews: sum.previousPageviews + (site.previous?.pageviews ?? 0),
                }),
                { visitors: 0, pageviews: 0, previousVisitors: 0, previousPageviews: 0 },
            ),
        [sites],
    );

    const changeRange = (next: Period) => router.get('/dashboard', periodQuery(next), { preserveScroll: true, preserveState: true });

    return (
        <Page
            title={t('Dashboard')}
            description={t('Every site at a glance, and who is on them right now.')}
            actions={<RangePicker period={current} bounds={period} onChange={changeRange} />}
        >
            {sites.length === 0 ? (
                <Empty className="border">
                    <EmptyHeader>
                        <EmptyMedia variant="icon">
                            <Globe />
                        </EmptyMedia>
                        <EmptyTitle>{canManageSites ? t('Add your first site') : t('No site yet')}</EmptyTitle>
                        <EmptyDescription>
                            {canManageSites ? t('Add a site, paste the snippet on its pages and the visits show up here within seconds.') : t('An administrator has not given you access to a site yet.')}
                        </EmptyDescription>
                    </EmptyHeader>
                    {canManageSites && (
                        <EmptyContent>
                            <Button asChild>
                                <Link href="/sites?new=1">
                                    <Plus className="size-4" />
                                    {t('Add site')}
                                </Link>
                            </Button>
                        </EmptyContent>
                    )}
                </Empty>
            ) : (
                <>
                    <div className="grid grid-cols-2 gap-3 lg:grid-cols-4">
                        <Card className="gap-1 p-4">
                            <span className="text-xs font-medium text-muted-foreground">{t('Visitors')}</span>
                            <span className="flex items-baseline gap-2">
                                <span className="text-2xl font-semibold tracking-tight tabular">{formatNumber(totals.visitors)}</span>
                                <Delta now={totals.visitors} before={totals.previousVisitors} />
                            </span>
                            <span className="text-xs text-muted-foreground">{plural(sites.length, 'One site', 'Summed over :count sites')}</span>
                        </Card>
                        <Card className="gap-1 p-4">
                            <span className="text-xs font-medium text-muted-foreground">{t('Pageviews')}</span>
                            <span className="flex items-baseline gap-2">
                                <span className="text-2xl font-semibold tracking-tight tabular">{formatNumber(totals.pageviews)}</span>
                                <Delta now={totals.pageviews} before={totals.previousPageviews} />
                            </span>
                            <span className="text-xs text-muted-foreground">{t('vs the period before')}</span>
                        </Card>
                        <Card className="gap-1 p-4">
                            <span className="flex items-center gap-2 text-xs font-medium text-muted-foreground">
                                <LiveDot />
                                {t('Online now')}
                            </span>
                            <span className="text-2xl font-semibold tracking-tight tabular">{live ? formatNumber(live.active_visitors) : '—'}</span>
                            <span className="text-xs text-muted-foreground">{t('in the last 5 minutes')}</span>
                        </Card>
                        <Card className="gap-1 p-4">
                            <span className="text-xs font-medium text-muted-foreground">{t('Sites')}</span>
                            <span className="text-2xl font-semibold tracking-tight tabular">{formatNumber(sites.length)}</span>
                            <Link href="/sites" className="text-xs text-muted-foreground hover:underline">
                                {t('Manage sites')}
                            </Link>
                        </Card>
                    </div>

                    <div className="grid gap-4 sm:grid-cols-2 xl:grid-cols-3">
                        {sites.map((site) => (
                            <Link key={site.key} href={`/sites/${site.key}?${new URLSearchParams(periodQuery(current)).toString()}`} className="group rounded-xl focus-visible:ring-[3px] focus-visible:ring-ring/50 focus-visible:outline-none">
                                <Card className="h-full gap-3 pb-0 transition-colors group-hover:border-foreground/20">
                                    <CardHeader className="gap-1">
                                        <div className="flex items-center justify-between gap-2">
                                            <span className="flex min-w-0 items-center gap-2 font-semibold">
                                                <SiteDot name={site.name} />
                                                <span className="truncate">{site.name}</span>
                                            </span>
                                            {(liveBySite[site.id] ?? 0) > 0 ? (
                                                <span className="inline-flex shrink-0 items-center gap-1.5 text-xs text-muted-foreground">
                                                    <LiveDot />
                                                    {formatNumber(liveBySite[site.id])}
                                                </span>
                                            ) : (
                                                <ArrowRight className="size-4 shrink-0 text-muted-foreground opacity-0 transition-opacity group-hover:opacity-100" />
                                            )}
                                        </div>
                                        <span className="truncate text-xs text-muted-foreground">{site.domains.split(',')[0]?.trim()}</span>
                                    </CardHeader>
                                    <CardContent className="grid gap-3 px-6">
                                        <div className="flex items-end gap-6">
                                            <div>
                                                <div className="text-xs text-muted-foreground">{t('Visitors')}</div>
                                                <div className="flex items-baseline gap-2">
                                                    <span className="text-xl font-semibold tabular">{formatCompact(site.totals.visitors)}</span>
                                                    <Delta now={site.totals.visitors} before={site.previous?.visitors} />
                                                </div>
                                            </div>
                                            <div>
                                                <div className="text-xs text-muted-foreground">{t('Pageviews')}</div>
                                                <div className="text-xl font-semibold tabular">{formatCompact(site.totals.pageviews)}</div>
                                            </div>
                                        </div>
                                    </CardContent>
                                    <div className="-mt-1 px-1">
                                        <Sparkline series={site.series} height={56} />
                                    </div>
                                </Card>
                            </Link>
                        ))}
                    </div>

                    <section className="grid gap-3">
                        <h2 className="text-sm font-semibold">{t('Right now, on every site')}</h2>
                        <RealtimePanel url="/dashboard/stats/realtime" showSite data={live} />
                    </section>
                </>
            )}
        </Page>
    );
}
