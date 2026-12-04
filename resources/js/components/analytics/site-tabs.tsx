import { useForm } from '@inertiajs/react';
import { Plus, Target, Trash2 } from 'lucide-react';
import { useState, type FormEvent } from 'react';
import { CodeBlock } from '@/components/copy-button';
import { Confirm } from '@/components/confirm';
import { CountryMap } from '@/components/analytics/country-map';
import { Kpi } from '@/components/analytics/kpi';
import { RealtimePanel } from '@/components/analytics/realtime';
import { breakdownColumns, StatsTable, type Row } from '@/components/analytics/stats-table';
import { TrendChart, type TrendMetric } from '@/components/analytics/trend-chart';
import { DateTime } from '@/components/date-time';
import { Field } from '@/components/field';
import { Button } from '@/components/ui/button';
import { Card, CardAction, CardContent, CardDescription, CardHeader, CardTitle } from '@/components/ui/card';
import { Dialog, DialogContent, DialogDescription, DialogFooter, DialogHeader, DialogTitle, DialogTrigger } from '@/components/ui/dialog';
import { Input } from '@/components/ui/input';
import { Spinner } from '@/components/ui/spinner';
import { periodQuery, toSearch, type Period } from '@/lib/analytics';
import { flag, formatDecimal, formatDuration, formatNumber, formatPercent, seriesLabel } from '@/lib/format';
import { locale, t } from '@/lib/i18n';
import { deviceLabel, languageLabel, sourceLabel } from '@/lib/labels';
import type { Summary } from '@/types';

export interface TabProps {
    siteKey: string;
    period: Period;
    filters: Record<string, string>;
    onFilter: (param: string, value: string) => void;
}

function Grid({ children, columns = 2 }: { children: React.ReactNode; columns?: 1 | 2 | 3 }) {
    return <div className={columns === 1 ? 'grid gap-4' : columns === 3 ? 'grid gap-4 lg:grid-cols-3' : 'grid gap-4 lg:grid-cols-2'}>{children}</div>;
}

const pathCell = (row: Row) => <span className="font-mono text-xs">{String(row.path ?? '') || '/'}</span>;
const sourceCell = (row: Row) => sourceLabel(row.source);
const countryCell = (row: Row) => (
    <span>
        <span className="mr-1.5">{flag(String(row.code ?? ''))}</span>
        {String(row.country_label ?? row.code ?? '') || t('Unknown')}
    </span>
);

export function SummaryTab({ summary, onShowTab, ...props }: TabProps & { summary: Summary; onShowTab: (tab: string) => void }) {
    const [metric, setMetric] = useState<TrendMetric>('visitors');
    const now = summary.totals;
    const before = summary.previous?.totals;

    return (
        <div className="grid gap-4">
            <div className="grid grid-cols-2 gap-3 md:grid-cols-3 xl:grid-cols-6">
                <Kpi
                    label={t('Visitors')}
                    value={formatNumber(now.visitors)}
                    now={now.visitors}
                    before={before?.visitors}
                    beforeLabel={before ? formatNumber(before.visitors) : undefined}
                    color="var(--chart-1)"
                    selected={metric === 'visitors'}
                    onSelect={() => setMetric('visitors')}
                    hint={t('Unique visitors: each browser counts once in the period.')}
                />
                <Kpi
                    label={t('Pageviews')}
                    value={formatNumber(now.pageviews)}
                    now={now.pageviews}
                    before={before?.pageviews}
                    beforeLabel={before ? formatNumber(before.pageviews) : undefined}
                    color="var(--chart-2)"
                    selected={metric === 'pageviews'}
                    onSelect={() => setMetric('pageviews')}
                />
                <Kpi
                    label={t('Time on page')}
                    value={formatDuration(now.avg_duration_seconds)}
                    now={now.avg_duration_seconds}
                    before={before?.avg_duration_seconds}
                    beforeLabel={before ? formatDuration(before.avg_duration_seconds) : undefined}
                    hint={t('Average time a page stays open and visible.')}
                />
                <Kpi label={t('Pages per visitor')} value={formatDecimal(now.pages_per_visitor)} now={now.pages_per_visitor} before={before?.pages_per_visitor} beforeLabel={before ? formatDecimal(before.pages_per_visitor) : undefined} />
                <Kpi label={t('Outbound clicks')} value={formatNumber(now.outbound_clicks)} now={now.outbound_clicks} before={before?.outbound_clicks} beforeLabel={before ? formatNumber(before.outbound_clicks) : undefined} />
                <Kpi
                    label={t('Outbound rate')}
                    value={formatPercent(now.outbound_rate)}
                    now={now.outbound_rate}
                    before={before?.outbound_rate}
                    beforeLabel={before ? formatPercent(before.outbound_rate) : undefined}
                    hint={t('Clicks on links to other sites, per 100 pageviews.')}
                />
            </div>

            <Card className="gap-4">
                <CardHeader>
                    <CardTitle className="text-sm">{metric === 'visitors' ? t('Visitors') : t('Pageviews')}</CardTitle>
                    <CardDescription className="text-xs">
                        {summary.granularity === 'hour' ? t('Hour by hour') : t('Day by day')}
                        {summary.previous && (
                            <>
                                {' · '}
                                {t('compared with :from – :to', { from: seriesLabel(summary.previous.period.from, 'day'), to: seriesLabel(summary.previous.period.to, 'day') })}
                            </>
                        )}
                    </CardDescription>
                    <CardAction className="flex items-center gap-3 text-xs text-muted-foreground">
                        <span className="flex items-center gap-1.5">
                            <span className="size-2 rounded-full bg-chart-1" />
                            {t('Visitors')}
                        </span>
                        <span className="flex items-center gap-1.5">
                            <span className="size-2 rounded-full bg-chart-2" />
                            {t('Pageviews')}
                        </span>
                    </CardAction>
                </CardHeader>
                <CardContent className="px-2 sm:px-4">
                    <TrendChart series={summary.series} granularity={summary.granularity} metric={metric} />
                </CardContent>
            </Card>

            <Grid>
                <StatsTable
                    {...props}
                    compact
                    title={t('Top pages')}
                    type="paths"
                    columns={breakdownColumns('path', t('Page'), pathCell)}
                    filterParam="filter_path"
                    onFilter={props.onFilter}
                    pageSize={8}
                    action={<ViewAll onClick={() => onShowTab('content')} />}
                />
                <StatsTable
                    {...props}
                    compact
                    title={t('Top sources')}
                    type="source"
                    columns={breakdownColumns('source', t('Source'), sourceCell)}
                    filterParam="filter_source"
                    onFilter={props.onFilter}
                    pageSize={8}
                    action={<ViewAll onClick={() => onShowTab('traffic')} />}
                />
                <StatsTable
                    {...props}
                    compact
                    title={t('Countries')}
                    type="country"
                    columns={breakdownColumns('code', t('Country'), countryCell)}
                    filterParam="filter_country"
                    onFilter={props.onFilter}
                    pageSize={8}
                    action={<ViewAll onClick={() => onShowTab('geo')} />}
                />
                <StatsTable
                    {...props}
                    compact
                    title={t('Devices')}
                    type="device"
                    columns={breakdownColumns('name', t('Device'), (row) => deviceLabel(row.name))}
                    filterParam="filter_device"
                    onFilter={props.onFilter}
                    pageSize={8}
                    action={<ViewAll onClick={() => onShowTab('tech')} />}
                />
            </Grid>
        </div>
    );
}

function ViewAll({ onClick }: { onClick: () => void }) {
    return (
        <Button variant="ghost" size="xs" onClick={onClick} className="text-muted-foreground">
            {t('View all')}
        </Button>
    );
}

export function RealtimeTab({ siteKey, filters }: TabProps) {
    const search = toSearch(filters);

    return <RealtimePanel url={`/sites/${siteKey}/stats/realtime${search ? `?${search}` : ''}`} />;
}

export function ContentTab(props: TabProps) {
    return (
        <Grid columns={1}>
            <StatsTable {...props} title={t('Pages')} description={t('The paths visited, with their query strings left out.')} type="paths" columns={breakdownColumns('path', t('Page'), pathCell)} filterParam="filter_path" />
            <Grid>
                <StatsTable {...props} title={t('Page titles')} type="page_title" columns={breakdownColumns('title', t('Title'))} filterParam="filter_page_title" />
                <StatsTable
                    {...props}
                    title={t('On-site searches')}
                    description={t('Read from the q, query and s parameters of the address.')}
                    type="search"
                    columns={breakdownColumns('query', t('Search term'))}
                    filterParam="filter_q"
                    empty={t('No search on the site in this period.')}
                />
            </Grid>
        </Grid>
    );
}

export function TrafficTab(props: TabProps) {
    return (
        <Grid columns={1}>
            <StatsTable {...props} title={t('Sources')} description={t('Where each visit came from, at its first page.')} type="source" columns={breakdownColumns('source', t('Source'), sourceCell)} filterParam="filter_source" />
            <StatsTable
                {...props}
                title={t('Outbound links')}
                description={t('Links to other sites that visitors followed.')}
                type="outbound"
                columns={[
                    { key: 'target_url', label: t('Link'), sort: 0, render: (row) => <span className="font-mono text-xs">{String(row.target_url ?? '')}</span> },
                    { key: 'referrer_source', label: t('Source'), sort: 1, render: (row) => <span className="text-muted-foreground">{sourceLabel(row.referrer_source)}</span>, className: 'hidden md:table-cell w-40' },
                    { key: 'visitors', label: t('Visitors'), sort: 3, numeric: true },
                    { key: 'pageviews', label: t('Clicks'), sort: 2, numeric: true },
                ]}
                defaultOrder={{ column: 2, dir: 'desc' }}
                barKey="pageviews"
                empty={t('No outbound click in this period.')}
            />
        </Grid>
    );
}

export function UtmTab(props: TabProps) {
    const tables: Array<[string, string, string]> = [
        ['utm_source', t('UTM source'), 'filter_utm_source'],
        ['utm_medium', t('UTM medium'), 'filter_utm_medium'],
        ['utm_campaign', t('UTM campaign'), 'filter_utm_campaign'],
        ['utm_term', t('UTM term'), 'filter_utm_term'],
        ['utm_content', t('UTM content'), 'filter_utm_content'],
    ];

    return (
        <Grid>
            {tables.map(([type, label, param]) => (
                <StatsTable key={type} {...props} title={label} type={type} columns={breakdownColumns(type, t('Value'))} filterParam={param} empty={t('No campaign tag in this period.')} />
            ))}
        </Grid>
    );
}

export function TechTab(props: TabProps) {
    return (
        <Grid>
            <StatsTable {...props} title={t('Browsers')} type="browser" columns={breakdownColumns('name', t('Browser'))} filterParam="filter_browser" />
            <StatsTable {...props} title={t('Browser versions')} type="browser_version" columns={breakdownColumns('name', t('Version'))} filterParam="filter_browser_version" />
            <StatsTable {...props} title={t('Operating systems')} type="os" columns={breakdownColumns('name', t('Operating system'))} filterParam="filter_os" />
            <StatsTable {...props} title={t('Devices')} type="device" columns={breakdownColumns('name', t('Device'), (row) => deviceLabel(row.name))} filterParam="filter_device" />
            <StatsTable {...props} title={t('Browser languages')} type="language" columns={breakdownColumns('name', t('Language'), (row) => languageLabel(row.name, locale()))} filterParam="filter_language" />
            <StatsTable {...props} title={t('Time zones')} type="timezone" columns={breakdownColumns('name', t('Time zone'), (row) => String(row.name ?? '').replaceAll('_', ' '))} filterParam="filter_timezone" />
            <div className="lg:col-span-2">
                <StatsTable
                    {...props}
                    title={t('Networks')}
                    description={t('The provider of the visitor’s connection (ASN), from DB-IP.')}
                    type="asn"
                    columns={breakdownColumns('label', t('Network'))}
                    filterParam="filter_asn"
                    filterValue={(row) => (row.asn ? String(row.asn) : null)}
                    empty={t('No network is known for the visits of this period.')}
                />
            </div>
        </Grid>
    );
}

export function GeoTab(props: TabProps) {
    return (
        <Grid columns={1}>
            <CountryMap siteKey={props.siteKey} period={props.period} filters={props.filters} onFilter={(code) => props.onFilter('filter_country', code)} />
            <StatsTable {...props} title={t('Countries')} type="country" columns={breakdownColumns('code', t('Country'), countryCell)} filterParam="filter_country" />
        </Grid>
    );
}

export function VisitorTab(props: TabProps) {
    return (
        <Grid>
            <StatsTable
                {...props}
                title={t('Visitors')}
                description={t('A random ID kept by each browser: no cookie, no personal data.')}
                type="visitor_id"
                columns={breakdownColumns('visitor_id', t('Visitor ID'), (row) => <span className="font-mono text-xs">{String(row.visitor_id ?? '')}</span>)}
                filterParam="filter_visitor_id"
                defaultOrder={{ column: 1, dir: 'desc' }}
                barKey="pageviews"
            />
            <StatsTable
                {...props}
                title={t('Visitor type')}
                description={t('Crawlers are recognised by their user agent.')}
                type="is_bot"
                columns={breakdownColumns('name', t('Type'))}
                filterParam="filter_is_bot"
                filterValue={(row) => (row.type === 'bot' ? '1' : '0')}
            />
        </Grid>
    );
}

interface GoalRow {
    id: number;
    label: string;
    event_name: string;
    count: number;
    unique_visitors: number;
}

function GoalsCard({ siteKey, period, filters, onFilter }: TabProps) {
    const [refresh, setRefresh] = useState(0);
    const [open, setOpen] = useState(false);
    const [removing, setRemoving] = useState<GoalRow | null>(null);
    const query = periodQuery(period, filters);
    const form = useForm({ label: '', event_name: '', ...query });
    const remover = useForm({});

    const submit = (event: FormEvent) => {
        event.preventDefault();
        form.post(`/sites/${siteKey}/goals`, {
            preserveScroll: true,
            onSuccess: () => {
                setOpen(false);
                form.reset('label', 'event_name');
                setRefresh((value) => value + 1);
            },
        });
    };

    return (
        <>
            <StatsTable
                siteKey={siteKey}
                period={period}
                filters={filters}
                refresh={refresh}
                title={t('Goals')}
                description={t('A goal follows a custom event: its conversions and the visitors who reached it.')}
                type="goals"
                columns={[
                    {
                        key: 'label',
                        label: t('Goal'),
                        sort: 0,
                        render: (row) => (
                            <span className="flex items-center gap-2">
                                <Target className="size-3.5 shrink-0 text-brand" />
                                <span className="truncate font-medium">{String(row.label)}</span>
                                <span className="truncate font-mono text-xs text-muted-foreground">{String(row.event_name)}</span>
                            </span>
                        ),
                    },
                    { key: 'unique_visitors', label: t('Visitors'), sort: 3, numeric: true },
                    { key: 'count', label: t('Conversions'), sort: 2, numeric: true },
                    {
                        key: 'actions',
                        label: '',
                        className: 'w-10',
                        render: (row) => (
                            <Button variant="ghost" size="icon-xs" onClick={() => setRemoving(row as unknown as GoalRow)} aria-label={t('Delete goal :name', { name: String(row.label) })}>
                                <Trash2 className="text-muted-foreground" />
                            </Button>
                        ),
                    },
                ]}
                barKey="unique_visitors"
                defaultOrder={{ column: 0, dir: 'asc' }}
                filterParam="filter_event"
                filterValue={(row) => String(row.event_name ?? '')}
                onFilter={onFilter}
                empty={t('No goal yet. Add one for an event you send with indiestats.track().')}
                action={
                    <Dialog open={open} onOpenChange={setOpen}>
                        <DialogTrigger asChild>
                            <Button size="xs">
                                <Plus />
                                {t('Add goal')}
                            </Button>
                        </DialogTrigger>
                        <DialogContent>
                            <form onSubmit={submit} className="grid gap-5">
                                <DialogHeader>
                                    <DialogTitle>{t('Add goal')}</DialogTitle>
                                    <DialogDescription>{t('Name the goal and give the event it follows, as your pages send it.')}</DialogDescription>
                                </DialogHeader>
                                <Field label={t('Name')} htmlFor="goal-label" error={form.errors.label}>
                                    <Input id="goal-label" value={form.data.label} onChange={(event) => form.setData('label', event.target.value)} placeholder={t('Newsletter signup')} autoFocus required />
                                </Field>
                                <Field label={t('Event name')} htmlFor="goal-event" error={form.errors.event_name} hint={<code className="font-mono">indiestats.track('{form.data.event_name || 'signup'}')</code>}>
                                    <Input id="goal-event" value={form.data.event_name} onChange={(event) => form.setData('event_name', event.target.value)} placeholder="signup" className="font-mono" required />
                                </Field>
                                <DialogFooter>
                                    <Button type="button" variant="outline" onClick={() => setOpen(false)}>
                                        {t('Cancel')}
                                    </Button>
                                    <Button type="submit" disabled={form.processing}>
                                        {form.processing && <Spinner />}
                                        {t('Add goal')}
                                    </Button>
                                </DialogFooter>
                            </form>
                        </DialogContent>
                    </Dialog>
                }
            />
            <Confirm
                open={removing !== null}
                onOpenChange={(next) => !next && setRemoving(null)}
                title={t('Delete the goal “:name”?', { name: removing?.label ?? '' })}
                description={t('The events recorded under “:event” are deleted with it. This cannot be undone.', { event: removing?.event_name ?? '' })}
                confirmLabel={t('Delete')}
                destructive
                onConfirm={() => {
                    if (removing) {
                        remover.delete(`/sites/${siteKey}/goals/${removing.id}?${toSearch(query)}`, {
                            preserveScroll: true,
                            onSuccess: () => setRefresh((value) => value + 1),
                        });
                    }
                    setRemoving(null);
                }}
            />
        </>
    );
}

export function EventsTab(props: TabProps) {
    const example = "indiestats.track('purchase', {\n    plan: 'pro',\n    price: 29.99,\n});";

    return (
        <Grid columns={1}>
            <GoalsCard {...props} />
            <Grid>
                <StatsTable {...props} title={t('Events')} type="event_names" columns={[{ key: 'name', label: t('Event'), sort: 0, render: (row) => <span className="font-mono text-xs">{String(row.name)}</span> }, { key: 'visitors', label: t('Visitors'), sort: 2, numeric: true }, { key: 'count', label: t('Count'), sort: 1, numeric: true }]} filterParam="filter_event" defaultOrder={{ column: 1, dir: 'desc' }} barKey="count" empty={t('No custom event in this period.')} />
                <Card className="gap-3">
                    <CardHeader>
                        <CardTitle className="text-sm">{t('Send an event')}</CardTitle>
                        <CardDescription className="text-xs">{t('From any page with the snippet: up to 20 properties, strings, numbers or booleans.')}</CardDescription>
                    </CardHeader>
                    <CardContent>
                        <CodeBlock code={example} />
                    </CardContent>
                </Card>
            </Grid>
            <StatsTable
                {...props}
                title={t('Event log')}
                description={t('Every event, newest first, with its properties.')}
                type="events"
                pageSize={15}
                defaultOrder={{ column: 0, dir: 'desc' }}
                barKey="__none"
                columns={[
                    { key: 'name', label: t('Event'), sort: 1, className: 'whitespace-nowrap', render: (row) => <span className="font-mono text-xs font-medium">{String(row.name)}</span> },
                    { key: 'occurred_at', label: t('When'), sort: 0, className: 'whitespace-nowrap', render: (row) => <DateTime value={String(row.occurred_at)} className="text-xs text-muted-foreground" /> },
                    { key: 'path', label: t('Page'), sort: 3, className: 'hidden whitespace-nowrap md:table-cell', render: (row) => <span className="font-mono text-xs">{String(row.path)}</span> },
                    {
                        key: 'properties',
                        label: t('Properties'),
                        wide: true,
                        className: 'hidden sm:table-cell',
                        render: (row) => {
                            const entries = Object.entries((row.properties ?? {}) as Record<string, string>);

                            return entries.length === 0 ? (
                                <span className="text-muted-foreground">—</span>
                            ) : (
                                <span className="flex flex-wrap gap-1">
                                    {entries.map(([key, value]) => (
                                        <span key={key} className="rounded bg-muted px-1.5 py-0.5 font-mono text-[11px]">
                                            <span className="text-muted-foreground">{key}</span> {value}
                                        </span>
                                    ))}
                                </span>
                            );
                        },
                    },
                ]}
                filterParam="filter_event"
                onFilter={props.onFilter}
                empty={t('No custom event in this period.')}
            />
        </Grid>
    );
}
