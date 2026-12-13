<?php

namespace App\Mcp\Tools;

use App\Mcp\McpScope;
use App\Models\Site;
use App\Services\AnalyticsSummaryService;
use App\Support\AnalyticsFilters;
use App\Support\UserAnalyticsRange;
use Illuminate\Http\Request as HttpRequest;
use Laravel\Mcp\Response;
use Laravel\Mcp\ResponseFactory;
use Laravel\Mcp\Server\Attributes\Description;
use Laravel\Mcp\Server\Attributes\Name;
use Laravel\Mcp\Server\Attributes\Title;
use Laravel\Mcp\Server\Tool;
use Laravel\Mcp\Server\Tools\Annotations\IsReadOnly;

#[Name('list-sites')]
#[Title('List sites')]
#[Description('The sites this token reaches, each with its key, the domains allowed to send it data, its visitors and pageviews over the last 7 days beside the 7 days before, and the MCP endpoint bound to it alone. Start here when you do not know the key of a site.')]
#[IsReadOnly]
class ListSitesTool extends Tool
{
    public function handle(McpScope $scope, AnalyticsSummaryService $summary): ResponseFactory
    {
        $user = $scope->user();
        $http = HttpRequest::create('/', 'GET');
        $http->setUserResolver(fn () => $user);
        $bounds = UserAnalyticsRange::fromRequest($http, '7d');
        $filters = new AnalyticsFilters;

        $sites = $scope->sites()->orderBy('name')->limit(100)->get();

        return Response::structured([
            'count' => $sites->count(),
            'bound_to' => $scope->bound()?->public_key,
            'period' => ['range' => '7d', 'from' => $bounds['from']->toDateString(), 'to' => $bounds['to']->toDateString(), 'timezone' => $user->timezone ?: 'UTC'],
            'sites' => $sites->map(function (Site $site) use ($summary, $bounds, $filters): array {
                $report = $summary->summary($site->id, $bounds['from'], $bounds['to'], $filters, '7d');

                return [
                    'key' => $site->public_key,
                    'name' => $site->name,
                    'domains' => array_values(array_filter(array_map('trim', explode(',', (string) $site->allowed_domains)))),
                    'visitors' => $report['totals']['visitors'],
                    'pageviews' => $report['totals']['pageviews'],
                    'visitors_before' => $report['previous']['totals']['visitors'] ?? null,
                    'pageviews_before' => $report['previous']['totals']['pageviews'] ?? null,
                    'mcp_url' => route('mcp.site', $site->public_key),
                ];
            })->all(),
        ]);
    }
}
