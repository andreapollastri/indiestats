import { Area, AreaChart, CartesianGrid, XAxis, YAxis } from 'recharts';
import { ChartContainer, ChartTooltip, ChartTooltipContent, type ChartConfig } from '@/components/ui/chart';
import { formatCompact, seriesLabel } from '@/lib/format';
import { t } from '@/lib/i18n';
import type { SeriesPoint } from '@/types';

export type TrendMetric = 'visitors' | 'pageviews';

/**
 * Visitors and pageviews over the period, hour by hour for a single day. The chosen metric is drawn
 * in front, the other one behind it.
 */
export function TrendChart({
    series,
    granularity,
    metric = 'visitors',
    height = 260,
}: {
    series: SeriesPoint[];
    granularity: 'hour' | 'day';
    metric?: TrendMetric;
    height?: number;
}) {
    const config = {
        visitors: { label: t('Visitors'), color: 'var(--chart-1)' },
        pageviews: { label: t('Pageviews'), color: 'var(--chart-2)' },
    } satisfies ChartConfig;
    const order: TrendMetric[] = metric === 'visitors' ? ['pageviews', 'visitors'] : ['visitors', 'pageviews'];

    return (
        <ChartContainer config={config} className="aspect-auto w-full" style={{ height }}>
            <AreaChart data={series} margin={{ top: 8, right: 8, left: 0, bottom: 0 }}>
                <defs>
                    {order.map((key) => (
                        <linearGradient key={key} id={`fill-${key}`} x1="0" y1="0" x2="0" y2="1">
                            <stop offset="5%" stopColor={`var(--color-${key})`} stopOpacity={key === metric ? 0.35 : 0.08} />
                            <stop offset="95%" stopColor={`var(--color-${key})`} stopOpacity={0.02} />
                        </linearGradient>
                    ))}
                </defs>
                <CartesianGrid vertical={false} strokeDasharray="3 3" />
                <XAxis
                    dataKey="date"
                    tickLine={false}
                    axisLine={false}
                    tickMargin={8}
                    minTickGap={28}
                    tickFormatter={(value: string) => seriesLabel(value, granularity)}
                />
                <YAxis tickLine={false} axisLine={false} width={44} allowDecimals={false} tickFormatter={(value: number) => formatCompact(value)} />
                <ChartTooltip
                    cursor={{ strokeDasharray: '3 3' }}
                    content={<ChartTooltipContent indicator="dot" labelFormatter={(_, payload) => seriesLabel(String(payload?.[0]?.payload?.date ?? ''), granularity, true)} />}
                />
                {order.map((key) => (
                    <Area
                        key={key}
                        dataKey={key}
                        type="monotone"
                        stroke={`var(--color-${key})`}
                        strokeWidth={key === metric ? 2 : 1.25}
                        strokeOpacity={key === metric ? 1 : 0.55}
                        fill={`url(#fill-${key})`}
                        dot={false}
                        activeDot={{ r: 3.5 }}
                        isAnimationActive={false}
                    />
                ))}
            </AreaChart>
        </ChartContainer>
    );
}

/** A tiny line for the cards of the dashboard. */
export function Sparkline({ series, height = 48 }: { series: SeriesPoint[]; height?: number }) {
    const config = { visitors: { label: t('Visitors'), color: 'var(--chart-1)' } } satisfies ChartConfig;

    return (
        <ChartContainer config={config} className="aspect-auto w-full" style={{ height }}>
            <AreaChart data={series} margin={{ top: 2, right: 0, left: 0, bottom: 0 }}>
                <defs>
                    <linearGradient id="fill-spark" x1="0" y1="0" x2="0" y2="1">
                        <stop offset="5%" stopColor="var(--color-visitors)" stopOpacity={0.3} />
                        <stop offset="95%" stopColor="var(--color-visitors)" stopOpacity={0} />
                    </linearGradient>
                </defs>
                <Area dataKey="visitors" type="monotone" stroke="var(--color-visitors)" strokeWidth={1.5} fill="url(#fill-spark)" dot={false} isAnimationActive={false} />
            </AreaChart>
        </ChartContainer>
    );
}
