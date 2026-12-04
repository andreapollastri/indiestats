import { Head } from '@inertiajs/react';
import type { ReactNode } from 'react';
import { Card, CardContent, CardDescription, CardHeader, CardTitle } from '@/components/ui/card';

export function AuthCard({ title, description, children, footer }: { title: string; description?: ReactNode; children: ReactNode; footer?: ReactNode }) {
    return (
        <>
            <Head title={title} />
            <Card>
                <CardHeader className="text-center">
                    <CardTitle className="text-xl">{title}</CardTitle>
                    {description && <CardDescription>{description}</CardDescription>}
                </CardHeader>
                <CardContent className="grid gap-6">{children}</CardContent>
            </Card>
            {footer && <div className="text-center text-sm text-muted-foreground">{footer}</div>}
        </>
    );
}
