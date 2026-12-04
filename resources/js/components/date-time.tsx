import { Tooltip, TooltipContent, TooltipTrigger } from '@/components/ui/tooltip';
import { useViewer } from '@/hooks/use-viewer';
import { formatUtc } from '@/lib/dates';

/**
 * A moment shown in the viewer's zone; the tooltip names the zone and gives UTC.
 */
export function DateTime({ value, relative = false, className }: { value: string | null | undefined; relative?: boolean; className?: string }) {
    const viewer = useViewer();

    if (!value) {
        return <span className="text-muted-foreground">—</span>;
    }

    return (
        <Tooltip>
            <TooltipTrigger asChild>
                <time dateTime={value} className={className}>
                    {relative ? viewer.relative(value) : viewer.dateTime(value)}
                </time>
            </TooltipTrigger>
            <TooltipContent>
                {viewer.dateTime(value)} ({viewer.zone.replaceAll("_", " ")}) · {formatUtc(value)}
            </TooltipContent>
        </Tooltip>
    );
}
