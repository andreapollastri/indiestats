import { usePage } from '@inertiajs/react';
import { useEffect, type ReactNode } from 'react';
import { toast } from 'sonner';
import { AppSidebar } from '@/components/app-sidebar';
import { CommandPalette } from '@/components/command-palette';
import { ThemeToggle } from '@/components/theme-toggle';
import { Separator } from '@/components/ui/separator';
import { SidebarInset, SidebarProvider, SidebarTrigger } from '@/components/ui/sidebar';
import { useViewer } from '@/hooks/use-viewer';
import { t } from '@/lib/i18n';

export default function AppLayout({ children }: { children: ReactNode }) {
    const { flash, sidebarOpen } = usePage().props;
    const viewer = useViewer();

    useEffect(() => {
        if (flash.success) {
            toast.success(flash.success);
        }
        if (flash.warning) {
            toast.warning(flash.warning);
        }
        if (flash.error) {
            toast.error(flash.error);
        }
    }, [flash]);

    return (
        <SidebarProvider defaultOpen={sidebarOpen}>
            <AppSidebar />
            <SidebarInset>
                <header className="sticky top-0 z-20 flex h-14 shrink-0 items-center gap-2 border-b bg-background/85 px-4 backdrop-blur">
                    <SidebarTrigger className="-ml-1" />
                    <Separator orientation="vertical" className="mr-1 data-[orientation=vertical]:h-4" />
                    <CommandPalette />
                    <div className="ml-auto flex items-center gap-2">
                        <span className="hidden text-xs text-muted-foreground lg:inline" title={viewer.zone}>
                            {t('Times in :zone', { zone: viewer.zone.replaceAll('_', ' ') })}
                        </span>
                        <ThemeToggle />
                    </div>
                </header>
                <main className="flex-1">{children}</main>
            </SidebarInset>
        </SidebarProvider>
    );
}
