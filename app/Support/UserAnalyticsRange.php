<?php

namespace App\Support;

use Carbon\CarbonInterface;
use Illuminate\Http\Request;
use Illuminate\Support\Carbon;
use Illuminate\Validation\Rules\In;
use Throwable;

/**
 * Computes analytics date ranges in the user's timezone (dates in the DB remain UTC).
 */
final class UserAnalyticsRange
{
    /** The preset ranges, and `custom` for two dates of one's choice (`from`, `to`). */
    public const array RANGES = ['today', 'yesterday', '7d', '30d', '3m', '6m', '1y', 'custom'];

    /** The longest custom range, in days: two years of data is more than the default retention keeps. */
    public const int MAX_CUSTOM_DAYS = 731;

    /**
     * @return array{from: Carbon, to: Carbon, range: string}
     */
    public static function fromRequest(Request $request, string $range): array
    {
        $tz = $request->user()?->timezone ?: 'UTC';

        if ($range === 'custom') {
            $custom = self::custom($request->input('from'), $request->input('to'), $tz);

            if ($custom !== null) {
                return [...$custom, 'range' => 'custom'];
            }

            $range = '7d';
        }

        if (! in_array($range, self::RANGES, true)) {
            $range = '7d';
        }

        $now = Carbon::now($tz);
        $to = $range === 'yesterday' ? $now->copy()->subDay()->endOfDay() : $now->copy()->endOfDay();

        $from = match ($range) {
            'today' => $now->copy()->startOfDay(),
            'yesterday' => $now->copy()->subDay()->startOfDay(),
            '30d' => $now->copy()->subDays(30)->startOfDay(),
            '3m' => $now->copy()->subMonths(3)->startOfDay(),
            '6m' => $now->copy()->subMonths(6)->startOfDay(),
            '1y' => $now->copy()->subYear()->startOfDay(),
            default => $now->copy()->subDays(7)->startOfDay(),
        };

        return ['from' => $from, 'to' => $to, 'range' => $range];
    }

    /**
     * The validation rule for a range name.
     */
    public static function rule(): In
    {
        return new In(self::RANGES);
    }

    /**
     * Whether the range is a single day, shown hour by hour.
     */
    public static function isSingleDay(CarbonInterface $from, CarbonInterface $to): bool
    {
        return $from->isSameDay($to);
    }

    /**
     * The period of the same length just before the given one, for comparisons.
     *
     * @return array{from: Carbon, to: Carbon}
     */
    public static function previous(CarbonInterface $from, CarbonInterface $to): array
    {
        $days = (int) $from->copy()->startOfDay()->diffInDays($to->copy()->startOfDay()) + 1;
        $previousTo = Carbon::instance($from)->copy()->subDay()->endOfDay();

        return [
            'from' => $previousTo->copy()->subDays($days - 1)->startOfDay(),
            'to' => $previousTo,
        ];
    }

    /**
     * Convert user-local range bounds to UTC for comparisons against `created_at` (stored in UTC).
     *
     * Query bindings format dates in their own timezone, so passing local bounds directly would
     * shift the window by the user's UTC offset (e.g. "today" in Europe/Rome would start at 02:00).
     *
     * @return array{0: CarbonInterface, 1: CarbonInterface}
     */
    public static function utcBounds(CarbonInterface $from, CarbonInterface $to): array
    {
        return [$from->copy()->utc(), $to->copy()->utc()];
    }

    /**
     * Two calendar dates (Y-m-d) in the viewer's timezone, in order, not in the future and not too far apart.
     *
     * @return array{from: Carbon, to: Carbon}|null
     */
    private static function custom(mixed $from, mixed $to, string $tz): ?array
    {
        if (! is_string($from) || ! is_string($to)
            || ! preg_match('/^\d{4}-\d{2}-\d{2}$/', $from) || ! preg_match('/^\d{4}-\d{2}-\d{2}$/', $to)) {
            return null;
        }

        try {
            $start = Carbon::createFromFormat('!Y-m-d', $from, $tz)->startOfDay();
            $end = Carbon::createFromFormat('!Y-m-d', $to, $tz)->endOfDay();
        } catch (Throwable) {
            return null;
        }

        // createFromFormat rolls invalid dates over (2026-02-31 → March): those are not dates.
        if ($start->format('Y-m-d') !== $from || $end->format('Y-m-d') !== $to) {
            return null;
        }

        $today = Carbon::now($tz)->endOfDay();
        if ($end->gt($today)) {
            $end = $today;
        }

        if ($start->gt($end) || $start->diffInDays($end) > self::MAX_CUSTOM_DAYS) {
            return null;
        }

        return ['from' => $start, 'to' => $end];
    }
}
