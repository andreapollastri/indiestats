<?php

namespace App\Http\Controllers;

use App\Models\Site;
use App\Services\AnalyticsSummaryService;
use App\Support\AnalyticsFilters;
use App\Support\UserAnalyticsRange;
use Illuminate\Http\Request;
use Inertia\Inertia;
use Inertia\Response;

class DashboardController extends Controller
{
    public function index(Request $request, AnalyticsSummaryService $summary): Response
    {
        $bounds = UserAnalyticsRange::fromRequest($request, (string) $request->query('range', '7d'));
        $filters = AnalyticsFilters::fromRequest($request);

        return Inertia::render('dashboard', [
            'range' => $bounds['range'],
            'period' => ['from' => $bounds['from']->toDateString(), 'to' => $bounds['to']->toDateString()],
            'canManageSites' => $request->user()->can('create', Site::class),
            'sites' => fn () => $request->user()->accessibleSitesQuery()
                ->get()
                ->sortBy(fn (Site $site): string => $site->name, SORT_NATURAL | SORT_FLAG_CASE)
                ->values()
                ->map(function (Site $site) use ($summary, $bounds, $filters): array {
                    $report = $summary->summary($site->id, $bounds['from'], $bounds['to'], $filters, $bounds['range']);

                    return [
                        'id' => $site->id,
                        'key' => $site->public_key,
                        'name' => $site->name,
                        'domains' => (string) $site->allowed_domains,
                        'granularity' => $report['granularity'],
                        'totals' => $report['totals'],
                        'previous' => $report['previous']['totals'] ?? null,
                        'series' => $report['series'],
                    ];
                })
                ->all(),
        ]);
    }
}
