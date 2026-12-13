<?php

namespace App\Mcp\Tools;

use App\Mcp\McpScope;
use App\Mcp\Tools\Concerns\WorksOnSite;
use App\Services\RealtimeAnalyticsService;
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

#[Name('site-realtime')]
#[Title('Site in real time')]
#[Description('Who is on a site right now: the active visitors, the pageviews of the last five minutes, the last thirty minutes minute by minute, and the latest pages opened with the country they were opened from. Use it to check that tracking works after installing the snippet, or how a launch is going.')]
#[IsReadOnly]
class SiteRealtimeTool extends Tool
{
    use WorksOnSite;

    public function handle(Request $request, McpScope $scope, RealtimeAnalyticsService $realtime): ResponseFactory
    {
        $site = $scope->site($request->get('site'));
        $timezone = $scope->user()->timezone ?: 'UTC';
        $data = $realtime->build($site->id, $timezone);

        return Response::structured([
            'site' => $this->siteHeading($site),
            'generated_at' => $data['generated_at'],
            'timezone' => $timezone,
            'active_visitors' => $data['active_visitors'],
            'pageviews_last_5m' => $data['pageviews_last_5m'],
            'last_30_minutes' => array_values(array_filter(array_map(fn (array $minute): array => [
                'minute' => $minute['minute'],
                'pageviews' => $minute['pageviews'],
                'visitors' => $minute['visitors'],
            ], $data['series']), fn (array $minute): bool => $minute['pageviews'] > 0)),
            'latest_pages' => array_map(fn (array $hit): array => [
                'path' => $hit['path'],
                'country' => $hit['country_code'],
                'seconds_ago' => $hit['seconds_ago'],
            ], $data['recent']),
        ]);
    }

    /**
     * @return array<string, Type>
     */
    public function schema(JsonSchema $schema): array
    {
        return $this->siteProperty($schema);
    }
}
