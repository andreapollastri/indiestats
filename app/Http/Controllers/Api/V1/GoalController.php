<?php

namespace App\Http\Controllers\Api\V1;

use App\Api\ApiPeriod;
use App\Http\Controllers\Controller;
use App\Http\Resources\GoalResource;
use App\Models\Goal;
use App\Models\Site;
use App\Models\TrackingEvent;
use App\Services\SiteStatsDataTableService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Http\Response;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\Rule;

/**
 * Goals: a label for a custom event, followed over time.
 */
class GoalController extends Controller
{
    /**
     * The goals of a site with their conversions in the period.
     */
    public function index(Request $request, Site $site, SiteStatsDataTableService $tables): JsonResponse
    {
        $this->authorize('view', $site);

        $period = ApiPeriod::fromRequest($request);
        $result = $tables->query($site, 'goals', $period->from, $period->to, $period->filters, '', 0, 'asc', 0, 1000, $period->timezone, $period->range);

        return response()->json([
            'data' => array_map(fn (array $row): array => [
                'id' => $row['id'],
                'label' => $row['label'],
                'event_name' => $row['event_name'],
                'conversions' => $row['count'],
                'visitors' => $row['unique_visitors'],
            ], $result['data']),
            'meta' => ['site' => $site->public_key, ...$period->meta()],
        ]);
    }

    public function store(Request $request, Site $site): JsonResponse
    {
        $this->authorize('view', $site);

        $data = $request->validate([
            'label' => ['required', 'string', 'max:255'],
            'event_name' => [
                'required',
                'string',
                'max:128',
                Rule::unique('goals', 'event_name')->where(fn ($q) => $q->where('site_id', $site->id)),
            ],
        ]);

        $goal = $site->goals()->create([
            'label' => $data['label'],
            'event_name' => trim($data['event_name']),
        ]);

        return (new GoalResource($goal))->response()->setStatusCode(201);
    }

    /**
     * Deletes the goal and the events recorded under its name, as the site page does.
     */
    public function destroy(Site $site, Goal $goal): Response
    {
        $this->authorize('view', $site);
        abort_unless($goal->site_id === $site->id, 404);
        $this->authorize('delete', $goal);

        DB::transaction(function () use ($site, $goal): void {
            TrackingEvent::query()->where('site_id', $site->id)->where('name', $goal->event_name)->delete();
            $goal->delete();
        });

        return response()->noContent();
    }
}
