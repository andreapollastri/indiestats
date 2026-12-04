import {
    AppWindow,
    Bot,
    CalendarSearch,
    Clock,
    Earth,
    FileText,
    Fingerprint,
    Languages,
    Link2,
    Megaphone,
    MonitorSmartphone,
    Network,
    Search,
    Sparkles,
    Tag,
    type LucideIcon,
} from 'lucide-react';
import { msg } from '@/lib/i18n';
import type { RangeKey } from '@/types';

export const RANGES: Array<{ key: Exclude<RangeKey, 'custom'>; label: string; short: string }> = [
    { key: 'today', label: msg('Today'), short: msg('Today') },
    { key: 'yesterday', label: msg('Yesterday'), short: msg('Yesterday') },
    { key: '7d', label: msg('Last 7 days'), short: msg('7 days') },
    { key: '30d', label: msg('Last 30 days'), short: msg('30 days') },
    { key: '3m', label: msg('Last 3 months'), short: msg('3 months') },
    { key: '6m', label: msg('Last 6 months'), short: msg('6 months') },
    { key: '1y', label: msg('Last 12 months'), short: msg('12 months') },
];

/** What the filters are called in the address (as the server reads them), and how they look. */
export interface FilterDefinition {
    key: string;
    param: string;
    label: string;
    icon: LucideIcon;
    group: string;
}

export const FILTERS: FilterDefinition[] = [
    { key: 'path', param: 'filter_path', label: msg('Page'), icon: FileText, group: msg('Content') },
    { key: 'page_title', param: 'filter_page_title', label: msg('Page title'), icon: FileText, group: msg('Content') },
    { key: 'page_query', param: 'filter_page_query', label: msg('Query string'), icon: CalendarSearch, group: msg('Content') },
    { key: 'search', param: 'filter_q', label: msg('Search term'), icon: Search, group: msg('Content') },
    { key: 'event', param: 'filter_event', label: msg('Event'), icon: Sparkles, group: msg('Content') },
    { key: 'source', param: 'filter_source', label: msg('Source'), icon: Link2, group: msg('Traffic') },
    { key: 'utm_source', param: 'filter_utm_source', label: msg('UTM source'), icon: Megaphone, group: msg('Campaigns') },
    { key: 'utm_medium', param: 'filter_utm_medium', label: msg('UTM medium'), icon: Megaphone, group: msg('Campaigns') },
    { key: 'utm_campaign', param: 'filter_utm_campaign', label: msg('UTM campaign'), icon: Megaphone, group: msg('Campaigns') },
    { key: 'utm_term', param: 'filter_utm_term', label: msg('UTM term'), icon: Tag, group: msg('Campaigns') },
    { key: 'utm_content', param: 'filter_utm_content', label: msg('UTM content'), icon: Tag, group: msg('Campaigns') },
    { key: 'device', param: 'filter_device', label: msg('Device'), icon: MonitorSmartphone, group: msg('Technology') },
    { key: 'browser', param: 'filter_browser', label: msg('Browser'), icon: AppWindow, group: msg('Technology') },
    { key: 'browser_version', param: 'filter_browser_version', label: msg('Browser version'), icon: AppWindow, group: msg('Technology') },
    { key: 'os', param: 'filter_os', label: msg('Operating system'), icon: MonitorSmartphone, group: msg('Technology') },
    { key: 'language', param: 'filter_language', label: msg('Browser language'), icon: Languages, group: msg('Technology') },
    { key: 'timezone', param: 'filter_timezone', label: msg('Time zone'), icon: Clock, group: msg('Technology') },
    { key: 'country', param: 'filter_country', label: msg('Country'), icon: Earth, group: msg('Location') },
    { key: 'asn', param: 'filter_asn', label: msg('Network'), icon: Network, group: msg('Location') },
    { key: 'visitor_id', param: 'filter_visitor_id', label: msg('Visitor'), icon: Fingerprint, group: msg('Visitors') },
    { key: 'is_bot', param: 'filter_is_bot', label: msg('Visitor type'), icon: Bot, group: msg('Visitors') },
];

export const FILTER_BY_PARAM: Record<string, FilterDefinition> = Object.fromEntries(FILTERS.map((filter) => [filter.param, filter]));
export const FILTER_BY_KEY: Record<string, FilterDefinition> = Object.fromEntries(FILTERS.map((filter) => [filter.key, filter]));

export interface Period {
    range: RangeKey;
    from?: string;
    to?: string;
}

/** The query string of a page of statistics: range (and dates for a custom one) and filters. */
export function periodQuery(period: Period, filters: Record<string, string> = {}, extra: Record<string, string | number | undefined> = {}): Record<string, string> {
    const query: Record<string, string> = { range: period.range };
    if (period.range === 'custom' && period.from && period.to) {
        query.from = period.from;
        query.to = period.to;
    }

    for (const [key, value] of Object.entries({ ...filters, ...extra })) {
        if (value !== undefined && value !== '') {
            query[key] = String(value);
        }
    }

    return query;
}

export function toSearch(query: Record<string, string>): string {
    const params = new URLSearchParams(query);

    return params.toString();
}
