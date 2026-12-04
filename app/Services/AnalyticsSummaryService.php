<?php

namespace App\Services;

use App\Support\AnalyticsFilters;
use App\Support\UserAnalyticsRange;
use Carbon\CarbonInterface;

/**
 * The headline figures of a site for a period, the same figures for the period before it, and the
 * trend hour by hour (a single day) or day by day. One shape for the dashboard, the site page and the API.
 */
class AnalyticsSummaryService
{
    public function __construct(private readonly AnalyticsQueryService $analytics) {}

    /**
     * @return array{
     *   period: array{from: string, to: string},
     *   granularity: 'hour'|'day',
     *   totals: array{visitors: int, pageviews: int, avg_duration_seconds: ?float, outbound_clicks: int, pages_per_visitor: ?float, outbound_rate: ?float},
     *   previous: array{period: array{from: string, to: string}, totals: array{visitors: int, pageviews: int, avg_duration_seconds: ?float, outbound_clicks: int, pages_per_visitor: ?float, outbound_rate: ?float}}|null,
     *   series: list<array{date: string, pageviews: int, visitors: int}>,
     * }
     */
    public function summary(int $siteId, CarbonInterface $from, CarbonInterface $to, AnalyticsFilters $filters, string $range, bool $compare = true): array
    {
        $stats = $this->analytics->build($siteId, $from, $to, $filters, $range);
        $hourly = UserAnalyticsRange::isSingleDay($from, $to);

        $previous = null;
        if ($compare) {
            $bounds = UserAnalyticsRange::previous($from, $to);
            $before = $this->analytics->build($siteId, $bounds['from'], $bounds['to'], $filters, $range);
            $previous = [
                'period' => ['from' => $bounds['from']->toDateString(), 'to' => $bounds['to']->toDateString()],
                'totals' => $this->totals($before),
            ];
        }

        return [
            'period' => ['from' => $from->toDateString(), 'to' => $to->toDateString()],
            'granularity' => $hourly ? 'hour' : 'day',
            'totals' => $this->totals($stats),
            'previous' => $previous,
            'series' => $hourly
                ? $this->analytics->fillHourSeries($stats['by_day'], $from, $to)
                : $this->analytics->fillDaySeries($stats['by_day'], $from, $to),
        ];
    }

    /**
     * @param  array{unique_visitors: int, total_pageviews: int, avg_duration_seconds: ?float, outbound_clicks: int}  $stats
     * @return array{visitors: int, pageviews: int, avg_duration_seconds: ?float, outbound_clicks: int, pages_per_visitor: ?float, outbound_rate: ?float}
     */
    private function totals(array $stats): array
    {
        $visitors = (int) $stats['unique_visitors'];
        $pageviews = (int) $stats['total_pageviews'];

        return [
            'visitors' => $visitors,
            'pageviews' => $pageviews,
            'avg_duration_seconds' => $stats['avg_duration_seconds'],
            'outbound_clicks' => (int) $stats['outbound_clicks'],
            'pages_per_visitor' => $visitors > 0 ? round($pageviews / $visitors, 2) : null,
            'outbound_rate' => $pageviews > 0 ? round($stats['outbound_clicks'] / $pageviews * 100, 2) : null,
        ];
    }
}
