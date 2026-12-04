import { ArrowDownRight, ArrowUpRight, Minus } from 'lucide-react';
import type { ReactNode } from 'react';
import { Tooltip, TooltipContent, TooltipTrigger } from '@/components/ui/tooltip';
import { change as percentChange } from '@/lib/format';
import { t } from '@/lib/i18n';
import { cn } from '@/lib/utils';

/**
 * The change of a figure against the period before: an arrow, a sign and a number — never colour
 * alone — green only when the change is for the better.
 */
export function Delta({ now, before, lowerIsBetter = false, className }: { now: number | null; before: number | null | undefined; lowerIsBetter?: boolean; className?: string }) {
    const value = percentChange(now, before);

    if (value === null) {
        return null;
    }

    const rounded = Math.round(value);
    const better = rounded !== 0 && rounded > 0 !== lowerIsBetter;
    const Icon = rounded === 0 ? Minus : rounded > 0 ? ArrowUpRight : ArrowDownRight;
    const text = new Intl.NumberFormat(undefined, { maximumFractionDigits: 0, signDisplay: 'exceptZero' }).format(rounded);

    return (
        <span
            className={cn(
                'inline-flex items-center gap-0.5 rounded-md px-1.5 py-0.5 text-xs font-medium tabular',
                rounded === 0 ? 'bg-muted text-muted-foreground' : better ? 'bg-success/12 text-success' : 'bg-destructive/10 text-destructive',
                className,
            )}
        >
            <Icon className="size-3.5" aria-hidden />
            {text}%
        </span>
    );
}

/**
 * One headline number, with its change against the period before. Clicking it can choose what the
 * chart below shows.
 */
export function Kpi({
    label,
    value,
    now,
    before,
    beforeLabel,
    lowerIsBetter,
    hint,
    selected,
    color,
    onSelect,
}: {
    label: string;
    value: ReactNode;
    now: number | null;
    before?: number | null;
    beforeLabel?: string;
    lowerIsBetter?: boolean;
    hint?: string;
    selected?: boolean;
    color?: string;
    onSelect?: () => void;
}) {
    const Element = onSelect ? 'button' : 'div';

    return (
        <Element
            type={onSelect ? 'button' : undefined}
            onClick={onSelect}
            aria-pressed={onSelect ? selected : undefined}
            className={cn(
                'group relative flex min-w-0 flex-col gap-1.5 rounded-xl border bg-card p-4 text-left shadow-xs transition-colors',
                onSelect && 'hover:border-foreground/20',
                selected && 'border-foreground/25 ring-1 ring-foreground/10',
            )}
        >
            {selected && color && <span className="absolute inset-x-4 top-0 h-0.5 rounded-b-full" style={{ backgroundColor: color }} />}
            <span className="flex items-center gap-1.5 text-xs font-medium text-muted-foreground">
                {color && <span className="size-2 rounded-full" style={{ backgroundColor: color }} aria-hidden />}
                {hint ? (
                    <Tooltip>
                        <TooltipTrigger asChild>
                            <span className="cursor-help underline decoration-dotted underline-offset-4">{label}</span>
                        </TooltipTrigger>
                        <TooltipContent className="max-w-64">{hint}</TooltipContent>
                    </Tooltip>
                ) : (
                    label
                )}
            </span>
            <span className="truncate text-2xl font-semibold tracking-tight tabular">{value}</span>
            <span className="flex min-h-5 flex-wrap items-center gap-x-1.5 gap-y-1 text-xs text-muted-foreground">
                <Delta now={now} before={before} lowerIsBetter={lowerIsBetter} />
                {before !== undefined && before !== null && beforeLabel && <span className="truncate">{t('vs :value before', { value: beforeLabel })}</span>}
            </span>
        </Element>
    );
}

