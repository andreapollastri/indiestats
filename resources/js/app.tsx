import '../css/app.css';

import { createInertiaApp } from '@inertiajs/react';
import type { ComponentType, ReactNode } from 'react';
import { Toaster } from '@/components/ui/sonner';
import { TooltipProvider } from '@/components/ui/tooltip';
import { initializeTheme } from '@/hooks/use-appearance';
import AppLayout from '@/layouts/app-layout';
import AuthLayout from '@/layouts/auth-layout';
import { loadLocale } from '@/lib/i18n';

const pages = import.meta.glob('./pages/**/*.tsx');

initializeTheme();

void loadLocale(document.documentElement.lang.slice(0, 2) || 'en').then(() =>
    createInertiaApp({
        title: (title) => (title ? `${title} · IndieStats` : 'IndieStats'),
        resolve: async (name) => {
            const page = pages[`./pages/${name}.tsx`];
            if (!page) {
                throw new Error(`Page not found: ${name}`);
            }

            return ((await page()) as { default: ComponentType }).default;
        },
        layout: (name: string) => (name.startsWith('auth/') ? AuthLayout : AppLayout),
        strictMode: true,
        withApp(app: ReactNode) {
            return (
                <TooltipProvider delayDuration={150}>
                    {app}
                    <Toaster position="bottom-right" richColors closeButton />
                </TooltipProvider>
            );
        },
        progress: { color: '#2dd4bf' },
    }),
);
