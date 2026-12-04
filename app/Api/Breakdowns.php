<?php

namespace App\Api;

/**
 * The breakdowns the API offers (`/sites/{site}/breakdowns/{dimension}`), and how each one maps on the
 * tables of the site page: the type the table service knows, the field that holds the value, and the
 * columns it can sort by, in the order the service numbers them.
 */
final class Breakdowns
{
    /**
     * @var array<string, array{type: string, value: string, sort: list<string>, extra?: array<string, string>}>
     */
    public const array DIMENSIONS = [
        'pages' => ['type' => 'paths', 'value' => 'path', 'sort' => ['value', 'pageviews', 'visitors']],
        'page_titles' => ['type' => 'page_title', 'value' => 'title', 'sort' => ['value', 'pageviews', 'visitors']],
        'sources' => ['type' => 'source', 'value' => 'source', 'sort' => ['value', 'pageviews', 'visitors']],
        'search_terms' => ['type' => 'search', 'value' => 'query', 'sort' => ['value', 'pageviews', 'visitors']],
        'utm_sources' => ['type' => 'utm_source', 'value' => 'utm_source', 'sort' => ['value', 'pageviews', 'visitors']],
        'utm_mediums' => ['type' => 'utm_medium', 'value' => 'utm_medium', 'sort' => ['value', 'pageviews', 'visitors']],
        'utm_campaigns' => ['type' => 'utm_campaign', 'value' => 'utm_campaign', 'sort' => ['value', 'pageviews', 'visitors']],
        'utm_terms' => ['type' => 'utm_term', 'value' => 'utm_term', 'sort' => ['value', 'pageviews', 'visitors']],
        'utm_contents' => ['type' => 'utm_content', 'value' => 'utm_content', 'sort' => ['value', 'pageviews', 'visitors']],
        'browsers' => ['type' => 'browser', 'value' => 'name', 'sort' => ['value', 'pageviews', 'visitors']],
        'browser_versions' => ['type' => 'browser_version', 'value' => 'name', 'sort' => ['value', 'pageviews', 'visitors']],
        'operating_systems' => ['type' => 'os', 'value' => 'name', 'sort' => ['value', 'pageviews', 'visitors']],
        'devices' => ['type' => 'device', 'value' => 'name', 'sort' => ['value', 'pageviews', 'visitors']],
        'countries' => ['type' => 'country', 'value' => 'code', 'sort' => ['value', 'pageviews', 'visitors'], 'extra' => ['label' => 'country_label']],
        'languages' => ['type' => 'language', 'value' => 'name', 'sort' => ['value', 'pageviews', 'visitors']],
        'timezones' => ['type' => 'timezone', 'value' => 'name', 'sort' => ['value', 'pageviews', 'visitors']],
        'visitors' => ['type' => 'visitor_id', 'value' => 'visitor_id', 'sort' => ['value', 'pageviews', 'visitors']],
        'visitor_types' => ['type' => 'is_bot', 'value' => 'type', 'sort' => ['value', 'pageviews', 'visitors'], 'extra' => ['label' => 'name']],
        'networks' => ['type' => 'asn', 'value' => 'asn', 'sort' => ['value', 'pageviews', 'visitors'], 'extra' => ['organization' => 'as_organization', 'label' => 'label']],
        'outbound_links' => ['type' => 'outbound', 'value' => 'target_url', 'sort' => ['value', 'source', 'pageviews', 'visitors'], 'extra' => ['source' => 'referrer_source']],
        'events' => ['type' => 'event_names', 'value' => 'name', 'sort' => ['value', 'count', 'visitors']],
    ];

    /**
     * @return list<string>
     */
    public static function names(): array
    {
        return array_keys(self::DIMENSIONS);
    }

    /**
     * A row of the table service in the shape of the API: `value`, the extra fields, then the counts.
     *
     * @param  array<string, mixed>  $row
     * @return array<string, mixed>
     */
    public static function row(string $dimension, array $row): array
    {
        $definition = self::DIMENSIONS[$dimension];
        $out = ['value' => $row[$definition['value']] ?? null];

        foreach ($definition['extra'] ?? [] as $name => $field) {
            $out[$name] = $row[$field] ?? null;
        }

        foreach (['count', 'pageviews', 'visitors'] as $count) {
            if (array_key_exists($count, $row)) {
                $out[$count] = (int) $row[$count];
            }
        }

        return $out;
    }
}
