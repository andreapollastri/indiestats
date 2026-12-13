<?php

namespace App\Mcp\Tools;

use App\Mcp\McpScope;
use App\Mcp\Period;
use App\Mcp\Tools\Concerns\WorksOnSite;
use App\Services\AnalyticsSummaryService;
use Illuminate\Contracts\JsonSchema\JsonSchema;
use Illuminate\JsonSchema\Types\Type;
use Laravel\Mcp\Request;
use Laravel\Mcp\Response;
use Laravel\Mcp\ResponseFactory;
use Laravel\Mcp\Server\Attributes\Description;
use Laravel\Mcp\Server\Attributes\Name;
use Laravel\Mcp\Server\Attributes\Title;
use Laravel\Mcp\Server\Tool;
use Laravel\Mcp\Server\Tools\Annotations\IsReadOnly;

#[Name('site-summary')]
#[Title('Site summary')]
#[Description('The headline figures of a site over a period: visitors, pageviews, pages per visitor, average time on page, outbound clicks; the same figures for the period just before, to compare; and the trend, hour by hour for a single day and day by day otherwise. Use it for "how is the site doing", for week-on-week or month-on-month comparisons, and for the history of a site over any period up to two years.')]
#[IsReadOnly]
class SiteSummaryTool extends Tool
{
    use WorksOnSite;

    public function handle(Request $request, McpScope $scope, AnalyticsSummaryService $summary): ResponseFactory
    {
        $data = $request->validate(['compare' => ['nullable', 'boolean']]);

        $site = $scope->site($request->get('site'));
        $period = Period::from($request, $scope->user());
        $report = $summary->summary($site->id, $period->from, $period->to, $period->filters, $period->range, (bool) ($data['compare'] ?? true));

        return Response::structured([
            'site' => $this->siteHeading($site),
            'period' => Period::meta($period),
            'totals' => $report['totals'],
            'previous' => $report['previous'],
            'granularity' => $report['granularity'],
            'series' => $report['series'],
        ]);
    }

    /**
     * @return array<string, Type>
     */
    public function schema(JsonSchema $schema): array
    {
        return $this->siteProperty($schema) + Period::schema($schema) + [
            'compare' => $schema->boolean()->default(true)->description('Also give the figures of the period of the same length just before.'),
        ];
    }
}
