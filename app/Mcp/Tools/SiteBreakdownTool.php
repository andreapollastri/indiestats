<?php

namespace App\Mcp\Tools;

use App\Api\Breakdowns;
use App\Mcp\McpScope;
use App\Mcp\Period;
use App\Mcp\Tools\Concerns\WorksOnSite;
use App\Services\SiteStatsDataTableService;
use Illuminate\Contracts\JsonSchema\JsonSchema;
use Illuminate\JsonSchema\Types\Type;
use Illuminate\Validation\Rule;
use Laravel\Mcp\Request;
use Laravel\Mcp\Response;
use Laravel\Mcp\ResponseFactory;
use Laravel\Mcp\Server\Attributes\Description;
use Laravel\Mcp\Server\Attributes\Name;
use Laravel\Mcp\Server\Attributes\Title;
use Laravel\Mcp\Server\Tool;
use Laravel\Mcp\Server\Tools\Annotations\IsReadOnly;

#[Name('site-breakdown')]
#[Title('Site breakdown')]
#[Description('The visits of a site over a period, broken down by one dimension and ranked: pages, page_titles, sources, search_terms, the utm_* tags of campaigns, countries, devices, browsers, browser_versions, operating_systems, languages, timezones, networks, visitor_types (people and bots), outbound_links, events. Each row has the value with its pageviews and visitors (events: how many times and by how many visitors). Use it for "top pages", "where do visitors come from", "which campaign works", "which browsers must I support".')]
#[IsReadOnly]
class SiteBreakdownTool extends Tool
{
    use WorksOnSite;

    public function handle(Request $request, McpScope $scope, SiteStatsDataTableService $tables): ResponseFactory
    {
        $dimensions = self::dimensions();

        $data = $request->validate([
            'dimension' => ['required', 'string', Rule::in($dimensions)],
            'sort' => ['nullable', 'string', 'in:value,pageviews,visitors,count'],
            'direction' => ['nullable', 'string', 'in:asc,desc'],
            'search' => ['nullable', 'string', 'max:255'],
            'page' => ['nullable', 'integer', 'min:1'],
            'per_page' => ['nullable', 'integer', 'min:1', 'max:50'],
        ]);

        $site = $scope->site($request->get('site'));
        $period = Period::from($request, $scope->user());
        $definition = Breakdowns::DIMENSIONS[$data['dimension']];

        $default = in_array('pageviews', $definition['sort'], true) ? 'pageviews' : 'count';
        $sort = in_array($data['sort'] ?? null, $definition['sort'], true) ? $data['sort'] : $default;
        $page = (int) ($data['page'] ?? 1);
        $perPage = (int) ($data['per_page'] ?? 20);

        $result = $tables->query(
            $site,
            $definition['type'],
            $period->from,
            $period->to,
            $period->filters,
            trim((string) ($data['search'] ?? '')),
            (int) array_search($sort, $definition['sort'], true),
            ($data['direction'] ?? 'desc') === 'asc' ? 'asc' : 'desc',
            ($page - 1) * $perPage,
            $perPage,
            $period->timezone,
            $period->range,
        );

        return Response::structured([
            'site' => $this->siteHeading($site),
            'period' => Period::meta($period),
            'dimension' => $data['dimension'],
            'sorted_by' => $sort,
            'total' => (int) $result['recordsFiltered'],
            'page' => $page,
            'last_page' => max(1, (int) ceil($result['recordsFiltered'] / $perPage)),
            'rows' => array_map(fn (array $row): array => Breakdowns::row($data['dimension'], $row), $result['data']),
        ]);
    }

    /**
     * Every breakdown of the REST API but the one by single visitor: this server answers with aggregates.
     *
     * @return list<string>
     */
    public static function dimensions(): array
    {
        return array_values(array_diff(Breakdowns::names(), ['visitors']));
    }

    /**
     * @return array<string, Type>
     */
    public function schema(JsonSchema $schema): array
    {
        return $this->siteProperty($schema) + [
            'dimension' => $schema->string()->required()->enum(self::dimensions())->description('What to break the visits down by.'),
        ] + Period::schema($schema) + [
            'sort' => $schema->string()->enum(['pageviews', 'visitors', 'count', 'value'])->description('pageviews (the default), visitors, value (alphabetical), or count for events.'),
            'direction' => $schema->string()->enum(['desc', 'asc'])->default('desc')->description('desc (the default) or asc.'),
            'search' => $schema->string()->description('Only the rows whose value contains this text.'),
            'page' => $schema->integer()->min(1)->default(1)->description('The page of rows.'),
            'per_page' => $schema->integer()->min(1)->max(50)->default(20)->description('Rows per page, 50 at most.'),
        ];
    }
}
