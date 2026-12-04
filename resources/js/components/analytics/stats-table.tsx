import { ArrowDown, ArrowUp, ChevronLeft, ChevronRight, ListFilter, Search } from 'lucide-react';
import { useEffect, useRef, useState, type ReactNode } from 'react';
import { Button } from '@/components/ui/button';
import { Card, CardAction, CardContent, CardDescription, CardHeader, CardTitle } from '@/components/ui/card';
import { Input } from '@/components/ui/input';
import { Skeleton } from '@/components/ui/skeleton';
import { Tooltip, TooltipContent, TooltipTrigger } from '@/components/ui/tooltip';
import { periodQuery, toSearch, type Period } from '@/lib/analytics';
import { formatNumber } from '@/lib/format';
import { request } from '@/lib/http';
import { t } from '@/lib/i18n';
import { cn } from '@/lib/utils';

export type Row = Record<string, unknown>;

export interface Column {
    key: string;
    label: string;
    /** The index the server sorts this column by; none: not sortable. */
    sort?: number;
    numeric?: boolean;
    render?: (row: Row) => ReactNode;
    className?: string;
    /** This column takes the free width (by default the first one does). */
    wide?: boolean;
}

interface Answer {
    recordsTotal: number;
    recordsFiltered: number;
    data: Row[];
}

/**
 * One page of a table of the site page, from the server: sorted, searched and paginated there.
 * The answer to a request that is no longer the latest is dropped.
 */
export function useStatsTable({
    siteKey,
    type,
    period,
    filters,
    page,
    pageSize,
    search,
    order,
    refresh = 0,
}: {
    siteKey: string;
    type: string;
    period: Period;
    filters: Record<string, string>;
    page: number;
    pageSize: number;
    search: string;
    order: { column: number; dir: 'asc' | 'desc' };
    refresh?: number;
}) {
    const [state, setState] = useState<{ key: string; answer: Answer | null; failed: boolean } | null>(null);
    const query = toSearch(
        periodQuery(period, filters, {
            type,
            draw: 1,
            start: page * pageSize,
            length: pageSize,
            'search[value]': search || undefined,
            'order[0][column]': order.column,
            'order[0][dir]': order.dir,
        }),
    );
    const key = `${siteKey}?${query}#${refresh}`;

    useEffect(() => {
        let stale = false;
        request<Answer>(`/sites/${siteKey}/stats/datatables?${query}`)
            .then((answer) => !stale && setState({ key, answer, failed: false }))
            .catch(() => !stale && setState({ key, answer: null, failed: true }));

        return () => {
            stale = true;
        };
    }, [siteKey, query, key]);

    return {
        loading: state?.key !== key,
        failed: state?.key === key && state.failed,
        // While the next page loads, the previous one stays on screen.
        answer: state?.answer ?? null,
    };
}

/**
 * A breakdown of the site's visits — pages, sources, countries… — as a ranked list with a bar for
 * each row. Clicking a value narrows everything to it.
 */
export function StatsTable({
    title,
    description,
    siteKey,
    type,
    period,
    filters,
    columns,
    barKey = 'visitors',
    filterParam,
    filterValue,
    onFilter,
    pageSize = 10,
    compact = false,
    action,
    empty,
    defaultOrder = { column: 2, dir: 'desc' as const },
    refresh,
}: {
    title: string;
    description?: ReactNode;
    siteKey: string;
    type: string;
    period: Period;
    filters: Record<string, string>;
    columns: Column[];
    barKey?: string;
    /** The filter a click on a row applies, with the value of the first column (or `filterValue`). */
    filterParam?: string;
    filterValue?: (row: Row) => string | null;
    onFilter?: (param: string, value: string) => void;
    pageSize?: number;
    /** Only the first rows, without search and pages: for the summary. */
    compact?: boolean;
    action?: ReactNode;
    empty?: ReactNode;
    defaultOrder?: { column: number; dir: 'asc' | 'desc' };
    refresh?: number;
}) {
    const [page, setPage] = useState(0);
    const [typed, setTyped] = useState('');
    const [search, setSearch] = useState('');
    const [order, setOrder] = useState(defaultOrder);
    const firstRender = useRef(true);

    // Typing waits for a pause before asking; a new period or new filters start from the first page.
    useEffect(() => {
        const timer = setTimeout(() => {
            setSearch(typed.trim());
            setPage(0);
        }, 300);

        return () => clearTimeout(timer);
    }, [typed]);

    const filtersKey = JSON.stringify([period, filters]);
    useEffect(() => {
        if (firstRender.current) {
            firstRender.current = false;

            return;
        }
        setPage(0);
    }, [filtersKey]);

    const { loading, failed, answer } = useStatsTable({ siteKey, type, period, filters, page, pageSize, search, order, refresh });
    const rows = answer?.data ?? [];
    const total = answer?.recordsFiltered ?? 0;
    const max = Math.max(1, ...rows.map((row) => Number(row[barKey] ?? 0)));
    const primary = columns[0];
    const clickable = filterParam !== undefined && onFilter !== undefined;
    const pages = Math.max(1, Math.ceil(total / pageSize));
    const wideIndex = columns.findIndex((column) => column.wide);
    const fillIndex = wideIndex >= 0 ? wideIndex : 0;

    const sortBy = (column: Column) => {
        if (column.sort === undefined) {
            return;
        }
        setOrder((current) => ({ column: column.sort!, dir: current.column === column.sort && current.dir === 'desc' ? 'asc' : 'desc' }));
        setPage(0);
    };

    return (
        <Card className="gap-0 overflow-hidden py-0">
            <CardHeader className="gap-1 border-b px-4 py-3.5 [.border-b]:pb-3.5">
                <CardTitle className="text-sm">{title}</CardTitle>
                {description && <CardDescription className="text-xs">{description}</CardDescription>}
                <CardAction className="flex items-center gap-2">
                    {!compact && (
                        <div className="relative">
                            <Search className="pointer-events-none absolute top-1/2 left-2 size-3.5 -translate-y-1/2 text-muted-foreground" />
                            <Input value={typed} onChange={(event) => setTyped(event.target.value)} placeholder={t('Search…')} className="h-7 w-36 pl-7 text-xs sm:w-44" aria-label={t('Search in :name', { name: title })} />
                        </div>
                    )}
                    {action}
                </CardAction>
            </CardHeader>
            <CardContent className="px-0">
                <div className="overflow-x-auto">
                    <table className="w-full text-sm">
                        <thead>
                            <tr className="text-xs text-muted-foreground">
                                {columns.map((column, index) => (
                                    <th key={column.key} className={cn('px-4 py-2 font-medium', column.numeric ? 'w-24 text-right' : 'text-left', index === fillIndex && 'w-full', column.className)}>
                                        {column.sort !== undefined && !compact ? (
                                            <button type="button" onClick={() => sortBy(column)} className={cn('inline-flex items-center gap-1 hover:text-foreground', order.column === column.sort && 'text-foreground')}>
                                                {column.label}
                                                {order.column === column.sort && (order.dir === 'desc' ? <ArrowDown className="size-3" /> : <ArrowUp className="size-3" />)}
                                            </button>
                                        ) : (
                                            column.label
                                        )}
                                    </th>
                                ))}
                            </tr>
                        </thead>
                        <tbody className={cn('transition-opacity', loading && answer && 'opacity-60')}>
                            {loading && !answer
                                ? Array.from({ length: compact ? 5 : Math.min(pageSize, 6) }, (_, index) => (
                                      <tr key={index}>
                                          <td className="px-4 py-2" colSpan={columns.length}>
                                              <Skeleton className="h-5" style={{ width: `${90 - index * 11}%` }} />
                                          </td>
                                      </tr>
                                  ))
                                : rows.map((row, index) => {
                                      const value = filterValue ? filterValue(row) : String(row[primary.key] ?? '');
                                      const share = (Number(row[barKey] ?? 0) / max) * 100;
                                      const canFilter = clickable && value !== null && value !== '';

                                      return (
                                          <tr key={index} className="group">
                                              {columns.map((column, columnIndex) => (
                                                  <td
                                                      key={column.key}
                                                      className={cn(
                                                          'px-4 py-1.5',
                                                          column.numeric && 'text-right tabular',
                                                          columnIndex === 0 && 'relative',
                                                          columnIndex === fillIndex && 'max-w-0',
                                                          column.className,
                                                      )}
                                                  >
                                                      {columnIndex === 0 ? (
                                                          <>
                                                              <span aria-hidden className="absolute inset-y-0.5 left-2 rounded-sm bg-brand/12 transition-[width] group-hover:bg-brand/18" style={{ width: `max(0px, calc(${share}% - 0.5rem))` }} />
                                                              <span className="relative flex min-w-0 items-center gap-2">
                                                                  {canFilter ? (
                                                                      <Tooltip>
                                                                          <TooltipTrigger asChild>
                                                                              <button type="button" onClick={() => onFilter!(filterParam!, value!)} className="min-w-0 truncate text-left hover:underline">
                                                                                  {column.render ? column.render(row) : String(row[column.key] ?? '') || '—'}
                                                                              </button>
                                                                          </TooltipTrigger>
                                                                          <TooltipContent side="top" align="start">
                                                                              <ListFilter className="mr-1 inline size-3" />
                                                                              {t('Filter by this value')}
                                                                          </TooltipContent>
                                                                      </Tooltip>
                                                                  ) : (
                                                                      <span className="min-w-0 truncate">{column.render ? column.render(row) : String(row[column.key] ?? '') || '—'}</span>
                                                                  )}
                                                              </span>
                                                          </>
                                                      ) : column.render ? (
                                                          column.render(row)
                                                      ) : column.numeric ? (
                                                          formatNumber(Number(row[column.key] ?? 0))
                                                      ) : (
                                                          String(row[column.key] ?? '')
                                                      )}
                                                  </td>
                                              ))}
                                          </tr>
                                      );
                                  })}
                            {!loading && rows.length === 0 && (
                                <tr>
                                    <td colSpan={columns.length} className="px-4 py-10 text-center text-sm text-muted-foreground">
                                        {failed ? t('This table could not be loaded. Try again in a moment.') : search ? t('Nothing matches “:search”.', { search }) : (empty ?? t('No data for this period.'))}
                                    </td>
                                </tr>
                            )}
                        </tbody>
                    </table>
                </div>
                {!compact && total > pageSize && (
                    <div className="flex items-center justify-between gap-2 border-t px-4 py-2 text-xs text-muted-foreground">
                        <span className="tabular">
                            {t(':from–:to of :total', { from: formatNumber(page * pageSize + 1), to: formatNumber(Math.min(total, (page + 1) * pageSize)), total: formatNumber(total) })}
                        </span>
                        <div className="flex items-center gap-1">
                            <Button variant="ghost" size="icon-xs" disabled={page === 0} onClick={() => setPage((value) => value - 1)} aria-label={t('Previous page')}>
                                <ChevronLeft />
                            </Button>
                            <span className="tabular">
                                {page + 1} / {pages}
                            </span>
                            <Button variant="ghost" size="icon-xs" disabled={page + 1 >= pages} onClick={() => setPage((value) => value + 1)} aria-label={t('Next page')}>
                                <ChevronRight />
                            </Button>
                        </div>
                    </div>
                )}
            </CardContent>
        </Card>
    );
}

/** The usual columns of a breakdown: the value, then visitors and pageviews. */
export function breakdownColumns(key: string, label: string, render?: (row: Row) => ReactNode): Column[] {
    return [
        { key, label, sort: 0, render },
        { key: 'visitors', label: t('Visitors'), sort: 2, numeric: true },
        { key: 'pageviews', label: t('Pageviews'), sort: 1, numeric: true },
    ];
}
