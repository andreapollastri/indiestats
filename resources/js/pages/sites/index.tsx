import { Link, router } from '@inertiajs/react';
import { BarChart3, CircleCheck, CircleDashed, Code2, Globe, MoreHorizontal, Plus, Search, Settings2, Trash2 } from 'lucide-react';
import { useEffect, useMemo, useState } from 'react';
import { SiteDot } from '@/components/app-sidebar';
import { Confirm } from '@/components/confirm';
import { DateTime } from '@/components/date-time';
import { Page } from '@/components/page';
import { SiteFormDialog, SnippetBody, SnippetDialog } from '@/components/site-dialogs';
import { ToneBadge } from '@/components/status-badge';
import { Button } from '@/components/ui/button';
import { Card } from '@/components/ui/card';
import { Dialog, DialogContent, DialogDescription, DialogFooter, DialogHeader, DialogTitle } from '@/components/ui/dialog';
import { DropdownMenu, DropdownMenuContent, DropdownMenuItem, DropdownMenuSeparator, DropdownMenuTrigger } from '@/components/ui/dropdown-menu';
import { Empty, EmptyContent, EmptyDescription, EmptyHeader, EmptyMedia, EmptyTitle } from '@/components/ui/empty';
import { Input } from '@/components/ui/input';
import { Table, TableBody, TableCell, TableHead, TableHeader, TableRow } from '@/components/ui/table';
import { plural, t } from '@/lib/i18n';

interface SiteRow {
    id: number;
    key: string;
    name: string;
    allowed_domains: string;
    embed_code: string;
    script_url: string;
    created_at: string | null;
    last_seen_at: string | null;
}

interface Props {
    sites: SiteRow[];
    canManageSites: boolean;
    siteCreated: { name: string; key: string; embed_code: string; stats_url: string } | null;
}

export default function SitesIndex({ sites, canManageSites, siteCreated }: Props) {
    const [search, setSearch] = useState('');
    const [creating, setCreating] = useState(false);
    const [editing, setEditing] = useState<SiteRow | null>(null);
    const [snippet, setSnippet] = useState<SiteRow | null>(null);
    const [deleting, setDeleting] = useState<SiteRow | null>(null);
    const [created, setCreated] = useState(siteCreated);

    // "Add site" from the sidebar or the command palette lands here with ?new=1.
    useEffect(() => {
        const params = new URLSearchParams(window.location.search);
        if (params.get('new') === '1' && canManageSites) {
            setCreating(true);
            params.delete('new');
            window.history.replaceState(window.history.state, '', `${window.location.pathname}${params.size ? `?${params}` : ''}`);
        }
    }, [canManageSites]);

    useEffect(() => setCreated(siteCreated), [siteCreated]);

    const shown = useMemo(() => {
        const needle = search.trim().toLowerCase();

        return needle === '' ? sites : sites.filter((site) => site.name.toLowerCase().includes(needle) || site.allowed_domains.toLowerCase().includes(needle));
    }, [sites, search]);

    return (
        <Page
            title={t('Sites')}
            description={t('The sites IndieStats measures, the domains allowed to send data and their tracking code.')}
            actions={
                canManageSites && (
                    <Button onClick={() => setCreating(true)}>
                        <Plus className="size-4" />
                        {t('Add site')}
                    </Button>
                )
            }
        >
            {sites.length === 0 ? (
                <Empty className="border">
                    <EmptyHeader>
                        <EmptyMedia variant="icon">
                            <Globe />
                        </EmptyMedia>
                        <EmptyTitle>{t('No site yet')}</EmptyTitle>
                        <EmptyDescription>{canManageSites ? t('Add a site and paste the snippet on the pages you want to measure.') : t('An administrator has not given you access to a site yet.')}</EmptyDescription>
                    </EmptyHeader>
                    {canManageSites && (
                        <EmptyContent>
                            <Button onClick={() => setCreating(true)}>
                                <Plus className="size-4" />
                                {t('Add site')}
                            </Button>
                        </EmptyContent>
                    )}
                </Empty>
            ) : (
                <Card className="gap-0 py-0">
                    <div className="flex items-center gap-2 border-b p-3">
                        <div className="relative w-full max-w-xs">
                            <Search className="pointer-events-none absolute top-1/2 left-2.5 size-4 -translate-y-1/2 text-muted-foreground" />
                            <Input value={search} onChange={(event) => setSearch(event.target.value)} placeholder={t('Search sites…')} className="pl-8" aria-label={t('Search sites…')} />
                        </div>
                        <span className="ml-auto text-xs text-muted-foreground">{plural(shown.length, ':count site', ':count sites')}</span>
                    </div>
                    <Table>
                        <TableHeader>
                            <TableRow>
                                <TableHead className="pl-4">{t('Site')}</TableHead>
                                <TableHead className="hidden md:table-cell">{t('Allowed domains')}</TableHead>
                                <TableHead>{t('Data')}</TableHead>
                                <TableHead className="w-12" />
                            </TableRow>
                        </TableHeader>
                        <TableBody>
                            {shown.map((site) => (
                                <TableRow key={site.key}>
                                    <TableCell className="pl-4">
                                        <Link href={`/sites/${site.key}`} className="flex items-center gap-2 font-medium hover:underline">
                                            <SiteDot name={site.name} />
                                            {site.name}
                                        </Link>
                                    </TableCell>
                                    <TableCell className="hidden max-w-80 md:table-cell">
                                        <span className="flex flex-wrap gap-1">
                                            {site.allowed_domains
                                                .split(',')
                                                .map((domain) => domain.trim())
                                                .filter(Boolean)
                                                .map((domain) => (
                                                    <span key={domain} className="rounded bg-muted px-1.5 py-0.5 font-mono text-xs">
                                                        {domain}
                                                    </span>
                                                ))}
                                        </span>
                                    </TableCell>
                                    <TableCell>
                                        {site.last_seen_at ? (
                                            <span className="flex items-center gap-1.5 text-sm">
                                                <CircleCheck className="size-4 text-success" />
                                                <span className="text-muted-foreground">
                                                    {t('Last hit')} <DateTime value={site.last_seen_at} relative />
                                                </span>
                                            </span>
                                        ) : (
                                            <ToneBadge tone="warning">
                                                <CircleDashed className="size-3" />
                                                {t('Waiting for the first pageview')}
                                            </ToneBadge>
                                        )}
                                    </TableCell>
                                    <TableCell className="pr-4 text-right">
                                        <DropdownMenu>
                                            <DropdownMenuTrigger asChild>
                                                <Button variant="ghost" size="icon-sm" aria-label={t('Actions for :name', { name: site.name })}>
                                                    <MoreHorizontal />
                                                </Button>
                                            </DropdownMenuTrigger>
                                            <DropdownMenuContent align="end">
                                                <DropdownMenuItem asChild>
                                                    <Link href={`/sites/${site.key}`}>
                                                        <BarChart3 />
                                                        {t('Open statistics')}
                                                    </Link>
                                                </DropdownMenuItem>
                                                <DropdownMenuItem onClick={() => setSnippet(site)}>
                                                    <Code2 />
                                                    {t('Tracking code')}
                                                </DropdownMenuItem>
                                                {canManageSites && (
                                                    <>
                                                        <DropdownMenuItem onClick={() => setEditing(site)}>
                                                            <Settings2 />
                                                            {t('Settings')}
                                                        </DropdownMenuItem>
                                                        <DropdownMenuSeparator />
                                                        <DropdownMenuItem variant="destructive" onClick={() => setDeleting(site)}>
                                                            <Trash2 />
                                                            {t('Delete')}
                                                        </DropdownMenuItem>
                                                    </>
                                                )}
                                            </DropdownMenuContent>
                                        </DropdownMenu>
                                    </TableCell>
                                </TableRow>
                            ))}
                            {shown.length === 0 && (
                                <TableRow>
                                    <TableCell colSpan={4} className="py-10 text-center text-muted-foreground">
                                        {t('Nothing matches “:search”.', { search })}
                                    </TableCell>
                                </TableRow>
                            )}
                        </TableBody>
                    </Table>
                </Card>
            )}

            {canManageSites && <SiteFormDialog open={creating} onOpenChange={setCreating} />}
            {canManageSites && <SiteFormDialog open={editing !== null} onOpenChange={(open) => !open && setEditing(null)} site={editing} />}
            {snippet && <SnippetDialog open onOpenChange={(open) => !open && setSnippet(null)} site={snippet} />}
            {deleting && (
                <Confirm
                    open
                    onOpenChange={(open) => !open && setDeleting(null)}
                    title={t('Delete “:name”?', { name: deleting.name })}
                    description={t('Its pageviews, events, goals and exports are deleted with it. This cannot be undone.')}
                    confirmLabel={t('Delete site')}
                    destructive
                    onConfirm={() => router.delete(`/sites/${deleting.key}`, { onFinish: () => setDeleting(null) })}
                />
            )}

            <Dialog open={created !== null} onOpenChange={(open) => !open && setCreated(null)}>
                <DialogContent className="sm:max-w-2xl">
                    <DialogHeader>
                        <DialogTitle>{t(':name is ready', { name: created?.name ?? '' })}</DialogTitle>
                        <DialogDescription>{t('Paste the tracking code on its pages: the first visits show up within seconds.')}</DialogDescription>
                    </DialogHeader>
                    {created && <SnippetBody snippet={created.embed_code} />}
                    <DialogFooter>
                        <Button variant="outline" onClick={() => setCreated(null)}>
                            {t('Later')}
                        </Button>
                        {created && (
                            <Button asChild>
                                <Link href={`/sites/${created.key}?tab=realtime`}>{t('Open real time')}</Link>
                            </Button>
                        )}
                    </DialogFooter>
                </DialogContent>
            </Dialog>
        </Page>
    );
}
