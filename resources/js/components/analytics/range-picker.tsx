import { CalendarDays, Check, ChevronDown } from 'lucide-react';
import { useState } from 'react';
import type { DateRange } from 'react-day-picker';
import { Button } from '@/components/ui/button';
import { Calendar } from '@/components/ui/calendar';
import { Popover, PopoverContent, PopoverTrigger } from '@/components/ui/popover';
import { Separator } from '@/components/ui/separator';
import { RANGES, type Period } from '@/lib/analytics';
import { formatDay } from '@/lib/format';
import { t } from '@/lib/i18n';
import { cn } from '@/lib/utils';

function toYmd(date: Date): string {
    return `${date.getFullYear()}-${String(date.getMonth() + 1).padStart(2, '0')}-${String(date.getDate()).padStart(2, '0')}`;
}

function fromYmd(value: string | undefined): Date | undefined {
    if (!value) {
        return undefined;
    }
    const [y, m, d] = value.split('-').map(Number);

    return new Date(y, m - 1, d);
}

/** What the button says: the preset, or the two dates of a custom period. */
export function periodLabel(period: Period, from?: string, to?: string): string {
    if (period.range === 'custom') {
        const start = period.from ?? from;
        const end = period.to ?? to;
        if (start && end) {
            return start === end ? formatDay(start) : `${formatDay(start, { day: 'numeric', month: 'short' })} – ${formatDay(end)}`;
        }
    }

    const preset = RANGES.find((range) => range.key === period.range);

    return preset ? t(preset.label) : t('Last 7 days');
}

/**
 * The period of the statistics: a preset (today, the last 7 days…) or two days picked on a calendar.
 */
export function RangePicker({
    period,
    bounds,
    onChange,
    className,
}: {
    period: Period;
    /** The days the server resolved the period to, shown under the presets. */
    bounds?: { from: string; to: string };
    onChange: (period: Period) => void;
    className?: string;
}) {
    const [open, setOpen] = useState(false);
    const [picking, setPicking] = useState<DateRange | undefined>(period.range === 'custom' ? { from: fromYmd(period.from), to: fromYmd(period.to) } : undefined);
    const today = new Date();

    const pick = (next: Period) => {
        setOpen(false);
        onChange(next);
    };

    return (
        <Popover open={open} onOpenChange={setOpen}>
            <PopoverTrigger asChild>
                <Button variant="outline" className={cn('justify-between gap-2 font-normal', className)} aria-label={t('Period')}>
                    <CalendarDays className="size-4 text-muted-foreground" />
                    <span className="truncate">{periodLabel(period, bounds?.from, bounds?.to)}</span>
                    <ChevronDown className="size-4 opacity-50" />
                </Button>
            </PopoverTrigger>
            <PopoverContent align="end" className="w-auto p-0">
                <div className="flex flex-col sm:flex-row">
                    <div className="flex min-w-44 flex-col gap-0.5 p-2">
                        {RANGES.map((range) => (
                            <button
                                key={range.key}
                                type="button"
                                onClick={() => pick({ range: range.key })}
                                className={cn(
                                    'flex items-center justify-between gap-3 rounded-md px-2.5 py-1.5 text-left text-sm hover:bg-accent',
                                    period.range === range.key && 'bg-accent font-medium',
                                )}
                            >
                                {t(range.label)}
                                {period.range === range.key && <Check className="size-4" />}
                            </button>
                        ))}
                        {bounds && period.range !== 'custom' && (
                            <p className="px-2.5 pt-2 text-xs text-muted-foreground">
                                {formatDay(bounds.from, { day: 'numeric', month: 'short' })} – {formatDay(bounds.to)}
                            </p>
                        )}
                    </div>
                    <Separator orientation="vertical" className="hidden sm:block" />
                    <div className="flex flex-col">
                        <Calendar
                            mode="range"
                            numberOfMonths={1}
                            selected={picking}
                            onSelect={setPicking}
                            defaultMonth={picking?.from ?? today}
                            disabled={{ after: today }}
                            weekStartsOn={1}
                        />
                        <div className="flex items-center justify-between gap-2 border-t p-2">
                            <span className="text-xs text-muted-foreground">{t('Pick the first and the last day')}</span>
                            <Button
                                size="sm"
                                disabled={!picking?.from}
                                onClick={() => picking?.from && pick({ range: 'custom', from: toYmd(picking.from), to: toYmd(picking.to ?? picking.from) })}
                            >
                                {t('Apply')}
                            </Button>
                        </div>
                    </div>
                </div>
            </PopoverContent>
        </Popover>
    );
}
