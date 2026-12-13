import { router, usePage } from '@inertiajs/react';
import { Bot, Check, ChevronsUpDown, Code2, Settings2 } from 'lucide-react';
import { useState } from 'react';
import { ExportButton } from '@/components/analytics/export-button';
import { FiltersBar } from '@/components/analytics/filters-bar';
import { RangePicker } from '@/components/analytics/range-picker';
import { LiveDot, useRealtime } from '@/components/analytics/realtime';
import { ContentTab, EventsTab, GeoTab, RealtimeTab, SummaryTab, TechTab, TrafficTab, UtmTab, VisitorTab, type TabProps } from '@/components/analytics/site-tabs';
import { SiteDot } from '@/components/app-sidebar';
import { Page } from '@/components/page';
import { McpDialog, SiteFormDialog, SnippetDialog } from '@/components/site-dialogs';
import { Button } from '@/components/ui/button';
import { Command, CommandEmpty, CommandGroup, CommandInput, CommandItem, CommandList } from '@/components/ui/command';
import { Popover, PopoverContent, PopoverTrigger } from '@/components/ui/popover';
import { Skeleton } from '@/components/ui/skeleton';
import { Tabs, TabsContent, TabsList, TabsTrigger } from '@/components/ui/tabs';
import { periodQuery, type Period } from '@/lib/analytics';
import { formatNumber } from '@/lib/format';
import { msg, plural, t } from '@/lib/i18n';
import type { RangeKey, Summary } from '@/types';

interface Props {
    site: { id: number; key: string; name: string; allowed_domains: string; embed_code: string; script_url: string; can_manage: boolean };
    range: RangeKey;
    period: { from: string; to: string };
    filters: Record<string, string>;
    tab: string;
    mcp: { endpoint: string; new_token: string | null } | null;
    summary?: Summary;
}

const TABS: Array<[string, string]> = [
    ['summary', msg('Summary')],
    ['realtime', msg('Real time')],
    ['content', msg('Content')],
    ['traffic', msg('Traffic')],
    ['utm', msg('Campaigns')],
    ['tech', msg('Technology')],
    ['geo', msg('Geography')],
    ['visitor', msg('Visitors')],
    ['events', msg('Events')],
];

function SiteSwitcher({ current }: { current: { key: string; name: string } }) {
    const { sites } = usePage().props;
    const [open, setOpen] = useState(false);

    if (sites.length < 2) {
        return <span className="truncate">{current.name}</span>;
    }

    return (
        <Popover open={open} onOpenChange={setOpen}>
            <PopoverTrigger asChild>
                <button type="button" className="-ml-1.5 inline-flex max-w-full items-center gap-2 rounded-md px-1.5 py-0.5 hover:bg-accent" aria-label={t('Switch site')}>
                    <span className="truncate">{current.name}</span>
                    <ChevronsUpDown className="size-4 shrink-0 text-muted-foreground" />
                </button>
            </PopoverTrigger>
            <PopoverContent align="start" className="w-72 p-0">
                <Command>
                    <CommandInput placeholder={t('Find a site…')} />
                    <CommandList>
                        <CommandEmpty>{t('Nothing found.')}</CommandEmpty>
                        <CommandGroup>
                            {sites.map((site) => (
                                <CommandItem
                                    key={site.key}
                                    value={site.name}
                                    onSelect={() => {
                                        setOpen(false);
                                        router.visit(`/sites/${site.key}`);
                                    }}
                                >
                                    <SiteDot name={site.name} />
                                    <span className="truncate">{site.name}</span>
                                    {site.key === current.key && <Check className="ml-auto" />}
                                </CommandItem>
                            ))}
                        </CommandGroup>
                    </CommandList>
                </Command>
            </PopoverContent>
        </Popover>
    );
}

function LiveNow({ siteKey, onClick }: { siteKey: string; onClick: () => void }) {
    const data = useRealtime(`/sites/${siteKey}/stats/realtime`, 30);

    return (
        <button type="button" onClick={onClick} className="inline-flex items-center gap-2 rounded-full border px-2.5 py-0.5 text-xs hover:bg-accent">
            <LiveDot />
            {data ? plural(data.active_visitors, ':count online now', ':count online now') : t('Live')}
        </button>
    );
}

export default function SiteShow({ site, range, period, filters, tab, mcp, summary }: Props) {
    const [snippetOpen, setSnippetOpen] = useState(false);
    const [mcpOpen, setMcpOpen] = useState(false);
    const [editOpen, setEditOpen] = useState(false);
    const current: Period = range === 'custom' ? { range, from: period.from, to: period.to } : { range };
    const domains = site.allowed_domains.split(',').map((domain) => domain.trim()).filter(Boolean);

    const visit = (next: { period?: Period; filters?: Record<string, string>; tab?: string }) => {
        const nextTab = next.tab ?? tab;
        const query = periodQuery(next.period ?? current, next.filters ?? filters, { tab: nextTab === 'summary' ? undefined : nextTab });

        router.get(`/sites/${site.key}`, query, {
            preserveScroll: true,
            preserveState: true,
            replace: next.tab !== undefined && next.period === undefined && next.filters === undefined,
            // Changing tab keeps the figures already on the page.
            only: next.tab !== undefined && next.period === undefined && next.filters === undefined ? ['tab'] : undefined,
        });
    };

    const tabProps: TabProps = {
        siteKey: site.key,
        period: current,
        filters,
        onFilter: (param, value) => visit({ filters: { ...filters, [param]: value } }),
    };

    return (
        <Page
            title={site.name}
            heading={
                <span className="flex min-w-0 items-center gap-3">
                    <SiteSwitcher current={site} />
                </span>
            }
            description={
                <span className="flex flex-wrap items-center gap-x-3 gap-y-1">
                    <LiveNow siteKey={site.key} onClick={() => visit({ tab: 'realtime' })} />
                    <span className="truncate">{domains.join(' · ')}</span>
                </span>
            }
            actions={
                <>
                    <RangePicker period={current} bounds={period} onChange={(next) => visit({ period: next })} />
                    <ExportButton siteKey={site.key} period={current} filters={filters} />
                    <Button variant="outline" size="icon" onClick={() => setSnippetOpen(true)} aria-label={t('Tracking code')} title={t('Tracking code')}>
                        <Code2 className="size-4" />
                    </Button>
                    {mcp && (
                        <Button variant="outline" size="icon" onClick={() => setMcpOpen(true)} aria-label={t('AI clients (MCP)')} title={t('AI clients (MCP)')}>
                            <Bot className="size-4" />
                        </Button>
                    )}
                    {site.can_manage && (
                        <Button variant="outline" size="icon" onClick={() => setEditOpen(true)} aria-label={t('Site settings')} title={t('Site settings')}>
                            <Settings2 className="size-4" />
                        </Button>
                    )}
                </>
            }
            width="full"
        >
            <div className="mx-auto w-full max-w-7xl">
                <Tabs value={tab} onValueChange={(next) => visit({ tab: next })} className="gap-4">
                    <div className="flex flex-col gap-3">
                        <div className="-mx-4 overflow-x-auto px-4 md:mx-0 md:px-0">
                            <TabsList className="w-max">
                                {TABS.map(([key, label]) => (
                                    <TabsTrigger key={key} value={key} className="px-3">
                                        {t(label)}
                                    </TabsTrigger>
                                ))}
                            </TabsList>
                        </div>
                        <FiltersBar siteKey={site.key} period={current} filters={filters} onChange={(next) => visit({ filters: next })} />
                    </div>

                    <TabsContent value="summary">{summary ? <SummaryTab {...tabProps} summary={summary} onShowTab={(next) => visit({ tab: next })} /> : <Skeleton className="h-96" />}</TabsContent>
                    <TabsContent value="realtime">
                        <RealtimeTab {...tabProps} />
                    </TabsContent>
                    <TabsContent value="content">
                        <ContentTab {...tabProps} />
                    </TabsContent>
                    <TabsContent value="traffic">
                        <TrafficTab {...tabProps} />
                    </TabsContent>
                    <TabsContent value="utm">
                        <UtmTab {...tabProps} />
                    </TabsContent>
                    <TabsContent value="tech">
                        <TechTab {...tabProps} />
                    </TabsContent>
                    <TabsContent value="geo">
                        <GeoTab {...tabProps} />
                    </TabsContent>
                    <TabsContent value="visitor">
                        <VisitorTab {...tabProps} />
                    </TabsContent>
                    <TabsContent value="events">
                        <EventsTab {...tabProps} />
                    </TabsContent>
                </Tabs>
            </div>

            <SnippetDialog open={snippetOpen} onOpenChange={setSnippetOpen} site={site} />
            {mcp && <McpDialog open={mcpOpen} onOpenChange={setMcpOpen} site={site} mcp={mcp} />}
            {site.can_manage && <SiteFormDialog open={editOpen} onOpenChange={setEditOpen} site={site} />}
        </Page>
    );
}
