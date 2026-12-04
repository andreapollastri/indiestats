import { router, usePage } from '@inertiajs/react';
import { Monitor, Moon, Plus, Search, Sun } from 'lucide-react';
import { useEffect, useState } from 'react';
import { SiteDot } from '@/components/app-sidebar';
import { Button } from '@/components/ui/button';
import { CommandDialog, CommandEmpty, CommandGroup, CommandInput, CommandItem, CommandList, CommandSeparator } from '@/components/ui/command';
import { Kbd } from '@/components/ui/kbd';
import { useAppearance } from '@/hooks/use-appearance';
import { useViewer } from '@/hooks/use-viewer';
import { t } from '@/lib/i18n';
import { navigation } from '@/lib/navigation';

/**
 * ⌘K / Ctrl+K: jump to a site, a page or an action, by typing a few letters.
 */
export function CommandPalette() {
    const [open, setOpen] = useState(false);
    const { sites } = usePage().props;
    const viewer = useViewer();
    const { updateAppearance } = useAppearance();

    useEffect(() => {
        const onKey = (event: KeyboardEvent) => {
            if (event.key.toLowerCase() === 'k' && (event.metaKey || event.ctrlKey)) {
                event.preventDefault();
                setOpen((value) => !value);
            }
        };
        window.addEventListener('keydown', onKey);

        return () => window.removeEventListener('keydown', onKey);
    }, []);

    const go = (href: string) => {
        setOpen(false);
        router.visit(href);
    };

    return (
        <>
            <Button variant="outline" size="sm" className="hidden h-8 w-72 justify-between gap-3 font-normal text-muted-foreground md:flex" onClick={() => setOpen(true)}>
                <span className="flex min-w-0 items-center gap-2">
                    <Search className="size-4 shrink-0" />
                    <span className="truncate">{t('Go to a site or a page…')}</span>
                </span>
                <Kbd className="shrink-0">⌘K</Kbd>
            </Button>
            <Button variant="ghost" size="icon" className="size-8 md:hidden" onClick={() => setOpen(true)} aria-label={t('Search')}>
                <Search className="size-4" />
            </Button>
            <CommandDialog open={open} onOpenChange={setOpen} title={t('Go to…')} description={t('Sites, pages and actions')}>
                <CommandInput placeholder={t('Type the name of a site or a page…')} />
                <CommandList>
                    <CommandEmpty>{t('Nothing found.')}</CommandEmpty>
                    {sites.length > 0 && (
                        <CommandGroup heading={t('Sites')}>
                            {sites.map((site) => (
                                <CommandItem key={site.key} value={`site ${site.name}`} onSelect={() => go(`/sites/${site.key}`)}>
                                    <SiteDot name={site.name} />
                                    {site.name}
                                </CommandItem>
                            ))}
                        </CommandGroup>
                    )}
                    <CommandSeparator />
                    {navigation.map((group) => {
                        const items = group.items.filter((item) => !item.admin || viewer.isAdmin);

                        return items.length === 0 ? null : (
                            <CommandGroup key={group.label} heading={t(group.label)}>
                                {items.map((item) => (
                                    <CommandItem key={item.href} value={`page ${t(item.title)}`} onSelect={() => go(item.href)}>
                                        <item.icon />
                                        {t(item.title)}
                                    </CommandItem>
                                ))}
                            </CommandGroup>
                        );
                    })}
                    <CommandSeparator />
                    <CommandGroup heading={t('Actions')}>
                        {viewer.isAdmin && (
                            <CommandItem value={`action ${t('Add site')}`} onSelect={() => go('/sites?new=1')}>
                                <Plus />
                                {t('Add site')}
                            </CommandItem>
                        )}
                        <CommandItem value={`action ${t('Light theme')}`} onSelect={() => (updateAppearance('light'), setOpen(false))}>
                            <Sun />
                            {t('Light theme')}
                        </CommandItem>
                        <CommandItem value={`action ${t('Dark theme')}`} onSelect={() => (updateAppearance('dark'), setOpen(false))}>
                            <Moon />
                            {t('Dark theme')}
                        </CommandItem>
                        <CommandItem value={`action ${t('System theme')}`} onSelect={() => (updateAppearance('system'), setOpen(false))}>
                            <Monitor />
                            {t('System theme')}
                        </CommandItem>
                    </CommandGroup>
                </CommandList>
            </CommandDialog>
        </>
    );
}
