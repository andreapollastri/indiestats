import { usePage } from '@inertiajs/react';
import type { ReactNode } from 'react';
import { LogoMark } from '@/components/logo';
import { t } from '@/lib/i18n';

export default function AuthLayout({ children }: { children: ReactNode }) {
    const { app } = usePage().props;

    return (
        <div className="relative flex min-h-svh flex-col items-center justify-center gap-6 overflow-hidden bg-muted/40 p-6 md:p-10">
            <div aria-hidden="true" className="pointer-events-none absolute inset-x-0 top-0 h-72 bg-[radial-gradient(60%_100%_at_50%_0%,color-mix(in_oklch,var(--brand)_18%,transparent),transparent)]" />
            <div className="relative flex w-full max-w-sm flex-col gap-6">
                <div className="flex items-center gap-2.5 self-center text-lg font-semibold tracking-tight">
                    <LogoMark className="size-9" />
                    {app.name}
                </div>
                {children}
                <p className="text-center text-xs text-muted-foreground">{t('Privacy-friendly analytics, on your own server.')}</p>
            </div>
        </div>
    );
}
