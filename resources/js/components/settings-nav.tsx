import { Head, Link, usePage } from '@inertiajs/react';
import { Fingerprint, KeyRound, MapPinned, ShieldCheck, SlidersHorizontal, UserRound } from 'lucide-react';
import type { ReactNode } from 'react';
import { useViewer } from '@/hooks/use-viewer';
import { msg, t } from '@/lib/i18n';
import { cn } from '@/lib/utils';

const ITEMS = [
    { href: '/settings/preferences', label: msg('Preferences'), icon: SlidersHorizontal, group: msg('You') },
    { href: '/settings/account', label: msg('Account'), icon: UserRound, group: msg('You') },
    { href: '/settings/security', label: msg('Security'), icon: ShieldCheck, group: msg('You') },
    { href: '/settings/api-tokens', label: msg('API tokens'), icon: KeyRound, group: msg('You') },
    { href: '/settings/geoip', label: msg('Geolocation'), icon: MapPinned, group: msg('Installation'), admin: true },
    { href: '/settings/sso', label: msg('Single sign-on'), icon: Fingerprint, group: msg('Installation'), admin: true },
];

/**
 * The frame of every section of Settings: the sections on the left (tabs on a phone), the section on the right.
 */
export function SettingsPage({ title, description, actions, children }: { title: string; description?: ReactNode; actions?: ReactNode; children: ReactNode }) {
    const path = usePage().url.split('?')[0];
    const viewer = useViewer();
    const items = ITEMS.filter((item) => !item.admin || viewer.isAdmin);
    const groups = [...new Set(items.map((item) => item.group))];

    return (
        <>
            <Head title={title} />
            <div className="mx-auto flex w-full max-w-6xl flex-col gap-6 p-4 md:p-6">
                <h1 className="text-2xl font-semibold tracking-tight">{t('Settings')}</h1>
                <div className="grid gap-6 lg:grid-cols-[13rem_minmax(0,1fr)] lg:gap-10">
                    <nav aria-label={t('Settings')} className="-mx-4 overflow-x-auto px-4 lg:mx-0 lg:overflow-visible lg:px-0">
                        <div className="flex w-max gap-1 border-b lg:w-auto lg:flex-col lg:gap-4 lg:border-b-0">
                            {groups.map((group) => (
                                <div key={group} className="flex gap-1 lg:flex-col lg:gap-0.5">
                                    <span className="hidden px-3 pb-1 text-xs font-medium text-muted-foreground lg:block">{t(group)}</span>
                                    {items
                                        .filter((item) => item.group === group)
                                        .map((item) => (
                                            <Link
                                                key={item.href}
                                                href={item.href}
                                                className={cn(
                                                    '-mb-px flex items-center gap-2 border-b-2 px-3 py-2 text-sm font-medium whitespace-nowrap lg:mb-0 lg:rounded-md lg:border-b-0 lg:py-1.5',
                                                    path === item.href
                                                        ? 'border-brand text-foreground lg:bg-accent'
                                                        : 'border-transparent text-muted-foreground hover:text-foreground lg:hover:bg-accent/60',
                                                )}
                                                aria-current={path === item.href ? 'page' : undefined}
                                            >
                                                <item.icon className="size-4" />
                                                {t(item.label)}
                                            </Link>
                                        ))}
                                </div>
                            ))}
                        </div>
                    </nav>
                    <div className="flex min-w-0 max-w-3xl flex-col gap-6">
                        <div className="flex flex-wrap items-start justify-between gap-3">
                            <div className="min-w-0 space-y-1">
                                <h2 className="text-lg font-semibold tracking-tight">{title}</h2>
                                {description && <p className="text-sm text-muted-foreground">{description}</p>}
                            </div>
                            {actions && <div className="flex flex-wrap items-center gap-2">{actions}</div>}
                        </div>
                        {children}
                    </div>
                </div>
            </div>
        </>
    );
}
