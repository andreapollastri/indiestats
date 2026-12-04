import type { ComponentType } from 'react';

export interface AuthUser {
    id: number;
    name: string;
    email: string;
    role: 'admin' | 'base' | null;
    is_admin: boolean;
    locale: string;
    timezone: string;
    two_factor_enabled: boolean;
}

export interface SiteLink {
    name: string;
    key: string;
}

export interface SharedProps {
    app: { name: string; version: string };
    auth: { user: AuthUser | null };
    locale: string;
    locales: Record<string, string>;
    flash: { success?: string | null; error?: string | null; warning?: string | null };
    sites: SiteLink[];
    sidebarOpen: boolean;
    errors: Record<string, string>;
    [key: string]: unknown;
}

export interface Paginated<T> {
    data: T[];
    current_page: number;
    last_page: number;
    per_page: number;
    total: number;
    from: number | null;
    to: number | null;
    links: Array<{ url: string | null; label: string; active: boolean }>;
}

export interface NavItem {
    title: string;
    href: string;
    icon: ComponentType<{ className?: string }>;
    admin?: boolean;
    match?: string;
}

export type RangeKey = 'today' | 'yesterday' | '7d' | '30d' | '3m' | '6m' | '1y' | 'custom';

export interface Totals {
    visitors: number;
    pageviews: number;
    avg_duration_seconds: number | null;
    outbound_clicks: number;
    pages_per_visitor: number | null;
    outbound_rate: number | null;
}

export interface SeriesPoint {
    date: string;
    pageviews: number;
    visitors: number;
}

export interface Summary {
    period: { from: string; to: string };
    granularity: 'hour' | 'day';
    totals: Totals;
    previous: { period: { from: string; to: string }; totals: Totals } | null;
    series: SeriesPoint[];
}

declare module '@inertiajs/core' {
    export interface InertiaConfig {
        sharedPageProps: SharedProps;
    }
}

declare module 'react' {
    interface InputHTMLAttributes<T> {
        /** Hint for password managers (Safari, 1Password): the rules a new password must follow. */
        passwordrules?: string;
    }
}
