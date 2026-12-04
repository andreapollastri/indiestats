import { Head } from '@inertiajs/react';
import type { ReactNode } from 'react';
import { cn } from '@/lib/utils';

/**
 * The frame of every page of the application: title, one line of context, actions, content.
 */
export function Page({
    title,
    heading,
    description,
    actions,
    children,
    width = 'default',
}: {
    title: string;
    heading?: ReactNode;
    description?: ReactNode;
    actions?: ReactNode;
    children: ReactNode;
    width?: 'default' | 'narrow' | 'full';
}) {
    return (
        <>
            <Head title={title} />
            <div className={cn('mx-auto flex w-full flex-col gap-6 p-4 md:p-6', width === 'narrow' && 'max-w-3xl', width === 'default' && 'max-w-7xl')}>
                <div className="flex flex-wrap items-start justify-between gap-3">
                    <div className="min-w-0 space-y-1">
                        <h1 className="truncate text-2xl font-semibold tracking-tight">{heading ?? title}</h1>
                        {description && <div className="max-w-2xl text-sm text-muted-foreground">{description}</div>}
                    </div>
                    {actions && <div className="flex flex-wrap items-center gap-2">{actions}</div>}
                </div>
                {children}
            </div>
        </>
    );
}
