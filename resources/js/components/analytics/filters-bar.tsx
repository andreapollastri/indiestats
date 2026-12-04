import { ArrowLeft, ListFilter, X } from 'lucide-react';
import { useEffect, useMemo, useState } from 'react';
import { Button } from '@/components/ui/button';
import { Command, CommandEmpty, CommandGroup, CommandInput, CommandItem, CommandList } from '@/components/ui/command';
import { Popover, PopoverContent, PopoverTrigger } from '@/components/ui/popover';
import { Spinner } from '@/components/ui/spinner';
import { FILTER_BY_PARAM, FILTERS, periodQuery, toSearch, type FilterDefinition, type Period } from '@/lib/analytics';
import { flag } from '@/lib/format';
import { request } from '@/lib/http';
import { locale, t } from '@/lib/i18n';

interface Option {
    value: string;
    text: string;
}

/** How the value of a filter reads on its chip. */
export function filterValueLabel(param: string, value: string): string {
    if (param === 'filter_is_bot') {
        return value === '1' ? t('Bots and crawlers') : t('Human visitors');
    }

    if (param === 'filter_country') {
        try {
            const name = new Intl.DisplayNames([locale()], { type: 'region' }).of(value.toUpperCase());

            return `${flag(value)} ${name ?? value}`;
        } catch {
            return value;
        }
    }

    if (param === 'filter_asn') {
        return `AS${value}`;
    }

    return value;
}

function OptionsList({ siteKey, period, filter, onPick }: { siteKey: string; period: Period; filter: FilterDefinition; onPick: (value: string) => void }) {
    const [query, setQuery] = useState('');
    const [state, setState] = useState<{ key: string; options: Option[] } | null>(null);
    const key = `${filter.key}|${query.trim()}`;
    const loading = state?.key !== key;

    // Options are asked for a moment after the last key; an answer that arrives late is dropped.
    useEffect(() => {
        let stale = false;
        const timer = setTimeout(() => {
            const search = toSearch(periodQuery(period, {}, { type: filter.key, q: query.trim() || undefined }));
            request<{ results: Option[] }>(`/sites/${siteKey}/stats/filter-options?${search}`)
                .then((data) => !stale && setState({ key, options: data.results }))
                .catch(() => !stale && setState({ key, options: [] }));
        }, query ? 200 : 0);

        return () => {
            stale = true;
            clearTimeout(timer);
        };
    }, [siteKey, period, filter.key, query, key]);

    const options = state?.options ?? [];
    const typed = query.trim();
    const free = typed !== '' && filter.key !== 'is_bot' && !options.some((option) => option.value === typed);

    return (
        <Command shouldFilter={false}>
            <CommandInput placeholder={t('Search :name…', { name: t(filter.label).toLowerCase() })} value={query} onValueChange={setQuery} autoFocus />
            <CommandList>
                {loading && options.length === 0 ? (
                    <div className="flex items-center justify-center gap-2 py-6 text-sm text-muted-foreground">
                        <Spinner />
                        {t('Loading…')}
                    </div>
                ) : (
                    <>
                        {!free && <CommandEmpty>{t('No value in this period.')}</CommandEmpty>}
                        <CommandGroup>
                            {free && (
                                <CommandItem value={`free ${typed}`} onSelect={() => onPick(typed)}>
                                    {t('Use “:value”', { value: typed })}
                                </CommandItem>
                            )}
                            {options.map((option) => (
                                <CommandItem key={option.value} value={`option ${option.value}`} onSelect={() => onPick(option.value)}>
                                    <span className="truncate">{filter.key === 'country' ? `${flag(option.value)} ${option.text}` : option.text}</span>
                                </CommandItem>
                            ))}
                        </CommandGroup>
                    </>
                )}
            </CommandList>
        </Command>
    );
}

/**
 * The active filters as chips, and a picker to add one: dimension first, then one of the values the
 * site actually has in the period. Every filter narrows every tab, chart and export.
 */
export function FiltersBar({
    siteKey,
    period,
    filters,
    onChange,
}: {
    siteKey: string;
    period: Period;
    filters: Record<string, string>;
    onChange: (filters: Record<string, string>) => void;
}) {
    const [open, setOpen] = useState(false);
    const [dimension, setDimension] = useState<FilterDefinition | null>(null);
    const active = Object.entries(filters).filter(([param]) => FILTER_BY_PARAM[param]);
    const groups = useMemo(() => {
        const map = new Map<string, FilterDefinition[]>();
        for (const filter of FILTERS) {
            map.set(filter.group, [...(map.get(filter.group) ?? []), filter]);
        }

        return [...map.entries()];
    }, []);

    const toggle = (next: boolean) => {
        setOpen(next);
        if (!next) {
            setDimension(null);
        }
    };

    const apply = (filter: FilterDefinition, value: string) => {
        toggle(false);
        onChange({ ...filters, [filter.param]: value });
    };

    const remove = (param: string) => {
        const next = { ...filters };
        delete next[param];
        onChange(next);
    };

    return (
        <div className="flex flex-wrap items-center gap-2">
            <Popover open={open} onOpenChange={toggle}>
                <PopoverTrigger asChild>
                    <Button variant="outline" size="sm" className="h-8 gap-1.5">
                        <ListFilter className="size-4" />
                        {t('Filter')}
                    </Button>
                </PopoverTrigger>
                <PopoverContent align="start" className="w-72 p-0">
                    {dimension ? (
                        <>
                            <div className="flex items-center gap-1 border-b px-1 py-1">
                                <Button variant="ghost" size="icon-sm" onClick={() => setDimension(null)} aria-label={t('Back')}>
                                    <ArrowLeft className="size-4" />
                                </Button>
                                <span className="flex items-center gap-2 text-sm font-medium">
                                    <dimension.icon className="size-4 text-muted-foreground" />
                                    {t(dimension.label)}
                                </span>
                            </div>
                            {dimension.key === 'is_bot' ? (
                                <Command>
                                    <CommandList>
                                        <CommandGroup>
                                            <CommandItem onSelect={() => apply(dimension, '0')}>{t('Human visitors')}</CommandItem>
                                            <CommandItem onSelect={() => apply(dimension, '1')}>{t('Bots and crawlers')}</CommandItem>
                                        </CommandGroup>
                                    </CommandList>
                                </Command>
                            ) : (
                                <OptionsList siteKey={siteKey} period={period} filter={dimension} onPick={(value) => apply(dimension, value)} />
                            )}
                        </>
                    ) : (
                        <Command>
                            <CommandInput placeholder={t('Filter by…')} />
                            <CommandList className="max-h-80">
                                <CommandEmpty>{t('Nothing found.')}</CommandEmpty>
                                {groups.map(([group, items]) => (
                                    <CommandGroup key={group} heading={t(group)}>
                                        {items.map((filter) => (
                                            <CommandItem key={filter.key} value={`${t(group)} ${t(filter.label)}`} onSelect={() => setDimension(filter)}>
                                                <filter.icon />
                                                {t(filter.label)}
                                                {filters[filter.param] && <span className="ml-auto size-1.5 rounded-full bg-brand" />}
                                            </CommandItem>
                                        ))}
                                    </CommandGroup>
                                ))}
                            </CommandList>
                        </Command>
                    )}
                </PopoverContent>
            </Popover>

            {active.map(([param, value]) => {
                const filter = FILTER_BY_PARAM[param];

                return (
                    <span key={param} className="inline-flex h-8 max-w-full items-center gap-1.5 rounded-md border border-brand/30 bg-brand/8 pr-1 pl-2.5 text-sm">
                        <filter.icon className="size-3.5 shrink-0 text-brand" />
                        <span className="text-muted-foreground">{t(filter.label)}</span>
                        <span className="max-w-52 truncate font-medium" title={value}>
                            {filterValueLabel(param, value)}
                        </span>
                        <button
                            type="button"
                            className="rounded-sm p-0.5 text-muted-foreground hover:bg-background hover:text-foreground"
                            onClick={() => remove(param)}
                            aria-label={t('Remove filter :name', { name: t(filter.label) })}
                        >
                            <X className="size-3.5" />
                        </button>
                    </span>
                );
            })}

            {active.length > 1 && (
                <Button variant="ghost" size="sm" className="h-8 text-muted-foreground" onClick={() => onChange({})}>
                    {t('Clear all')}
                </Button>
            )}
        </div>
    );
}
