import { Check, ChevronsUpDown } from 'lucide-react';
import { useMemo, useState } from 'react';
import { Button } from '@/components/ui/button';
import { Command, CommandEmpty, CommandGroup, CommandInput, CommandItem, CommandList } from '@/components/ui/command';
import { Popover, PopoverContent, PopoverTrigger } from '@/components/ui/popover';
import { browserZone, zoneLabel } from '@/lib/dates';
import { locale, t } from '@/lib/i18n';
import { cn } from '@/lib/utils';

export interface ZoneChoice {
    value: string;
    label: string;
}

/**
 * Picks an IANA time zone. `extra` puts choices such as "Same as the organisation" above the list.
 */
export function TimezoneSelect({
    value,
    onChange,
    zones,
    extra = [],
    id,
}: {
    value: string;
    onChange: (value: string) => void;
    zones?: string[];
    extra?: ZoneChoice[];
    id?: string;
}) {
    const [open, setOpen] = useState(false);
    const all = useMemo(() => {
        const list = zones ?? (typeof Intl.supportedValuesOf === 'function' ? Intl.supportedValuesOf('timeZone') : []);
        const set = new Set(list);
        [browserZone(), 'UTC'].forEach((zone) => set.add(zone));
        if (value && !extra.some((choice) => choice.value === value)) {
            set.add(value);
        }

        return [...set].sort();
    }, [zones, value, extra]);
    const current = extra.find((choice) => choice.value === value)?.label ?? `${value.replaceAll('_', ' ')} (${zoneLabel(value, locale())})`;

    const pick = (next: string) => {
        onChange(next);
        setOpen(false);
    };

    return (
        <Popover open={open} onOpenChange={setOpen}>
            <PopoverTrigger asChild>
                <Button id={id} type="button" variant="outline" role="combobox" aria-expanded={open} className="w-full justify-between font-normal">
                    <span className="truncate">{current}</span>
                    <ChevronsUpDown className="size-4 shrink-0 opacity-50" />
                </Button>
            </PopoverTrigger>
            <PopoverContent className="w-(--radix-popover-trigger-width) min-w-72 p-0" align="start">
                <Command>
                    <CommandInput placeholder={t('Search a city or region…')} />
                    <CommandList>
                        <CommandEmpty>{t('Nothing found.')}</CommandEmpty>
                        {extra.length > 0 && (
                            <CommandGroup>
                                {extra.map((choice) => (
                                    <CommandItem key={choice.value} value={choice.label} onSelect={() => pick(choice.value)}>
                                        <Check className={cn('size-4', value === choice.value ? 'opacity-100' : 'opacity-0')} />
                                        {choice.label}
                                    </CommandItem>
                                ))}
                            </CommandGroup>
                        )}
                        <CommandGroup>
                            {all.map((zone) => (
                                <CommandItem key={zone} value={zone.replaceAll('_', ' ')} onSelect={() => pick(zone)}>
                                    <Check className={cn('size-4', value === zone ? 'opacity-100' : 'opacity-0')} />
                                    {zone.replaceAll('_', ' ')}
                                </CommandItem>
                            ))}
                        </CommandGroup>
                    </CommandList>
                </Command>
            </PopoverContent>
        </Popover>
    );
}
