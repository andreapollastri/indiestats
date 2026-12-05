import { Head } from '@inertiajs/react';
import type { ReactNode } from 'react';

/**
 * The form of a page of the door: its title, what it asks for, the fields and the way back.
 */
export function AuthCard({ title, description, children, footer }: { title: string; description?: ReactNode; children: ReactNode; footer?: ReactNode }) {
    return (
        <>
            <Head title={title} />
            <div className="space-y-2 text-center">
                <h1 className="text-2xl font-bold tracking-tight text-balance">{title}</h1>
                {description && <p className="text-sm text-balance text-muted-foreground">{description}</p>}
            </div>
            <div className="grid gap-6">{children}</div>
            {footer && <div className="text-center text-sm text-muted-foreground">{footer}</div>}
        </>
    );
}
