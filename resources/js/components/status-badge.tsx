import { Badge } from '@/components/ui/badge';
import { cn } from '@/lib/utils';

const tones = {
    neutral: 'border-transparent bg-muted text-muted-foreground',
    success: 'border-transparent bg-success/12 text-success',
    warning: 'border-transparent bg-warning/15 text-warning',
    danger: 'border-transparent bg-destructive/12 text-destructive',
    info: 'border-transparent bg-chart-2/12 text-chart-2',
    brand: 'border-transparent bg-brand/15 text-brand',
} as const;

export type Tone = keyof typeof tones;

export function ToneBadge({ tone = 'neutral', children, className }: { tone?: Tone; children: React.ReactNode; className?: string }) {
    return (
        <Badge variant="outline" className={cn('font-medium', tones[tone], className)}>
            {children}
        </Badge>
    );
}
