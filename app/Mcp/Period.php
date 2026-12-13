<?php

namespace App\Mcp;

use App\Api\ApiPeriod;
use App\Models\User;
use App\Support\UserAnalyticsRange;
use Illuminate\Contracts\JsonSchema\JsonSchema;
use Illuminate\Http\Exceptions\HttpResponseException;
use Illuminate\Http\Request as HttpRequest;
use Illuminate\JsonSchema\Types\Type;
use Illuminate\Validation\ValidationException;
use Laravel\Mcp\Request;

/**
 * The period and the filters of a tool call, read the way the REST API reads them (`ApiPeriod`):
 * the same ranges, the same rules, the timezone of the token's owner. The filter on a single
 * visitor is left out: the MCP server answers with aggregates.
 */
final class Period
{
    /** The filters a tool accepts, with what each one matches. */
    public const array FILTERS = [
        'path' => 'A page path, e.g. /pricing',
        'source' => 'A traffic source, e.g. google or newsletter',
        'country' => 'A two-letter country code, e.g. IT',
        'device' => 'desktop, mobile or tablet',
        'browser' => 'A browser name',
        'os' => 'An operating system name',
        'language' => 'A browser language, e.g. it',
        'utm_source' => 'A utm_source value',
        'utm_medium' => 'A utm_medium value',
        'utm_campaign' => 'A utm_campaign value',
        'utm_term' => 'A utm_term value',
        'utm_content' => 'A utm_content value',
        'event' => 'Only the visitors who sent this custom event',
        'page_title' => 'A page title',
        'search' => 'A search engine query',
        'is_bot' => 'true for bots only, false for people only',
    ];

    public static function from(Request $request, User $user): ApiPeriod
    {
        $filters = [];
        foreach ((array) $request->get('filters', []) as $name => $value) {
            if (isset(self::FILTERS[$name]) && (is_scalar($value))) {
                $filters[$name] = is_bool($value) ? ($value ? '1' : '0') : (string) $value;
            }
        }

        $http = HttpRequest::create('/', 'GET', array_filter([
            'range' => $request->get('range'),
            'from' => $request->get('from'),
            'to' => $request->get('to'),
            'filter' => $filters,
        ], fn ($value) => $value !== null && $value !== '' && $value !== []));
        $http->setUserResolver(fn () => $user);

        try {
            return ApiPeriod::fromRequest($http);
        } catch (HttpResponseException) {
            throw ValidationException::withMessages([
                'from' => 'The period is not valid: `from` must not be after `to`, and it can cover at most '.UserAnalyticsRange::MAX_CUSTOM_DAYS.' days.',
            ]);
        }
    }

    /**
     * The arguments every statistics tool takes for its period and its filters.
     *
     * @return array<string, Type>
     */
    public static function schema(JsonSchema $schema): array
    {
        $ranges = array_values(array_diff(UserAnalyticsRange::RANGES, ['custom']));

        return [
            'range' => $schema->string()->enum($ranges)->default('7d')->description('The period: '.implode(', ', $ranges).'. 7d by default. Days follow the timezone of the token owner.'),
            'from' => $schema->string()->format('date')->description('Instead of `range`: the first day of a period of your choice (YYYY-MM-DD), with `to`.'),
            'to' => $schema->string()->format('date')->description('The last day of that period (YYYY-MM-DD).'),
            'filters' => $schema->object(collect(self::FILTERS)->map(fn (string $about) => $schema->string()->description($about))->all())
                ->description('Narrow the figures to the visits that match, e.g. {"country": "IT", "device": "mobile"}.'),
        ];
    }

    /**
     * @return array<string, mixed>
     */
    public static function meta(ApiPeriod $period): array
    {
        return [
            'range' => $period->range,
            'from' => $period->from->toDateString(),
            'to' => $period->to->toDateString(),
            'timezone' => $period->timezone,
            'filters' => $period->filters->toApiArray() ?: null,
        ];
    }
}
