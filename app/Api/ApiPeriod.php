<?php

namespace App\Api;

use App\Support\AnalyticsFilters;
use App\Support\UserAnalyticsRange;
use Carbon\CarbonInterface;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;

/**
 * The period and the filters of an API request about statistics:
 * `range=30d`, or `from=2026-01-01&to=2026-01-31`, and `filter[source]=google`.
 * Periods follow the timezone of the token's owner (Settings → Preferences).
 */
final readonly class ApiPeriod
{
    public function __construct(
        public string $range,
        public CarbonInterface $from,
        public CarbonInterface $to,
        public AnalyticsFilters $filters,
        public string $timezone,
    ) {}

    public static function fromRequest(Request $request): self
    {
        $request->validate([
            'range' => ['nullable', 'string', UserAnalyticsRange::rule()],
            'from' => ['nullable', 'date_format:Y-m-d', 'required_with:to', 'required_if:range,custom'],
            'to' => ['nullable', 'date_format:Y-m-d', 'required_with:from', 'required_if:range,custom', 'after_or_equal:from'],
            'filter' => ['nullable', 'array'],
            'filter.*' => ['nullable', 'string', 'max:2048'],
            'filter.is_bot' => ['nullable', Rule::in(['0', '1', 'true', 'false'])],
            'filter.asn' => ['nullable', 'integer', 'min:1'],
            'filter.country' => ['nullable', 'string', 'size:2'],
        ]);

        // Two dates without a range name mean a custom period.
        $range = (string) $request->input('range', $request->filled('from') ? 'custom' : '7d');
        $bounds = UserAnalyticsRange::fromRequest($request, $range);

        if ($range === 'custom' && $bounds['range'] !== 'custom') {
            abort(response()->json([
                'message' => __('The period is not valid: from must not be after to, and it can cover at most :days days.', ['days' => UserAnalyticsRange::MAX_CUSTOM_DAYS]),
                'errors' => ['from' => [__('The period is not valid.')]],
            ], 422));
        }

        /** @var array<string, mixed> $filter */
        $filter = (array) $request->input('filter', []);

        return new self(
            range: $bounds['range'],
            from: $bounds['from'],
            to: $bounds['to'],
            filters: AnalyticsFilters::fromApiArray($filter),
            timezone: $request->user()?->timezone ?: 'UTC',
        );
    }

    /**
     * What every statistics answer says about the period it covers.
     *
     * @return array{range: string, from: string, to: string, timezone: string, filters: object}
     */
    public function meta(): array
    {
        return [
            'range' => $this->range,
            'from' => $this->from->toDateString(),
            'to' => $this->to->toDateString(),
            'timezone' => $this->timezone,
            'filters' => (object) $this->filters->toApiArray(),
        ];
    }
}
