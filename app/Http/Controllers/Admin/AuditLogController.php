<?php

namespace App\Http\Controllers\Admin;

use App\Audit\AuditQuery;
use App\Http\Controllers\Controller;
use App\Models\AuditLog;
use App\Models\User;
use Illuminate\Http\Request;
use Inertia\Inertia;
use Inertia\Response;
use Symfony\Component\HttpFoundation\StreamedResponse;

/**
 * Administration → Audit log: who signed in, who tried, and who changed what. Administrators only.
 */
class AuditLogController extends Controller
{
    public function index(Request $request): Response
    {
        $filters = AuditQuery::filters($request);

        return Inertia::render('audit/index', [
            'filters' => $filters,
            'people' => User::query()->orderBy('name')->get(['id', 'name', 'email'])
                ->map(fn (User $user): array => ['id' => (string) $user->getKey(), 'name' => $user->name, 'email' => $user->email]),
            'events' => AuditQuery::events(),
            'retentionDays' => (int) config('audit.retention_days'),
            'maskedAddresses' => (bool) config('audit.mask_ip'),
            'entries' => AuditQuery::query($filters)
                ->paginate(30)
                ->withQueryString()
                ->through(fn (AuditLog $entry): array => AuditQuery::row($entry)),
        ]);
    }

    public function export(Request $request): StreamedResponse
    {
        return AuditQuery::export(AuditQuery::filters($request));
    }
}
