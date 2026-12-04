import { Link, router, usePage } from '@inertiajs/react';
import { BookOpen, ChevronsUpDown, LogOut, Monitor, Moon, Plus, Settings, ShieldCheck, Sun, UserRound } from 'lucide-react';
import { LogoMark } from '@/components/logo';
import {
    DropdownMenu,
    DropdownMenuContent,
    DropdownMenuGroup,
    DropdownMenuItem,
    DropdownMenuLabel,
    DropdownMenuSeparator,
    DropdownMenuSub,
    DropdownMenuSubContent,
    DropdownMenuSubTrigger,
    DropdownMenuTrigger,
} from '@/components/ui/dropdown-menu';
import {
    Sidebar,
    SidebarContent,
    SidebarFooter,
    SidebarGroup,
    SidebarGroupAction,
    SidebarGroupLabel,
    SidebarHeader,
    SidebarMenu,
    SidebarMenuButton,
    SidebarMenuItem,
    SidebarRail,
} from '@/components/ui/sidebar';
import { useAppearance, type Appearance } from '@/hooks/use-appearance';
import { useViewer } from '@/hooks/use-viewer';
import { msg, t } from '@/lib/i18n';
import { isActive, navigation } from '@/lib/navigation';

export function initials(name: string): string {
    return name
        .split(/\s+/)
        .filter(Boolean)
        .slice(0, 2)
        .map((part) => part[0]?.toUpperCase())
        .join('');
}

/** A small coloured dot that tells sites apart, always the same for the same site. */
export function SiteDot({ name }: { name: string }) {
    let hash = 0;
    for (const char of name) {
        hash = (hash * 31 + char.charCodeAt(0)) >>> 0;
    }

    return <span aria-hidden="true" className="size-2 shrink-0 rounded-full" style={{ backgroundColor: `oklch(0.7 0.13 ${hash % 360})` }} />;
}

export function AppSidebar() {
    const page = usePage();
    const viewer = useViewer();
    const { appearance, updateAppearance } = useAppearance();
    const path = page.url.split('?')[0];
    const user = viewer.user;
    const sites = page.props.sites ?? [];

    const themes: Array<[Appearance, string, typeof Sun]> = [
        ['light', msg('Light'), Sun],
        ['dark', msg('Dark'), Moon],
        ['system', msg('System'), Monitor],
    ];

    return (
        <Sidebar collapsible="icon">
            <SidebarHeader>
                <SidebarMenu>
                    <SidebarMenuItem>
                        <SidebarMenuButton size="lg" asChild>
                            <Link href="/dashboard">
                                <LogoMark />
                                <div className="grid flex-1 text-left text-sm leading-tight">
                                    <span className="truncate font-semibold">{page.props.app.name}</span>
                                    <span className="truncate text-xs text-muted-foreground">{page.props.app.name === 'IndieStats' ? `v${page.props.app.version}` : `IndieStats ${page.props.app.version}`}</span>
                                </div>
                            </Link>
                        </SidebarMenuButton>
                    </SidebarMenuItem>
                </SidebarMenu>
            </SidebarHeader>

            <SidebarContent>
                {navigation.slice(0, 1).map((group) => (
                    <SidebarGroup key={group.label}>
                        <SidebarGroupLabel>{t(group.label)}</SidebarGroupLabel>
                        <SidebarMenu>
                            {group.items.map((item) => (
                                <SidebarMenuItem key={item.href}>
                                    <SidebarMenuButton asChild isActive={isActive(item, path)} tooltip={t(item.title)}>
                                        <Link href={item.href}>
                                            <item.icon />
                                            <span>{t(item.title)}</span>
                                        </Link>
                                    </SidebarMenuButton>
                                </SidebarMenuItem>
                            ))}
                        </SidebarMenu>
                    </SidebarGroup>
                ))}

                {sites.length > 0 && (
                    <SidebarGroup className="group-data-[collapsible=icon]:hidden">
                        <SidebarGroupLabel>{t('Your sites')}</SidebarGroupLabel>
                        {viewer.isAdmin && (
                            <SidebarGroupAction asChild title={t('Add site')}>
                                <Link href="/sites?new=1">
                                    <Plus />
                                    <span className="sr-only">{t('Add site')}</span>
                                </Link>
                            </SidebarGroupAction>
                        )}
                        <SidebarMenu>
                            {sites.slice(0, 12).map((site) => (
                                <SidebarMenuItem key={site.key}>
                                    <SidebarMenuButton asChild size="sm" isActive={path === `/sites/${site.key}`}>
                                        <Link href={`/sites/${site.key}`}>
                                            <SiteDot name={site.name} />
                                            <span>{site.name}</span>
                                        </Link>
                                    </SidebarMenuButton>
                                </SidebarMenuItem>
                            ))}
                            {sites.length > 12 && (
                                <SidebarMenuItem>
                                    <SidebarMenuButton asChild size="sm">
                                        <Link href="/sites" className="text-muted-foreground">
                                            {t('All :count sites', { count: sites.length })}
                                        </Link>
                                    </SidebarMenuButton>
                                </SidebarMenuItem>
                            )}
                        </SidebarMenu>
                    </SidebarGroup>
                )}

                {navigation.slice(1).map((group) => {
                    const items = group.items.filter((item) => !item.admin || viewer.isAdmin);
                    if (items.length === 0) {
                        return null;
                    }

                    return (
                        <SidebarGroup key={group.label}>
                            <SidebarGroupLabel>{t(group.label)}</SidebarGroupLabel>
                            <SidebarMenu>
                                {items.map((item) => (
                                    <SidebarMenuItem key={item.href}>
                                        <SidebarMenuButton asChild isActive={isActive(item, path)} tooltip={t(item.title)}>
                                            <Link href={item.href}>
                                                <item.icon />
                                                <span>{t(item.title)}</span>
                                            </Link>
                                        </SidebarMenuButton>
                                    </SidebarMenuItem>
                                ))}
                            </SidebarMenu>
                        </SidebarGroup>
                    );
                })}
            </SidebarContent>

            {user && (
                <SidebarFooter>
                    <SidebarMenu>
                        <SidebarMenuItem>
                            <SidebarMenuButton asChild size="sm" tooltip={t('Documentation')}>
                                <a href="https://indiestats.web.ap.it/docs/" target="_blank" rel="noopener noreferrer">
                                    <BookOpen />
                                    <span>{t('Documentation')}</span>
                                </a>
                            </SidebarMenuButton>
                        </SidebarMenuItem>
                        <SidebarMenuItem>
                            <DropdownMenu>
                                <DropdownMenuTrigger asChild>
                                    <SidebarMenuButton size="lg" className="data-[state=open]:bg-sidebar-accent">
                                        <div className="flex size-8 shrink-0 items-center justify-center rounded-lg bg-muted text-xs font-semibold">{initials(user.name)}</div>
                                        <div className="grid flex-1 text-left text-sm leading-tight">
                                            <span className="truncate font-medium">{user.name}</span>
                                            <span className="truncate text-xs text-muted-foreground">{user.email}</span>
                                        </div>
                                        <ChevronsUpDown className="ml-auto size-4" />
                                    </SidebarMenuButton>
                                </DropdownMenuTrigger>
                                <DropdownMenuContent className="w-(--radix-dropdown-menu-trigger-width) min-w-56" side="top" align="end">
                                    <DropdownMenuLabel className="font-normal">
                                        <div className="grid text-sm leading-tight">
                                            <span className="truncate font-medium">{user.name}</span>
                                            <span className="truncate text-xs text-muted-foreground">{user.is_admin ? t('Administrator') : t('Base user')}</span>
                                        </div>
                                    </DropdownMenuLabel>
                                    <DropdownMenuSeparator />
                                    <DropdownMenuGroup>
                                        <DropdownMenuItem asChild>
                                            <Link href="/settings/account">
                                                <UserRound />
                                                {t('Account')}
                                            </Link>
                                        </DropdownMenuItem>
                                        <DropdownMenuItem asChild>
                                            <Link href="/settings/security">
                                                <ShieldCheck />
                                                {t('Security')}
                                            </Link>
                                        </DropdownMenuItem>
                                        <DropdownMenuItem asChild>
                                            <Link href="/settings/preferences">
                                                <Settings />
                                                {t('Preferences')}
                                            </Link>
                                        </DropdownMenuItem>
                                        <DropdownMenuSub>
                                            <DropdownMenuSubTrigger>
                                                {appearance === 'dark' ? <Moon /> : appearance === 'light' ? <Sun /> : <Monitor />}
                                                <span className="ml-2">{t('Theme')}</span>
                                            </DropdownMenuSubTrigger>
                                            <DropdownMenuSubContent>
                                                {themes.map(([value, label, Icon]) => (
                                                    <DropdownMenuItem key={value} onClick={() => updateAppearance(value)}>
                                                        <Icon />
                                                        {t(label)}
                                                        {appearance === value && <span className="ml-auto text-xs text-muted-foreground">●</span>}
                                                    </DropdownMenuItem>
                                                ))}
                                            </DropdownMenuSubContent>
                                        </DropdownMenuSub>
                                    </DropdownMenuGroup>
                                    <DropdownMenuSeparator />
                                    <DropdownMenuItem onClick={() => router.post('/logout')}>
                                        <LogOut />
                                        {t('Sign out')}
                                    </DropdownMenuItem>
                                </DropdownMenuContent>
                            </DropdownMenu>
                        </SidebarMenuItem>
                    </SidebarMenu>
                </SidebarFooter>
            )}
            <SidebarRail />
        </Sidebar>
    );
}
