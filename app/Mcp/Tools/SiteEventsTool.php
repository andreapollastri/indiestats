<?php

namespace App\Mcp\Tools;

use App\Mcp\McpScope;
use App\Mcp\Period;
use App\Mcp\Tools\Concerns\WorksOnSite;
use App\Services\SiteStatsDataTableService;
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

#[Name('site-events')]
#[Title('Custom events and goals')]
#[Description('The custom events a site sends (indiestats.track) and the goals that follow them, over a period: each goal with its conversions and the visitors who reached it, each event with how many times it was sent and by how many visitors, and the latest occurrences with the page and the properties sent. Use it to see whether an event you added arrives, and how signups, purchases or any other goal are going.')]
#[IsReadOnly]
class SiteEventsTool extends Tool
{
    use WorksOnSite;

    public function handle(Request $request, McpScope $scope, SiteStatsDataTableService $tables): ResponseFactory
    {
        $data = $request->validate([
            'search' => ['nullable', 'string', 'max:255'],
            'occurrences' => ['nullable', 'integer', 'min:0', 'max:50'],
        ]);

        $site = $scope->site($request->get('site'));
        $period = Period::from($request, $scope->user());
        $search = trim((string) ($data['search'] ?? ''));
        $query = fn (string $type, string $search, int $sort, string $direction, int $length): array => $tables->query(
            $site, $type, $period->from, $period->to, $period->filters, $search, $sort, $direction, 0, $length, $period->timezone, $period->range,
        );

        $goals = $query('goals', '', 0, 'asc', 1000);
        $events = $query('event_names', $search, 1, 'desc', 50);
        $latest = ($data['occurrences'] ?? 10) > 0 ? $query('events', $search, 0, 'desc', (int) ($data['occurrences'] ?? 10)) : ['data' => []];

        return Response::structured([
            'site' => $this->siteHeading($site),
            'period' => Period::meta($period),
            'goals' => array_map(fn (array $row): array => [
                'id' => $row['id'],
                'label' => $row['label'],
                'event_name' => $row['event_name'],
                'conversions' => (int) $row['count'],
                'visitors' => (int) $row['unique_visitors'],
            ], $goals['data']),
            'events' => array_map(fn (array $row): array => [
                'name' => $row['name'],
                'count' => (int) $row['count'],
                'visitors' => (int) $row['visitors'],
            ], $events['data']),
            'latest_occurrences' => array_map(fn (array $row): array => [
                'occurred_at' => $row['occurred_at'],
                'name' => $row['name'],
                'path' => $row['path'] === '—' ? null : $row['path'],
                'properties' => $row['properties'],
            ], $latest['data']),
        ]);
    }

    /**
     * @return array<string, Type>
     */
    public function schema(JsonSchema $schema): array
    {
        return $this->siteProperty($schema) + Period::schema($schema) + [
            'search' => $schema->string()->description('Only the events whose name contains this text.'),
            'occurrences' => $schema->integer()->min(0)->max(50)->default(10)->description('How many of the latest occurrences to list with their properties: 10 by default, 0 for none.'),
        ];
    }
}
