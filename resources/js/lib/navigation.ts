import { Fingerprint, Globe, KeyRound, LayoutDashboard, MapPinned, RefreshCw, ScrollText, Settings, Users } from 'lucide-react';
import { msg } from '@/lib/i18n';
import type { NavItem } from '@/types';

export const navigation: Array<{ label: string; items: NavItem[] }> = [
    {
        label: msg('Analytics'),
        items: [
            { title: msg('Dashboard'), href: '/dashboard', icon: LayoutDashboard },
            { title: msg('Sites'), href: '/sites', icon: Globe, match: '^/sites$' },
        ],
    },
    {
        label: msg('Administration'),
        items: [
            { title: msg('Users'), href: '/users', icon: Users, admin: true },
            { title: msg('Geolocation'), href: '/settings/geoip', icon: MapPinned, admin: true },
            { title: msg('Single sign-on'), href: '/settings/sso', icon: Fingerprint, admin: true },
            { title: msg('Audit log'), href: '/audit-log', icon: ScrollText, admin: true },
            { title: msg('Updates'), href: '/updates', icon: RefreshCw, admin: true },
        ],
    },
    {
        label: msg('Account'),
        items: [
            { title: msg('Settings'), href: '/settings/preferences', icon: Settings, match: '^/settings/(preferences|account|security)' },
            { title: msg('API tokens'), href: '/settings/api-tokens', icon: KeyRound },
        ],
    },
];

export function isActive(item: NavItem, path: string): boolean {
    return item.match ? new RegExp(item.match).test(path) : path === item.href || path.startsWith(`${item.href}/`);
}
