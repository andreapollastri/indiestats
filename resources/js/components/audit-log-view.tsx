import { router } from '@inertiajs/react';
import { ChevronLeft, ChevronRight, Download, Search, ShieldCheck } from 'lucide-react';
import { useEffect, useRef, useState } from 'react';
import { Badge } from '@/components/ui/badge';
import { Button } from '@/components/ui/button';
import { Card } from '@/components/ui/card';
import { Input } from '@/components/ui/input';
import { Select, SelectContent, SelectItem, SelectTrigger, SelectValue } from '@/components/ui/select';
import { Sheet, SheetContent, SheetDescription, SheetHeader, SheetTitle } from '@/components/ui/sheet';
import { Table, TableBody, TableCell, TableHead, TableHeader, TableRow } from '@/components/ui/table';

/**
 * Administration → Audit log, the same in every application of the family: filters, the entries
 * and their details, the CSV export, and what the log keeps (GDPR).
 */

export interface AuditEntry {
    id: number;
    log: 'access' | 'actions' | string;
    event: string;
    actor: string | null;
    actor_id: string | null;
    subject: string | null;
    subject_type: string | null;
    properties: Record<string, unknown> | null;
    ip: string | null;
    user_agent: string | null;
    at: string | null;
}

export interface AuditFilters {
    search: string;
    event: string | null;
    log: string | null;
    person: string | null;
    ip: string | null;
    from: string | null;
    to: string | null;
}

export interface AuditPage {
    data: AuditEntry[];
    current_page: number;
    last_page: number;
    total: number;
    prev_page_url: string | null;
    next_page_url: string | null;
}

export interface AuditLogProps {
    entries: AuditPage;
    filters: AuditFilters;
    people: Array<{ id: string; name: string; email: string }>;
    events: string[];
    retentionDays: number;
    maskedAddresses: boolean;
}

type Translate = (text: string, replace?: Record<string, string | number>) => string;

const identity: Translate = (text, replace = {}) =>
    Object.entries(replace).reduce((result, [name, value]) => result.replaceAll(`:${name}`, String(value)), text);

function variant(event: string): 'destructive' | 'default' | 'secondary' | 'outline' {
    if (/failed|lockout|deleted|removed|disabled|revoked|blocked|suspended/.test(event)) {
        return 'destructive';
    }
    if (/login|created|added|enabled|linked/.test(event)) {
        return 'default';
    }
    if (/exported|requested|changed|updated/.test(event)) {
        return 'secondary';
    }

    return 'outline';
}

function when(value: string | null): string {
    return value === null ? '—' : new Date(value).toLocaleString(undefined, { dateStyle: 'medium', timeStyle: 'medium' });
}

export function AuditLogView({ entries, filters, people, events, retentionDays, maskedAddresses, path = '/audit-log', t = identity }: AuditLogProps & { path?: string; t?: Translate }) {
    const [open, setOpen] = useState<AuditEntry | null>(null);
    const [search, setSearch] = useState(filters.search);
    const first = useRef(true);

    const apply = (changes: Partial<Record<keyof AuditFilters, string | null>>) => {
        const query = Object.fromEntries(Object.entries({ ...filters, ...changes }).filter(([, value]) => value !== null && value !== ''));
        router.get(path, query, { preserveState: true, preserveScroll: true, replace: true });
    };

    useEffect(() => {
        if (first.current) {
            first.current = false;

            return;
        }
        const timer = window.setTimeout(() => apply({ search }), 300);

        return () => window.clearTimeout(timer);
        // eslint-disable-next-line react-hooks/exhaustive-deps
    }, [search]);

    const exportUrl = `${path}/export${typeof window === 'undefined' ? '' : window.location.search}`;

    return (
        <div className="grid gap-4">
            <div className="flex flex-wrap items-center gap-2">
                <div className="relative min-w-56 flex-1">
                    <Search className="pointer-events-none absolute top-1/2 left-2.5 size-4 -translate-y-1/2 text-muted-foreground" />
                    <Input className="pl-8" type="search" value={search} onChange={(event) => setSearch(event.target.value)} placeholder={t('Search people, events, subjects…')} aria-label={t('Search')} />
                </div>
                <Select value={filters.log ?? 'all'} onValueChange={(value) => apply({ log: value === 'all' ? null : value })}>
                    <SelectTrigger className="w-36" aria-label={t('Kind')}>
                        <SelectValue />
                    </SelectTrigger>
                    <SelectContent>
                        <SelectItem value="all">{t('Everything')}</SelectItem>
                        <SelectItem value="access">{t('Access')}</SelectItem>
                        <SelectItem value="actions">{t('Actions')}</SelectItem>
                    </SelectContent>
                </Select>
                <Select value={filters.event ?? 'all'} onValueChange={(value) => apply({ event: value === 'all' ? null : value })}>
                    <SelectTrigger className="w-52" aria-label={t('Event')}>
                        <SelectValue />
                    </SelectTrigger>
                    <SelectContent>
                        <SelectItem value="all">{t('All events')}</SelectItem>
                        {events.map((event) => (
                            <SelectItem key={event} value={event}>
                                {event}
                            </SelectItem>
                        ))}
                    </SelectContent>
                </Select>
                <Select value={filters.person ?? 'all'} onValueChange={(value) => apply({ person: value === 'all' ? null : value })}>
                    <SelectTrigger className="w-48" aria-label={t('Person')}>
                        <SelectValue />
                    </SelectTrigger>
                    <SelectContent>
                        <SelectItem value="all">{t('Everyone')}</SelectItem>
                        {people.map((person) => (
                            <SelectItem key={person.id} value={person.id}>
                                {person.name}
                            </SelectItem>
                        ))}
                    </SelectContent>
                </Select>
                <Input type="date" className="w-40" value={filters.from ?? ''} onChange={(event) => apply({ from: event.target.value })} aria-label={t('From')} />
                <Input type="date" className="w-40" value={filters.to ?? ''} onChange={(event) => apply({ to: event.target.value })} aria-label={t('To')} />
                <Button variant="outline" asChild>
                    <a href={exportUrl}>
                        <Download className="size-4" />
                        {t('Export CSV')}
                    </a>
                </Button>
            </div>

            <Card className="overflow-hidden py-0">
                <Table>
                    <TableHeader>
                        <TableRow>
                            <TableHead>{t('When')}</TableHead>
                            <TableHead>{t('Event')}</TableHead>
                            <TableHead>{t('Person')}</TableHead>
                            <TableHead className="hidden md:table-cell">{t('On')}</TableHead>
                            <TableHead className="hidden lg:table-cell">{t('IP address')}</TableHead>
                        </TableRow>
                    </TableHeader>
                    <TableBody>
                        {entries.data.length === 0 && (
                            <TableRow>
                                <TableCell colSpan={5} className="py-12 text-center text-muted-foreground">
                                    {t('Nothing recorded for these filters.')}
                                </TableCell>
                            </TableRow>
                        )}
                        {entries.data.map((entry) => (
                            <TableRow key={entry.id} className="cursor-pointer" onClick={() => setOpen(entry)}>
                                <TableCell className="whitespace-nowrap text-muted-foreground">{when(entry.at)}</TableCell>
                                <TableCell>
                                    <Badge variant={variant(entry.event)} className="font-mono text-[11px]">
                                        {entry.event}
                                    </Badge>
                                </TableCell>
                                <TableCell className="max-w-56 truncate">{entry.actor ?? <span className="text-muted-foreground">{t('nobody signed in')}</span>}</TableCell>
                                <TableCell className="hidden max-w-xs truncate md:table-cell">
                                    {entry.subject ? (
                                        <>
                                            {entry.subject_type && <span className="mr-1.5 text-xs text-muted-foreground">{entry.subject_type}</span>}
                                            {entry.subject}
                                        </>
                                    ) : (
                                        <span className="text-muted-foreground">—</span>
                                    )}
                                </TableCell>
                                <TableCell className="hidden font-mono text-xs text-muted-foreground lg:table-cell">{entry.ip ?? '—'}</TableCell>
                            </TableRow>
                        ))}
                    </TableBody>
                </Table>
            </Card>

            <div className="flex flex-wrap items-center justify-between gap-3 text-sm text-muted-foreground">
                <p className="flex items-center gap-1.5">
                    <ShieldCheck className="size-4" />
                    {t('Entries are kept for :days days, then deleted.', { days: retentionDays })}{' '}
                    {maskedAddresses ? t('Addresses are shortened.') : ''}{' '}
                    {t('Deleted accounts are pseudonymised.')}
                </p>
                <div className="flex items-center gap-2">
                    <span>{t(':total entries', { total: entries.total })}</span>
                    <Button variant="outline" size="icon" disabled={!entries.prev_page_url} onClick={() => entries.prev_page_url && router.visit(entries.prev_page_url, { preserveScroll: true })} aria-label={t('Previous page')}>
                        <ChevronLeft className="size-4" />
                    </Button>
                    <span>
                        {entries.current_page} / {Math.max(1, entries.last_page)}
                    </span>
                    <Button variant="outline" size="icon" disabled={!entries.next_page_url} onClick={() => entries.next_page_url && router.visit(entries.next_page_url, { preserveScroll: true })} aria-label={t('Next page')}>
                        <ChevronRight className="size-4" />
                    </Button>
                </div>
            </div>

            <Sheet open={open !== null} onOpenChange={(value) => !value && setOpen(null)}>
                <SheetContent className="w-full overflow-y-auto sm:max-w-lg">
                    {open && (
                        <>
                            <SheetHeader>
                                <SheetTitle className="font-mono text-base">{open.event}</SheetTitle>
                                <SheetDescription>
                                    {when(open.at)} · {open.actor ?? t('nobody signed in')}
                                </SheetDescription>
                            </SheetHeader>
                            <div className="grid gap-6 px-4 pb-6 text-sm">
                                <dl className="grid grid-cols-[7rem_1fr] gap-x-3 gap-y-2">
                                    <dt className="text-muted-foreground">{t('Kind')}</dt>
                                    <dd>{open.log === 'access' ? t('Access') : t('Actions')}</dd>
                                    <dt className="text-muted-foreground">{t('On')}</dt>
                                    <dd className="break-words">{open.subject ? `${open.subject_type ?? ''} ${open.subject}`.trim() : '—'}</dd>
                                    <dt className="text-muted-foreground">{t('IP address')}</dt>
                                    <dd className="font-mono text-xs">{open.ip ?? '—'}</dd>
                                    <dt className="text-muted-foreground">{t('Browser')}</dt>
                                    <dd className="text-xs break-words">{open.user_agent ?? '—'}</dd>
                                </dl>
                                {open.properties && Object.keys(open.properties).length > 0 && (
                                    <div className="grid gap-2">
                                        <h3 className="font-medium">{t('Details')}</h3>
                                        <pre className="overflow-x-auto rounded-md border bg-muted/40 p-3 text-xs">{JSON.stringify(open.properties, null, 2)}</pre>
                                    </div>
                                )}
                                {open.actor_id && (
                                    <Button variant="outline" onClick={() => { apply({ person: open.actor_id }); setOpen(null); }}>
                                        {t('Everything about this person')}
                                    </Button>
                                )}
                            </div>
                        </>
                    )}
                </SheetContent>
            </Sheet>
        </div>
    );
}
