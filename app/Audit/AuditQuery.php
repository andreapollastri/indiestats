<?php

namespace App\Audit;

use App\Models\AuditLog;
use App\Models\User;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\StreamedResponse;

/**
 * The filters of the audit log page and its CSV export, the same in every interface.
 */
final class AuditQuery
{
    /**
     * @return array{search: string, event: ?string, log: ?string, person: ?string, ip: ?string, from: ?string, to: ?string}
     */
    public static function filters(Request $request): array
    {
        $date = fn (string $key): ?string => preg_match('/^\d{4}-\d{2}-\d{2}$/', (string) $request->query($key)) === 1 ? (string) $request->query($key) : null;
        $text = fn (string $key, int $max): ?string => is_string($value = $request->query($key)) && trim($value) !== '' ? mb_substr(trim($value), 0, $max) : null;

        return [
            'search' => (string) $text('search', 120),
            'event' => $text('event', 80),
            'log' => in_array($request->query('log'), [AuditLog::ACCESS, AuditLog::ACTIONS], true) ? (string) $request->query('log') : null,
            'person' => $text('person', 64),
            'ip' => $text('ip', 45),
            'from' => $date('from'),
            'to' => $date('to'),
        ];
    }

    /**
     * @param  array{search: string, event: ?string, log: ?string, person: ?string, ip: ?string, from: ?string, to: ?string}  $filters
     * @return Builder<AuditLog>
     */
    public static function query(array $filters): Builder
    {
        return AuditLog::query()
            ->when($filters['search'] !== '', fn (Builder $query) => $query->where(fn (Builder $inner) => $inner
                ->where('actor_label', 'like', '%'.$filters['search'].'%')
                ->orWhere('subject_label', 'like', '%'.$filters['search'].'%')
                ->orWhere('event', 'like', '%'.$filters['search'].'%')))
            ->when($filters['event'], fn (Builder $query, string $event) => $query->where('event', $event))
            ->when($filters['log'], fn (Builder $query, string $log) => $query->where('log', $log))
            ->when($filters['person'], fn (Builder $query, string $person) => $query->where(fn (Builder $inner) => $inner
                ->where('actor_id', $person)
                ->orWhere(fn (Builder $subject) => $subject->where('subject_type', User::class)->where('subject_id', $person))))
            ->when($filters['ip'], fn (Builder $query, string $ip) => $query->where('ip_address', $ip))
            ->when($filters['from'], fn (Builder $query, string $from) => $query->where('created_at', '>=', $from.' 00:00:00'))
            ->when($filters['to'], fn (Builder $query, string $to) => $query->where('created_at', '<=', $to.' 23:59:59'))
            ->latest('id');
    }

    /**
     * @return array<string, mixed>
     */
    public static function row(AuditLog $entry): array
    {
        return [
            'id' => $entry->id,
            'log' => $entry->log,
            'event' => $entry->event,
            'actor' => $entry->actor_label,
            'actor_id' => $entry->actor_id,
            'subject' => $entry->subject_label,
            'subject_type' => $entry->subject_type === null ? null : class_basename($entry->subject_type),
            'properties' => $entry->properties,
            'ip' => $entry->ip_address,
            'user_agent' => $entry->user_agent,
            'at' => $entry->created_at?->toIso8601String(),
        ];
    }

    /**
     * Every event written so far, for the filter.
     *
     * @return list<string>
     */
    public static function events(): array
    {
        return AuditLog::query()->toBase()->distinct()->orderBy('event')->pluck('event')->filter()->values()->all();
    }

    /**
     * The entries that match, as CSV. The export is an audit event of its own.
     *
     * @param  array{search: string, event: ?string, log: ?string, person: ?string, ip: ?string, from: ?string, to: ?string}  $filters
     */
    public static function export(array $filters): StreamedResponse
    {
        $query = self::query($filters);

        Audit::action('audit.exported', null, ['filters' => array_filter($filters), 'rows' => (clone $query)->count()]);

        return response()->streamDownload(function () use ($query): void {
            $out = fopen('php://output', 'w');
            fwrite($out, "\xEF\xBB\xBF");
            fputcsv($out, ['time (UTC)', 'log', 'event', 'actor', 'subject', 'ip', 'user_agent', 'details'], escape: '');

            $query->reorder()->lazyByIdDesc(500)->each(function (AuditLog $entry) use ($out): void {
                fputcsv($out, [
                    $entry->created_at?->toIso8601String(),
                    $entry->log,
                    $entry->event,
                    $entry->actor_label,
                    $entry->subject_label,
                    $entry->ip_address,
                    $entry->user_agent,
                    $entry->properties === null ? '' : json_encode($entry->properties, JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES),
                ], escape: '');
            });

            fclose($out);
        }, 'audit-log-'.now()->format('Ymd-His').'.csv', ['Content-Type' => 'text/csv; charset=UTF-8']);
    }
}
