<?php

namespace App\Http\Controllers\Api\V1;

use App\Api\ApiPeriod;
use App\Api\Breakdowns;
use App\Http\Controllers\Controller;
use App\Models\Site;
use App\Services\AnalyticsSummaryService;
use App\Services\CountryMapService;
use App\Services\RealtimeAnalyticsService;
use App\Services\SiteFilterOptionsService;
use App\Services\SiteStatsDataTableService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;

/**
 * The statistics of a site, as the site page shows them: summary, trend, breakdowns, events,
 * real time and the values each filter can take.
 */
class StatsController extends Controller
{
    /** The filters whose values `/filter-options/{filter}` lists. */
    private const array FILTERS = [
        'source', 'path', 'page_title', 'page_query', 'utm_source', 'utm_medium', 'utm_campaign', 'utm_term',
        'utm_content', 'event', 'device', 'browser', 'browser_version', 'os', 'language', 'timezone',
        'visitor_id', 'is_bot', 'country', 'asn', 'search',
    ];

    /**
     * Headline figures, the same figures for the period before, and the trend.
     */
    public function summary(Request $request, Site $site, AnalyticsSummaryService $summary): JsonResponse
    {
        $this->authorize('view', $site);

        $request->validate(['compare' => ['nullable', 'boolean']]);
        $period = ApiPeriod::fromRequest($request);

        $report = $summary->summary($site->id, $period->from, $period->to, $period->filters, $period->range, $request->boolean('compare', true));

        return response()->json([
            'data' => [
                'totals' => $report['totals'],
                'previous' => $report['previous'],
                'granularity' => $report['granularity'],
                'series' => $report['series'],
            ],
            'meta' => ['site' => $site->public_key, ...$period->meta()],
        ]);
    }

    /**
     * The trend alone: pageviews and visitors per hour (a single day) or per day.
     */
    public function timeseries(Request $request, Site $site, AnalyticsSummaryService $summary): JsonResponse
    {
        $this->authorize('view', $site);

        $period = ApiPeriod::fromRequest($request);
        $report = $summary->summary($site->id, $period->from, $period->to, $period->filters, $period->range, compare: false);

        return response()->json([
            'data' => $report['series'],
            'meta' => ['site' => $site->public_key, 'granularity' => $report['granularity'], ...$period->meta()],
        ]);
    }

    /**
     * One breakdown — pages, sources, countries… — sorted and paginated.
     */
    public function breakdown(Request $request, Site $site, string $dimension, SiteStatsDataTableService $tables): JsonResponse
    {
        $this->authorize('view', $site);

        abort_unless(isset(Breakdowns::DIMENSIONS[$dimension]), 404, __('Unknown breakdown. Use one of: :names.', ['names' => implode(', ', Breakdowns::names())]));
        $definition = Breakdowns::DIMENSIONS[$dimension];

        $request->validate([
            ...$this->pageRules(),
            'sort' => ['nullable', 'string', Rule::in($definition['sort'])],
        ]);
        $period = ApiPeriod::fromRequest($request);
        [$page, $perPage] = $this->page($request);

        $sort = (string) $request->query('sort', in_array('pageviews', $definition['sort'], true) ? 'pageviews' : 'count');
        $result = $tables->query(
            $site,
            $definition['type'],
            $period->from,
            $period->to,
            $period->filters,
            trim((string) $request->query('search', '')),
            (int) array_search($sort, $definition['sort'], true),
            $request->query('direction') === 'asc' ? 'asc' : 'desc',
            ($page - 1) * $perPage,
            $perPage,
            $period->timezone,
            $period->range,
        );

        return response()->json([
            'data' => array_map(fn (array $row): array => Breakdowns::row($dimension, $row), $result['data']),
            'meta' => [
                'site' => $site->public_key,
                'dimension' => $dimension,
                ...$this->pagination($page, $perPage, $result['recordsTotal'], $result['recordsFiltered']),
                ...$period->meta(),
            ],
        ]);
    }

    /**
     * Every occurrence of the custom events, newest first, with their properties.
     */
    public function events(Request $request, Site $site, SiteStatsDataTableService $tables): JsonResponse
    {
        $this->authorize('view', $site);

        $columns = ['occurred_at', 'name', 'visitor_id', 'path'];
        $request->validate([...$this->pageRules(), 'sort' => ['nullable', 'string', Rule::in($columns)]]);
        $period = ApiPeriod::fromRequest($request);
        [$page, $perPage] = $this->page($request);

        $result = $tables->query(
            $site,
            'events',
            $period->from,
            $period->to,
            $period->filters,
            trim((string) $request->query('search', '')),
            (int) array_search((string) $request->query('sort', 'occurred_at'), $columns, true),
            $request->query('direction') === 'asc' ? 'asc' : 'desc',
            ($page - 1) * $perPage,
            $perPage,
            $period->timezone,
            $period->range,
        );

        return response()->json([
            'data' => array_map(fn (array $row): array => [
                'occurred_at' => $row['occurred_at'],
                'name' => $row['name'],
                'visitor_id' => $row['visitor_id'],
                'path' => $row['path'] === '—' ? null : $row['path'],
                'properties' => $row['properties'],
            ], $result['data']),
            'meta' => [
                'site' => $site->public_key,
                ...$this->pagination($page, $perPage, $result['recordsTotal'], $result['recordsFiltered']),
                ...$period->meta(),
            ],
        ]);
    }

    /**
     * Visits per country, with the name of each country in the owner's language.
     */
    public function countries(Request $request, Site $site, CountryMapService $countries): JsonResponse
    {
        $this->authorize('view', $site);

        $period = ApiPeriod::fromRequest($request);
        $map = $countries->build($site->id, $period->from, $period->to, $period->filters, app()->getLocale());

        return response()->json([
            'data' => array_values(array_map(fn (array $country, string $code): array => [
                'code' => $code,
                'label' => $country['label'],
                'pageviews' => $country['pageviews'],
                'visitors' => $country['visitors'],
            ], $map['countries'], array_keys($map['countries']))),
            'meta' => ['site' => $site->public_key, ...$period->meta()],
        ]);
    }

    /**
     * Who is on the site now: active visitors, the last five minutes, the last thirty minute by minute.
     */
    public function realtime(Request $request, Site $site, RealtimeAnalyticsService $realtime): JsonResponse
    {
        $this->authorize('view', $site);

        $request->validate(['filter' => ['nullable', 'array']]);
        $period = ApiPeriod::fromRequest($request);
        $data = $realtime->build($site->id, $period->timezone, $period->filters);

        return response()->json([
            'data' => [
                'generated_at' => $data['generated_at'],
                'active_visitors' => $data['active_visitors'],
                'pageviews_last_5m' => $data['pageviews_last_5m'],
                'series' => array_map(fn (array $minute): array => [
                    'minute' => $minute['minute'],
                    'pageviews' => $minute['pageviews'],
                    'visitors' => $minute['visitors'],
                ], $data['series']),
                'recent' => array_map(fn (array $hit): array => [
                    'path' => $hit['path'],
                    'country' => $hit['country_code'],
                    'seconds_ago' => $hit['seconds_ago'],
                ], $data['recent']),
            ],
            'meta' => ['site' => $site->public_key, 'timezone' => $period->timezone, 'filters' => (object) $period->filters->toApiArray()],
        ]);
    }

    /**
     * The values a filter can take in the period: what the filter fields of the site page suggest.
     */
    public function filterOptions(Request $request, Site $site, string $filter, SiteFilterOptionsService $options): JsonResponse
    {
        $this->authorize('view', $site);

        abort_unless(in_array($filter, self::FILTERS, true), 404, __('Unknown filter. Use one of: :names.', ['names' => implode(', ', self::FILTERS)]));

        $request->validate([
            'q' => ['nullable', 'string', 'max:256'],
            'limit' => ['nullable', 'integer', 'min:1', 'max:100'],
        ]);
        $period = ApiPeriod::fromRequest($request);
        $q = trim((string) $request->query('q', ''));

        $results = $options->options($site->id, $filter, $period->from, $period->to, $q === '' ? null : $q, (int) $request->query('limit', 50));

        return response()->json([
            'data' => array_map(fn (array $option): array => ['value' => $option['value'], 'label' => $option['text']], $results),
            'meta' => ['site' => $site->public_key, 'filter' => $filter, ...$period->meta()],
        ]);
    }

    /**
     * @return array<string, list<string>>
     */
    private function pageRules(): array
    {
        return [
            'page' => ['nullable', 'integer', 'min:1'],
            'per_page' => ['nullable', 'integer', 'min:1', 'max:'.config('api.max_per_page')],
            'search' => ['nullable', 'string', 'max:255'],
            'direction' => ['nullable', 'string', 'in:asc,desc'],
        ];
    }

    /**
     * @return array{0: int, 1: int}
     */
    private function page(Request $request): array
    {
        return [max(1, (int) $request->query('page', 1)), (int) $request->query('per_page', 25)];
    }

    /**
     * @return array{current_page: int, per_page: int, total: int, last_page: int}
     */
    private function pagination(int $page, int $perPage, int $total, int $filtered): array
    {
        return [
            'current_page' => $page,
            'per_page' => $perPage,
            'total' => $filtered,
            'unfiltered_total' => $total,
            'last_page' => max(1, (int) ceil($filtered / $perPage)),
        ];
    }
}
